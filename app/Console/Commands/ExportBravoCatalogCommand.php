<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use App\Models\SupplierOffer;
use App\Services\Commercial\CommercialParameters;
use App\Services\Commercial\Data\CommercialPolicy;
use App\Services\Export\SimpleXlsxWriter;
use Illuminate\Console\Command;

class ExportBravoCatalogCommand extends Command
{
    protected $signature = 'obrava:export-bravo-catalog
                            {--path= : Ruta del XLSX de salida}';

    protected $description = 'Genera el catálogo valorizado de BRAVO con parámetros, catálogo, cotizador y fuentes';

    public function handle(CommercialParameters $parameters, SimpleXlsxWriter $writer): int
    {
        $policy = $parameters->policy();
        $path = (string) ($this->option('path') ?: storage_path(
            'exports/obrava-catalogo-valorizado-'.now()->format('Y-m-d').'.xlsx'
        ));

        [$catalog, $catalogRows] = $this->catalogSheet($policy);

        $writer->write($path, [
            'Parametros' => $this->parametersSheet($policy),
            'Catalogo' => $catalog,
            'Cotizador' => $this->quoterSheet($policy),
            'Fuentes' => $this->sourcesSheet(),
        ], 'OBRAVA.CL · Catálogo valorizado BRAVO');

        $this->table(['Métrica', 'Valor'], [
            ['Archivo', $path],
            ['Tamaño', number_format((int) @filesize($path) / 1024, 1, ',', '.').' KB'],
            ['Política', $policy->version.' · '.$policy->status],
            ['Ofertas en catálogo', (string) $catalogRows],
        ]);

        return self::SUCCESS;
    }

    /**
     * @return array{0: array<string, mixed>, 1: int}
     */
    private function catalogSheet(CommercialPolicy $policy): array
    {
        $margin = max(0.01, $policy->targetMarginPercent / 100);
        $levels = $policy->discountLevels;
        $rows = [];

        SupplierOffer::query()
            ->with(['supplier', 'product.brand'])
            ->where('is_active', true)
            ->orderBy('id')
            ->chunkById(500, function ($offers) use (&$rows, $margin, $levels): void {
                foreach ($offers as $offer) {
                    $product = $offer->product;
                    $cost = (int) $offer->net_cost;
                    $list = (int) ($offer->list_cost ?? $cost);
                    $pvp = $cost > 0 ? (int) round($cost / (1 - $margin)) : 0;
                    $factor = $cost > 0 ? (int) round($cost * 1.5) : 0;
                    $public = (int) round($pvp * 1.19);
                    $registered = $this->levelPrice($pvp, $levels['registered'] ?? 3);
                    $recurring = $this->levelPrice($pvp, $levels['recurring'] ?? 5);
                    $preferred = $this->levelPrice($pvp, $levels['preferred'] ?? 7);
                    $strategic = $this->levelPrice($pvp, $levels['strategic'] ?? 10);
                    $marginAfter = $strategic > 0 ? round(($strategic - $cost) / $strategic, 4) : 0.0;

                    $rows[] = [
                        $offer->supplier?->name ?? 'Sin proveedor',
                        $offer->external_sku,
                        $offer->mpn ?? $product?->mpn,
                        $product?->name ?? $offer->external_name,
                        $product?->brand?->name ?? $offer->brand_name,
                        trim(($product?->unit ?? $offer->unit).' · pack '.max(1, (int) ($product?->pack_factor ?? $offer->pack_factor))),
                        $offer->stock_qty ?? 'sin dato',
                        $list,
                        'NETO',
                        ((float) $offer->discount_percent) / 100,
                        ((float) $offer->discount_percent) / 100,
                        $cost,
                        $offer->needs_review ? 'REVISIÓN' : 'OK',
                        $offer->cost_notes,
                        $offer->cost_valid_from?->format('Y-m-d'),
                        $offer->cost_source,
                        $list,
                        $pvp,
                        $factor,
                        $public,
                        $registered,
                        $recurring,
                        $preferred,
                        $strategic,
                        $marginAfter,
                        $cost,
                        $pvp,
                    ];
                }
            });

        return [[
            'headers' => [
                'Proveedor', 'SKU original', 'SKU alternativo', 'Descripción', 'Marca / familia',
                'Presentación', 'Stock corte', 'Precio lista original CLP', 'Base IVA lista',
                'Dcto histórico', 'Dcto simulación', 'Costo neto', 'Estado', 'Condiciones',
                'Fecha corte', 'Fuente', 'Lista neta', 'PVP neto 30%', 'PVP factor 1,5',
                'Público IVA incl.', 'Registrada 3%', 'Recurrente 5%', 'Preferencial 7%',
                'Estratégica 10%', 'Margen 10%', 'Costo neto sim.', 'PVP neto sim.',
            ],
            'rows' => $rows,
            'widths' => [18, 14, 14, 46, 16, 18, 11, 17, 12, 10, 10, 13, 12, 46, 12, 28, 13, 14, 14, 15, 14, 14, 14, 14, 11, 13, 14],
            'money_columns' => [8, 12, 17, 18, 19, 20, 21, 22, 23, 24, 26, 27],
            'percent_columns' => [10, 11, 25],
        ], count($rows)];
    }

    private function levelPrice(int $pvp, float $discountPercent): int
    {
        return (int) round($pvp * (1 - $discountPercent / 100) * 1.19);
    }

    /**
     * @return array<string, mixed>
     */
    private function parametersSheet(CommercialPolicy $policy): array
    {
        $rows = [
            ['Documento', $policy->document, 'Fuente TEC02'],
            ['Versión', $policy->version, 'Política publicada'],
            ['Estado', $policy->status, 'Vigencia'],
            ['Margen objetivo', $this->percent($policy->targetMarginPercent), 'Objetivo por operación'],
            ['Promedio mensual', $this->percent($policy->monthlyAverageMarginPercent), 'Ponderado por ingresos netos'],
            ['Contribución mínima', $policy->minContributionAmount, 'Por pedido, no por SKU'],
            ['Referencia baja', $this->percent($policy->reviewReferenceMarginPercent), 'No es piso absoluto'],
            ['Referencia estratégica', $this->percent($policy->strategicReferenceMarginPercent), 'Revisión estratégica'],
            ['Pedido mínimo', $policy->minOrderAmount, 'Base '.$policy->minOrderBase],
            ['Descuentos acumulables', $policy->discountsAutomaticAccumulation ? 'Sí' : 'No', 'Nivel aprobado'],
            ['Partner estándar', $this->percent($policy->partnerStandardPercent), 'Base '.$policy->partnerBase],
            ['Despacho cobrado por defecto', $policy->shippingChargedByDefault ? 'Sí' : 'No', 'Rev. '.$policy->shippingRevision],
            ['Despacho gratis automático', $policy->shippingAutomaticFreeShipping ? 'Sí' : 'No', 'Requiere aprobación'],
        ];

        foreach ($policy->discountLevels as $level => $discount) {
            $rows[] = ['Descuento '.$level, $this->percent($discount), 'Nivel de cliente'];
        }

        foreach ($policy->shippingZones as $zone => $data) {
            $rows[] = [
                'Despacho '.($data['label'] ?? $zone),
                $data['threshold_net'] ?? 'A cotizar',
                'Umbral neto negociable',
            ];
        }

        return [
            'headers' => ['Parámetro', 'Valor', 'Criterio'],
            'rows' => $rows,
            'widths' => [34, 22, 44],
            'money_columns' => [2],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function quoterSheet(CommercialPolicy $policy): array
    {
        return [
            'headers' => ['Campo', 'Valor de ejemplo', 'Instrucción'],
            'rows' => [
                ['Precio lista original', 10000, 'CLP; ejemplo ficticio'],
                ['Base IVA lista', 'NETO', 'NETO o IVA INCLUIDO'],
                ['Dcto proveedor SKU', '0%', 'Tasa vigente confirmada'],
                ['Costo neto directo', '', 'Si ya está descontado, prevalece'],
                ['Cantidad', 10, 'Unidad comercial confirmada'],
                ['Otros costos directos', 0, 'Embalaje, gestión; excluye flete y comisiones'],
                ['Despacho costo neto', 0, 'Tarifa real'],
                ['Despacho cobrado neto', 0, 'Cobrado por defecto'],
                ['Tasa partner', '0%', 'Solo acuerdo autorizado'],
                ['Tasa pasarela', '0%', 'Tasa efectiva real'],
                ['Factor referencia', 1.5, 'Margen bruto 33,33%; no obligatorio'],
                ['Margen objetivo', $this->percent($policy->targetMarginPercent), 'Política vigente'],
                ['Descuento cliente', '0% / 3% / 5% / 7% / 10%', 'Nivel aprobado'],
            ],
            'widths' => [34, 28, 48],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sourcesSheet(): array
    {
        $rows = [];

        Supplier::query()
            ->withCount(['offers' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->each(function (Supplier $supplier) use (&$rows): void {
                $withCost = $supplier->offers()
                    ->where('is_active', true)
                    ->where('net_cost', '>', 0)
                    ->count();

                $rows[] = [
                    $supplier->name,
                    $supplier->offers_count,
                    $withCost,
                    $supplier->is_authorized_for_publication ? 'Autorizado' : 'No autorizado',
                    $supplier->is_active ? 'Activo' : 'Inactivo',
                    $supplier->base_url,
                ];
            });

        return [
            'headers' => ['Proveedor', 'Ofertas activas', 'Con costo', 'Publicación', 'Estado', 'Fuente'],
            'rows' => $rows,
            'widths' => [24, 16, 12, 18, 12, 44],
        ];
    }

    private function percent(float $value): string
    {
        return number_format($value, 2, ',', '.').'%';
    }
}
