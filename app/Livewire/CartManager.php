<?php

namespace App\Livewire;

use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CartManager extends Component
{
    public function increment(int $productId, CartService $cart): void
    {
        $current = $cart->current(false);
        $item = $current?->items->firstWhere('product_id', $productId);
        if ($item) {
            $cart->updateQuantity($productId, $item->quantity + 1);
            $this->dispatch('cart-updated');
        }
    }

    public function decrement(int $productId, CartService $cart): void
    {
        $current = $cart->current(false);
        $item = $current?->items->firstWhere('product_id', $productId);
        if ($item) {
            $cart->updateQuantity($productId, $item->quantity - 1);
            $this->dispatch('cart-updated');
        }
    }

    public function remove(int $productId, CartService $cart): void
    {
        $cart->remove($productId);
        $this->dispatch('cart-updated');
    }

    public function clear(CartService $cart): void
    {
        $cart->clear();
        $this->dispatch('cart-updated');
    }

    public function render(CartService $cart): View
    {
        $current = $cart->current(false);

        return view('livewire.cart-manager', [
            'items' => $current?->items ?? collect(),
            'totals' => $cart->totals($current),
        ]);
    }
}
