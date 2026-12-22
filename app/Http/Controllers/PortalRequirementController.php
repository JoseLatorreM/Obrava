<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortalContext;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\ShippingZone;
use App\Services\Commercial\CommercialParameters;
use App\Services\Export\SimpleXlsxWriter;
use App\Services\Rfq\RequirementBasket;
use App\Services\Rfq\RfqIntakeService;
use App\Settings\SiteSettings;
use App\Support\Units;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Cotizador multi-línea del portal: borrador editable, plantilla Excel,
 * copia de pedidos anteriores y envío del requerimiento.
 */
class PortalRequirementController extends Controller
{
    use ResolvesPortalContext;

    private const TEMPLATE_HEADERS = ['SKU', 'Descripcion', 'Cantidad', 'Unidad', 'Marca', 'Modelo', 'Medida o Norma'];

    public function index(Request $request, RequirementBasket $basket): View
    {
        [$company, $membership] = $this->context($request);

        $bravoDraft = trim((string) $request->session()->pull("bravo_quote_text_{$company->id}", ''));

        return view('portal.cotizador.cotizador', [
            'company' => $company,
            'membership' => $membership,
            'departments' => $company->departments()->where('is_active', true)->get(),
            'lines' => $basket->items($company),
            'lineSubtotalNet' => $basket->subtotalNet($company),
            'canViewPrices' => $request->user()->canViewPrivatePrices(),
            'bravoDraft' => $bravoDraft,
            'units' => Units::ALLOWED,
            'settings' => app(SiteSettings::class),
            'commercial' => app(CommercialParameters::class)->policy(),
            'shippingZones' => ShippingZone::query()->active()->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request, RfqIntakeService $intake, RequirementBasket $basket): RedirectResponse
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

        $basketText = $basket->rawText($company);
        $extraText = trim((string) ($validated['raw_text'] ?? ''));
        $rawText = trim(implode("\n", array_filter([$basketText, $extraText], fn (string $value): bool => $value !== '')));

        if ($rawText === '' && ! $request->hasFile('attachment')) {
            return back()->withInput()->withErrors([
                'raw_text' => 'Agrega al menos una línea al borrador, escribe un requerimiento o adjunta un archivo XLSX, CSV o PDF.',
            ]);
        }

        if (! empty($validated['department_id'])) {
            $deptExists = $company->departments()->whereKey($validated['department_id'])->exists();
            abort_unless($deptExists, 404);
        }

        $validated['raw_text'] = $rawText !== '' ? $rawText : null;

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

        $basket->clear($company);

        return redirect()->route('portal.rfq.show', $rfq)
            ->with('status', "Requerimiento {$rfq->folio} registrado correctamente.");
    }

    public function show(Request $request, Rfq $rfq): View
    {
        [$company, $membership] = $this->context($request);
        // Anti-IDOR: nunca revelar un requerimiento de otra empresa.
        abort_unless($rfq->company_id === $company->id, 404);

        return view('portal.cotizador.detalle', [
            'company' => $company,
            'membership' => $membership,
            'canViewPrices' => $request->user()->canViewPrivatePrices(),
            'rfq' => $rfq->load(['lines.matchedProduct', 'attachments', 'quotes']),
        ]);
    }

    public function addFromCatalog(Request $request, RequirementBasket $basket): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canCreateRfq(), 403);

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $product = Product::where('is_active', true)->findOrFail($validated['product_id']);
        $basket->addProduct($company, $product, (int) $validated['quantity'], $request->user()->canViewPrivatePrices());

        return back()->with('status', "{$product->name} agregado a tu solicitud actual.");
    }

    public function addLine(Request $request, RequirementBasket $basket): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canCreateRfq(), 403);

        $validated = $request->validate([
            'sku' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:500'],
            'unit' => ['nullable', Rule::in(Units::ALLOWED)],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $basket->addLine(
            $company,
            $validated['sku'] ?? null,
            $validated['name'],
            (string) ($validated['unit'] ?? 'unidad'),
            (int) $validated['quantity'],
        );

        return redirect()->route('portal.cotizador')
            ->with('status', 'Línea agregada al borrador.');
    }

    public function updateQuantity(Request $request, string $key, RequirementBasket $basket): RedirectResponse
    {
        [$company] = $this->context($request);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        $basket->updateQuantity($company, $key, (int) $validated['quantity']);

        return redirect()->route('portal.cotizador')
            ->with('status', 'Cantidad actualizada.');
    }

    public function removeLine(Request $request, string $key, RequirementBasket $basket): RedirectResponse
    {
        [$company] = $this->context($request);
        $basket->remove($company, $key);

        return redirect()->route('portal.cotizador')
            ->with('status', 'Línea eliminada del borrador.');
    }

    public function clear(Request $request, RequirementBasket $basket): RedirectResponse
    {
        [$company] = $this->context($request);
        $basket->clear($company);

        return back()->with('status', 'Solicitud en borrador vaciada.');
    }

    public function repeatOrder(Request $request, Order $order, RequirementBasket $basket): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($order->company_id === $company->id, 404);
        abort_unless($membership->role->canCreateRfq(), 403, 'Tu rol no permite ingresar requerimientos.');

        $order->loadMissing('items.product');

        $lines = $order->items->map(fn ($item): array => [
            'product_id' => $item->product_id,
            'sku' => $item->displaySku(),
            'name' => $item->name,
            'unit' => 'unidad',
            'quantity' => (int) $item->quantity,
        ]);

        $copied = $basket->seed($company, $lines, $request->user()->canViewPrivatePrices());

        return $copied > 0
            ? redirect()->route('portal.cotizador')->with('status', "Copiamos {$copied} líneas de la orden {$order->number} al borrador. Revisa cantidades antes de enviar.")
            : redirect()->route('portal.ordenes')->with('error', 'La orden no tiene ítems que se puedan repetir.');
    }

    public function repeatQuote(Request $request, Quote $quote, RequirementBasket $basket): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($quote->company_id === $company->id, 404);
        abort_unless($membership->role->canCreateRfq(), 403, 'Tu rol no permite ingresar requerimientos.');

        $quote->loadMissing('items.product');

        $lines = $quote->items->map(fn ($item): array => [
            'product_id' => $item->product_id,
            'sku' => $item->displaySku(),
            'name' => $item->name,
            'unit' => $item->unit ?: 'unidad',
            'quantity' => (int) $item->quantity,
        ]);

        $copied = $basket->seed($company, $lines, $request->user()->canViewPrivatePrices());

        return $copied > 0
            ? redirect()->route('portal.cotizador')->with('status', "Copiamos {$copied} líneas de la cotización {$quote->number} al borrador. Revisa precios y cantidades vigentes.")
            : redirect()->route('portal.cotizaciones')->with('error', 'La cotización no tiene ítems que se puedan repetir.');
    }

    public function downloadTemplate(): Response
    {
        $rows = array_map(fn (array $row): string => implode(';', $row), $this->templateRows());
        $csv = implode("\n", $rows)."\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plantilla_requerimiento_obrava.csv"',
        ]);
    }

    public function downloadTemplateXlsx(SimpleXlsxWriter $writer): BinaryFileResponse
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'obrava_plantilla_requerimiento_');

        $writer->write($path, [
            'Requerimiento' => [
                'headers' => self::TEMPLATE_HEADERS,
                'rows' => array_slice($this->templateRows(), 1),
                'widths' => [18, 52, 10, 12, 22, 18, 26],
            ],
            'Instrucciones' => [
                'headers' => ['Cómo usar esta plantilla'],
                'rows' => [
                    ['Escribe una línea por producto. No borres la fila de encabezados.'],
                    ['SKU: código OBRAVA o código de fabricante si lo conoces.'],
                    ['Descripción: nombre técnico del producto (qué es y para qué).'],
                    ['Cantidad: número entero mayor a cero.'],
                    ['Unidad: unidad, par, caja, pack, saco, rollo, metro, litro, kg, balde o juego.'],
                    ['Marca y Modelo: opcionales, ayudan a homologar sin sustituir.'],
                    ['Medida o Norma: milímetros, pulgadas, NCh, EN, ANSI u otra referencia técnica.'],
                    ['Máximo 200 filas por solicitud y 5 MB por archivo.'],
                    ['Si un ítem no está en catálogo, abastecimiento lo cotiza con proveedores homologados.'],
                ],
                'widths' => [110],
            ],
        ], 'OBRAVA.CL · Plantilla de requerimiento');

        return response()->download($path, 'plantilla_requerimiento_obrava.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return list<list<string>>
     */
    private function templateRows(): array
    {
        return [
            self::TEMPLATE_HEADERS,
            ['SKU-EJEMPLO-1', 'Casco de seguridad dieléctrico', '10', 'unidad', 'Marca de ejemplo', 'MOD-001', 'NCh 461'],
            ['SKU-EJEMPLO-2', 'Guante anticorte nivel 5', '20', 'par', 'Marca de ejemplo', 'MOD-002', 'EN 388'],
        ];
    }
}
