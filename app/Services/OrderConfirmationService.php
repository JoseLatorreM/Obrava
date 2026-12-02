<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\InvoiceRef;
use App\Models\Order;
use App\Services\Sii\SiiDteService;
use DomainException;

/**
 * Confirma una orden con crédito comercial y, si se pide, emite su factura.
 *
 * La confirmación no se revierte si la emisión del DTE falla: la orden queda
 * confirmada y el error se devuelve para que el admin lo resuelva.
 */
class OrderConfirmationService
{
    public function __construct(
        private readonly SiiDteService $sii,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return array{order: Order, invoice: InvoiceRef|null, invoice_error: string|null}
     */
    public function confirm(Order $order, ?int $actorId = null, bool $issueInvoice = true): array
    {
        if ($order->payment_status !== 'credito_aprobado') {
            throw new DomainException('Solo las órdenes con crédito comercial aprobado se confirman por esta vía.');
        }

        if (in_array($order->status, [OrderStatus::Cancelado, OrderStatus::Rechazado], true)) {
            throw new DomainException('No se puede confirmar una orden cancelada o rechazada.');
        }

        $order->update(['status' => OrderStatus::Confirmado]);

        $this->audit->log(
            eventType: 'order.credit_confirmed',
            auditable: $order,
            after: ['status' => OrderStatus::Confirmado->value],
            companyId: $order->company_id,
            actorId: $actorId,
        );

        $invoice = null;
        $invoiceError = null;

        if ($issueInvoice && config('sii.enabled', false)) {
            try {
                $invoice = $this->sii->issueFromOrder($order->fresh(['items', 'company']), 33, $actorId);
            } catch (\Throwable $exception) {
                $invoiceError = $exception->getMessage();

                $this->audit->log(
                    eventType: 'sii.credit_invoice_failed',
                    auditable: $order,
                    reason: $invoiceError,
                    companyId: $order->company_id,
                    actorId: $actorId,
                );
            }
        }

        return [
            'order' => $order->fresh(),
            'invoice' => $invoice,
            'invoice_error' => $invoiceError,
        ];
    }
}
