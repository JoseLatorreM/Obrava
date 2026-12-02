<?php

namespace App\Filament\Resources\OrderResource\Actions;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payment\BankTransferService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;

/**
 * Acciones administrativas del pago por transferencia bancaria.
 */
class BankTransferActions
{
    public static function confirm(): Action
    {
        return Action::make('confirmBankTransfer')
            ->label('Confirmar transferencia')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->visible(fn (Order $record): bool => self::canVerify($record))
            ->requiresConfirmation()
            ->modalHeading('Confirmar recepción de transferencia')
            ->modalDescription('La orden quedará pagada, se auditará el evento y se emitirá el DTE si la emisión automática está configurada.')
            ->action(function (Order $record, BankTransferService $transfers): void {
                $payment = self::pendingPayment($record);

                if (! $payment) {
                    Notification::make()
                        ->title('No hay una transferencia pendiente de validación')
                        ->warning()
                        ->send();

                    return;
                }

                try {
                    $transfers->approve($payment, (int) auth()->id());

                    Notification::make()
                        ->title("Transferencia confirmada · Orden {$record->number}")
                        ->body('La orden quedó pagada y el evento fue auditado.')
                        ->success()
                        ->send();
                } catch (\Throwable $exception) {
                    Notification::make()
                        ->title('No se pudo confirmar la transferencia')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function reject(): Action
    {
        return Action::make('rejectBankTransfer')
            ->label('Rechazar transferencia')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Order $record): bool => self::canVerify($record))
            ->schema([
                Textarea::make('reason')
                    ->label('Motivo del rechazo')
                    ->helperText('El cliente verá este motivo en el portal y podrá enviar un nuevo comprobante.')
                    ->required()
                    ->minLength(5)
                    ->rows(3),
            ])
            ->action(function (Order $record, array $data, BankTransferService $transfers): void {
                $payment = self::pendingPayment($record);

                if (! $payment) {
                    Notification::make()
                        ->title('No hay una transferencia pendiente de validación')
                        ->warning()
                        ->send();

                    return;
                }

                try {
                    $transfers->reject($payment, (string) $data['reason'], (int) auth()->id());

                    Notification::make()
                        ->title("Transferencia rechazada · Orden {$record->number}")
                        ->body('El cliente podrá declarar nuevamente el pago.')
                        ->success()
                        ->send();
                } catch (\Throwable $exception) {
                    Notification::make()
                        ->title('No se pudo rechazar la transferencia')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function viewReceipt(): Action
    {
        return Action::make('viewTransferReceipt')
            ->label('Ver comprobante')
            ->icon('heroicon-o-document-magnifying-glass')
            ->color('gray')
            ->visible(fn (Order $record): bool => $record->payments()
                ->where('gateway', Payment::GATEWAY_BANK_TRANSFER)
                ->whereNotNull('receipt_path')
                ->exists())
            ->url(
                fn (Order $record): string => route(
                    'payments.receipt',
                    $record->payments()
                        ->where('gateway', Payment::GATEWAY_BANK_TRANSFER)
                        ->whereNotNull('receipt_path')
                        ->latest()
                        ->firstOrFail()
                ),
                shouldOpenInNewTab: true,
            );
    }

    private static function canVerify(Order $record): bool
    {
        return (bool) auth()->user()?->role?->canManageDte()
            && self::pendingPayment($record) !== null;
    }

    private static function pendingPayment(Order $record): ?Payment
    {
        return $record->payments()
            ->where('gateway', Payment::GATEWAY_BANK_TRANSFER)
            ->where('status', Payment::STATUS_PENDING_VERIFICATION)
            ->latest()
            ->first();
    }
}
