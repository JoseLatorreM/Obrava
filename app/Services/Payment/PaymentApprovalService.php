<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Mail\OrderConfirmedMail;
use App\Models\Order;
use App\Models\Payment;
use App\Services\AuditLogger;
use App\Services\CartService;
use App\Services\Sii\SiiDteService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Concentra el cierre de un pago aprobado, sin importar la pasarela.
 *
 * Webpay y transferencia bancaria comparten las mismas garantías:
 * orden pagada, auditoría inmutable, emisión DTE opcional y correo opcional al cliente.
 */
class PaymentApprovalService
{
    public function __construct(
        private readonly SiiDteService $sii,
        private readonly AuditLogger $audit,
        private readonly CartService $cart,
    ) {}

    /**
     * @param  array<string, mixed>|null  $rawResponse
     * @param  array<string, mixed>  $auditContext
     */
    public function approve(
        Order $order,
        Payment $payment,
        string $auditEvent,
        ?string $authorizationCode = null,
        ?array $rawResponse = null,
        bool $clearCart = false,
        ?int $actorId = null,
        bool $sendCustomerEmail = true,
        array $auditContext = [],
    ): void {
        if ($order->status === OrderStatus::Pagado || $order->payment_status === 'pagado') {
            return;
        }

        DB::transaction(function () use ($order, $payment, $authorizationCode, $rawResponse): void {
            $payment->update([
                'status' => Payment::STATUS_APPROVED,
                'authorization_code' => $authorizationCode ?? $payment->authorization_code,
                'response' => $rawResponse ?? $payment->response,
            ]);

            $order->update([
                'status' => OrderStatus::Pagado,
                'payment_status' => 'pagado',
                'paid_at' => now(),
            ]);
        });

        if ($clearCart) {
            $this->cart->clear();
        }

        $this->audit->log(
            eventType: $auditEvent,
            auditable: $order,
            after: array_merge([
                'authorization_code' => $authorizationCode,
                'gateway' => $payment->gateway,
                'amount' => $order->total,
            ], $auditContext),
            companyId: $order->company_id,
            actorId: $actorId,
        );

        $this->issueInvoiceWhenConfigured($order, $actorId);

        if ($sendCustomerEmail && $order->customer_email) {
            Mail::to($order->customer_email)->send(new OrderConfirmedMail($order->fresh('items')));
        }
    }

    private function issueInvoiceWhenConfigured(Order $order, ?int $actorId): void
    {
        if (! config('sii.enabled', false)) {
            return;
        }

        try {
            $emitter = $this->sii->activeEmitter();

            if ($emitter->auto_issue_on_payment && $emitter->hasValidCertificate()) {
                $this->sii->issueFromOrder($order->fresh(['items', 'company']), actorId: $actorId);
            }
        } catch (\Throwable $dteError) {
            $this->audit->log(
                eventType: 'sii.auto_issue_skipped',
                auditable: $order,
                reason: $dteError->getMessage(),
                companyId: $order->company_id,
                actorId: $actorId,
            );
        }
    }
}
