<?php

namespace App\Services\Sii;

use App\Models\Order;
use App\Models\SiiEmitter;

/**
 * Construye el payload de la guía de despacho (DTE 52).
 */
class SiiGuideBuilder
{
    public function __construct(
        private readonly SiiDteAmounts $amounts,
        private readonly SiiDteBuilder $dte,
        private readonly SiiDteReferences $references,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forGuide(
        Order $order,
        SiiEmitter $emitter,
        int $folio,
        SiiGuideTransport $transport,
    ): array {
        $order->loadMissing(['items', 'company', 'quote']);
        $grossPrices = $order->pricesIncludeTax();

        $idDoc = [
            'TipoDTE' => 52,
            'Folio' => $folio,
            'FchEmis' => now()->format('Y-m-d'),
            'TipoDespacho' => $transport->tipoDespacho,
            'IndTraslado' => $transport->indTraslado,
        ];

        if ($grossPrices) {
            $idDoc['MntBruto'] = 1;
        }

        $payload = [
            'Encabezado' => [
                'IdDoc' => $idDoc,
                'Emisor' => $this->dte->emisorBlock($emitter, false),
                'Receptor' => $this->dte->receptorBlock($order, $emitter, false),
                'Transporte' => $this->transportBlock($transport),
                'Totales' => $this->amounts->totals($order, false, $grossPrices),
            ],
            'Detalle' => $this->amounts->detail($order, false, $grossPrices),
        ];

        if ($discount = $this->amounts->globalDiscount($order, false)) {
            $payload['DscRcgGlobal'] = [$discount];
        }

        if (! empty($order->client_po_number)) {
            $payload['Referencia'] = [$this->references->purchaseOrder($order)];
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function transportBlock(SiiGuideTransport $transport): array
    {
        $block = [
            'Patente' => $transport->patente !== '' ? $transport->patente : null,
            'RUTTrans' => $transport->rutTrans !== '' ? $transport->rutTrans : null,
            'DirDest' => $transport->dirDest,
            'CmnaDest' => $transport->cmnaDest,
            'CiudadDest' => $transport->ciudadDest,
        ];

        if ($transport->rutChofer !== '' && $transport->nombreChofer !== '') {
            $block['Chofer'] = [
                'RUTChofer' => $transport->rutChofer,
                'NombreChofer' => $transport->nombreChofer,
            ];
        }

        if ($transport->fechaSalida !== null) {
            $block['FchSalida'] = $transport->fechaSalida;
        }

        if ($transport->horaSalida !== null) {
            $block['HraSalida'] = $transport->horaSalida;
        }

        return array_filter($block, static fn ($value): bool => $value !== null && $value !== '');
    }
}
