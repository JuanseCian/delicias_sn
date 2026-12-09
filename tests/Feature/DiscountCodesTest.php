<?php

use App\Models\Category;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\User;
use App\Services\OrderCalculator;

/**
 * @return array{product: Product, size: ProductSize}
 */
function seededReservableProduct(): array
{
    test()->seed();
    $product = Product::with('sizes')->where('is_custom', false)->where('active', true)->firstOrFail();

    return ['product' => $product, 'size' => $product->sizes->firstOrFail()];
}

/**
 * @return array{product: Product, size: ProductSize}
 */
function seededBudinProduct(): array
{
    test()->seed();
    $category = Category::create([
        'name' => 'Budines',
        'slug' => 'budines',
        'lead_time_hours' => 48,
        'order' => 7,
    ]);
    $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Budín de limón',
        'slug' => 'budin-de-limon-test',
        'short_description' => 'Budín artesanal.',
        'description' => 'Budín artesanal de limón.',
        'image' => null,
        'storage_instructions' => 'Conservar en un lugar fresco.',
        'active' => true,
        'is_custom' => false,
    ]);
    $size = $product->sizes()->create(['label' => 'Unidad', 'price' => 12000]);

    return ['product' => $product, 'size' => $size];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function discountedReservationPayload(Product $product, ProductSize $size, int $quantity, array $overrides = []): array
{
    $date = app(OrderCalculator::class)->minimumDateForItems([
        ['product_id' => $product->id, 'product_size_id' => $size->id, 'quantity' => $quantity],
    ]);

    return [
        'items' => [['product_id' => $product->id, 'product_size_id' => $size->id, 'quantity' => $quantity]],
        'customer_name' => 'Ada Lovelace',
        'phone' => '11 1234 5678',
        'whatsapp_consent' => '1',
        'delivery_type' => 'retiro',
        'delivery_date' => $date->format('Y-m-d'),
        'time_slot' => $date->isWeekend() ? '15 a 18 h' : '13 a 15 h',
        ...$overrides,
    ];
}

test('a reservation with a percentage code stores the discount and charges the deposit on the discounted total', function () {
    ['product' => $product, 'size' => $size] = seededReservableProduct();
    $discountCode = DiscountCode::factory()->percentage(20)->create(['code' => 'CUMPLE20']);
    $subtotal = $size->price * 4;
    $expectedDiscount = intdiv($subtotal * 20, 100);

    $this->post(route('orders.store'), discountedReservationPayload($product, $size, 4, ['discount_code' => ' cumple20 ']))
        ->assertSessionHasNoErrors();

    $order = Order::sole();
    expect($order->subtotal)->toBe($subtotal)
        ->and($order->discount)->toBe($expectedDiscount)
        ->and($order->discount_code_id)->toBe($discountCode->id)
        ->and($order->discount_code)->toBe('CUMPLE20')
        ->and($order->total)->toBe($subtotal - $expectedDiscount)
        ->and($order->deposit)->toBe((int) ceil(($subtotal - $expectedDiscount) / 2));

    $this->get(route('orders.confirmed', $order->access_token))
        ->assertOk()
        ->assertSee('data-amount="'.$order->total.'"', false)
        ->assertSee(urlencode('Descuento (CUMPLE20)'), false);
});

test('a fixed amount code never discounts more than the subtotal', function () {
    ['product' => $product, 'size' => $size] = seededReservableProduct();
    DiscountCode::factory()->fixed($size->price * 10)->create(['code' => 'GIGANTE']);

    $this->post(route('orders.store'), discountedReservationPayload($product, $size, 1, ['discount_code' => 'GIGANTE']))
        ->assertSessionHasNoErrors();

    $order = Order::sole();
    expect($order->discount)->toBe($size->price)
        ->and($order->total)->toBe(0)
        ->and($order->deposit)->toBe(0);
});

test('a discount preview rejects carts containing budines', function () {
    ['product' => $product, 'size' => $size] = seededBudinProduct();
    DiscountCode::factory()->fixed(1000)->create(['code' => 'MENOSMIL']);

    $this->postJson(route('discount-codes.preview'), [
        'code' => 'MENOSMIL',
        'items' => [['product_id' => $product->id, 'product_size_id' => $size->id, 'quantity' => 1]],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['discount_code' => 'Los cupones de descuento no aplican a los budines.']);
});

test('a reservation with budines rejects a discount code without creating the order', function () {
    ['product' => $product, 'size' => $size] = seededBudinProduct();
    DiscountCode::factory()->fixed(1000)->create(['code' => 'MENOSMIL']);

    $this->from(route('checkout'))
        ->post(route('orders.store'), discountedReservationPayload($product, $size, 1, ['discount_code' => 'MENOSMIL']))
        ->assertRedirect(route('checkout'))
        ->assertSessionHasErrors(['discount_code' => 'Los cupones de descuento no aplican a los budines.']);

    expect(Order::count())->toBe(0);
});

test('a reservation is rejected when the discount code cannot be applied', function (Closure $createCode, string $message) {
    ['product' => $product, 'size' => $size] = seededReservableProduct();
    $createCode($size->price);

    $this->from(route('checkout'))
        ->post(route('orders.store'), discountedReservationPayload($product, $size, 1, ['discount_code' => 'PROMO']))
        ->assertRedirect(route('checkout'))
        ->assertSessionHasErrors(['discount_code' => $message]);

    expect(Order::count())->toBe(0);
})->with([
    'unknown code' => [fn (int $price) => null, 'No encontramos ese código de descuento.'],
    'paused code' => [fn (int $price) => DiscountCode::factory()->inactive()->create(['code' => 'PROMO']), 'Este código de descuento no está disponible.'],
    'expired code' => [fn (int $price) => DiscountCode::factory()->expired()->create(['code' => 'PROMO']), 'Este código de descuento ya venció.'],
    'code not yet valid' => [fn (int $price) => DiscountCode::factory()->create(['code' => 'PROMO', 'starts_on' => now()->addDay()->toDateString()]), 'Este código todavía no está vigente.'],
]);

test('a code below its minimum subtotal names the minimum in the error', function () {
    ['product' => $product, 'size' => $size] = seededReservableProduct();
    DiscountCode::factory()->withMinimumSubtotal($size->price + 1)->create(['code' => 'MAYORISTA']);

    $this->post(route('orders.store'), discountedReservationPayload($product, $size, 1, ['discount_code' => 'MAYORISTA']))
        ->assertSessionHasErrors(['discount_code' => 'Este código aplica a compras desde '.format_price($size->price + 1).'.']);
});

test('a code stops working once it reaches its usage limit, ignoring cancelled orders', function () {
    ['product' => $product, 'size' => $size] = seededReservableProduct();
    DiscountCode::factory()->limitedTo(1)->create(['code' => 'UNICO']);
    $payload = discountedReservationPayload($product, $size, 1, ['discount_code' => 'UNICO']);

    $this->post(route('orders.store'), $payload)->assertSessionHasNoErrors();
    $this->post(route('orders.store'), $payload)
        ->assertSessionHasErrors(['discount_code' => 'Este código ya alcanzó su límite de usos.']);

    Order::sole()->update(['status' => Order::STATUS_CANCELLED]);

    $this->post(route('orders.store'), $payload)->assertSessionHasNoErrors();
    expect(Order::count())->toBe(2);
});

test('the checkout can preview a discount code against the cart', function () {
    ['product' => $product, 'size' => $size] = seededReservableProduct();
    DiscountCode::factory()->fixed(1000)->create(['code' => 'MENOSMIL']);
    $items = [['product_id' => $product->id, 'product_size_id' => $size->id, 'quantity' => 2]];

    $this->postJson(route('discount-codes.preview'), ['code' => 'menosmil', 'items' => $items])
        ->assertOk()
        ->assertJsonPath('code', 'MENOSMIL')
        ->assertJsonPath('type', DiscountCode::TYPE_FIXED)
        ->assertJsonPath('totals.subtotal', $size->price * 2)
        ->assertJsonPath('totals.discount', min(1000, $size->price * 2))
        ->assertJsonPath('totals.total', $size->price * 2 - min(1000, $size->price * 2));

    $this->postJson(route('discount-codes.preview'), ['code' => 'NOEXISTE', 'items' => $items])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['discount_code' => 'No encontramos ese código de descuento.']);
});

test('discount code previews are rate limited', function () {
    $this->seed();

    foreach (range(1, 10) as $attempt) {
        $this->postJson(route('discount-codes.preview'), ['code' => 'X'.$attempt, 'items' => []]);
    }

    $this->postJson(route('discount-codes.preview'), ['code' => 'OTRO', 'items' => []])
        ->assertTooManyRequests();
});

test('guests cannot manage discount codes', function () {
    $this->get(route('private.discount-codes.index'))->assertRedirect(route('login'));
    $this->post(route('private.discount-codes.store'), ['code' => 'HACK', 'type' => DiscountCode::TYPE_PERCENTAGE, 'value' => 100])
        ->assertRedirect(route('login'));

    expect(DiscountCode::count())->toBe(0);
});

test('an admin can create a discount code', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('private.discount-codes.store'), [
            'code' => ' evento-empresa ',
            'description' => 'Catering fin de año',
            'type' => DiscountCode::TYPE_PERCENTAGE,
            'value' => 15,
            'minimum_subtotal' => 80000,
            'max_uses' => 3,
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
        ])
        ->assertRedirect(route('private.discount-codes.index'));

    $discountCode = DiscountCode::sole();
    expect($discountCode->code)->toBe('EVENTO-EMPRESA')
        ->and($discountCode->value)->toBe(15)
        ->and($discountCode->minimum_subtotal)->toBe(80000)
        ->and($discountCode->max_uses)->toBe(3)
        ->and($discountCode->ends_on->toDateString())->toBe('2026-12-31')
        ->and($discountCode->active)->toBeTrue();

    $this->get(route('private.discount-codes.index'))
        ->assertOk()
        ->assertSee('EVENTO-EMPRESA')
        ->assertSee('15% off');
});

test('an admin cannot create an invalid discount code', function (array $overrides, string $field, string $message) {
    DiscountCode::factory()->create(['code' => 'REPETIDO']);

    $this->actingAs(User::factory()->create())
        ->post(route('private.discount-codes.store'), [
            'code' => 'NUEVO',
            'type' => DiscountCode::TYPE_PERCENTAGE,
            'value' => 10,
            ...$overrides,
        ])
        ->assertSessionHasErrors([$field => $message]);

    expect(DiscountCode::count())->toBe(1);
})->with([
    'percentage above 100' => [['value' => 101], 'value', 'El porcentaje no puede superar el 100%.'],
    'duplicated code ignoring case' => [['code' => 'repetido'], 'code', 'Ya existe un código con ese nombre.'],
    'code with spaces' => [['code' => 'DOS PALABRAS'], 'code', 'El código solo puede tener letras, números, guiones y guiones bajos, sin espacios.'],
    'end before start' => [['starts_on' => '2026-12-10', 'ends_on' => '2026-12-01'], 'ends_on', 'La fecha de fin tiene que ser igual o posterior a la de inicio.'],
]);

test('a fixed amount code may exceed 100', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('private.discount-codes.store'), ['code' => 'MIL', 'type' => DiscountCode::TYPE_FIXED, 'value' => 1000])
        ->assertSessionHasNoErrors();

    expect(DiscountCode::sole()->value)->toBe(1000);
});

test('an admin can pause and reactivate a discount code', function () {
    $discountCode = DiscountCode::factory()->create();
    $admin = User::factory()->create();

    $this->actingAs($admin)->patch(route('private.discount-codes.update', $discountCode))->assertRedirect();
    expect($discountCode->fresh()->active)->toBeFalse();

    $this->actingAs($admin)->patch(route('private.discount-codes.update', $discountCode))->assertRedirect();
    expect($discountCode->fresh()->active)->toBeTrue();
});

test('an unused discount code can be deleted but a used one is kept', function () {
    ['product' => $product, 'size' => $size] = seededReservableProduct();
    $admin = User::factory()->create();
    $unused = DiscountCode::factory()->create();
    $used = DiscountCode::factory()->create(['code' => 'USADO']);
    $this->post(route('orders.store'), discountedReservationPayload($product, $size, 1, ['discount_code' => 'USADO']))
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)->delete(route('private.discount-codes.destroy', $unused))
        ->assertRedirect(route('private.discount-codes.index'));
    $this->actingAs($admin)->delete(route('private.discount-codes.destroy', $used))
        ->assertSessionHasErrors('discount_code');

    expect(DiscountCode::pluck('code')->all())->toBe(['USADO']);
});
