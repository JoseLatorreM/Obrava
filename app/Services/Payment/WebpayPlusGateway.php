<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Services\Payment\Contracts\PaymentGateway;
use Transbank\Webpay\Options;
use Transbank\Webpay\WebpayPlus;
use Transbank\Webpay\WebpayPlus\Responses\TransactionStatusResponse;
use Transbank\Webpay\WebpayPlus\Transaction;

class WebpayPlusGateway implements PaymentGateway
{
    public function createTransaction(Order $order, string $returnUrl): array
    {
        // Transbank buy_order limit is 26 alphanumeric/dash chars; append suffix on retries so retries never collide.
        $suffix = substr((string) time(), -4);
        $baseNumber = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $order->number) ?: ('OBR'.$order->id);
        $buyOrder = substr("{$baseNumber}-{$suffix}", 0, 26);
        $sessionId = substr('OBR-'.$order->id.'-'.time(), 0, 61);

        $response = $this->transaction()->create(
            buyOrder: $buyOrder,
            sessionId: $sessionId,
            amount: $order->total,
            returnUrl: $returnUrl,
        );

        return [
            'token' => (string) $response->getToken(),
            'url' => (string) $response->getUrl(),
            'buy_order' => $buyOrder,
        ];
    }

    public function commitTransaction(string $token): array
    {
        $response = $this->transaction()->commit($token);

        return $this->formatStatusResponse($response);
    }

    public function getTransactionStatus(string $token): array
    {
        $response = $this->transaction()->status($token);

        return $this->formatStatusResponse($response);
    }

    public function refundTransaction(string $token, int $amount): array
    {
        $response = $this->transaction()->refund($token, $amount);

        return [
            'type' => $response->getType(),
            'authorization_code' => $response->getAuthorizationCode(),
            'response_code' => $response->getResponseCode(),
            'nullified_amount' => (float) ($response->getNullifiedAmount() ?? 0),
        ];
    }

    private function transaction(): Transaction
    {
        $env = strtolower((string) config('transbank.environment', 'integration'));
        $isProduction = in_array($env, ['production', 'live', 'produccion'], true);

        $commerceCode = $isProduction
            ? (string) config('transbank.commerce_code')
            : (string) config('transbank.commerce_code', WebpayPlus::INTEGRATION_COMMERCE_CODE);

        $apiKey = $isProduction
            ? (string) config('transbank.api_key')
            : (string) config('transbank.api_key', WebpayPlus::INTEGRATION_API_KEY);

        $options = new Options(
            apiKey: $apiKey,
            commerceCode: $commerceCode,
            integrationType: $isProduction ? Options::ENVIRONMENT_PRODUCTION : Options::ENVIRONMENT_INTEGRATION,
            timeout: (int) config('transbank.timeout', 30),
        );

        return new Transaction($options, new LaravelHttpTransbankRequestService);
    }

    /**
     * @return array{
     *   approved: bool,
     *   status: ?string,
     *   response_code: ?int,
     *   authorization_code: ?string,
     *   payment_type_code: ?string,
     *   installments_number: ?int,
     *   card_number: ?string,
     *   amount: int,
     *   buy_order: ?string,
     *   raw: array<string, mixed>
     * }
     */
    private function formatStatusResponse(TransactionStatusResponse $response): array
    {
        $cardDetail = $response->getCardDetail();
        $cardNumber = is_array($cardDetail) && isset($cardDetail['card_number'])
            ? (string) $cardDetail['card_number']
            : null;

        return [
            'approved' => $response->isApproved(),
            'status' => $response->getStatus(),
            'response_code' => $response->getResponseCode(),
            'authorization_code' => $response->getAuthorizationCode(),
            'payment_type_code' => $response->getPaymentTypeCode(),
            'installments_number' => $response->getInstallmentsNumber(),
            'card_number' => $cardNumber,
            'amount' => (int) round((float) ($response->getAmount() ?? 0)),
            'buy_order' => $response->getBuyOrder(),
            'raw' => [
                'vci' => $response->getVci(),
                'status' => $response->getStatus(),
                'response_code' => $response->getResponseCode(),
                'authorization_code' => $response->getAuthorizationCode(),
                'payment_type_code' => $response->getPaymentTypeCode(),
                'accounting_date' => $response->getAccountingDate(),
                'transaction_date' => $response->getTransactionDate(),
                'installments_number' => $response->getInstallmentsNumber(),
                'installments_amount' => $response->getInstallmentsAmount(),
                'amount' => $response->getAmount(),
                'buy_order' => $response->getBuyOrder(),
                'session_id' => $response->getSessionId(),
                'card_detail' => $cardDetail,
            ],
        ];
    }
}
