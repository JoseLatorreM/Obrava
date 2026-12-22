<?php

namespace App\Http\Controllers;

use App\Enums\CustomerType;
use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Models\Company;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CartService;
use App\Services\Payment\Contracts\PaymentGateway;
use App\Services\Payment\PaymentApprovalService;
use App\Services\Shipping\ShippingPolicyService;
use App\Settings\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function index(CartService $cart): View|RedirectResponse
    {
        if (! app(SiteSettings::class)->direct_checkout_enabled) {
            return redirect()->route('cotizacion.create')
                ->with('status', 'La compra directa está sujeta a habilitación comercial; envía tu solicitud para cotización formal.');
        }

        $company = $this->activeCompanyForCheckout();

        if ($company instanceof RedirectResponse) {
            return $company;
        }

        $current = $cart->current(false);

        if (! $current || $current->items->isEmpty()) {
            return redirect()->route('carrito.index')
                ->with('error', 'Agrega productos al carrito antes de continuar al pago.');
        }

        return view('checkout.checkout', [
            'items' => $current->items,
            'totals' => $cart->totals($current),
            'user' => auth()->user(),
            'company' => $company,
            'addresses' => auth()->user()?->addresses ?? collect(),
        ]);
    }

    public function store(Request $request, CartService $cart, PaymentGateway $gateway, ShippingPolicyService $shippingPolicy): View|RedirectResponse
    {
        abort_unless(config('transbank.enabled', false), 404);

        $company = $this->activeCompanyForCheckout();

        if ($company instanceof RedirectResponse) {
            return $company;
        }

        $current = $cart->current(false);

        if (! $current || $current->items->isEmpty()) {
            return redirect()->route('carrito.index')
                ->with('error', 'Tu carrito está vacío.');
        }

        $isDelivery = $request->input('delivery_method') === DeliveryMethod::Despacho->value;

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'delivery_method' => ['required', Rule::enum(DeliveryMethod::class)],
            'region' => [$isDelivery ? 'required' : 'nullable', 'string', 'max:120'],
            'commune' => [$isDelivery ? 'required' : 'nullable', 'string', 'max:120'],
            'street' => [$isDelivery ? 'required' : 'nullable', 'string', 'max:255'],
            'number' => [$isDelivery ? 'required' : 'nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $totals = $cart->totals($current);
        if ($totals['total'] <= 0) {
            return redirect()->route('carrito.index')
                ->with('error', 'El monto del pedido debe ser mayor a $0.');
        }

        $shipping = $shippingPolicy->evaluate(
            baseNet: $totals['subtotal'],
            deliveryMethod: DeliveryMethod::from($validated['delivery_method']),
            region: $validated['region'] ?? null,
            commune: $validated['commune'] ?? null,
        );

        if ($shipping['status']->blocksConfirmation()) {
            return redirect()->route('cotizacion.create')
                ->with('error', 'El despacho requiere cotización o aprobación de Dirección. Envía tu requerimiento para revisar la logística antes de comprar.');
        }

        $shippingChargedNet = (int) $shipping['charged_net'];
        $subtotalNet = $totals['subtotal'] + $shippingChargedNet;
        $taxAmount = (int) round($subtotalNet * ($totals['tax_rate'] / 100));
        $totalGross = $subtotalNet + $taxAmount;

        $order = DB::transaction(function () use ($current, $validated, $isDelivery, $company, $shipping, $shippingChargedNet, $subtotalNet, $taxAmount, $totalGross): Order {
            $order = Order::create([
                'user_id' => auth()->id(),
                'company_id' => $company->id,
                'status' => OrderStatus::PendientePago,
                'payment_status' => 'pendiente',
                'invoice_status' => 'pendiente_emision',
                'customer_type' => CustomerType::Empresa,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'],
                'customer_rut' => $company->rut_display,
                'business_name' => $company->business_name,
                'business_activity' => $company->business_activity,
                'delivery_method' => $validated['delivery_method'],
                'delivery_region' => $validated['region'] ?? null,
                'delivery_commune' => $validated['commune'] ?? null,
                'shipping_address' => $isDelivery ? [
                    'region' => $validated['region'],
                    'commune' => $validated['commune'],
                    'street' => $validated['street'],
                    'number' => $validated['number'],
                ] : null,
                'shipping_zone_id' => $shipping['zone_id'],
                'shipping_zone_name' => $shipping['zone_name'],
                'shipping_status' => $shipping['status'],
                'shipping_tariff_net' => $shipping['tariff_net'],
                'shipping_benefit_net' => 0,
                'shipping_cost_net' => $shipping['carrier_cost_net'],
                'shipping_snapshot' => $shipping['snapshot'],
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $subtotalNet,
                'tax' => $taxAmount,
                'shipping_cost' => $shippingChargedNet,
                'total' => $totalGross,
            ]);

            foreach ($current->items as $item) {
                if (! $item->product || ! $item->product->is_active) {
                    continue;
                }

                $order->items()->create([
                    'product_id' => $item->product_id,
                    'sku' => $item->product->displaySku(),
                    'name' => $item->product->name,
                    'unit_price' => $item->product->price,
                    'quantity' => $item->quantity,
                    'line_total' => $item->product->price * $item->quantity,
                ]);
            }

            return $order->fresh('items');
        });

        $request->session()->put("order_access_{$order->id}", true);

        try {
            $tx = $gateway->createTransaction($order, route('checkout.webpay.return'));

            Payment::create([
                'order_id' => $order->id,
                'gateway' => 'webpay_plus',
                'status' => 'initiated',
                'amount' => $order->total,
                'token' => $tx['token'],
                'buy_order' => $tx['buy_order'],
            ]);

            return view('checkout.webpay-redirect', [
                'url' => $tx['url'],
                'token' => $tx['token'],
                'order' => $order,
            ]);
        } catch (\Throwable $e) {
            return redirect()->route('checkout.confirmacion', $order)
                ->with('error', 'No fue posible conectar con Webpay Plus en este momento. Tu pedido quedó registrado en estado pendiente de pago.');
        }
    }

    /**
     * Handles all 4 official Transbank Webpay Plus certification scenarios:
     * 1. Normal return (token_ws)
     * 2. Aborted payment on Webpay form (TBK_TOKEN + TBK_ORDEN_COMPRA)
     * 3. Form timeout (TBK_ORDEN_COMPRA without token_ws/TBK_TOKEN)
     * 4. Double/invalid return (idempotency & anti-tampering)
     */
    public function webpayReturn(
        Request $request,
        PaymentGateway $gateway,
        PaymentApprovalService $approvals,
    ): RedirectResponse {
        abort_unless(config('transbank.enabled', false), 404);
        $tokenWs = $request->input('token_ws');
        $tbkToken = $request->input('TBK_TOKEN');
        $tbkBuyOrder = $request->input('TBK_ORDEN_COMPRA');
        $fromPortal = (bool) $request->session()->pull('webpay_origin_portal', false);

        // Case 2 & 3: User aborted or timed out on Transbank form
        if ((! is_string($tokenWs) || $tokenWs === '') && ($tbkToken || $tbkBuyOrder)) {
            $abortedPayment = $tbkToken
                ? Payment::where('token', (string) $tbkToken)->first()
                : ($tbkBuyOrder ? Payment::where('buy_order', (string) $tbkBuyOrder)->latest()->first() : null);

            if ($abortedPayment && $abortedPayment->status === 'initiated') {
                $abortedPayment->update([
                    'status' => $tbkToken ? 'aborted' : 'timeout',
                    'response' => $request->only(['TBK_TOKEN', 'TBK_ORDEN_COMPRA', 'TBK_ID_SESION']),
                ]);
            }

            $msg = $tbkToken
                ? 'Anulaste el pago en el formulario de Webpay. Tu orden sigue disponible para reintentar.'
                : 'La sesión en Webpay expiró por inactividad. Puedes reintentar el pago.';

            if ($fromPortal) {
                return redirect()->route('portal.ordenes')->with('error', $msg);
            }

            return $abortedPayment?->order
                ? redirect()->route('checkout.confirmacion', $abortedPayment->order)->with('error', $msg)
                : redirect()->route('carrito.index')->with('error', $msg);
        }

        if (! is_string($tokenWs) || $tokenWs === '') {
            return $fromPortal
                ? redirect()->route('portal.ordenes')->with('error', 'El proceso de pago fue cancelado.')
                : redirect()->route('carrito.index')->with('error', 'El proceso de pago fue cancelado.');
        }

        // Case 4a: Both token_ws and TBK_TOKEN sent simultaneously (invalid Transbank state)
        if ($tbkToken) {
            return $fromPortal
                ? redirect()->route('portal.ordenes')->with('error', 'Transacción inválida reportada por Webpay.')
                : redirect()->route('carrito.index')->with('error', 'Transacción inválida reportada por Webpay.');
        }

        $payment = Payment::where('token', $tokenWs)->with('order')->first();

        if (! $payment || ! $payment->order) {
            return redirect()->route('inicio')
                ->with('error', 'No se encontró la transacción indicada.');
        }

        $order = $payment->order;
        $request->session()->put("order_access_{$order->id}", true);

        // Idempotency: if already approved, return directly without re-committing
        if ($payment->status === 'approved' || $order->status === OrderStatus::Pagado) {
            return $fromPortal
                ? redirect()->route('portal.ordenes')->with('status', "El pedido {$order->number} ya figura pagado.")
                : redirect()->route('checkout.confirmacion', $order)->with('status', "Pedido {$order->number} confirmado.");
        }

        try {
            $result = $gateway->commitTransaction($tokenWs);

            // Verify exact amount matches Order total (anti-tampering)
            $amountMatches = $result['amount'] <= 0 || $result['amount'] === (int) $order->total;

            if ($result['approved'] && $amountMatches) {
                $approvals->approve(
                    order: $order,
                    payment: $payment,
                    auditEvent: 'payment.webpay_approved',
                    authorizationCode: $result['authorization_code'],
                    rawResponse: $result['raw'],
                    clearCart: true,
                    actorId: auth()->id(),
                    sendCustomerEmail: true,
                    auditContext: ['payment_type_code' => $result['payment_type_code'] ?? null],
                );

                return $fromPortal
                    ? redirect()->route('portal.ordenes')->with('status', "¡Pago Webpay aprobado (Cód. Aut. {$result['authorization_code']})! Orden {$order->number} pagada.")
                    : redirect()->route('checkout.confirmacion', $order)->with('status', "¡Pago aprobado! Pedido {$order->number} confirmado.");
            }

            $payment->update([
                'status' => Payment::STATUS_REJECTED,
                'response' => $result['raw'],
            ]);

            $order->update([
                'status' => OrderStatus::Rechazado,
                'payment_status' => 'rechazado',
            ]);

            return $fromPortal
                ? redirect()->route('portal.ordenes')->with('error', 'El pago fue rechazado por el banco emisor en Webpay.')
                : redirect()->route('checkout.confirmacion', $order)->with('error', 'El pago fue rechazado por el emisor.');
        } catch (\Throwable $e) {
            return $fromPortal
                ? redirect()->route('portal.ordenes')->with('error', 'No se pudo confirmar la transacción con Webpay Plus.')
                : redirect()->route('checkout.confirmacion', $order)->with('error', 'No se pudo confirmar la transacción con la pasarela.');
        }
    }

    private function activeCompanyForCheckout(): Company|RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->route('login')
                ->with('status', 'La compra directa requiere una cuenta de empresa. Inicia sesión o solicita acceso.');
        }

        $company = auth()->user()->activeCompany();

        if (! $company) {
            return redirect()->route('cotizacion.create')
                ->with('status', 'La compra directa está disponible solo para empresas registradas. Envía tu requerimiento para cotización.');
        }

        if (! $company->isVerifiedActive()) {
            return redirect()->route('cotizacion.create')
                ->with('status', 'La empresa está pendiente de verificación comercial. Puedes enviar requerimientos, pero la compra directa se habilita al verificarse.');
        }

        if (trim((string) $company->billing_address) === '' || trim((string) $company->commune) === '') {
            return redirect()->route('portal.configuracion')
                ->with('status', 'Completa la dirección y comuna de facturación de la empresa antes de comprar.');
        }

        return $company;
    }

    public function confirmation(Request $request, Order $order): View
    {
        $user = $request->user();
        $allowed = ($user && ($user->isStaff() || $order->user_id === $user->id || ($order->company_id && $user->activeCompany()?->id === $order->company_id)))
            || $request->session()->get("order_access_{$order->id}") === true;

        abort_unless($allowed, 403);

        return view('checkout.confirmacion', [
            'order' => $order->load(['items', 'payments', 'invoiceRefs']),
        ]);
    }
}
