<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Settings\SiteSettings;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pago por transferencia bancaria: el cliente declara y adjunta comprobante,
 * y un administrador confirma la recepción del dinero antes de cerrar la orden.
 */
class BankTransferService
{
    private const RECEIPT_DIRECTORY = 'payments/receipts';

    public function __construct(
        private readonly SiteSettings $settings,
        private readonly PaymentApprovalService $approvals,
        private readonly BankTransferNotifier $notifier,
        private readonly AuditLogger $audit,
    ) {}

    public function isAvailable(): bool
    {
        return $this->settings->bank_transfer_enabled && $this->hasBankDetails();
    }

    public function hasBankDetails(): bool
    {
        return trim($this->settings->bank_name) !== ''
            && trim($this->settings->bank_account_number) !== ''
            && trim($this->settings->bank_account_holder) !== '';
    }

    public function isPayable(Order $order): bool
    {
        return ! in_array($order->payment_status, ['pagado', 'credito_aprobado'], true)
            && ! in_array($order->status, [OrderStatus::Pagado, OrderStatus::Cancelado], true);
    }

    public function pendingDeclaration(Order $order): ?Payment
    {
        return $order->payments()
            ->where('gateway', Payment::GATEWAY_BANK_TRANSFER)
            ->where('status', Payment::STATUS_PENDING_VERIFICATION)
            ->latest()
            ->first();
    }

    /**
     * @param  array{payer_name: string, payer_rut?: ?string, transfer_date: string, transfer_reference?: ?string, notes?: ?string}  $data
     */
    public function declare(Order $order, array $data, UploadedFile $receipt, ?User $actor = null): Payment
    {
        if (! $this->isAvailable()) {
            throw new DomainException('La transferencia bancaria no está habilitada en este momento.');
        }

        if (! $this->isPayable($order)) {
            throw new DomainException('Esta orden no admite un nuevo pago por transferencia.');
        }

        if ($this->pendingDeclaration($order)) {
            throw new DomainException('Ya existe una transferencia en revisión para esta orden.');
        }

        $stored = $this->storeReceipt($order, $receipt);

        try {
            $payment = DB::transaction(function () use ($order, $data, $stored, $actor): Payment {
                // Evita declaraciones simultáneas duplicadas para la misma orden.
                Order::whereKey($order->id)->lockForUpdate()->first();

                if ($this->pendingDeclaration($order)) {
                    throw new DomainException('Ya existe una transferencia en revisión para esta orden.');
                }

                $payment = Payment::create([
                    'order_id' => $order->id,
                    'gateway' => Payment::GATEWAY_BANK_TRANSFER,
                    'status' => Payment::STATUS_PENDING_VERIFICATION,
                    'amount' => $order->total,
                    'payer_name' => $data['payer_name'],
                    'payer_rut' => $data['payer_rut'] ?? null,
                    'transfer_date' => $data['transfer_date'],
                    'transfer_reference' => $data['transfer_reference'] ?? null,
                    'receipt_path' => $stored['path'],
                    'receipt_original_name' => $stored['original_name'],
                    'receipt_mime' => $stored['mime'],
                    'receipt_size_bytes' => $stored['size'],
                    'receipt_sha256' => $stored['sha256'],
                    'response' => ['notes' => $data['notes'] ?? null],
                ]);

                $order->update(['payment_status' => 'verificando_transferencia']);

                $this->audit->log(
                    eventType: 'payment.bank_transfer_declared',
                    auditable: $order,
                    after: [
                        'payment_id' => $payment->id,
                        'amount' => $payment->amount,
                        'transfer_date' => $payment->transfer_date?->toDateString(),
                        'receipt_sha256' => $payment->receipt_sha256,
                    ],
                    companyId: $order->company_id,
                    actorId: $actor?->id,
                );

                return $payment;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($stored['path']);

            throw $exception;
        }

        $this->notifier->declared($payment->load('order'));

        return $payment;
    }

    public function approve(Payment $payment, int $actorId): void
    {
        $this->guardVerifiable($payment);

        $payment->update([
            'verified_at' => now(),
            'verified_by' => $actorId,
        ]);

        $order = $payment->order;

        $this->approvals->approve(
            order: $order,
            payment: $payment,
            auditEvent: 'payment.bank_transfer_approved',
            actorId: $actorId,
            sendCustomerEmail: false,
        );
    }

    public function reject(Payment $payment, string $reason, int $actorId): void
    {
        $this->guardVerifiable($payment);

        DB::transaction(function () use ($payment, $reason, $actorId): void {
            $payment->update([
                'status' => Payment::STATUS_REJECTED,
                'rejection_reason' => $reason,
                'verified_at' => now(),
                'verified_by' => $actorId,
            ]);

            $payment->order->update(['payment_status' => 'pendiente']);

            $this->audit->log(
                eventType: 'payment.bank_transfer_rejected',
                auditable: $payment->order,
                reason: $reason,
                companyId: $payment->order->company_id,
                actorId: $actorId,
            );
        });
    }

    private function guardVerifiable(Payment $payment): void
    {
        if ($payment->gateway !== Payment::GATEWAY_BANK_TRANSFER || ! $payment->isPendingVerification()) {
            throw new DomainException('La transferencia indicada ya fue procesada o no corresponde a este método de pago.');
        }
    }

    /**
     * @return array{path: string, original_name: string, mime: string, size: int, sha256: string}
     */
    private function storeReceipt(Order $order, UploadedFile $receipt): array
    {
        $extension = $receipt->guessExtension() ?: 'bin';
        $filename = bin2hex(random_bytes(16)).'.'.$extension;
        $path = $receipt->storeAs(self::RECEIPT_DIRECTORY.'/'.$order->id, $filename, 'local');

        if (! $path) {
            throw new DomainException('No fue posible guardar el comprobante de la transferencia.');
        }

        return [
            'path' => $path,
            'original_name' => $this->safeOriginalName($receipt),
            'mime' => (string) ($receipt->getMimeType() ?: 'application/octet-stream'),
            'size' => (int) $receipt->getSize(),
            'sha256' => (string) hash_file('sha256', Storage::disk('local')->path($path)),
        ];
    }

    private function safeOriginalName(UploadedFile $receipt): string
    {
        $name = basename($receipt->getClientOriginalName());
        $safe = preg_replace('/[^\pL\pN._ -]+/u', '_', $name) ?: 'comprobante';

        return mb_substr($safe, 0, 180);
    }
}
