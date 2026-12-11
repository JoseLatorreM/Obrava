<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Disponibilidad pública de un producto. Se deriva de la mejor oferta:
 * stock confirmado > 0 = disponible; sin stock confirmado o 0 = a pedido.
 * "Agotado" queda reservado para una baja explícita.
 */
enum ProductAvailability: string implements HasLabel
{
    case InStock = 'in_stock';
    case OnRequest = 'on_request';
    case OutOfStock = 'out_of_stock';

    public static function fromStock(?int $stock): self
    {
        return $stock !== null && $stock > 0 ? self::InStock : self::OnRequest;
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
