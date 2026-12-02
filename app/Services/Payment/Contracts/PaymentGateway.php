<?php

namespace App\Services\Payment\Contracts;

use App\Models\Order;

interface PaymentGateway
{
    /**
     * @return array{token: string, url: string, buy_order: string}
     */
    public function createTransaction(Order $order, string $returnUrl): array;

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
    public function commitTransaction(string $token): array;

    /**
     * @return array<string, mixed>
     */
    public function getTransactionStatus(string $token): array;

    /**
     * @return array{type: ?string, authorization_code: ?string, response_code: ?int, nullified_amount: float}
     */
    public function refundTransaction(string $token, int $amount): array;
}
