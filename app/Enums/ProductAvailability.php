<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Disponibilidad pública de un producto.
 *
 * Mientras no exista integración de stock en vivo, la vitrina pública no
 * promete "Disponible": `fromStock()` devuelve siempre "A pedido".
 * "Agotado" queda reservado para una baja explícita.
 */
enum ProductAvailability: string implements HasLabel
{
    case InStock = 'in_stock';
    case OnRequest = 'on_request';
    case OutOfStock = 'out_of_stock';

    /**
     * Sin sincronización de stock en vivo no se promete disponibilidad al
     * público: todo el catálogo se muestra como "A pedido".
     */
    public static function fromStock(?int $stock): self
    {
        return self::OnRequest;
    }

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'Disponible',
            self::OnRequest => 'A pedido',
            self::OutOfStock => 'Agotado',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::InStock => 'success',
            self::OnRequest => 'neutral',
            self::OutOfStock => 'danger',
        };
    }

    public function schemaUrl(): string
    {
        return match ($this) {
            self::InStock => 'https://schema.org/InStock',
            self::OnRequest => 'https://schema.org/BackOrder',
            self::OutOfStock => 'https://schema.org/OutOfStock',
        };
    }
}
