<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DiscountCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['code', 'description', 'type', 'value', 'minimum_subtotal', 'max_uses', 'starts_on', 'ends_on', 'active'])]
class DiscountCode extends Model
{
    /** @use HasFactory<DiscountCodeFactory> */
    use HasFactory;

    public const TYPE_PERCENTAGE = 'porcentaje';

    public const TYPE_FIXED = 'monto_fijo';

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'minimum_subtotal' => 'integer',
            'max_uses' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'active' => 'boolean',
        ];
    }

    public static function normalize(string $code): string
    {
        return Str::upper(trim($code));
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Pedidos no cancelados que usaron este código.
     */
    public function redemptionsCount(): int
    {
        return $this->orders()->where('status', '!=', Order::STATUS_CANCELLED)->count();
    }

    /**
     * Devuelve el motivo por el que el código no aplica a esta compra, o null si aplica.
     */
    public function rejectionReasonFor(int $subtotal, ?int $redemptionsCount = null): ?string
    {
        $today = CarbonImmutable::today();

        if (! $this->active) {
            return 'Este código de descuento no está disponible.';
        }

        if ($this->starts_on && $today->lessThan($this->starts_on)) {
            return 'Este código todavía no está vigente.';
        }

        if ($this->ends_on && $today->greaterThan($this->ends_on)) {
            return 'Este código de descuento ya venció.';
        }

        if ($this->max_uses !== null && ($redemptionsCount ?? $this->redemptionsCount()) >= $this->max_uses) {
            return 'Este código ya alcanzó su límite de usos.';
        }

        if ($subtotal < $this->minimum_subtotal) {
            return 'Este código aplica a compras desde '.format_price($this->minimum_subtotal).'.';
        }

        return null;
    }

    /**
     * Monto a descontar sobre el subtotal, nunca mayor que el subtotal.
     */
    public function discountFor(int $subtotal): int
    {
        $discount = $this->type === self::TYPE_PERCENTAGE
            ? intdiv($subtotal * min($this->value, 100), 100)
            : $this->value;

        return min($discount, $subtotal);
    }

    public function label(): string
    {
        return $this->type === self::TYPE_PERCENTAGE
            ? $this->value.'% off'
            : format_price($this->value).' off';
    }
}
