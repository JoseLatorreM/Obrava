<?php

namespace App\Services\Sii;

use App\Models\InvoiceRef;
use App\Models\Order;
use App\Settings\SiteSettings;

/**
 * Líneas, totales y descuentos del DTE.
 *
 * Los montos siempre se derivan del pedido: cotización = neto, carrito =
 * bruto. La única conversión ocurre al emitir una boleta desde una cotización.
 */
class SiiDteAmounts
{
    private const DEFAULT_TAX_RATE = 19.0;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function detail(Order $order, bool $isBoleta, bool $grossPrices): array
    {
        $detail = [];
        $line = 1;

        foreach ($order->items as $item) {
            $unitPrice = $this->lineUnitPrice((int) $item->unit_price, $isBoleta, $grossPrices);
            $quantity = max(1, (int) $item->quantity);

            $detail[] = [
                'NroLinDet' => $line++,
                'NmbItem' => mb_substr((string) $item->name, 0, 80),
                'QtyItem' => $quantity,
                'PrcItem' => max(1, $unitPrice),
                'MontoItem' => max(1, $unitPrice * $quantity),
            ];
        }

        if ((int) $order->shipping_cost > 0) {
            $shipping = $this->lineUnitPrice((int) $order->shipping_cost, $isBoleta, $grossPrices);

            $detail[] = [
                'NroLinDet' => $line,
                'NmbItem' => 'Despacho y coordinacion logistica',
                'QtyItem' => 1,
                'PrcItem' => max(1, $shipping),
                'MontoItem' => max(1, $shipping),
            ];
        }

        if ($detail === []) {
            $fallback = $isBoleta || $grossPrices ? (int) $order->total : (int) $order->subtotal;

            $detail[] = [
                'NroLinDet' => 1,
                'NmbItem' => mb_substr("Pedido {$order->number}", 0, 80),
                'QtyItem' => 1,
                'PrcItem' => max(1, $fallback),
                'MontoItem' => max(1, $fallback),
            ];
        }

        return $detail;
    }

    /**
     * @return array<string, int>
     */
    public function totals(Order $order, bool $isBoleta, bool $grossPrices): array
    {
        $net = (int) $order->subtotal;
        $tax = (int) $order->tax;
        $total = (int) $order->total;

        if ($isBoleta || ! $grossPrices) {
            return $this->totalsBlock($net, $tax, $total, 0);
        }

        // Con MntBruto = 1, LibreDTE espera el monto bruto en MntNeto y
        // calcula el neto y el IVA.
        return [
            'MntNeto' => max(0, $total),
            'MntTotal' => max(0, $total),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function creditNoteTotals(InvoiceRef $original, bool $originalIsBoleta, bool $grossPrices): array
    {
        $net = (int) $original->net_amount;
        $tax = (int) $original->tax_amount;
        $total = (int) $original->total_amount;
        $exempt = (int) $original->exempt_amount;

        if ($originalIsBoleta || ! $grossPrices) {
            return $this->totalsBlock($net, $tax, $total, $exempt);
        }

        $block = [
            'MntNeto' => max(0, $total - $exempt),
            'MntTotal' => max(0, $total),
        ];

        if ($exempt > 0) {
            $block['MntExe'] = $exempt;
        }

        return $block;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function globalDiscount(Order $order, bool $isBoleta): ?array
    {
        $amount = (int) ($order->quote?->discounts_net ?? 0);

        if ($amount <= 0) {
            return null;
        }

        if ($isBoleta && ! $order->pricesIncludeTax()) {
            $amount = (int) round($amount * (1 + ($this->taxRate() / 100)));
        }

        return [
            'NroLinDR' => 1,
            'TpoMov' => 'D',
            'GlosaDR' => 'Descuento cotizacion',
            'TpoValor' => '$',
            'ValorDR' => $amount,
        ];
    }

    private function lineUnitPrice(int $price, bool $isBoleta, bool $grossPrices): int
    {
        if (! $isBoleta || $grossPrices) {
            return $price;
        }

        return (int) round($price * (1 + ($this->taxRate() / 100)));
    }

    /**
     * @return array<string, int>
     */
    private function totalsBlock(int $net, int $tax, int $total, int $exempt): array
    {
        $block = [
            'MntNeto' => max(0, $net),
            'IVA' => max(0, $tax),
            'MntTotal' => max(0, $total),
        ];

        if ($exempt > 0) {
            $block['MntExe'] = $exempt;
        }

        return $block;
    }

    private function taxRate(): float
    {
        return (float) (app(SiteSettings::class)->tax_rate ?: self::DEFAULT_TAX_RATE);
    }
}
