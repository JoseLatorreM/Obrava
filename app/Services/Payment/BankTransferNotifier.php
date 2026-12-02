<?php

namespace App\Services\Payment;

use App\Enums\UserRole;
use App\Filament\Resources\OrderResource;
use App\Mail\BankTransferDeclaredMail;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Settings\SiteSettings;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Mail;

/**
 * Avisa al equipo cuando un cliente declara una transferencia:
 * correo operativo con comprobante + notificación en la campana del panel.
 */
class BankTransferNotifier
{
    private const PANEL_ROLES = [
        UserRole::Admin,
        UserRole::Finanzas,
        UserRole::Supervisor,
    ];

    public function __construct(
        private readonly SiteSettings $settings,
        private readonly AuditLogger $audit,
    ) {}

    public function declared(Payment $payment): void
    {
        $payment->loadMissing('order');

        $this->sendEmail($payment);
        $this->sendPanelNotification($payment);
    }

    private function sendEmail(Payment $payment): void
    {
        $recipient = trim($this->settings->bank_transfer_email) !== ''
            ? $this->settings->bank_transfer_email
            : $this->settings->sales_email;

        if ($recipient === '') {
            return;
        }

        try {
            Mail::to($recipient)->send(new BankTransferDeclaredMail($payment, $payment->order));
        } catch (\Throwable $exception) {
            $this->audit->log(
                eventType: 'payment.bank_transfer_notification_failed',
                auditable: $payment->order,
                reason: $exception->getMessage(),
                companyId: $payment->order->company_id,
            );
        }
    }

    private function sendPanelNotification(Payment $payment): void
    {
        $order = $payment->order;
        $recipients = User::query()
            ->whereIn('role', array_map(fn (UserRole $role): string => $role->value, self::PANEL_ROLES))
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        try {
            Notification::make()
                ->title('Transferencia declarada')
                ->body($this->message($payment))
                ->icon('heroicon-o-banknotes')
                ->iconColor('warning')
                ->actions([
                    Action::make('review')
                        ->label('Revisar orden')
                        ->url(OrderResource::getUrl('edit', ['record' => $order]))
                        ->markAsRead(),
                ])
                ->sendToDatabase($recipients);
        } catch (\Throwable $exception) {
            $this->audit->log(
                eventType: 'payment.bank_transfer_panel_notification_failed',
                auditable: $order,
                reason: $exception->getMessage(),
                companyId: $order->company_id,
            );
        }
    }

    private function message(Payment $payment): string
    {
        $order = $payment->order;
        $company = $order->business_name ?: $order->customer_name;

        return sprintf(
            '%s declaró $%s para la orden %s. Revisa el comprobante y confirma la recepción.',
            $company,
            number_format($payment->amount, 0, ',', '.'),
            $order->number,
        );
    }
}
