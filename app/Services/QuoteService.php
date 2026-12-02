<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Mail\QuoteCreatedMail;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Quote;
use App\Settings\SiteSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class QuoteService
{
    /**
     * @param  array<string, mixed>  $customerData
     */
    public function createFromCart(Cart $cart, array $customerData, ?int $userId = null): Quote
    {
        $cart->loadMissing('items.product');
        $taxRate = app(SiteSettings::class)->tax_rate;

        $quote = DB::transaction(function () use ($cart, $customerData, $userId, $taxRate): Quote {
            $quote = Quote::create([
                'user_id' => $userId,
                'status' => QuoteStatus::Nueva,
                'customer_type' => $customerData['customer_type'],
                'customer_name' => $customerData['customer_name'],
                'customer_email' => $customerData['customer_email'],
                'customer_phone' => $customerData['customer_phone'] ?? null,
                'customer_rut' => $customerData['customer_rut'] ?? null,
                'business_name' => $customerData['business_name'] ?? null,
                'business_activity' => $customerData['business_activity'] ?? null,
                'delivery_method' => $customerData['delivery_method'],
                'shipping_address' => $customerData['shipping_address'] ?? null,
                'notes' => $customerData['notes'] ?? null,
                'valid_until' => now()->addDays(15)->toDateString(),
            ]);

            foreach ($cart->items as $item) {
                if (! $item->product || ! $item->product->is_active) {
                    continue;
                }

                $unitPrice = $item->product->price;
                $quote->items()->create([
                    'product_id' => $item->product_id,
                    'sku' => $item->product->sku,
                    'name' => $item->product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $item->quantity,
                    'line_total' => $unitPrice * $item->quantity,
                ]);
            }

            $quote->recalculateTotals($taxRate);

            return $quote->fresh('items');
        });

        Mail::to($quote->customer_email)->send(new QuoteCreatedMail($quote));

        $salesEmail = app(SiteSettings::class)->sales_email;
        if ($salesEmail && $salesEmail !== $quote->customer_email) {
            Mail::to($salesEmail)->send(new QuoteCreatedMail($quote, isInternal: true));
        }

        return $quote;
    }

    public function convertToOrder(Quote $quote): Order
    {
        if ($quote->order) {
            return $quote->order;
        }

        return DB::transaction(function () use ($quote): Order {
            $quote->loadMissing('items');

            $order = Order::create([
                'user_id' => $quote->user_id,
                'quote_id' => $quote->id,
                'status' => OrderStatus::PendientePago,
                'customer_type' => $quote->customer_type,
                'customer_name' => $quote->customer_name,
                'customer_email' => $quote->customer_email,
                'customer_phone' => $quote->customer_phone,
                'customer_rut' => $quote->customer_rut,
                'business_name' => $quote->business_name,
                'business_activity' => $quote->business_activity,
                'delivery_method' => $quote->delivery_method,
                'shipping_address' => $quote->shipping_address,
                'notes' => $quote->notes,
                'subtotal' => $quote->subtotal,
                'tax' => $quote->tax,
                'shipping_cost' => $quote->shipping_cost,
                'total' => $quote->total,
            ]);

            foreach ($quote->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'sku' => $item->sku,
                    'name' => $item->name,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'line_total' => $item->line_total,
                ]);
            }

            $quote->update([
                'status' => QuoteStatus::Aceptada,
                'order_id' => $order->id,
            ]);

            return $order->fresh('items');
        });
    }

    public function downloadPdf(Quote $quote): Response
    {
        $quote->loadMissing('items');
        $settings = app(SiteSettings::class);

        $pdf = Pdf::loadView('cotizacion.pdf', [
            'quote' => $quote,
            'settings' => $settings,
        ]);

        return $pdf->download("OBRAVA-{$quote->number}.pdf");
    }
}
