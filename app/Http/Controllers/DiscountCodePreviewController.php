<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreviewDiscountCodeRequest;
use App\Services\OrderCalculator;
use Illuminate\Http\JsonResponse;

class DiscountCodePreviewController extends Controller
{
    /**
     * Valida un código contra el carrito actual sin crear el pedido.
     * El descuento definitivo se recalcula al confirmar la reserva.
     */
    public function __invoke(PreviewDiscountCodeRequest $request, OrderCalculator $calculator): JsonResponse
    {
        $items = $calculator->resolveItems($request->validated('items'));
        $discountCode = $calculator->resolveDiscountCode($request->validated('code'), (int) $items->sum('total'));

        return response()->json([
            'code' => $discountCode->code,
            'label' => $discountCode->label(),
            'type' => $discountCode->type,
            'value' => $discountCode->value,
            'minimum_subtotal' => $discountCode->minimum_subtotal,
            'totals' => $calculator->totals($items, $discountCode),
        ]);
    }
}
