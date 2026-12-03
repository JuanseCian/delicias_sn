<?php

namespace App\Http\Controllers;

use App\Models\DiscountCode;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DiscountCodeAdminController extends Controller
{
    public function index(): View
    {
        return view('private.discount-codes.index', [
            'discountCodes' => DiscountCode::query()
                ->withCount('orders')
                ->withCount(['orders as redemptions_count' => fn ($query) => $query->where('status', '!=', Order::STATUS_CANCELLED)])
                ->withSum(['orders as discounted_total' => fn ($query) => $query->where('status', '!=', Order::STATUS_CANCELLED)], 'discount')
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['code' => DiscountCode::normalize((string) $request->input('code'))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('discount_codes', 'code')],
            'description' => ['nullable', 'string', 'max:160'],
            'type' => ['required', Rule::in([DiscountCode::TYPE_PERCENTAGE, DiscountCode::TYPE_FIXED])],
            'value' => [
                'required',
                'integer',
                'min:1',
                Rule::when($request->input('type') === DiscountCode::TYPE_PERCENTAGE, ['max:100'], ['max:10000000']),
            ],
            'minimum_subtotal' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ], [
            'code.required' => 'Escribí el código que van a usar tus clientes.',
            'code.regex' => 'El código solo puede tener letras, números, guiones y guiones bajos, sin espacios.',
            'code.unique' => 'Ya existe un código con ese nombre.',
            'value.required' => 'Indicá el valor del descuento.',
            'value.min' => 'El descuento tiene que ser mayor a cero.',
            'value.max' => 'El porcentaje no puede superar el 100%.',
            'ends_on.after_or_equal' => 'La fecha de fin tiene que ser igual o posterior a la de inicio.',
        ]);

        DiscountCode::create([
            ...$data,
            'minimum_subtotal' => $data['minimum_subtotal'] ?? 0,
            'active' => true,
        ]);

        return to_route('private.discount-codes.index')->with('status', 'Código de descuento creado.');
    }

    public function update(DiscountCode $discountCode): RedirectResponse
    {
        $discountCode->update(['active' => ! $discountCode->active]);

        return back()->with('status', $discountCode->active ? 'Código activado.' : 'Código pausado: ya no se puede usar en nuevos pedidos.');
    }

    public function destroy(DiscountCode $discountCode): RedirectResponse
    {
        if ($discountCode->orders()->exists()) {
            throw ValidationException::withMessages([
                'discount_code' => 'Este código ya se usó en pedidos. Pausalo en lugar de eliminarlo para conservar el historial.',
            ]);
        }

        $discountCode->delete();

        return to_route('private.discount-codes.index')->with('status', 'Código eliminado.');
    }
}
