<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class AddToCartButton extends Component
{
    public int $productId;

    public int $quantity = 1;

    public bool $compact = false;

    public string $variant = 'primary';

    public bool $added = false;

    public function add(CartService $cart): void
    {
        $product = Product::where('is_active', true)->find($this->productId);

        if (! $product) {
            return;
        }

        $cart->add($product, max(1, $this->quantity));
        $this->added = true;
        $this->dispatch('cart-updated');
    }

    public function render(): View
    {
        return view('livewire.add-to-cart-button');
    }
}
