<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SupplierOffer;
use Illuminate\Support\Collection;

class OfferComparator
{
    /**
     * Compares authentic, non-expired supplier offers matching unit and quantity.
     * Never invents offers: if only 1 valid offer exists, reports 1.
     *
     * @return array{
     *   best_offer: ?SupplierOffer,
     *   valid_offers: Collection<int, array<string, mixed>>,
     *   rejected_offers: Collection<int, array<string, mixed>>,
     *   valid_count: int,
     *   selection_reason: string
     * }
     */
    public function compare(Product $product, int $quantity = 1, ?string $requiredUnit = null, ?int $maxLeadDays = null): array
    {
        $expectedUnit = mb_strtolower(trim($requiredUnit ?: $product->unit));
        $offers = $product->offers()->with('supplier')->get();

        $valid = collect();
        $rejected = collect();

        foreach ($offers as $offer) {
            $supplier = $offer->supplier;
            if (! $supplier || ! $supplier->is_active || ! $supplier->is_authorized_for_publication) {
                $rejected->push(['offer' => $offer, 'reason' => 'Proveedor no autorizado o inactivo']);

                continue;
            }

            if (mb_strtolower(trim($offer->unit)) !== $expectedUnit) {
                $rejected->push(['offer' => $offer, 'reason' => "Unidad incompatible ({$offer->unit} ≠ {$expectedUnit})"]);

                continue;
            }

            if ($offer->isExpired()) {
                $rejected->push(['offer' => $offer, 'reason' => 'Oferta con TTL vencido']);

                continue;
            }

            if (! $offer->isEligibleForAutoQuote($quantity)) {
                $rejected->push(['offer' => $offer, 'reason' => 'Stock insuficiente, desconocido, bajo MOQ o requiere revisión']);

                continue;
            }

            if ($maxLeadDays !== null && $offer->lead_time_days !== null && $offer->lead_time_days > $maxLeadDays) {
                $rejected->push(['offer' => $offer, 'reason' => "Plazo ({$offer->lead_time_days}d) supera lo requerido ({$maxLeadDays}d)"]);

                continue;
            }

            $pickupCost = $offer->pickup_cost_net ?? $supplier->pickup_cost_net;
            $totalLandedCost = ($offer->net_cost * max(1, $quantity)) + $pickupCost;

            $valid->push([
                'offer' => $offer,
                'supplier_name' => $supplier->name,
                'unit_cost_net' => $offer->net_cost,
                'pickup_cost_net' => $pickupCost,
                'total_landed_cost_net' => $totalLandedCost,
                'lead_time_days' => $offer->lead_time_days ?? 999,
                'effective_stock' => $offer->effectiveStock(),
            ]);
        }

        $sorted = $valid->sortBy(fn (array $row): array => [
            $row['total_landed_cost_net'],
            $row['lead_time_days'],
        ])->values();

        $best = $sorted->first();

        if (! $best) {
            return [
                'best_offer' => null,
                'valid_offers' => $sorted,
                'rejected_offers' => $rejected,
                'valid_count' => 0,
                'selection_reason' => 'Sin ofertas vigentes elegibles; requiere gestión comercial.',
            ];
        }

        $reason = $sorted->count() === 1
            ? "Única oferta vigente autorizada ({$best['supplier_name']})."
            : sprintf(
                'Seleccionada entre %d ofertas vigentes por menor costo total puesto en operación ($%s neto, plazo %s d).',
                $sorted->count(),
                number_format($best['total_landed_cost_net'], 0, ',', '.'),
                $best['lead_time_days'] === 999 ? 'a confirmar' : (string) $best['lead_time_days']
            );

        return [
            'best_offer' => $best['offer'],
            'valid_offers' => $sorted,
            'rejected_offers' => $rejected,
            'valid_count' => $sorted->count(),
            'selection_reason' => $reason,
        ];
    }
}
