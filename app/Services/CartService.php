<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class CartService
{
    private const SESSION_KEY = 'obrava_cart_token';

    public function current(bool $create = true): ?Cart
    {
        $user = Auth::user();
        $token = Session::get(self::SESSION_KEY);

        $sessionCart = $token ? Cart::where('token', $token)->first() : null;

        if ($user instanceof User) {
            $userCart = Cart::where('user_id', $user->id)->first();

            if ($sessionCart && $userCart && $sessionCart->id !== $userCart->id) {
                $this->merge($sessionCart, $userCart);
                $sessionCart->delete();
                Session::put(self::SESSION_KEY, $userCart->token);

                return $userCart->load('items.product.images');
            }

            if ($sessionCart && ! $userCart) {
                $sessionCart->update(['user_id' => $user->id]);

                return $sessionCart->load('items.product.images');
            }

            if ($userCart) {
                Session::put(self::SESSION_KEY, $userCart->token);

                return $userCart->load('items.product.images');
            }

            if (! $create) {
                return null;
            }

            $cart = Cart::create([
                'token' => (string) Str::uuid(),
                'user_id' => $user->id,
            ]);
            Session::put(self::SESSION_KEY, $cart->token);

            return $cart->load('items.product.images');
        }

        if ($sessionCart) {
            return $sessionCart->load('items.product.images');
        }

        if (! $create) {
            return null;
        }

        $cart = Cart::create([
            'token' => (string) Str::uuid(),
        ]);
        Session::put(self::SESSION_KEY, $cart->token);

        return $cart->load('items.product.images');
    }

    public function add(Product $product, int $quantity = 1): Cart
    {
        $cart = $this->current(true);
        $quantity = max(1, $quantity);

        $item = $cart->items()->where('product_id', $product->id)->first();

        if ($item) {
            $item->increment('quantity', $quantity);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
            ]);
        }

        return $cart->fresh('items.product.images');
    }

    public function updateQuantity(int $productId, int $quantity): void
    {
        $cart = $this->current(false);
        if (! $cart) {
            return;
        }

        if ($quantity <= 0) {
            $cart->items()->where('product_id', $productId)->delete();

            return;
        }

        $cart->items()->where('product_id', $productId)->update(['quantity' => $quantity]);
    }

    public function remove(int $productId): void
    {
        $cart = $this->current(false);
        if (! $cart) {
            return;
        }

        $cart->items()->where('product_id', $productId)->delete();
    }

    public function clear(): void
    {
        $cart = $this->current(false);
        if ($cart) {
            $cart->items()->delete();
        }
    }

    public function itemCount(): int
    {
        $cart = $this->current(false);

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    /**
     * @return array{subtotal: int, tax: int, total: int, tax_rate: int, count: int}
     */
    public function totals(?Cart $cart = null): array
    {
        $cart ??= $this->current(false);
        $taxRate = app(SiteSettings::class)->tax_rate;

        if (! $cart) {
            return [
                'subtotal' => 0,
                'tax' => 0,
                'total' => 0,
                'tax_rate' => $taxRate,
                'count' => 0,
            ];
        }

        $cart->loadMissing('items.product');

        $total = 0;
        $count = 0;
        foreach ($cart->items as $item) {
            if ($item->product && $item->product->is_active) {
                $total += $item->product->price * $item->quantity;
                $count += $item->quantity;
            }
        }

        $subtotal = (int) round($total / (1 + ($taxRate / 100)));
        $tax = $total - $subtotal;

        return [
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'tax_rate' => $taxRate,
            'count' => $count,
        ];
    }

    private function merge(Cart $from, Cart $to): void
    {
        foreach ($from->items as $item) {
            $existing = $to->items()->where('product_id', $item->product_id)->first();
            if ($existing) {
                $existing->increment('quantity', $item->quantity);
            } else {
                $to->items()->create([
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                ]);
            }
        }
    }
}
