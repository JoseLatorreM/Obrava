<?php

namespace App\Services\Sii;

use App\Models\InvoiceRef;
use App\Models\Order;

/**
 * Referencias cruzadas entre DTE de una misma orden.
 */
class SiiDteReferences
{
    /**
     * Referencias de la factura: guía de despacho vigente y OC del cliente.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forInvoice(Order $order): array
    {
        $references = [];

        $guide = InvoiceRef::query()
            ->where('order_id', $order->id)
            ->where('dte_type', 52)
            ->whereNotIn('sii_status', ['anulado_nc', 'rechazado_sii', 'error_envio'])
            ->latest('id')
            ->first();

        if ($guide) {
            $references[] = [
                'TpoDocRef' => 52,
                'FolioRef' => (int) $guide->folio,
                'FchRef' => ($guide->issued_date ?? now())->format('Y-m-d'),
                'RazonRef' => 'Guia de despacho',
            ];
        }

        if (! empty($order->client_po_number)) {
            $references[] = $this->purchaseOrder($order);
        }

        foreach ($references as $index => &$reference) {
            $reference['NroLinRef'] = $index + 1;
        }
        unset($reference);

        return $references;
    }

    /**
     * @return array<string, mixed>
     */
    public function purchaseOrder(Order $order): array
    {
        return [
            'NroLinRef' => 1,
            'TpoDocRef' => '801',
            'FolioRef' => mb_substr((string) $order->client_po_number, 0, 18),
            'FchRef' => $order->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'RazonRef' => 'Orden de Compra Cliente',
        ];
    }
}
