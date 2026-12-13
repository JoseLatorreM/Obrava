<?php

namespace App\Livewire;

use App\Services\Rfq\PublicRequirementBasket;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class PublicQuoteDrawer extends Component
{
    #[On('quote-add')]
    public function add(int $productId, int $quantity, PublicRequirementBasket $basket): void
    {
        $basket->add($productId, $quantity);
        $this->dispatch('quote-open');
    }

    public function increment(int $productId, PublicRequirementBasket $basket): void
    {
        $basket->increment($productId);
    }

    public function decrement(int $productId, PublicRequirementBasket $basket): void
    {
        $basket->decrement($productId);
    }

    public function remove(int $productId, PublicRequirementBasket $basket): void
    {
        $basket->remove($productId);
    }

    public function clear(PublicRequirementBasket $basket): void
    {
        $basket->clear();
    }

    public function render(PublicRequirementBasket $basket): View
    {
        $lines = $basket->lines();

        return view('livewire.public-quote-drawer', [
            'lines' => $lines,
            'units' => $lines->sum('quantity'),
            'count' => $lines->count(),
            'quoteText' => $lines
                ->map(fn (array $line): string => $line['quantity'].' '.$line['product']->unit.' '.$line['product']->name)
                ->implode("\n"),
        ]);
    }
}
