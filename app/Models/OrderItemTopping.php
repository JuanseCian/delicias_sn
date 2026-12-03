<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Copia del topping elegido al momento del pedido: conserva nombre y precio
 * aunque después se edite o se quite el topping del producto.
 */
#[Fillable(['order_item_id', 'product_topping_id', 'name', 'price'])]
class OrderItemTopping extends Model
{
    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
