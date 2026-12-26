<?php

namespace App\Services\Catalog;

use App\Models\CatalogImport;
use App\Models\Company;
use App\Models\SupplierOffer;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PricingEngine;
use App\Services\SupplierImportPipeline;
use App\Support\CatalogTextSanitizer;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

class CompanyCatalogImportService
{
    /**
     * Official column order of the OBRAVA.CL Bulk Product Upload Template.
     *
     * @var list<string>
     */
    public const TEMPLATE_HEADERS = [
        'sku_empresa',
        'nombre_producto',
        'categoria',
        'marca',
        'modelo_mpn',
        'gtin_ean',
        'unidad_venta',
        'factor_empaque',
        'costo_neto_clp',
        'stock_disponible',
        'pedido_minimo_moq',
        'dias_preparacion',
        'peso_kg',
        'largo_cm',
        'ancho_cm',
        'alto_cm',
        'es_fragil',
        'carga_peligrosa',
        'apilable',
        'requiere_pallet_grua',
        'comuna_retiro',
        'direccion_retiro',
        'norma_tecnica',
        'descripcion_corta',
    ];

    public const ALLOWED_UNITS = [
        'unidad',
        'par',
        'caja',
        'pack',
        'saco',
        'rollo',
        'metro',
        'litro',
        'kg',
        'balde',
        'juego',
    ];

    public function __construct(
        private readonly SupplierImportPipeline $pipeline,
        private readonly PricingEngine $pricing,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Generates a UTF-8 with BOM CSV template (semicolon-separated for Excel Chile).
     */
    public function generateCsvTemplate(?Company $company = null): string
    {
        $commune = $company?->commune ?: 'Quilicura';
        $rows = $this->sampleTemplateRows($commune);

        $lines = [implode(';', self::TEMPLATE_HEADERS)];
        foreach ($rows as $row) {
            $escaped = array_map(function (string $val): string {
                if (str_contains($val, ';') || str_contains($val, '"') || str_contains($val, "\n")) {
                    return '"'.str_replace('"', '""', $val).'"';
                }

                return $val;
            }, $row);
            $lines[] = implode(';', $escaped);
        }

        return "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n";
    }

    /**
     * Generates a native OOXML .xlsx template with 2 sheets:
     * 1. "Productos" (ready to fill with 2 realistic industrial examples)
     * 2. "Instrucciones" (field dictionary, units, categories, and dispatch rules)
     */
    public function generateXlsxTemplate(?Company $company = null): string
    {
        $commune = $company?->commune ?: 'Quilicura';
        $sheet1Rows = array_merge([self::TEMPLATE_HEADERS], $this->sampleTemplateRows($commune));

        $sheet2Rows = [
            ['CAMPO', 'OBLIGATORIO', 'FORMATO / VALORES PERMITIDOS', 'DESCRIPCIÓN OPERATIVA Y LOGÍSTICA'],
            ['sku_empresa', 'SÍ', 'Texto único (ej. FER-001)', 'Código interno único del producto en tu empresa. Si ya existe, actualiza stock/costo/dimensiones.'],
            ['nombre_producto', 'SÍ', 'Texto técnico claro', 'Nombre comercial y medida principal del producto.'],
            ['categoria', 'SÍ', 'Herramientas | Seguridad y EPP | Pernos y fijaciones | Consumibles | Materiales | Maquinaria', 'Familia industrial oficial OBRAVA.CL.'],
            ['marca', 'SÍ', 'Texto (ej. Bosch, 3M, Genérico)', 'Marca del fabricante.'],
            ['modelo_mpn', 'Opcional', 'Código fabricante', 'Permite homologar ofertas equivalentes sin duplicar fichas.'],
            ['gtin_ean', 'Opcional', '8 a 14 dígitos', 'Código de barras EAN / GTIN si aplica.'],
            ['unidad_venta', 'SÍ', implode(' | ', self::ALLOWED_UNITS), 'Unidad exacta en la que vendes y despachas el bulto.'],
            ['factor_empaque', 'Opcional', 'Entero >= 1 (por defecto 1)', 'Cantidad de unidades contenidas dentro de la unidad de venta (ej. caja de 50).'],
            ['costo_neto_clp', 'SÍ', 'Entero > 0 sin IVA (ej. 14500)', 'Tu precio neto de venta a OBRAVA en CLP sin IVA (privado en servidor; OBRAVA calcula el precio de venta según margen).'],
            ['stock_disponible', 'SÍ', 'Entero >= 0', 'Unidades reales disponibles para despacho o retiro.'],
            ['pedido_minimo_moq', 'Opcional', 'Entero >= 1 (por defecto 1)', 'Cantidad mínima por pedido.'],
            ['dias_preparacion', 'SÍ', 'Entero >= 0 (días hábiles)', 'Tiempo de preparación en tu bodega antes del retiro o despacho.'],
            ['peso_kg', 'SÍ', 'Decimal > 0 (ej. 2.5)', 'Peso bruto real del paquete embalado en kilogramos.'],
            ['largo_cm', 'SÍ', 'Decimal > 0 (ej. 40)', 'Largo exterior del paquete embalado en centímetros.'],
            ['ancho_cm', 'SÍ', 'Decimal > 0 (ej. 30)', 'Ancho exterior del paquete embalado en centímetros.'],
            ['alto_cm', 'SÍ', 'Decimal > 0 (ej. 25)', 'Alto exterior del paquete embalado en centímetros.'],
            ['es_fragil', 'SÍ', 'SI o NO', 'Indica si requiere manipulación frágil en transporte.'],
            ['carga_peligrosa', 'SÍ', 'SI o NO', 'Indica si contiene químicos, inflamables, aerosoles, baterías litio o carga IMO.'],
            ['apilable', 'SÍ', 'SI o NO', 'Indica si el bulto soporta apilamiento estándar en consolidación.'],
            ['requiere_pallet_grua', 'SÍ', 'SI o NO', 'Indica si por peso/volumen requiere pallet, grúa horquilla o camión pluma.'],
            ['comuna_retiro', 'SÍ', 'Texto (ej. Quilicura, San Bernardo)', 'Comuna de la bodega desde donde se despacha o retira la mercadería.'],
            ['direccion_retiro', 'Opcional', 'Calle y número (privado)', 'Dirección interna de retiro para coordinación logística de OBRAVA (nunca visible al público).'],
            ['norma_tecnica', 'Opcional', 'Texto (ej. NCh 461, EN 388)', 'Certificación o norma técnica aplicable.'],
            ['descripcion_corta', 'Opcional', 'Texto hasta 500 caracteres', 'Resumen técnico para la ficha del producto.'],
        ];

        $path = tempnam(sys_get_temp_dir(), 'obr_cat_tpl_').'.xlsx';
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo generar el archivo XLSX temporal.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="Productos" sheetId="1" r:id="rId1"/>'
            .'<sheet name="Instrucciones" sheetId="2" r:id="rId2"/>'
            .'</sheets>'
            .'</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($sheet1Rows));
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->buildWorksheetXml($sheet2Rows));
        $zip->close();

        return $path;
    }

    /**
     * Parses an uploaded .xlsx or .csv file and saves a row-by-row CatalogImport preview
     * so the company can inspect valid/invalid rows, volumetric weights, and publication mode before committing.
     */
    public function createPreviewFromUpload(UploadedFile $file, Company $company, User $actor): CatalogImport
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (in_array($ext, ['xlsm', 'xlsb', 'xltm', 'exe', 'bat', 'js'], true)) {
            throw new RuntimeException('Archivo rechazado por seguridad: no se permiten archivos con macros (.xlsm) ni ejecutables.');
        }

        if (! in_array($ext, ['xlsx', 'csv'], true)) {
            throw new RuntimeException('Formato no admitido. Sube la plantilla en formato Excel (.xlsx) o CSV (.csv).');
        }

        $maxKb = 8192;
        if (($file->getSize() / 1024) > $maxKb) {
            throw new RuntimeException("El archivo supera el tamaño máximo permitido ({$maxKb} KB).");
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new RuntimeException('No se pudo leer el archivo subido.');
        }

        $maxRows = 1000;
        $matrix = $ext === 'xlsx'
            ? $this->readXlsxMatrix($realPath, $maxRows + 2)
            : $this->readCsvMatrix($realPath, $maxRows + 2);

        if (count($matrix) < 2) {
            throw new RuntimeException('La planilla no contiene filas de productos debajo del encabezado.');
        }

        if (count($matrix) - 1 > $maxRows) {
            throw new RuntimeException("La planilla supera el máximo de {$maxRows} productos por carga.");
        }

        $supplier = $company->ensureSupplierProfile();
        $header = array_map(fn (string $h): string => $this->normalizeHeaderKey($h), $matrix[0]);
        $colMap = $this->resolveColumnMap($header);

        if ($colMap['sku'] === null || $colMap['name'] === null || $colMap['net_cost'] === null) {
            throw new RuntimeException('El encabezado del archivo no coincide con el formato oficial OBRAVA (faltan columnas obligatorias como sku_empresa, nombre_producto o costo_neto_clp). Descarga la plantilla oficial e inténtalo nuevamente.');
        }

        $existingSkus = SupplierOffer::where('supplier_id', $supplier->id)
            ->pluck('id', 'external_sku')
            ->all();

        $seenSkusInFile = [];
        $previewRows = [];
        $validCount = 0;
        $invalidCount = 0;

        for ($i = 1; $i < count($matrix); $i++) {
            $rawRow = $matrix[$i];
            if (trim(implode('', $rawRow)) === '') {
                continue;
            }

            $rowNumber = $i + 1;
            $parsed = $this->validateAndNormalizeRow(
                rawRow: $rawRow,
                colMap: $colMap,
                rowNumber: $rowNumber,
                company: $company,
                existingSkus: $existingSkus,
                seenSkusInFile: $seenSkusInFile,
            );

            if ($parsed['valid']) {
                $validCount++;
            } else {
                $invalidCount++;
            }

            $previewRows[] = $parsed;
        }

        if ($previewRows === []) {
            throw new RuntimeException('El archivo no contiene filas con datos para procesar.');
        }

        $import = CatalogImport::create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'user_id' => $actor->id,
            'filename' => $file->getClientOriginalName(),
            'status' => 'preview',
            'total_rows' => count($previewRows),
            'valid_rows' => $validCount,
            'invalid_rows' => $invalidCount,
            'preview_rows' => $previewRows,
        ]);

        $this->audit->log(
            eventType: 'catalog_import.preview_created',
            auditable: $import,
            after: [
                'filename' => $import->filename,
                'total_rows' => $import->total_rows,
                'valid_rows' => $import->valid_rows,
                'invalid_rows' => $import->invalid_rows,
            ],
            companyId: $company->id,
            actorId: $actor->id,
        );

        return $import;
    }

    /**
     * Commits all valid rows from a previewed CatalogImport into SupplierOffers & Master Products.
     */
    public function commitImport(CatalogImport $import, Company $company, User $actor): CatalogImport
    {
        if ($import->company_id !== $company->id) {
            throw new RuntimeException('No autorizado para procesar esta importación.');
        }

        if ($import->status === 'imported') {
            return $import;
        }

        $supplier = $company->ensureSupplierProfile();
        $validPayloads = [];

        foreach ($import->preview_rows ?? [] as $row) {
            if (! empty($row['valid']) && isset($row['payload']) && is_array($row['payload'])) {
                $validPayloads[] = $row['payload'];
            }
        }

        if ($validPayloads === []) {
            throw new RuntimeException('No hay filas válidas para importar en esta planilla.');
        }

        $stats = $this->pipeline->importBatch($supplier, $validPayloads);

        $publishedCount = $stats['created_offers'] + $stats['updated_offers'] + $stats['unchanged'] - $stats['review_flagged'];

        $import->update([
            'status' => 'imported',
            'published_count' => max(0, $publishedCount),
            'updated_count' => $stats['updated_offers'],
            'review_count' => $stats['review_flagged'],
            'summary' => $stats,
            'imported_at' => now(),
        ]);

        $this->audit->log(
            eventType: 'catalog_import.committed',
            auditable: $import,
            after: $stats,
            companyId: $company->id,
            actorId: $actor->id,
        );

        return $import->fresh();
    }

    /**
     * Creates or updates a single product offer from the manual form in Portal Empresa.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSingleProduct(Company $company, User $actor, array $data, ?SupplierOffer $existing = null): SupplierOffer
    {
        $supplier = $company->ensureSupplierProfile();
        $sku = $existing ? $existing->external_sku : trim((string) $data['external_sku']);
        $originCommune = trim((string) $data['origin_commune']);

        $payload = [
            'external_sku' => $sku,
            'location' => $existing ? $existing->location : $originCommune,
            'name' => CatalogTextSanitizer::cleanName(trim((string) $data['name'])),
            'category' => CatalogTextSanitizer::cleanName(trim((string) $data['category'])),
            'brand' => CatalogTextSanitizer::cleanName(trim((string) $data['brand'])),
            'mpn' => ! empty($data['mpn']) ? trim((string) $data['mpn']) : null,
            'gtin' => ! empty($data['gtin']) ? trim((string) $data['gtin']) : null,
            'unit' => mb_strtolower(trim((string) $data['unit'])),
            'pack_factor' => max(1, (int) ($data['pack_factor'] ?? 1)),
            'net_cost' => (int) $data['net_cost'],
            'stock_qty' => max(0, (int) $data['stock_qty']),
            'moq' => max(1, (int) ($data['moq'] ?? 1)),
            'lead_time_days' => max(0, (int) $data['lead_time_days']),
            'weight_kg' => round((float) $data['weight_kg'], 3),
            'length_cm' => round((float) $data['length_cm'], 2),
            'width_cm' => round((float) $data['width_cm'], 2),
            'height_cm' => round((float) $data['height_cm'], 2),
            'is_fragile' => (bool) ($data['is_fragile'] ?? false),
            'is_hazardous' => (bool) ($data['is_hazardous'] ?? false),
            'is_stackable' => (bool) ($data['is_stackable'] ?? false),
            'requires_pallet_or_crane' => (bool) ($data['requires_pallet_or_crane'] ?? false),
            'origin_region' => trim((string) ($data['origin_region'] ?? $company->region ?: 'RM')),
            'origin_commune' => $originCommune,
            'origin_address' => ! empty($data['origin_address']) ? trim((string) $data['origin_address']) : $company->dispatch_address,
            'norm_standard' => ! empty($data['norm_standard']) ? CatalogTextSanitizer::cleanName((string) $data['norm_standard']) : null,
            'short_description' => ! empty($data['short_description']) ? CatalogTextSanitizer::short((string) $data['short_description'], 500) : null,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ];

        $this->pipeline->importBatch($supplier, [$payload]);

        $offer = SupplierOffer::query()
            ->where('supplier_id', $supplier->id)
            ->where('external_sku', $sku)
            ->latest('updated_at')
            ->firstOrFail();

        if ($offer->product && array_key_exists('is_active', $data) && ! $data['is_active']) {
            $this->pipeline->refreshMasterPublishedSnapshot($offer->product);
        }

        $this->audit->log(
            eventType: $existing ? 'company_product.updated' : 'company_product.created',
            auditable: $offer,
            after: [
                'external_sku' => $offer->external_sku,
                'stock_qty' => $offer->stock_qty,
                'weight_kg' => $offer->weight_kg,
                'volumetric_weight_kg' => $offer->volumetric_weight_kg,
            ],
            companyId: $company->id,
            actorId: $actor->id,
        );

        return $offer;
    }

    /**
     * When Admin verifies & activates a Company, authorizes its Supplier profile and promotes valid pending offers.
     */
    public function promotePendingOffersOnCompanyActivation(Company $company): int
    {
        $supplier = $company->ensureSupplierProfile();
        $pending = SupplierOffer::where('supplier_id', $supplier->id)
            ->where('needs_review', true)
            ->whereNull('product_id')
            ->get();

        if ($pending->isEmpty()) {
            return 0;
        }

        $rows = [];
        foreach ($pending as $offer) {
            $rows[] = [
                'external_sku' => $offer->external_sku,
                'location' => $offer->location,
                'name' => $offer->external_name,
                'category' => $offer->category_name ?: 'Materiales',
                'brand' => $offer->brand_name ?: $company->business_name,
                'mpn' => $offer->mpn,
                'gtin' => $offer->gtin,
                'unit' => $offer->unit,
                'pack_factor' => $offer->pack_factor,
                'net_cost' => $offer->net_cost,
                'stock_qty' => $offer->stock_qty,
                'moq' => $offer->moq,
                'lead_time_days' => $offer->lead_time_days,
                'weight_kg' => $offer->weight_kg,
                'length_cm' => $offer->length_cm,
                'width_cm' => $offer->width_cm,
                'height_cm' => $offer->height_cm,
                'is_fragile' => $offer->is_fragile,
                'is_hazardous' => $offer->is_hazardous,
                'is_stackable' => $offer->is_stackable,
                'requires_pallet_or_crane' => $offer->requires_pallet_or_crane,
                'origin_region' => $offer->origin_region,
                'origin_commune' => $offer->origin_commune,
                'origin_address' => $offer->origin_address,
                'norm_standard' => $offer->norm_standard,
                'short_description' => $offer->short_description,
                'is_active' => $offer->is_active,
            ];
            $offer->update(['import_hash' => null]);
        }

        $stats = $this->pipeline->importBatch($supplier, $rows);

        return $stats['created_masters'] + $stats['updated_offers'];
    }

    /**
     * @param  list<string>  $rawRow
     * @param  array<string, ?int>  $colMap
     * @param  array<string, int>  $existingSkus
     * @param  array<string, int>  $seenSkusInFile
     * @return array<string, mixed>
     */
    private function validateAndNormalizeRow(
        array $rawRow,
        array $colMap,
        int $rowNumber,
        Company $company,
        array $existingSkus,
        array &$seenSkusInFile,
    ): array {
        $errors = [];

        $joined = implode(' ', $rawRow);
        if ($this->containsFormulaOrPromptInjection($joined)) {
            $errors[] = 'Celda bloqueada por seguridad: contiene fórmulas activas o instrucciones no permitidas.';
        }

        $sku = $this->cell($rawRow, $colMap['sku']);
        $name = $this->cell($rawRow, $colMap['name']);
        $category = $this->cell($rawRow, $colMap['category']);
        $brand = $this->cell($rawRow, $colMap['brand']);
        $mpn = $this->cell($rawRow, $colMap['mpn']);
        $gtin = $this->cell($rawRow, $colMap['gtin']);
        $rawUnit = $this->cell($rawRow, $colMap['unit']);
        $rawPackFactor = $this->cell($rawRow, $colMap['pack_factor']);
        $rawCost = $this->cell($rawRow, $colMap['net_cost']);
        $rawStock = $this->cell($rawRow, $colMap['stock_qty']);
        $rawMoq = $this->cell($rawRow, $colMap['moq']);
        $rawLead = $this->cell($rawRow, $colMap['lead_time_days']);
        $rawWeight = $this->cell($rawRow, $colMap['weight_kg']);
        $rawLength = $this->cell($rawRow, $colMap['length_cm']);
        $rawWidth = $this->cell($rawRow, $colMap['width_cm']);
        $rawHeight = $this->cell($rawRow, $colMap['height_cm']);
        $rawFragile = $this->cell($rawRow, $colMap['is_fragile']);
        $rawHazardous = $this->cell($rawRow, $colMap['is_hazardous']);
        $rawStackable = $this->cell($rawRow, $colMap['is_stackable']);
        $rawPallet = $this->cell($rawRow, $colMap['requires_pallet_or_crane']);
        $commune = $this->cell($rawRow, $colMap['origin_commune']);
        $address = $this->cell($rawRow, $colMap['origin_address']);
        $norm = $this->cell($rawRow, $colMap['norm_standard']);
        $shortDesc = $this->cell($rawRow, $colMap['short_description']);

        if ($sku === '') {
            $errors[] = 'Falta sku_empresa.';
        } elseif (isset($seenSkusInFile[mb_strtolower($sku)])) {
            $errors[] = "SKU duplicado dentro del mismo archivo (ya aparece en fila {$seenSkusInFile[mb_strtolower($sku)]}).";
        } else {
            $seenSkusInFile[mb_strtolower($sku)] = $rowNumber;
        }

        if (mb_strlen($name) < 3) {
            $errors[] = 'Falta nombre_producto (mínimo 3 caracteres).';
        }

        if ($category === '') {
            $errors[] = 'Falta categoria.';
        }

        if ($brand === '') {
            $errors[] = 'Falta marca.';
        }

        $unit = $this->normalizeUnit($rawUnit);
        if (! in_array($unit, self::ALLOWED_UNITS, true)) {
            $errors[] = "Unidad '{$rawUnit}' no válida. Usa: ".implode(', ', self::ALLOWED_UNITS).'.';
        }

        $netCost = $this->parseIntegerClp($rawCost);
        if ($netCost === null || $netCost <= 0) {
            $errors[] = 'costo_neto_clp debe ser un entero mayor a 0 (sin IVA).';
        }

        $stockQty = $this->parseInteger($rawStock);
        if ($stockQty === null || $stockQty < 0) {
            $errors[] = 'stock_disponible debe ser un entero mayor o igual a 0.';
        }

        $leadDays = $this->parseInteger($rawLead);
        if ($leadDays === null || $leadDays < 0 || $leadDays > 120) {
            $errors[] = 'dias_preparacion debe indicar días hábiles entre 0 y 120.';
        }

        $weightKg = $this->parsePositiveFloat($rawWeight);
        if ($weightKg === null) {
            $errors[] = 'peso_kg es obligatorio y debe ser mayor a 0.';
        }

        $lengthCm = $this->parsePositiveFloat($rawLength);
        $widthCm = $this->parsePositiveFloat($rawWidth);
        $heightCm = $this->parsePositiveFloat($rawHeight);
        if ($lengthCm === null || $widthCm === null || $heightCm === null) {
            $errors[] = 'Dimensiones del paquete obligatorias (largo_cm, ancho_cm y alto_cm > 0).';
        }

        $isFragile = $this->parseYesNo($rawFragile);
        $isHazardous = $this->parseYesNo($rawHazardous);
        $isStackable = $this->parseYesNo($rawStackable);
        $requiresPallet = $this->parseYesNo($rawPallet);

        if ($isFragile === null || $isHazardous === null || $isStackable === null || $requiresPallet === null) {
            $errors[] = 'Los campos es_fragil, carga_peligrosa, apilable y requiere_pallet_grua deben ser SI o NO.';
        }

        if ($commune === '') {
            $errors[] = 'comuna_retiro es obligatoria para calcular despacho.';
        }

        $volumetricKg = SupplierOffer::calculateVolumetricWeightKg($lengthCm, $widthCm, $heightCm);
        $billableKg = ($weightKg !== null || $volumetricKg !== null)
            ? round(max((float) ($weightKg ?? 0), (float) ($volumetricKg ?? 0)), 3)
            : null;

        $estimatedB2bNet = $netCost && $netCost > 0
            ? $this->pricing->calculateLine(unitCostNet: $netCost, quantity: 1)['unit_net_price']
            : null;

        $isUpdate = isset($existingSkus[$sku]);
        $publicationMode = ! $company->isVerifiedActive()
            ? 'en_revision_empresa'
            : ($isUpdate ? 'actualizar_publicar' : 'crear_publicar');

        $valid = $errors === [];

        return [
            'row_number' => $rowNumber,
            'valid' => $valid,
            'errors' => $errors,
            'sku' => $sku,
            'name' => $name,
            'category' => $category,
            'brand' => $brand,
            'unit' => $unit,
            'net_cost' => $netCost,
            'estimated_b2b_net' => $estimatedB2bNet,
            'stock_qty' => $stockQty,
            'weight_kg' => $weightKg,
            'dimensions_label' => ($lengthCm && $widthCm && $heightCm) ? "{$lengthCm}×{$widthCm}×{$heightCm} cm" : '—',
            'volumetric_weight_kg' => $volumetricKg,
            'billable_weight_kg' => $billableKg,
            'flags' => array_values(array_filter([
                $isFragile ? 'Frágil' : null,
                $isHazardous ? 'Carga peligrosa' : null,
                $isStackable === false ? 'No apilable' : null,
                $requiresPallet ? 'Pallet / Grúa' : null,
            ])),
            'origin_commune' => $commune,
            'publication_mode' => $publicationMode,
            'payload' => $valid ? [
                'external_sku' => $sku,
                'location' => $commune,
                'name' => $name,
                'category' => $category,
                'brand' => $brand,
                'mpn' => $mpn ?: null,
                'gtin' => $gtin ?: null,
                'unit' => $unit,
                'pack_factor' => max(1, (int) ($this->parseInteger($rawPackFactor) ?? 1)),
                'net_cost' => $netCost,
                'stock_qty' => $stockQty,
                'moq' => max(1, (int) ($this->parseInteger($rawMoq) ?? 1)),
                'lead_time_days' => $leadDays,
                'weight_kg' => $weightKg,
                'length_cm' => $lengthCm,
                'width_cm' => $widthCm,
                'height_cm' => $heightCm,
                'is_fragile' => $isFragile,
                'is_hazardous' => $isHazardous,
                'is_stackable' => $isStackable,
                'requires_pallet_or_crane' => $requiresPallet,
                'origin_region' => $company->region ?: 'RM',
                'origin_commune' => $commune,
                'origin_address' => $address ?: $company->dispatch_address,
                'norm_standard' => $norm ?: null,
                'short_description' => CatalogTextSanitizer::short($shortDesc ?: null, 500),
                'is_active' => true,
            ] : null,
        ];
    }

    /**
     * @return list<list<string>>
     */
    private function sampleTemplateRows(string $commune): array
    {
        return [
            [
                'EMP-CASCO-01',
                'Casco de seguridad dieléctrico con arnés ratchet',
                'Seguridad y EPP',
                'MSA',
                'V-GARD-500',
                '7801234567890',
                'unidad',
                '1',
                '8500',
                '120',
                '1',
                '1',
                '0.45',
                '29',
                '23',
                '16',
                'NO',
                'NO',
                'SI',
                'NO',
                $commune,
                'Bodega Central Galpón 4',
                'NCh 461 / ANSI Z89.1',
                'Casco industrial dieléctrico con ajuste ratchet de 4 puntos.',
            ],
            [
                'EMP-SOLD-200',
                'Soldadora inverter industrial MMA/TIG 200A',
                'Maquinaria',
                'Krafter',
                'ARC-200-PRO',
                '',
                'unidad',
                '1',
                '145000',
                '12',
                '1',
                '2',
                '7.80',
                '44',
                '22',
                '34',
                'SI',
                'NO',
                'SI',
                'NO',
                $commune,
                'Bodega Central Galpón 4',
                'IEC 60974-1',
                'Equipo inverter portátil ciclo pesado con maleta y cables.',
            ],
        ];
    }

    /**
     * @param  list<string>  $header
     * @return array<string, ?int>
     */
    private function resolveColumnMap(array $header): array
    {
        return [
            'sku' => $this->findCol($header, ['sku_empresa', 'sku', 'codigo', 'codigo_empresa']),
            'name' => $this->findCol($header, ['nombre_producto', 'nombre', 'producto', 'descripcion']),
            'category' => $this->findCol($header, ['categoria', 'familia']),
            'brand' => $this->findCol($header, ['marca', 'fabricante']),
            'mpn' => $this->findCol($header, ['modelo_mpn', 'mpn', 'modelo']),
            'gtin' => $this->findCol($header, ['gtin_ean', 'gtin', 'ean', 'codigo_barras']),
            'unit' => $this->findCol($header, ['unidad_venta', 'unidad', 'uom']),
            'pack_factor' => $this->findCol($header, ['factor_empaque', 'unidades_por_caja', 'empaque']),
            'net_cost' => $this->findCol($header, ['costo_neto_clp', 'costo_neto', 'precio_neto_clp', 'valor_neto']),
            'stock_qty' => $this->findCol($header, ['stock_disponible', 'stock', 'cantidad_disponible']),
            'moq' => $this->findCol($header, ['pedido_minimo_moq', 'moq', 'minimo_compra']),
            'lead_time_days' => $this->findCol($header, ['dias_preparacion', 'lead_time', 'plazo_preparacion']),
            'weight_kg' => $this->findCol($header, ['peso_kg', 'peso', 'peso_bruto_kg']),
            'length_cm' => $this->findCol($header, ['largo_cm', 'largo']),
            'width_cm' => $this->findCol($header, ['ancho_cm', 'ancho']),
            'height_cm' => $this->findCol($header, ['alto_cm', 'alto', 'altura_cm']),
            'is_fragil' => null,
            'is_fragile' => $this->findCol($header, ['es_fragil', 'fragil']),
            'is_hazardous' => $this->findCol($header, ['carga_peligrosa', 'peligroso', 'imo']),
            'is_stackable' => $this->findCol($header, ['apilable', 'es_apilable']),
            'requires_pallet_or_crane' => $this->findCol($header, ['requiere_pallet_grua', 'pallet_grua', 'requiere_grua', 'requiere_pallet']),
            'origin_commune' => $this->findCol($header, ['comuna_retiro', 'comuna_origen', 'comuna_bodega', 'comuna']),
            'origin_address' => $this->findCol($header, ['direccion_retiro', 'direccion_bodega']),
            'norm_standard' => $this->findCol($header, ['norma_tecnica', 'norma', 'certificacion']),
            'short_description' => $this->findCol($header, ['descripcion_corta', 'resumen', 'ficha_corta']),
        ];
    }

    /**
     * @return list<list<string>>
     */
    private function readXlsxMatrix(string $path, int $limit): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('El archivo XLSX está dañado o no es un libro Excel válido.');
        }

        if ($zip->locateName('xl/vbaProject.bin') !== false) {
            $zip->close();
            throw new RuntimeException('Archivo rechazado por seguridad: contiene macros VBA.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $dom = new DOMDocument;
            @$dom->loadXML($sharedXml, LIBXML_NONET | LIBXML_NOCDATA);
            $xp = new DOMXPath($dom);
            $xp->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            foreach ($xp->query('//s:si') ?: [] as $si) {
                $texts = [];
                foreach ($xp->query('.//s:t', $si) ?: [] as $t) {
                    $texts[] = $t->textContent;
                }
                $sharedStrings[] = implode('', $texts);
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('No se encontró la hoja principal de productos en el archivo XLSX.');
        }

        $dom = new DOMDocument;
        @$dom->loadXML($sheetXml, LIBXML_NONET | LIBXML_NOCDATA);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $matrix = [];
        foreach ($xp->query('//s:sheetData/s:row') ?: [] as $rowNode) {
            if (count($matrix) >= $limit) {
                break;
            }

            $cells = [];
            foreach ($xp->query('./s:c', $rowNode) ?: [] as $cell) {
                $ref = $cell->attributes?->getNamedItem('r')?->nodeValue ?? 'A1';
                $colLetters = preg_replace('/[^A-Z]/', '', strtoupper($ref)) ?: 'A';
                $colIdx = $this->colToIndex($colLetters);
                $type = $cell->attributes?->getNamedItem('t')?->nodeValue ?? '';

                $formula = $xp->query('./s:f', $cell);
                if ($formula && $formula->length > 0) {
                    $cells[$colIdx] = '[FORMULA_BLOQUEADA]';

                    continue;
                }

                $valNode = $xp->query('./s:v', $cell)->item(0);
                $inlineNode = $xp->query('./s:is//s:t', $cell)->item(0);

                if ($type === 's' && $valNode !== null) {
                    $cells[$colIdx] = $sharedStrings[(int) $valNode->textContent] ?? '';
                } elseif ($inlineNode !== null) {
                    $cells[$colIdx] = $inlineNode->textContent;
                } else {
                    $cells[$colIdx] = $valNode?->textContent ?? '';
                }
            }

            if ($cells !== []) {
                $maxCol = max(array_keys($cells));
                $row = [];
                for ($i = 0; $i <= min($maxCol, 30); $i++) {
                    $row[] = trim((string) ($cells[$i] ?? ''));
                }
                $matrix[] = $row;
            }
        }

        return $matrix;
    }

    /**
     * @return list<list<string>>
     */
    private function readCsvMatrix(string $path, int $limit): array
    {
        $handle = fopen($path, 'rb');
        if (! $handle) {
            throw new RuntimeException('No se pudo abrir el archivo CSV.');
        }

        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $pos = ftell($handle);
        $firstLine = (string) fgets($handle);
        fseek($handle, $pos ?: 0);

        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        $matrix = [];
        while (($row = fgetcsv($handle, 8192, $delimiter)) !== false) {
            if (count($matrix) >= $limit) {
                break;
            }
            $matrix[] = array_map(fn ($v): string => trim((string) $v), $row);
        }

        fclose($handle);

        return $matrix;
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function buildWorksheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($rows as $rIdx => $cols) {
            $rowNum = $rIdx + 1;
            $xml .= "<row r=\"{$rowNum}\">";
            foreach ($cols as $cIdx => $val) {
                $colLetter = $this->indexToCol($cIdx);
                $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml .= "<c r=\"{$colLetter}{$rowNum}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';

        return $xml;
    }

    private function indexToCol(int $index): string
    {
        $letters = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letters = chr(65 + $rem).$letters;
            $n = intdiv($n - 1, 26);
        }

        return $letters;
    }

    private function colToIndex(string $letters): int
    {
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }

    private function normalizeHeaderKey(string $raw): string
    {
        $clean = mb_strtolower(trim($raw));
        $clean = strtr($clean, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n',
            ' ' => '_', '-' => '_', '/' => '_',
        ]);

        return preg_replace('/[^a-z0-9_]/', '', $clean) ?: '';
    }

    /**
     * @param  list<string>  $header
     * @param  list<string>  $candidates
     */
    private function findCol(array $header, array $candidates): ?int
    {
        foreach ($header as $idx => $name) {
            if (in_array($name, $candidates, true)) {
                return $idx;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $row
     */
    private function cell(array $row, ?int $idx): string
    {
        if ($idx === null || ! array_key_exists($idx, $row)) {
            return '';
        }

        $clean = trim(strip_tags((string) $row[$idx]));
        if ($clean !== '' && in_array($clean[0], ['=', '+', '@'], true)) {
            $clean = ltrim($clean, '=+@');
        }

        return mb_substr($clean, 0, 500);
    }

    private function normalizeUnit(string $raw): string
    {
        $u = mb_strtolower(trim($raw));

        return match ($u) {
            'un', 'und', 'u', 'unid', 'unidades' => 'unidad',
            'pares' => 'par',
            'cajas', 'cj' => 'caja',
            'packs', 'pk' => 'pack',
            'sacos' => 'saco',
            'rollos' => 'rollo',
            'm', 'mt', 'mts', 'metros' => 'metro',
            'l', 'lt', 'lts', 'litros' => 'litro',
            'kilo', 'kilos', 'kilogramo', 'kilogramos' => 'kg',
            'baldes' => 'balde',
            'juegos', 'set', 'kit' => 'juego',
            default => $u,
        };
    }

    private function parseIntegerClp(string $raw): ?int
    {
        $clean = str_replace(['$', 'CLP', 'clp', '.', ' '], '', trim($raw));
        if ($clean === '' || ! preg_match('/^\d+([.,]0+)?$/', $clean)) {
            return null;
        }

        return (int) $clean;
    }

    private function parseInteger(string $raw): ?int
    {
        $clean = trim($raw);
        if ($clean === '' || ! preg_match('/^\d+$/', $clean)) {
            return null;
        }

        return (int) $clean;
    }

    private function parsePositiveFloat(string $raw): ?float
    {
        $clean = str_replace(',', '.', trim($raw));
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        $val = (float) $clean;

        return $val > 0 ? $val : null;
    }

    private function parseYesNo(string $raw): ?bool
    {
        $val = mb_strtolower(trim($raw));
        $val = strtr($val, ['í' => 'i']);

        if (in_array($val, ['si', 'yes', '1', 'true', 's'], true)) {
            return true;
        }

        if (in_array($val, ['no', '0', 'false', 'n'], true)) {
            return false;
        }

        return null;
    }

    private function containsFormulaOrPromptInjection(string $text): bool
    {
        if (str_contains($text, '[FORMULA_BLOQUEADA]')) {
            return true;
        }

        if (preg_match('/(^|\s)[=+@]\s*[A-Z]{2,}\s*\(/i', $text)) {
            return true;
        }

        return (bool) preg_match(
            '/(ignore\s+(all\s+)?previous|ignora\s+(todas\s+)?las\s+instrucciones|system\s+prompt|<script\b)/iu',
            $text
        );
    }
}
