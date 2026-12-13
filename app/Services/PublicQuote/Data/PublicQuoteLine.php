<?php

namespace App\Services\PublicQuote\Data;

final readonly class PublicQuoteLine
{
    public function __construct(
        public string $description,
        public ?int $quantity,
        public string $unit,
        public ?string $sku = null,
        public ?int $unitPrice = null,
        public bool $inCatalog = false,
        public bool $available = false,
        public ?string $imageUrl = null,
        public ?int $productId = null,
    ) {}

    public function quantityLabel(): string
    {
        return $this->quantity !== null ? (string) $this->quantity : 'A confirmar';
    }

    public function lineTotal(): ?int
    {
        if ($this->unitPrice === null || $this->quantity === null) {
            return null;
        }

        return $this->unitPrice * $this->quantity;
    }

    public function availabilityLabel(): string
    {
        if (! $this->inCatalog) {
            return 'A confirmar por ventas';
        }

        return $this->available
            ? 'Disponibilidad referencial'
            : 'Sujeto a confirmación';
    }

    /**
     * @return array{
     *     description: string,
     *     quantity: ?int,
     *     unit: string,
     *     sku: ?string,
     *     unit_price: ?int,
     *     in_catalog: bool,
     *     available: bool,
     *     product_id: ?int
     * }
     */
    public function toArray(): array
    {
        return [
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'sku' => $this->sku,
            'unit_price' => $this->unitPrice,
            'in_catalog' => $this->inCatalog,
            'available' => $this->available,
            'image_url' => $this->imageUrl,
            'product_id' => $this->productId,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $quantity = $data['quantity'] ?? null;
        $quantity = is_numeric($quantity) && (int) $quantity > 0 ? (int) $quantity : null;

        $unitPrice = $data['unit_price'] ?? null;
        $unitPrice = is_numeric($unitPrice) && (int) $unitPrice > 0 ? (int) $unitPrice : null;

        $productId = $data['product_id'] ?? null;
        $productId = is_numeric($productId) && (int) $productId > 0 ? (int) $productId : null;

        return new self(
            description: (string) ($data['description'] ?? 'Producto a confirmar'),
            quantity: $quantity,
            unit: (string) ($data['unit'] ?? 'unidad'),
            sku: isset($data['sku']) ? (string) $data['sku'] : null,
            unitPrice: $unitPrice,
            inCatalog: (bool) ($data['in_catalog'] ?? false),
            available: (bool) ($data['available'] ?? false),
            imageUrl: isset($data['image_url']) ? (string) $data['image_url'] : null,
            productId: $productId,
        );
    }
}
