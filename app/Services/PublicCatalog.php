<?php

namespace App\Services;

use App\Models\Product;

class PublicCatalog
{
    /**
     * Productos reservables que necesita el carrito en cualquier página pública.
     * El carrito descarta los ítems guardados cuyo producto no encuentra acá,
     * así que este listado tiene que estar completo en todas las páginas.
     *
     * @return list<array<string, mixed>>
     */
    public function forCart(): array
    {
        return Product::with(['category', 'sizes', 'toppings', 'ingredients', 'allergens'])
            ->where('active', true)
            ->where('is_custom', false)
            ->orderBy('id')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => product_image_url($product->image),
                'category' => $product->category->name,
                'category_slug' => $product->category->slug,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'storage_instructions' => $product->storage_instructions,
                'is_custom' => $product->is_custom,
                'lead_time_hours' => $product->lead_time_hours,
                'sizes' => $product->sizes->map(fn ($size): array => ['id' => $size->id, 'label' => $size->label, 'price' => $size->price])->values()->all(),
                'toppings' => $product->toppings->map(fn ($topping): array => ['id' => $topping->id, 'name' => $topping->name, 'price' => $topping->price])->values()->all(),
                'ingredients' => $product->ingredients->map(fn ($ingredient): array => ['name' => $ingredient->name, 'origin' => $ingredient->origin])->values()->all(),
                'allergens' => $product->allergens->pluck('name')->values()->all(),
            ])
            ->values()
            ->all();
    }
}
