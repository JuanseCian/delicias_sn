<?php

namespace App\Services;

use App\Models\DiscountCode;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductSize;
use App\Models\ProductTopping;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class OrderCalculator
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, array{product: Product, size: ProductSize, color: ?ProductColor, toppings: EloquentCollection<int, ProductTopping>, quantity: int, note: ?string, unit_price: int, total: int}>
     */
    public function resolveItems(array $items): Collection
    {
        return collect($items)->map(function (array $item): array {
            $productId = $item['product_id'] ?? null;
            $productSizeId = $item['product_size_id'] ?? null;
            $product = Product::with('category')
                ->where('active', true)
                ->where('is_custom', false)
                ->whereKey($productId)
                ->first();
            $size = ProductSize::query()
                ->where('id', $productSizeId)
                ->where('product_id', $productId)
                ->first();
            $color = ! empty($item['color_id'])
                ? ProductColor::query()->where('id', $item['color_id'])->where('product_id', $productId)->first()
                : null;

            if (! $product || ! $size || (! empty($item['color_id']) && ! $color)) {
                throw ValidationException::withMessages([
                    'items' => 'Uno de los productos elegidos ya no está disponible.',
                ]);
            }

            $toppingIds = array_values(array_unique(array_map(intval(...), (array) ($item['topping_ids'] ?? []))));
            $toppings = ProductTopping::query()
                ->where('product_id', $product->id)
                ->whereIn('id', $toppingIds)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($toppings->count() !== count($toppingIds)) {
                throw ValidationException::withMessages([
                    'items' => 'Uno de los toppings elegidos para '.$product->name.' ya no está disponible. Volvé a agregarlo al carrito.',
                ]);
            }

            $quantity = (int) $item['quantity'];
            $unitPrice = $size->price + (int) $toppings->sum('price');

            return [
                'product' => $product,
                'size' => $size,
                'color' => $color,
                'toppings' => $toppings,
                'quantity' => $quantity,
                'note' => $item['note'] ?? null,
                'unit_price' => $unitPrice,
                'total' => $unitPrice * $quantity,
            ];
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function minimumDateForItems(array $items): CarbonImmutable
    {
        return $this->minimumDateForResolvedItems($this->resolveItems($items));
    }

    /**
     * @param  Collection<int, array{product: Product}>  $items
     */
    public function minimumDateForResolvedItems(Collection $items): CarbonImmutable
    {
        $leadTimeHours = $items
            ->map(fn (array $item): int => $item['product']->lead_time_hours)
            ->max() ?? 0;
        $leadTimeHours = max(48, $leadTimeHours);

        $date = CarbonImmutable::now()->addHours($leadTimeHours)->startOfDay();

        return $date;
    }

    /**
     * @param  Collection<int, array{product: Product}>  $items
     */
    public function hasPanDulceProduct(Collection $items): bool
    {
        return $items->contains(
            fn (array $item): bool => str_contains(
                mb_strtolower($item['product']->name),
                'pan dulce',
            ),
        );
    }

    public function isPanDulceDate(CarbonImmutable $date): bool
    {
        return $date->month === 12 && in_array($date->day, [24, 29], true);
    }

    /**
     * Busca un código de descuento y verifica que aplique al carrito.
     * Con $lockForUpdate bloquea la fila para que el límite de usos no se supere en pedidos simultáneos.
     *
     * @param  Collection<int, array{product: Product, size: ProductSize, color: ?ProductColor, toppings: EloquentCollection<int, ProductTopping>, quantity: int, note: ?string, unit_price: int, total: int}>  $items
     *
     * @throws ValidationException
     */
    public function resolveDiscountCode(?string $code, Collection $items, bool $lockForUpdate = false): ?DiscountCode
    {
        if (blank($code)) {
            return null;
        }

        if ($items->contains(fn (array $item): bool => $item['product']->category->slug === 'budines')) {
            throw ValidationException::withMessages([
                'discount_code' => 'Los cupones de descuento no aplican a los budines.',
            ]);
        }

        $subtotal = (int) $items->sum('total');
        $discountCode = DiscountCode::query()
            ->where('code', DiscountCode::normalize($code))
            ->when($lockForUpdate, fn ($query) => $query->lockForUpdate())
            ->first();

        $reason = $discountCode
            ? $discountCode->rejectionReasonFor($subtotal)
            : 'No encontramos ese código de descuento.';

        if ($reason !== null) {
            throw ValidationException::withMessages(['discount_code' => $reason]);
        }

        return $discountCode;
    }

    /**
     * @param  Collection<int, array{product: Product, size: ProductSize, color: ?ProductColor, toppings: EloquentCollection<int, ProductTopping>, quantity: int, note: ?string, unit_price: int, total: int}>  $items
     * @return array{subtotal: int, discount: int, total: int, deposit: int, balance: int}
     */
    public function totals(Collection $items, ?DiscountCode $discountCode = null): array
    {
        $subtotal = (int) $items->sum('total');
        $discount = $discountCode?->discountFor($subtotal) ?? 0;
        $total = $subtotal - $discount;
        $deposit = (int) ceil($total / 2);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'deposit' => $deposit,
            'balance' => $total - $deposit,
        ];
    }
}
