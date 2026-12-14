<?php

namespace App\Console\Commands;

use App\Services\Payment\LaravelHttpTransbankRequestService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;
use Transbank\Webpay\Options;
use Transbank\Webpay\WebpayPlus;
use Transbank\Webpay\WebpayPlus\Responses\TransactionStatusResponse;
use Transbank\Webpay\WebpayPlus\Transaction;

/**
 * Pruebas de Webpay Plus contra el ambiente de integración.
 *
 * Usa solo las credenciales públicas de integración y nunca toca
 * WEBPAY_ENABLED ni las credenciales productivas de la aplicación.
 */
class WebpaySandboxCommand extends Command
{
    protected $signature = 'obrava:webpay-sandbox
                            {action=create : create, commit, status o refund}
                            {--token= : Token de la transacción}
                            {--amount=1000 : Monto en CLP}
                            {--return-url=https://obrava.cl/up : URL de retorno}
                            {--buy-order= : Orden de compra personalizada}';

    protected $description = 'Crea y confirma transacciones Webpay Plus de integración para validar con Transbank';

    public function handle(): int
    {
        $action = strtolower((string) $this->argument('action'));

        return match ($action) {
            'create' => $this->createTransaction(),
            'commit' => $this->commitTransaction(),
            'status' => $this->statusTransaction(),
            'refund' => $this->refundTransaction(),
            default => $this->invalidAction($action),
        };
    }

    private function createTransaction(): int
    {
        $amount = max(50, (int) $this->option('amount'));
        $returnUrl = trim((string) $this->option('return-url'));

        if (! filter_var($returnUrl, FILTER_VALIDATE_URL) || ! str_starts_with($returnUrl, 'https://')) {
            $this->error('La URL de retorno debe ser HTTPS y válida.');

            return self::FAILURE;
        }

        $buyOrder = trim((string) $this->option('buy-order'));

        if ($buyOrder === '') {
            $buyOrder = 'SBX'.now()->format('ymdHis').random_int(10, 99);
        }

        $buyOrder = substr($buyOrder, 0, 26);
        $sessionId = substr('SBX-'.Str::uuid(), 0, 61);

        try {
            $response = $this->transaction()->create(
                buyOrder: $buyOrder,
                sessionId: $sessionId,
                amount: $amount,
                returnUrl: $returnUrl,
            );
        } catch (Throwable $exception) {
            $this->error('No se pudo crear la transacción: '.$exception->getMessage());

            return self::FAILURE;
        }

        $data = [
            'buy_order' => $buyOrder,
            'session_id' => $sessionId,
            'amount' => $amount,
            'return_url' => $returnUrl,
            'token' => (string) $response->getToken(),
            'url' => (string) $response->getUrl(),
        ];

        $this->record('create', $data);
        $this->info('Transacción de integración creada.');
        $this->table(['Dato', 'Valor'], [
            ['Orden de compra', $data['buy_order']],
            ['Monto', '$'.number_format($amount, 0, ',', '.')],
            ['Token', $data['token']],
            ['URL Webpay', $data['url']],
            ['URL de retorno', $returnUrl],
        ]);

        $this->line('');
        $this->line('1. Abre la URL Webpay en el navegador.');
        $this->line('2. Paga con la tarjeta de prueba según el caso:');
        $this->line('   - Aprobado: VISA 4051 8856 0044 6623, CVV 123');
        $this->line('   - Rechazado: Mastercard 5186 0595 5959 0568, CVV 123');
        $this->line('   - Autenticación: RUT 11.111.111-1, clave 123');
        $this->line('3. Vuelve y confirma con:');
        $this->line("   php artisan obrava:webpay-sandbox commit --token='{$data['token']}'");
        $this->line('');
        $this->line('Para anulación o timeout: no ejecutes commit; guarda la captura de pantalla.');

        return self::SUCCESS;
    }

    private function commitTransaction(): int
    {
        $token = trim((string) $this->option('token'));

        if ($token === '') {
            $this->error('Falta --token.');

            return self::FAILURE;
        }

        try {
            $response = $this->transaction()->commit($token);
        } catch (Throwable $exception) {
            $this->error('No se pudo confirmar la transacción: '.$exception->getMessage());

            return self::FAILURE;
        }

        return $this->printResult('commit', $token, $response);
    }

    private function statusTransaction(): int
    {
        $token = trim((string) $this->option('token'));

        if ($token === '') {
            $this->error('Falta --token.');

            return self::FAILURE;
        }

        try {
            $response = $this->transaction()->status($token);
        } catch (Throwable $exception) {
            $this->error('No se pudo consultar la transacción: '.$exception->getMessage());

            return self::FAILURE;
        }

        return $this->printResult('status', $token, $response);
    }

    private function refundTransaction(): int
    {
        $token = trim((string) $this->option('token'));
        $amount = max(1, (int) $this->option('amount'));

        if ($token === '') {
            $this->error('Falta --token.');

            return self::FAILURE;
        }

        try {
            $response = $this->transaction()->refund($token, $amount);
        } catch (Throwable $exception) {
            $this->error('No se pudo anular la transacción: '.$exception->getMessage());

            return self::FAILURE;
        }

        $data = [
            'type' => $response->getType(),
            'authorization_code' => $response->getAuthorizationCode(),
            'response_code' => $response->getResponseCode(),
            'nullified_amount' => (float) ($response->getNullifiedAmount() ?? 0),
        ];

        $this->record('refund', ['token' => $token, 'amount' => $amount, 'result' => $data]);
        $this->info('Anulación solicitada.');
        $this->table(['Dato', 'Valor'], [
            ['Tipo', $data['type'] ?? '—'],
            ['Código de autorización', $data['authorization_code'] ?? '—'],
            ['Código de respuesta', $data['response_code'] ?? '—'],
            ['Monto anulado', '$'.number_format($data['nullified_amount'], 0, ',', '.')],
        ]);

        return self::SUCCESS;
    }

    private function printResult(string $action, string $token, TransactionStatusResponse $response): int
    {
        $card = $response->getCardDetail();
        $cardNumber = is_array($card) && isset($card['card_number']) ? (string) $card['card_number'] : '—';

        $data = [
            'token' => $token,
            'approved' => $response->isApproved(),
            'status' => $response->getStatus(),
            'response_code' => $response->getResponseCode(),
            'authorization_code' => $response->getAuthorizationCode(),
            'amount' => (int) round((float) ($response->getAmount() ?? 0)),
            'buy_order' => $response->getBuyOrder(),
            'payment_type_code' => $response->getPaymentTypeCode(),
            'installments_number' => $response->getInstallmentsNumber(),
            'card_number' => $cardNumber,
        ];

        $this->record($action, $data);
        $this->info($response->isApproved() ? 'Pago aprobado.' : 'Pago rechazado.');
        $this->table(['Dato', 'Valor'], [
            ['Orden de compra', $data['buy_order'] ?? '—'],
            ['Estado', $data['status'] ?? '—'],
            ['Código de respuesta', $data['response_code'] ?? '—'],
            ['Código de autorización', $data['authorization_code'] ?? '—'],
            ['Monto', '$'.number_format((int) $data['amount'], 0, ',', '.')],
            ['Tipo de pago', $data['payment_type_code'] ?? '—'],
            ['Cuotas', $data['installments_number'] ?? '—'],
            ['Tarjeta', $cardNumber],
        ]);

        return $response->isApproved() ? self::SUCCESS : self::FAILURE;
    }

    private function transaction(): Transaction
    {
        $options = new Options(
            apiKey: WebpayPlus::INTEGRATION_API_KEY,
            commerceCode: WebpayPlus::INTEGRATION_COMMERCE_CODE,
            integrationType: Options::ENVIRONMENT_INTEGRATION,
            timeout: 30,
        );

        return new Transaction($options, new LaravelHttpTransbankRequestService);
    }

    private function record(string $action, array $data): void
    {
        $directory = storage_path('app/private/webpay-sandbox');
        File::ensureDirectoryExists($directory);

        File::append(
            $directory.'/'.now()->format('Y-m-d').'.jsonl',
            json_encode([
                'at' => now()->toIso8601String(),
                'action' => $action,
                'environment' => 'integration',
                ...$data,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL,
        );
    }

    private function invalidAction(string $action): int
    {
        $this->error("Acción no válida: {$action}. Usa create, commit, status o refund.");

        return self::FAILURE;
    }
}
