<?php

namespace App\Services;

use App\Enums\CustomerType;
use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\RfqStatus;
use App\Enums\ShippingStatus;
use App\Mail\QuoteCreatedMail;
use App\Models\Order;
use App\Models\Quote;
use App\Models\QuoteApproval;
use App\Models\Rfq;
use App\Models\User;
use App\Services\Commercial\CommercialParameters;
use App\Services\Shipping\ShippingApprovalService;
use App\Services\Shipping\ShippingPolicyService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class QuoteWorkflowService
{
    public function __construct(
        private readonly PricingEngine $pricing,
        private readonly OfferComparator $comparator,
        private readonly AuditLogger $audit,
        private readonly ShippingPolicyService $shipping,
        private readonly ShippingApprovalService $shippingApprovals,
        private readonly CommercialParameters $parameters,
    ) {}

    /**
     * Issues a versioned, immutable Quote from an RFQ.
     * Blocks automatic emission if any line is unresolved or order violates minimum/contribution,
     * unless an authorized supervisor explicitly overrides with a reason.
     */
    public function issueFromRfq(
        Rfq $rfq,
        ?User $issuer = null,
        bool $supervisorOverride = false,
        ?string $overrideReason = null,
    ): Quote {
        $rfq->loadMissing(['lines.matchedProduct.brand', 'lines.selectedOffer.supplier', 'company']);

        if ($rfq->lines->isEmpty()) {
            throw new DomainException('La solicitud no contiene líneas para cotizar.');
        }

        $unresolved = $rfq->lines->filter(fn ($l): bool => $l->match_status !== 'exacta' || ! $l->matchedProduct || ! $l->selectedOffer);
        if ($unresolved->isNotEmpty() && ! $supervisorOverride) {
            throw new DomainException('No se puede emitir automáticamente: existen líneas con excepciones o pendientes de validación.');
        }

        $eligibleLines = $rfq->lines->filter(fn ($l): bool => $l->matchedProduct && $l->selectedOffer);
        if ($eligibleLines->isEmpty()) {
            throw new DomainException('No hay líneas con producto y oferta vigente para emitir cotización.');
        }

        $company = $rfq->company;
        $calculatedLines = [];
        $pickupCostsBySupplier = [];

        foreach ($eligibleLines as $rfqLine) {
            $offer = $rfqLine->selectedOffer;
            $product = $rfqLine->matchedProduct;

            if ($offer->isExpired() && ! $supervisorOverride) {
                throw new DomainException("La oferta del SKU {$product->obrava_sku} tiene TTL vencido; requiere revalidación.");
            }

            $calc = $this->pricing->calculateLine(
                unitCostNet: $offer->net_cost,
                quantity: $rfqLine->quantity,
                product: $product,
                offer: $offer,
                company: $company
            );

            $supplierId = $offer->supplier_id;
            $pickupCostsBySupplier[$supplierId] = max(
                $pickupCostsBySupplier[$supplierId] ?? 0,
                $offer->pickup_cost_net ?? ($offer->supplier?->pickup_cost_net ?? 0)
            );

            $calculatedLines[] = [
                'rfq_line' => $rfqLine,
                'product' => $product,
                'offer' => $offer,
                'calc' => $calc,
            ];
        }

        $netProducts = 0;
        foreach ($calculatedLines as $row) {
            $netProducts += (int) $row['calc']['line_net_total'];
        }

        $deliveryMethod = $rfq->delivery_address ? DeliveryMethod::Despacho : DeliveryMethod::Retiro;
        $shipping = $this->shipping->evaluate(
            baseNet: $netProducts,
            deliveryMethod: $deliveryMethod,
            region: $rfq->delivery_region,
            commune: $rfq->delivery_commune,
        );

        $evaluation = $this->pricing->evaluateOrder(
            lines: array_map(fn (array $row): array => $row['calc'], $calculatedLines),
            region: $rfq->delivery_region ?: 'RM',
            pickupCostsNet: array_sum($pickupCostsBySupplier),
            absorbedFreightNet: $shipping['carrier_cost_net'],
            shippingChargedNet: $shipping['charged_net'],
            stockConfirmed: $eligibleLines->every(fn ($line): bool => $line->selectedOffer?->effectiveStock() !== null),
            costConfirmed: $eligibleLines->every(fn ($line): bool => ($line->selectedOffer?->net_cost ?? 0) > 0),
        );

        if ($shipping['status'] === ShippingStatus::PendienteDespacho) {
            $evaluation['eligible_for_auto_issue'] = false;
            $evaluation['blocking_reasons'][] = 'Despacho pendiente: '.$shipping['pending_reason'];
        }

        if (! $evaluation['eligible_for_auto_issue'] && ! $supervisorOverride) {
            $rfq->update([
                'status' => RfqStatus::EnRevision,
                'exception_reason' => implode(' ', $evaluation['blocking_reasons']),
            ]);

            throw new DomainException('Emisión bloqueada por motor comercial: '.implode(' ', $evaluation['blocking_reasons']));
        }

        if ($supervisorOverride && ($issuer === null || ! $issuer->role->canApproveOverrides() || trim((string) $overrideReason) === '')) {
            throw new DomainException('El override requiere un supervisor autorizado y un motivo registrado.');
        }

        $quote = DB::transaction(function () use ($rfq, $company, $calculatedLines, $evaluation, $shipping, $deliveryMethod, $issuer, $supervisorOverride, $overrideReason): Quote {
            $previousLatest = Quote::where('rfq_id', $rfq->id)->orderByDesc('version')->first();
            $folio = $previousLatest?->folio;
            $nextVersion = $previousLatest ? ($previousLatest->version + 1) : 1;

            if ($previousLatest) {
                Quote::where('folio', $folio)
                    ->whereIn('status', [QuoteStatus::Emitida, QuoteStatus::Enviada, QuoteStatus::Borrador, QuoteStatus::Nueva])
                    ->update(['status' => QuoteStatus::Sustituida]);
            }

            $paymentTerms = ($company && $company->hasApprovedCredit($evaluation['total_gross']))
                ? "Crédito comercial {$company->credit_days} días"
                : 'Contado / transferencia o pago verificado';

            $quote = Quote::create([
                'company_id' => $company?->id,
                'rfq_id' => $rfq->id,
                'folio' => $folio,
                'version' => $nextVersion,
                'number' => $folio ? "{$folio}-V{$nextVersion}" : null,
                'user_id' => $rfq->user_id,
                'status' => QuoteStatus::Emitida,
                'customer_type' => $company ? CustomerType::Empresa : CustomerType::Persona,
                'customer_name' => $rfq->contact_name ?: ($company?->contact_name ?: 'Cliente Empresa'),
                'customer_email' => $rfq->contact_email ?: ($company?->contact_email ?: 'sin-correo@obrava.cl'),
                'customer_phone' => $rfq->contact_phone ?: $company?->contact_phone,
                'customer_rut' => $company?->rut_display ?: $rfq->contact_rut,
                'business_name' => $company?->business_name,
                'business_activity' => $company?->business_activity,
                'delivery_method' => $deliveryMethod,
                'delivery_region' => $rfq->delivery_region ?: 'RM',
                'delivery_commune' => $rfq->delivery_commune,
                'shipping_address' => $rfq->delivery_address ? ['address' => $rfq->delivery_address, 'region' => $rfq->delivery_region] : null,
                'subtotal' => $evaluation['net_revenue'],
                'discounts_net' => 0,
                'tax' => $evaluation['tax_amount'],
                'shipping_cost' => $evaluation['shipping_charged_net'],
                'shipping_zone_id' => $shipping['zone_id'],
                'shipping_zone_name' => $shipping['zone_name'],
                'shipping_status' => $shipping['status'],
                'shipping_tariff_net' => $shipping['tariff_net'],
                'shipping_benefit_net' => 0,
                'shipping_cost_net' => $shipping['carrier_cost_net'],
                'shipping_snapshot' => array_merge($shipping['snapshot'], [
                    'price_policy_version' => $this->parameters->version(),
                    'price_policy_sequence' => $this->parameters->policyVersion(),
                ]),
                'free_shipping_applied' => false,
                'total' => $evaluation['total_gross'],
                'valid_until' => now()->addDays(7)->toDateString(),
                'payment_terms' => $paymentTerms,
                'internal_cost_net' => $evaluation['net_merchandise_cost'],
                'internal_variable_costs' => $evaluation['variable_costs_net'],
                'internal_contribution_net' => $evaluation['contribution_net'],
                'internal_contribution_percent' => $evaluation['contribution_percent'],
                'price_rule_snapshot' => [
                    'policy_version' => $this->parameters->version(),
                    'policy_sequence' => $this->parameters->policyVersion(),
                    'policy_status' => $this->parameters->policy()->status,
                    'decision' => $evaluation['decision'],
                    'decision_label' => $evaluation['decision_label'],
                    'requires_approval' => $evaluation['requires_approval'],
                    'requires_down_payment' => $evaluation['requires_down_payment'],
                    'monthly_target_percent' => $evaluation['monthly_target_percent'],
                    'evaluated_at' => now()->toIso8601String(),
                ],
                'issued_at' => now(),
                'issued_by' => $issuer?->id,
                'override_by' => $supervisorOverride ? $issuer?->id : null,
                'override_reason' => $supervisorOverride ? $overrideReason : null,
            ]);

            foreach ($calculatedLines as $row) {
                $calc = $row['calc'];
                $product = $row['product'];
                $offer = $row['offer'];
                $qty = $row['rfq_line']->quantity;
                $unitGross = (int) round($calc['unit_net_price'] * (1 + ($evaluation['tax_rate'] / 100)));

                $quote->items()->create([
                    'rfq_line_id' => $row['rfq_line']->id,
                    'product_id' => $product->id,
                    'supplier_offer_id' => $offer->id,
                    'sku' => $product->obrava_sku ?: $product->sku,
                    'name' => $product->name,
                    'brand_name' => $product->brand?->name,
                    'unit' => $product->unit,
                    'unit_net_price' => $calc['unit_net_price'],
                    'discount_percent' => $calc['discount_percent'],
                    'unit_price' => $unitGross,
                    'quantity' => $qty,
                    'line_net_total' => $calc['line_net_total'],
                    'line_total' => $unitGross * $qty,
                    'lead_time_days' => $offer->lead_time_days,
                    'internal_unit_cost' => $calc['unit_cost_net'],
                    'internal_margin_percent' => $calc['realized_margin_percent'],
                    'price_rule_id' => $calc['rule_id'],
                ]);
            }

            $rfq->update(['status' => RfqStatus::Cotizada]);

            $this->audit->log(
                eventType: $supervisorOverride ? 'quote.issued_with_override' : 'quote.issued',
                auditable: $quote,
                after: ['folio' => $quote->folio, 'version' => $quote->version, 'total' => $quote->total],
                reason: $overrideReason,
                companyId: $company?->id,
                actorId: $issuer?->id,
            );

            return $quote->fresh('items');
        });

        if ($quote->customer_email) {
            Mail::to($quote->customer_email)->send(new QuoteCreatedMail($quote));
        }

        return $quote;
    }

    /**
     * Approves a Quote version after revalidating role, approval_limit, uniqueness of client PO,
     * and live supplier stock/price/TTL (AC06 / AC07). Idempotent on repeated clicks.
     *
     * @return array{ok: bool, message: string, order: ?Order}
     */
    public function approveAndCreateOrder(Quote $quote, User $actor, ?string $clientPoNumber = null): array
    {
        $quote->loadMissing(['items.supplierOffer.supplier', 'items.product', 'company']);

        // Idempotency: if this quote was already accepted and converted, return existing order (AC06).
        $existingOrder = Order::where('quote_id', $quote->id)->first();
        if ($existingOrder) {
            return [
                'ok' => true,
                'message' => "La cotización ya fue aceptada previamente (Pedido {$existingOrder->number}).",
                'order' => $existingOrder,
            ];
        }

        if (! $quote->company_id) {
            return [
                'ok' => false,
                'message' => 'Solo las cotizaciones de empresas registradas pueden convertirse en orden. Solicita acceso empresarial para comprar.',
                'order' => null,
            ];
        }

        if (in_array($quote->status, [QuoteStatus::Sustituida, QuoteStatus::Vencida, QuoteStatus::Rechazada], true) || $quote->isExpired()) {            return [
                'ok' => false,
                'message' => 'Esta versión de cotización no está vigente o fue reemplazada por una nueva versión.',
                'order' => null,
            ];
        }

        $membership = null;
        if ($quote->company_id && ! $actor->isStaff()) {
            $membership = $actor->memberships()
                ->where('company_id', $quote->company_id)
                ->where('status', 'activa')
                ->whereNull('revoked_at')
                ->first();

            if (! $membership || ! $membership->canApproveAmount($quote->total)) {
                return [
                    'ok' => false,
                    'message' => 'No tienes permisos o cupo de aprobación suficiente en esta empresa para aceptar la cotización.',
                    'order' => null,
                ];
            }
        }

        $cleanPo = $clientPoNumber !== null && trim($clientPoNumber) !== '' ? trim($clientPoNumber) : null;
        if ($cleanPo && $quote->company_id) {
            $duplicatePo = Order::where('company_id', $quote->company_id)
                ->where('client_po_number', $cleanPo)
                ->exists();

            if ($duplicatePo) {
                return [
                    'ok' => false,
                    'message' => "La Orden de Compra {$cleanPo} ya fue registrada anteriormente para tu empresa.",
                    'order' => null,
                ];
            }
        }

        // Rev 1.2: el despacho debe estar cotizado o aprobado antes de confirmar.
        $shippingGuard = $this->shippingApprovals->confirmable($quote);
        if (! $shippingGuard['ok']) {
            return [
                'ok' => false,
                'message' => (string) $shippingGuard['message'],
                'order' => null,
            ];
        }

        // Revalidation of live stock, TTL, and supplier cost before committing (AC06).
        $revalidationFailures = [];
        foreach ($quote->items as $item) {
            $offer = $item->supplierOffer;
            if (! $offer) {
                continue;
            }

            if (! $offer->is_active || $offer->isExpired()) {
                $revalidationFailures[] = "{$item->name}: vigencia de oferta expirada.";

                continue;
            }

            $effectiveStock = $offer->effectiveStock();
            if ($effectiveStock === null || $effectiveStock < $item->quantity) {
                $revalidationFailures[] = "{$item->name}: stock cambió (disponible: ".($effectiveStock ?? 0).", solicitado: {$item->quantity}).";

                continue;
            }

            if ($item->internal_unit_cost > 0 && $offer->net_cost !== $item->internal_unit_cost) {
                $revalidationFailures[] = "{$item->name}: condiciones de proveedor cambiaron.";
            }
        }

        if ($revalidationFailures !== []) {
            $quote->update(['status' => QuoteStatus::EnRevision]);

            QuoteApproval::create([
                'quote_id' => $quote->id,
                'company_id' => $quote->company_id,
                'user_id' => $actor->id,
                'membership_id' => $membership?->id,
                'action' => 'bloqueada_revalidacion',
                'client_po_number' => $cleanPo,
                'reason' => implode(' ', $revalidationFailures),
                'revalidation_passed' => false,
                'revalidation_details' => $revalidationFailures,
            ]);

            $this->audit->log(
                eventType: 'quote.revalidation_blocked',
                auditable: $quote,
                after: ['failures' => $revalidationFailures],
                companyId: $quote->company_id,
                actorId: $actor->id,
            );

            return [
                'ok' => false,
                'message' => 'Las condiciones de stock o precio cambiaron antes de confirmar. Nuestro equipo emitirá una versión actualizada para tu reconfirmación.',
                'order' => null,
            ];
        }

        $order = DB::transaction(function () use ($quote, $actor, $membership, $cleanPo): Order {
            $lockedOrder = Order::where('quote_id', $quote->id)->lockForUpdate()->first();
            if ($lockedOrder) {
                return $lockedOrder;
            }

            $hasCredit = $quote->company && $quote->company->hasApprovedCredit($quote->total);

            $order = Order::create([
                'company_id' => $quote->company_id,
                'user_id' => $actor->id,
                'department_id' => $membership?->department_id,
                'quote_id' => $quote->id,
                'client_po_number' => $cleanPo,
                'status' => OrderStatus::PendienteValidacion,
                'payment_status' => $hasCredit ? 'credito_aprobado' : 'pendiente',
                'invoice_status' => 'pendiente_emision',
                'customer_type' => $quote->customer_type,
                'customer_name' => $quote->customer_name,
                'customer_email' => $quote->customer_email,
                'customer_phone' => $quote->customer_phone,
                'customer_rut' => $quote->customer_rut,
                'business_name' => $quote->business_name,
                'business_activity' => $quote->business_activity,
                'delivery_method' => $quote->delivery_method,
                'delivery_region' => $quote->delivery_region,
                'delivery_commune' => $quote->delivery_commune,
                'shipping_address' => $quote->shipping_address,
                'shipping_zone_id' => $quote->shipping_zone_id,
                'shipping_zone_name' => $quote->shipping_zone_name,
                'shipping_status' => $quote->shipping_status,
                'shipping_tariff_net' => $quote->shipping_tariff_net,
                'shipping_benefit_net' => $quote->shipping_benefit_net,
                'shipping_cost_net' => $quote->shipping_cost_net,
                'shipping_approved_by' => $quote->shipping_approved_by,
                'shipping_approved_at' => $quote->shipping_approved_at,
                'shipping_approval_notes' => $quote->shipping_approval_notes,
                'shipping_snapshot' => $quote->shipping_snapshot,
                'notes' => $quote->notes,
                'subtotal' => $quote->subtotal,
                'tax' => $quote->tax,
                'shipping_cost' => $quote->shipping_cost,
                'total' => $quote->total,
                'internal_cost_net' => $quote->internal_cost_net,
                'internal_contribution_net' => $quote->internal_contribution_net,
            ]);

            foreach ($quote->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'sku' => $item->sku,
                    'name' => $item->name,
                    'unit_price' => $item->unit_net_price ?: $item->unit_price,
                    'quantity' => $item->quantity,
                    'line_total' => $item->line_net_total ?: $item->line_total,
                ]);
            }

            $quote->update([
                'status' => QuoteStatus::Aceptada,
                'order_id' => $order->id,
                'accepted_at' => now(),
                'accepted_by' => $actor->id,
            ]);

            QuoteApproval::create([
                'quote_id' => $quote->id,
                'company_id' => $quote->company_id,
                'user_id' => $actor->id,
                'membership_id' => $membership?->id,
                'action' => 'aceptada',
                'client_po_number' => $cleanPo,
                'revalidation_passed' => true,
            ]);

            $this->audit->log(
                eventType: 'quote.accepted',
                auditable: $quote,
                after: ['order_id' => $order->id, 'order_number' => $order->number, 'client_po' => $cleanPo],
                companyId: $quote->company_id,
                actorId: $actor->id,
            );

            return $order->fresh('items');
        });

        return [
            'ok' => true,
            'message' => "Cotización aceptada. Pedido {$order->number} registrado en estado pendiente de validación comercial.",
            'order' => $order,
        ];
    }
}
