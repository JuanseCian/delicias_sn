<?php

namespace App\Services;

use App\Models\DiscountCode;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductSize;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class OrderCalculator
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, array{product: Product, size: ProductSize, color: ?ProductColor, quantity: int, note: ?string, unit_price: int, total: int}>
     */
    public function resolveItems(array $items): Collection
    {
        return collect($items)->map(function (array $item): array {
            $productId = $item['product_id'] ?? null;
            $productSizeId = $item['product_size_id'] ?? null;
            $product = Product::with('category')
                ->where('active', true)
                ->where('is_custom', false)
                ->find($productId);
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

            $quantity = (int) $item['quantity'];

            return [
                'product' => $product,
                'size' => $size,
                'color' => $color,
                'quantity' => $quantity,
                'note' => $item['note'] ?? null,
                'unit_price' => $size->price,
                'total' => $size->price * $quantity,
            ];
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function minimumDateForItems(array $items): CarbonImmutable
    {
        $leadTimeHours = $this->resolveItems($items)
            ->map(fn (array $item): int => $item['product']->lead_time_hours)
            ->max() ?? 0;
        $leadTimeHours = max(48, $leadTimeHours);

        $date = CarbonImmutable::now()->addHours($leadTimeHours)->startOfDay();

        return $date;
    }

    /**
     * Busca un código de descuento y verifica que aplique al subtotal.
     * Con $lockForUpdate bloquea la fila para que el límite de usos no se supere en pedidos simultáneos.
     *
     * @throws ValidationException
     */
    public function resolveDiscountCode(?string $code, int $subtotal, bool $lockForUpdate = false): ?DiscountCode
    {
        if (blank($code)) {
            return null;
        }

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
     * @param  Collection<int, array{product: Product, size: ProductSize, color: ?ProductColor, quantity: int, note: ?string, unit_price: int, total: int}>  $items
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
