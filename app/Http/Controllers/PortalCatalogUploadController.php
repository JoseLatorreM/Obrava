<?php

namespace App\Http\Controllers;

use App\Models\CatalogImport;
use App\Models\Category;
use App\Models\Company;
use App\Models\Membership;
use App\Models\ProductImage;
use App\Models\SupplierOffer;
use App\Services\Catalog\CompanyCatalogImportService;
use App\Services\Media\CloudinaryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortalCatalogUploadController extends Controller
{
    public function index(Request $request): View
    {
        [$company, $membership] = $this->context($request);
        $supplier = $company->ensureSupplierProfile();
        $search = trim((string) $request->query('q', ''));

        $offers = SupplierOffer::query()
            ->where('supplier_id', $supplier->id)
            ->with('product')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('external_sku', 'like', "%{$search}%")
                        ->orWhere('external_name', 'like', "%{$search}%")
                        ->orWhere('mpn', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        $recentImports = CatalogImport::where('company_id', $company->id)
            ->latest()
            ->limit(6)
            ->get();

        $totalOffers = SupplierOffer::where('supplier_id', $supplier->id)->count();
        $publishedOffers = SupplierOffer::where('supplier_id', $supplier->id)
            ->where('is_active', true)
            ->where('needs_review', false)
            ->whereNotNull('product_id')
            ->count();
        $reviewOffers = SupplierOffer::where('supplier_id', $supplier->id)
            ->where('needs_review', true)
            ->count();

        return view('portal.mis_productos.mis_productos', [
            'company' => $company,
            'membership' => $membership,
            'supplier' => $supplier,
            'offers' => $offers,
            'recentImports' => $recentImports,
            'stats' => [
                'total' => $totalOffers,
                'published' => $publishedOffers,
                'review' => $reviewOffers,
            ],
        ]);
    }

    public function downloadTemplateCsv(Request $request, CompanyCatalogImportService $importer): Response
    {
        [$company] = $this->context($request);
        $csv = $importer->generateCsvTemplate($company);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plantilla_oficial_productos_obrava.csv"',
        ]);
    }

    public function downloadTemplateXlsx(Request $request, CompanyCatalogImportService $importer): BinaryFileResponse
    {
        [$company] = $this->context($request);
        $path = $importer->generateXlsxTemplate($company);

        return response()->download(
            $path,
            'plantilla_oficial_productos_obrava.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    public function uploadPreview(Request $request, CompanyCatalogImportService $importer): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCatalog(), 403, 'Tu rol no tiene permisos para cargar catálogo.');

        $request->validate([
            'catalog_file' => ['required', 'file', 'max:8192'],
        ]);

        try {
            $import = $importer->createPreviewFromUpload(
                file: $request->file('catalog_file'),
                company: $company,
                actor: $request->user(),
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['catalog_file' => $e->getMessage()]);
        }

        return redirect()->route('portal.mis-productos.preview', $import)
            ->with('status', "Archivo analizado: {$import->valid_rows} filas válidas y {$import->invalid_rows} con observaciones.");
    }

    public function showPreview(Request $request, CatalogImport $import): View
    {
        [$company, $membership] = $this->context($request);
        abort_unless($import->company_id === $company->id, 404);

        return view('portal.mis_productos.previsualizar', [
            'company' => $company,
            'membership' => $membership,
            'import' => $import,
        ]);
    }

    public function commitImport(Request $request, CatalogImport $import, CompanyCatalogImportService $importer): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCatalog(), 403);
        abort_unless($import->company_id === $company->id, 404);

        try {
            $result = $importer->commitImport($import, $company, $request->user());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $msg = $company->isVerifiedActive()
            ? "Carga completada: {$result->published_count} productos publicados/actualizados y {$result->review_count} en revisión técnica."
            : "Carga guardada ({$result->valid_rows} productos): quedarán publicados en cuanto OBRAVA verifique el RUT de tu empresa.";

        return redirect()->route('portal.mis-productos.index')
            ->with('status', $msg);
    }

    public function create(Request $request): View
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCatalog(), 403);

        return view('portal.mis_productos.formulario', [
            'company' => $company,
            'membership' => $membership,
            'offer' => null,
            'categories' => Category::whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->get(),
            'units' => CompanyCatalogImportService::ALLOWED_UNITS,
        ]);
    }

    public function store(Request $request, CompanyCatalogImportService $importer, CloudinaryService $cloudinary): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCatalog(), 403);

        $validated = $this->validateProductPayload($request, isEdit: false);
        $offer = $importer->saveSingleProduct($company, $request->user(), $validated);
        $this->attachUploadedImage($request, $offer, $cloudinary);

        $statusMsg = $offer->needs_review
            ? "Producto {$offer->external_sku} guardado en revisión."
            : "Producto {$offer->external_sku} publicado y actualizado en el catálogo.";

        return redirect()->route('portal.mis-productos.index')->with('status', $statusMsg);
    }

    public function edit(Request $request, SupplierOffer $offer): View
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCatalog(), 403);

        $supplier = $company->ensureSupplierProfile();
        // Anti-IDOR: company can only edit its own SupplierOffers
        abort_unless($offer->supplier_id === $supplier->id, 404);

        return view('portal.mis_productos.formulario', [
            'company' => $company,
            'membership' => $membership,
            'offer' => $offer->load('product'),
            'categories' => Category::whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->get(),
            'units' => CompanyCatalogImportService::ALLOWED_UNITS,
        ]);
    }

    public function update(Request $request, SupplierOffer $offer, CompanyCatalogImportService $importer, CloudinaryService $cloudinary): RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        abort_unless($membership->role->canManageCatalog(), 403);

        $supplier = $company->ensureSupplierProfile();
        abort_unless($offer->supplier_id === $supplier->id, 404);

        $validated = $this->validateProductPayload($request, isEdit: true);
        $updated = $importer->saveSingleProduct($company, $request->user(), $validated, $offer);
        $this->attachUploadedImage($request, $updated, $cloudinary);

        return redirect()->route('portal.mis-productos.index')
            ->with('status', "Producto {$updated->external_sku} actualizado correctamente.");
    }

    private function attachUploadedImage(Request $request, SupplierOffer $offer, CloudinaryService $cloudinary): void
    {
        if (! $request->hasFile('image') || ! $offer->product_id || ! $cloudinary->isConfigured()) {
            return;
        }

        $uploaded = $cloudinary->upload($request->file('image'));

        ProductImage::updateOrCreate(
            ['product_id' => $offer->product_id, 'sort_order' => 0],
            ['source_url' => $uploaded['secure_url'], 'path' => null]
        );

        $offer->product()->update(['has_authorized_image' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProductPayload(Request $request, bool $isEdit): array
    {
        $rules = [
            'external_sku' => [$isEdit ? 'nullable' : 'required', 'string', 'max:120'],
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'category' => ['required', 'string', 'max:120'],
            'brand' => ['required', 'string', 'max:120'],
            'mpn' => ['nullable', 'string', 'max:100'],
            'gtin' => ['nullable', 'string', 'max:50'],
            'unit' => ['required', Rule::in(CompanyCatalogImportService::ALLOWED_UNITS)],
            'pack_factor' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'net_cost' => ['required', 'integer', 'min:1', 'max:100000000'],
            'stock_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'moq' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'lead_time_days' => ['required', 'integer', 'min:0', 'max:120'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:25000'],
            'length_cm' => ['required', 'numeric', 'gt:0', 'max:2000'],
            'width_cm' => ['required', 'numeric', 'gt:0', 'max:2000'],
            'height_cm' => ['required', 'numeric', 'gt:0', 'max:2000'],
            'is_fragile' => ['nullable', 'boolean'],
            'is_hazardous' => ['nullable', 'boolean'],
            'is_stackable' => ['nullable', 'boolean'],
            'requires_pallet_or_crane' => ['nullable', 'boolean'],
            'origin_region' => ['required', 'string', 'max:60'],
            'origin_commune' => ['required', 'string', 'max:120'],
            'origin_address' => ['nullable', 'string', 'max:500'],
            'norm_standard' => ['nullable', 'string', 'max:120'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];

        $validated = $request->validate($rules);
        $validated['is_fragile'] = $request->boolean('is_fragile');
        $validated['is_hazardous'] = $request->boolean('is_hazardous');
        $validated['is_stackable'] = $request->boolean('is_stackable');
        $validated['requires_pallet_or_crane'] = $request->boolean('requires_pallet_or_crane');
        $validated['is_active'] = $isEdit ? $request->boolean('is_active') : true;

        return $validated;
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
