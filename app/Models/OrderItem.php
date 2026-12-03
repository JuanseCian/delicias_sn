<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['order_id', 'product_id', 'product_size_id', 'product_color_id', 'quantity', 'unit_price', 'note'])]
class OrderItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsTo<ProductSize, $this> */
    public function size(): BelongsTo
    {
        return $this->belongsTo(ProductSize::class, 'product_size_id');
    }

    /** @return BelongsTo<ProductColor, $this> */
    public function color(): BelongsTo
    {
        return $this->belongsTo(ProductColor::class, 'product_color_id');
    }

    /** @return HasMany<OrderItemTopping, $this> */
    public function toppings(): HasMany
    {
        return $this->hasMany(OrderItemTopping::class);
    }

    /**
     * Detalle del ítem para mostrar: tamaño, color y toppings elegidos.
     */
    public function optionsLabel(): string
    {
        return collect([
            $this->size?->label,
            $this->color?->name,
            $this->toppings->isNotEmpty() ? 'Con '.$this->toppings->pluck('name')->join(', ', ' y ') : null,
        ])->filter()->join(' · ');
    }
}
