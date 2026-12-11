<?php

namespace App\Http\Controllers;

use App\Enums\CompanyMemberRole;
use App\Enums\OrderStatus;
use App\Mail\CompanyInvitationMail;
use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\InvoiceRef;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\Shipment;
use App\Models\ShippingZone;
use App\Services\AuditLogger;
use App\Services\Catalog\CatalogSearchService;
use App\Services\Catalog\Data\SearchOptions;
use App\Services\Commercial\CommercialParameters;
use App\Services\Payment\BankTransferService;
use App\Services\Payment\Contracts\PaymentGateway;
use App\Services\QuoteService;
use App\Services\QuoteWorkflowService;
use App\Services\Rfq\RfqIntakeService;
use App\Settings\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    public function switchCompany(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_id' => ['required', 'integer'],
        ]);

        $membership = $request->user()->memberships()
            ->where('company_id', $validated['company_id'])
            ->where('status', 'activa')
            ->whereNull('revoked_at')
            ->first();

        abort_unless($membership !== null, 404);

        $request->user()->update(['active_company_id' => $membership->company_id]);

        return redirect()->route('portal.resumen')
            ->with('status', 'Empresa activa actualizada.');
    }

    public function resumen(Request $request): View
    {
        [$company, $membership] = $this->context($request);

        $monthPurchases = Order::where('company_id', $company->id)
            ->whereNotIn('status', [OrderStatus::Cancelado, OrderStatus::Rechazado])
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('subtotal');

        $quotesCount = Quote::where('company_id', $company->id)->count();
        $inTransitCount = Order::where('company_id', $company->id)
            ->whereIn('status', [OrderStatus::EnTransito, OrderStatus::Despachado, OrderStatus::EnPreparacion])
            ->count();
        $pendingOrdersCount = Order::where('company_id', $company->id)
            ->whereIn('status', [OrderStatus::PendienteValidacion, OrderStatus::PendientePago, OrderStatus::Confirmado])
            ->count();

        $recentRfqs = Rfq::where('company_id', $company->id)
            ->with('quotes')
            ->latest()
            ->limit(8)
            ->get();

        return view('portal.resumen.resumen', [
            'company' => $company,
            'membership' => $membership,
            'canViewPrices' => $request->user()->canViewPrivatePrices(),
            'metrics' => [
                'month_purchases' => (int) $monthPurchases,
                'quotes_count' => $quotesCount,
                'in_transit_count' => $inTransitCount,
                'pending_orders_count' => $pendingOrdersCount,
            ],
            'recentRfqs' => $recentRfqs,
            'settings' => app(SiteSettings::class),
        ]);
    }

    public function catalogo(Request $request): View
    {
        [$company, $membership] = $this->context($request);
        $q = trim((string) $request->query('q', ''));
        $catSlug = (string) $request->query('categoria', '');

        $matchedIds = [];
        $searchOrder = null;

        if (mb_strlen($q) >= 2) {
            $matchedIds = app(CatalogSearchService::class)
                ->search($q, new SearchOptions(limit: 300, minScore: 20))
                ->pluck('id')
                ->all();

            if ($matchedIds !== []) {
                $searchOrder = collect($matchedIds)
                    ->map(static fn (int $id, int $index): string => 'WHEN '.(int) $id.' THEN '.$index)
                    ->implode(' ');
            }
        }

        $productsQuery = Product::query()
            ->where('is_active', true)
            ->with(['category', 'brand'])
            ->when(mb_strlen($q) >= 2, function ($query) use ($matchedIds): void {
                if ($matchedIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->whereIn('id', $matchedIds);
            })
            ->when($catSlug !== '', fn ($query) => $query->whereHas('category', fn ($c) => $c->where('slug', $catSlug)));

        if ($searchOrder !== null) {
            $productsQuery->orderByRaw('CASE id '.$searchOrder.' END');
        } else {
            $productsQuery->orderByDesc('is_featured')->orderBy('name');
        }

        $products = $productsQuery->paginate(12)->withQueryString();

        $draftLines = $request->session()->get("b2b_basket_{$company->id}", []);
        $draftSubtotalNet = 0;
        foreach ($draftLines as $dl) {
            $draftSubtotalNet += ((int) ($dl['unit_net'] ?? 0)) * ((int) ($dl['qty'] ?? 1));
        }

        return view('portal.catalogo.catalogo', [
            'company' => $company,
            'membership' => $membership,
            'canViewPrices' => $request->user()->canViewPrivatePrices(),
            'products' => $products,
            'categories' => Category::whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->get(),
            'draftLines' => $draftLines,
            'draftSubtotalNet' => $draftSubtotalNet,
            'settings' => app(SiteSettings::class),
            'commercial' => app(CommercialParameters::class)->policy(),
        ]);
    }

    public function addToRequirement(Request $request): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canCreateRfq(), 403);

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $product = Product::where('is_active', true)->findOrFail($validated['product_id']);
        $key = "b2b_basket_{$company->id}";
        $basket = $request->session()->get($key, []);

        $existingQty = (int) ($basket[$product->id]['qty'] ?? 0);
        $basket[$product->id] = [
            'product_id' => $product->id,
            'obrava_sku' => $product->obrava_sku ?: $product->sku,
            'name' => $product->name,
            'unit' => $product->unit,
            'unit_net' => $request->user()->canViewPrivatePrices() ? $product->price : 0,
            'qty' => $existingQty + (int) $validated['quantity'],
        ];

        $request->session()->put($key, $basket);

        return back()->with('status', "{$product->name} agregado a tu solicitud actual.");
    }

    public function clearRequirementBasket(Request $request): RedirectResponse
    {
        [$company] = $this->context($request);
        $request->session()->forget("b2b_basket_{$company->id}");

        return back()->with('status', 'Solicitud en borrador vaciada.');
    }

    public function cotizador(Request $request): View
    {
        [$company, $membership] = $this->context($request);
        $basket = $request->session()->get("b2b_basket_{$company->id}", []);

        $prefillLines = [];
        foreach ($basket as $item) {
            $prefillLines[] = "{$item['qty']} {$item['unit']} {$item['obrava_sku']} {$item['name']}";
        }

        $bravoDraft = trim((string) $request->session()->pull("bravo_quote_text_{$company->id}", ''));
        $prefillText = trim(implode("\n", array_filter([
            $bravoDraft,
            implode("\n", $prefillLines),
        ], fn (string $value): bool => trim($value) !== '')));

        return view('portal.cotizador.cotizador', [
            'company' => $company,
            'membership' => $membership,
            'departments' => $company->departments()->where('is_active', true)->get(),
            'prefillText' => $prefillText,
            'bravoDraftApplied' => $bravoDraft !== '',
            'settings' => app(SiteSettings::class),
            'commercial' => app(CommercialParameters::class)->policy(),
            'shippingZones' => ShippingZone::query()->active()->orderBy('sort_order')->get(),
        ]);
    }

    public function downloadTemplate(): Response
    {
        $csv = "SKU;Descripcion;Cantidad;Unidad;Marca;Modelo;Medida o Norma\n"
            ."EPP-001;Casco de seguridad dielectrico;10;unidad;Serie Tecnica Demo;EPP-001;NCh 461\n"
            ."EPP-002;Guante anticorte nivel 5;20;par;Serie Tecnica Demo;EPP-002;EN 388\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plantilla_requerimiento_obrava.csv"',
        ]);
    }

    public function storeRfq(Request $request, RfqIntakeService $intake): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canCreateRfq(), 403, 'Tu rol no permite ingresar requerimientos.');

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:200'],
            'department_id' => ['nullable', 'integer'],
            'delivery_region' => ['required', 'string', 'max:40'],
            'delivery_commune' => ['nullable', 'string', 'max:120'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'required_date' => ['nullable', 'date'],
            'raw_text' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);

        if (trim((string) ($validated['raw_text'] ?? '')) === '' && ! $request->hasFile('attachment')) {
            return back()->withInput()->withErrors([
                'raw_text' => 'Escribe al menos un requerimiento o adjunta un archivo XLSX, CSV o PDF.',
            ]);
        }

        if (! empty($validated['department_id'])) {
            $deptExists = $company->departments()->whereKey($validated['department_id'])->exists();
            abort_unless($deptExists, 404);
        }

        try {
            $rfq = $intake->submit(
                payload: $validated,
                company: $company,
                actor: $request->user(),
                attachment: $request->file('attachment'),
            );
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['attachment' => $e->getMessage()]);
        }

        $request->session()->forget("b2b_basket_{$company->id}");

        return redirect()->route('portal.rfq.show', $rfq)
            ->with('status', "Requerimiento {$rfq->folio} registrado correctamente.");
    }

    public function showRfq(Request $request, Rfq $rfq): View
    {
        [$company, $membership] = $this->context($request);
        // Anti-IDOR: never reveal another company's RFQ (AC01).
        abort_unless($rfq->company_id === $company->id, 404);

        return view('portal.cotizador.detalle', [
            'company' => $company,
            'membership' => $membership,
            'canViewPrices' => $request->user()->canViewPrivatePrices(),
            'rfq' => $rfq->load(['lines.matchedProduct', 'attachments', 'quotes']),
        ]);
    }

    public function cotizaciones(Request $request): View
    {
        [$company, $membership] = $this->context($request);

        $quotes = Quote::where('company_id', $company->id)
            ->with('rfq')
            ->orderByDesc('created_at')
            ->paginate(15);

        $rfqs = Rfq::where('company_id', $company->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('portal.cotizaciones.cotizaciones', [
            'company' => $company,
            'membership' => $membership,
            'canViewPrices' => $request->user()->canViewPrivatePrices(),
            'quotes' => $quotes,
            'rfqs' => $rfqs,
        ]);
    }

    public function showQuote(Request $request, Quote $quote): View
    {
        [$company, $membership] = $this->context($request);
        abort_unless($quote->company_id === $company->id, 404);

        return view('portal.cotizaciones.detalle', [
            'company' => $company,
            'membership' => $membership,
            'canViewPrices' => $request->user()->canViewPrivatePrices(),
            'quote' => $quote->load(['items', 'approvals.user']),
        ]);
    }

    public function downloadQuotePdf(Request $request, Quote $quote, QuoteService $quotes, AuditLogger $audit): Response
    {
        [$company] = $this->context($request);
        abort_unless($quote->company_id === $company->id, 404);
        abort_unless($request->user()->canViewPrivatePrices(), 403);

        $audit->log('quote.pdf_downloaded', $quote, companyId: $company->id, actorId: $request->user()->id);

        return $quotes->downloadPdf($quote);
    }

    public function approveQuote(Request $request, Quote $quote, QuoteWorkflowService $workflow): RedirectResponse
    {
        [$company] = $this->context($request);
        abort_unless($quote->company_id === $company->id, 404);

        $validated = $request->validate([
            'client_po_number' => ['nullable', 'string', 'max:80'],
        ]);

        $result = $workflow->approveAndCreateOrder(
            quote: $quote,
            actor: $request->user(),
            clientPoNumber: $validated['client_po_number'] ?? null,
        );

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return redirect()->route('portal.ordenes')
            ->with('status', $result['message']);
    }

    public function ordenes(Request $request, BankTransferService $transfers): View
    {
        [$company, $membership] = $this->context($request);

        $orders = Order::where('company_id', $company->id)
            ->with(['quote', 'department', 'payments'])
            ->latest()
            ->paginate(15);

        return view('portal.ordenes.ordenes', [
            'company' => $company,
            'membership' => $membership,
            'canViewPrices' => $request->user()->canViewPrivatePrices(),
            'canViewInvoices' => $request->user()->canViewInvoices(),
            'bankTransferAvailable' => $transfers->isAvailable(),
            'webpayEnabled' => (bool) config('transbank.enabled', false),
            'orders' => $orders,
        ]);
    }

    public function payOrderWithWebpay(Request $request, Order $order, PaymentGateway $gateway): View|RedirectResponse
    {
        abort_unless(config('transbank.enabled', false), 404);
        [$company] = $this->context($request);
        abort_unless($order->company_id === $company->id, 404);
        abort_unless($request->user()->canViewPrivatePrices(), 403);

        if ($order->payment_status === 'pagado' || $order->status === OrderStatus::Pagado) {
            return redirect()->route('portal.ordenes')
                ->with('status', "La orden {$order->number} ya se encuentra pagada.");
        }

        try {
            $request->session()->put('webpay_origin_portal', true);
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
            return redirect()->route('portal.ordenes')
                ->with('error', 'No se pudo iniciar la transacción con Webpay Plus: '.$e->getMessage());
        }
    }

    public function despachos(Request $request): View
    {
        [$company, $membership] = $this->context($request);

        $shipments = Shipment::where('company_id', $company->id)
            ->with('order')
            ->latest()
            ->get();

        return view('portal.despachos.despachos', [
            'company' => $company,
            'membership' => $membership,
            'shipments' => $shipments,
        ]);
    }

    public function facturas(Request $request): View
    {
        [$company, $membership] = $this->context($request);

        $invoices = InvoiceRef::where('company_id', $company->id)
            ->with('order')
            ->latest()
            ->get();

        return view('portal.facturas.facturas', [
            'company' => $company,
            'membership' => $membership,
            'canViewPrices' => $request->user()->canViewPrivatePrices(),
            'canViewInvoices' => $request->user()->canViewInvoices(),
            'invoices' => $invoices,
        ]);
    }

    public function downloadInvoicePdf(Request $request, InvoiceRef $invoice, AuditLogger $audit): Response
    {
        abort_unless(config('sii.enabled', false), 404);
        [$company] = $this->context($request);
        abort_unless($invoice->company_id === $company->id, 404);
        abort_unless($request->user()->canViewInvoices(), 403);
        abort_unless($invoice->private_pdf_path && Storage::disk('local')->exists($invoice->private_pdf_path), 404);

        $audit->log('sii.dte_pdf_downloaded', $invoice, companyId: $company->id, actorId: $request->user()->id);

        $content = (string) Storage::disk('local')->get($invoice->private_pdf_path);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"DTE_{$invoice->dte_type}_Folio_{$invoice->folio}.pdf\"",
        ]);
    }

    public function downloadInvoiceXml(Request $request, InvoiceRef $invoice, AuditLogger $audit): Response
    {
        abort_unless(config('sii.enabled', false), 404);
        [$company] = $this->context($request);
        abort_unless($invoice->company_id === $company->id, 404);
        abort_unless($request->user()->canViewInvoices(), 403);
        abort_unless($invoice->private_xml_path && Storage::disk('local')->exists($invoice->private_xml_path), 404);

        $audit->log('sii.dte_xml_downloaded', $invoice, companyId: $company->id, actorId: $request->user()->id);

        $content = (string) Storage::disk('local')->get($invoice->private_xml_path);

        return response($content, 200, [
            'Content-Type' => 'application/xml; charset=ISO-8859-1',
            'Content-Disposition' => "attachment; filename=\"DTE_{$invoice->dte_type}_Folio_{$invoice->folio}.xml\"",
        ]);
    }

    public function presupuestos(Request $request): View
    {
        [$company, $membership] = $this->context($request);

        return view('portal.presupuestos.presupuestos', [
            'company' => $company,
            'membership' => $membership,
        ]);
    }

    public function reportes(Request $request): View
    {
        [$company, $membership] = $this->context($request);

        return view('portal.reportes.reportes', [
            'company' => $company,
            'membership' => $membership,
        ]);
    }

    public function ejecutivo(Request $request): View
    {
        [$company, $membership] = $this->context($request);

        return view('portal.ejecutivo.ejecutivo', [
            'company' => $company->load('assignedExecutive'),
            'membership' => $membership,
        ]);
    }

    public function configuracion(Request $request): View
    {
        [$company, $membership] = $this->context($request);

        return view('portal.configuracion.configuracion', [
            'company' => $company,
            'membership' => $membership,
            'departments' => $company->departments()->orderBy('name')->get(),
            'members' => $company->memberships()->with(['user', 'department'])->orderBy('created_at')->get(),
        ]);
    }

    public function updateCompany(Request $request, AuditLogger $audit): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCompany(), 403);

        $validated = $request->validate([
            'business_activity' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'billing_address' => ['required', 'string', 'max:500'],
            'dispatch_address' => ['required', 'string', 'max:500'],
            'region' => ['required', 'string', 'max:60'],
            'commune' => ['required', 'string', 'max:120'],
        ]);

        $before = $company->only(array_keys($validated));
        $company->update($validated);

        $audit->log('company.updated', $company, $before, $validated, companyId: $company->id, actorId: $request->user()->id);

        return back()->with('status', 'Datos empresariales actualizados.');
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCompany(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:40'],
        ]);

        Department::firstOrCreate(
            ['company_id' => $company->id, 'name' => trim($validated['name'])],
            ['code' => $validated['code'] ?? null, 'is_active' => true]
        );

        return back()->with('status', 'Departamento registrado.');
    }

    public function inviteMember(Request $request, AuditLogger $audit): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCompany(), 403);

        $validated = $request->validate([
            'invited_email' => ['required', 'email', 'max:255'],
            'department_id' => ['nullable', 'integer'],
            'role' => ['required', Rule::enum(CompanyMemberRole::class)],
            'can_view_prices' => ['nullable', 'boolean'],
            'can_view_invoices' => ['nullable', 'boolean'],
            'approval_limit' => ['nullable', 'integer', 'min:0'],
        ]);

        if (! empty($validated['department_id'])) {
            abort_unless($company->departments()->whereKey($validated['department_id'])->exists(), 404);
        }

        $token = Str::random(48);

        $invited = Membership::create([
            'company_id' => $company->id,
            'department_id' => $validated['department_id'] ?? null,
            'invited_email' => strtolower($validated['invited_email']),
            'role' => $validated['role'],
            'can_view_prices' => $request->boolean('can_view_prices'),
            'can_view_invoices' => $request->boolean('can_view_invoices'),
            'approval_limit' => $validated['approval_limit'] ?? null,
            'status' => 'pendiente',
            'invitation_token' => $token,
            'invitation_expires_at' => now()->addDays(7),
            'invited_by' => $request->user()->id,
        ]);

        $acceptUrl = route('empresa.invitacion.show', $token);

        Mail::to($invited->invited_email)->send(new CompanyInvitationMail(
            membership: $invited,
            company: $company,
            acceptUrl: $acceptUrl,
        ));

        $audit->log(
            eventType: 'membership.invited',
            auditable: $invited,
            after: ['email' => $invited->invited_email, 'role' => $invited->role->value],
            companyId: $company->id,
            actorId: $request->user()->id,
        );

        return back()->with(
            'status',
            "Invitación enviada por correo a {$invited->invited_email} (vigencia 7 días). Enlace directo: {$acceptUrl}"
        );
    }

    public function revokeMember(Request $request, Membership $member, AuditLogger $audit): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCompany(), 403);
        abort_unless($member->company_id === $company->id, 404);

        if ($member->id === $membership->id) {
            return back()->with('error', 'No puedes revocar tu propia membresía administrativa.');
        }

        $member->update([
            'status' => 'revocada',
            'invitation_token' => null,
            'revoked_at' => now(),
        ]);

        $audit->log('membership.revoked', $member, companyId: $company->id, actorId: $request->user()->id);

        return back()->with('status', 'Acceso revocado inmediatamente.');
    }

    /**
     * @return array{0: Company, 1: Membership}
     */
    private function context(Request $request): array
    {
        /** @var Company $company */
        $company = $request->attributes->get('activeCompany') ?? $request->user()->activeCompany();
        /** @var Membership $membership */
        $membership = $request->attributes->get('activeMembership') ?? $request->user()->activeMembership();

        abort_unless($company && $membership, 403);

        return [$company, $membership];
    }
}
