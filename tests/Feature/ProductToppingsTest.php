<?php

use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\OrderItemTopping;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductTopping;
use App\Models\User;
use App\Services\OrderCalculator;

/**
 * @param  array<int, array<string, mixed>>  $toppings
 * @return array<string, mixed>
 */
function productUpdatePayloadWithToppings(Product $product, ProductSize $size, array $toppings): array
{
    return [
        'category_id' => $product->category_id,
        'name' => $product->name,
        'description' => $product->description,
        'storage_instructions' => $product->storage_instructions,
        'active' => 1,
        'sizes' => [['id' => $size->id, 'label' => $size->label, 'price' => $size->price]],
        'toppings' => $toppings,
    ];
}

/**
 * @param  list<int>  $toppingIds
 * @return array<string, mixed>
 */
function reservationPayloadWithToppings(Product $product, ProductSize $size, array $toppingIds, int $quantity = 1): array
{
    $date = app(OrderCalculator::class)->minimumDateForItems([
        ['product_id' => $product->id, 'product_size_id' => $size->id, 'quantity' => $quantity],
    ]);

    return [
        'items' => [[
            'product_id' => $product->id,
            'product_size_id' => $size->id,
            'topping_ids' => $toppingIds,
            'quantity' => $quantity,
        ]],
        'customer_name' => 'Ada Lovelace',
        'phone' => '11 1234 5678',
        'whatsapp_consent' => '1',
        'delivery_type' => 'retiro',
        'delivery_date' => $date->format('Y-m-d'),
        'time_slot' => $date->isWeekend() ? '15 a 18 h' : '13 a 15 h',
    ];
}

test('an admin can add, edit and remove toppings of a product', function () {
    $this->seed();
    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
    $product = Product::where('is_custom', false)->with('sizes')->firstOrFail();
    $size = $product->sizes->firstOrFail();

    $this->put(route('private.products.update', $product), productUpdatePayloadWithToppings($product, $size, [
        ['id' => '', 'name' => 'Frutillas frescas', 'price' => 2500],
        ['id' => '', 'name' => 'Vela de cumpleaños', 'price' => 0],
    ]))->assertRedirect(route('private.products.edit', $product));

    expect($product->toppings()->get(['name', 'price', 'sort_order'])->toArray())->toBe([
        ['name' => 'Frutillas frescas', 'price' => 2500, 'sort_order' => 0],
        ['name' => 'Vela de cumpleaños', 'price' => 0, 'sort_order' => 1],
    ]);

    $strawberries = $product->toppings()->where('name', 'Frutillas frescas')->sole();

    $this->put(route('private.products.update', $product), productUpdatePayloadWithToppings($product, $size, [
        ['id' => $strawberries->id, 'name' => 'Frutillas', 'price' => 3000],
    ]))->assertRedirect(route('private.products.edit', $product));

    expect($product->toppings()->get(['id', 'name', 'price'])->toArray())->toBe([
        ['id' => $strawberries->id, 'name' => 'Frutillas', 'price' => 3000],
    ]);
});

test('an admin cannot save a topping with a negative price', function () {
    $this->seed();
    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
    $product = Product::where('is_custom', false)->with('sizes')->firstOrFail();

    $this->put(route('private.products.update', $product), productUpdatePayloadWithToppings($product, $product->sizes->firstOrFail(), [
        ['id' => '', 'name' => 'Frutillas', 'price' => -1],
    ]))->assertSessionHasErrors(['toppings.0.price' => 'El precio del topping no puede ser negativo.']);

    expect($product->toppings()->count())->toBe(0);
});

test('the product page offers its toppings', function () {
    $this->seed();
    $product = Product::where('is_custom', false)->where('active', true)->firstOrFail();
    $product->toppings()->create(['name' => 'Frutillas frescas', 'price' => 2500]);

    $this->get(route('catalog.products.show', $product->slug))
        ->assertOk()
        ->assertSee('Sumale toppings')
        ->assertSee('Frutillas frescas')
        ->assertSee('+ '.format_price(2500));
});

test('a reservation charges the chosen toppings on every unit and keeps a copy of them', function () {
    $this->seed();
    $product = Product::where('is_custom', false)->where('active', true)->with('sizes')->firstOrFail();
    $size = $product->sizes->firstOrFail();
    $strawberries = $product->toppings()->create(['name' => 'Frutillas', 'price' => 2500]);
    $product->toppings()->create(['name' => 'Dulce de leche', 'price' => 1500]);

    $this->post(route('orders.store'), reservationPayloadWithToppings($product, $size, [$strawberries->id], quantity: 2))
        ->assertSessionHasNoErrors();

    $order = Order::with('items.toppings')->sole();
    $item = $order->items->sole();
    expect($item->unit_price)->toBe($size->price + 2500)
        ->and($order->subtotal)->toBe(($size->price + 2500) * 2)
        ->and($order->deposit)->toBe((int) ceil(($size->price + 2500) * 2 / 2))
        ->and($item->toppings->map->only(['product_topping_id', 'name', 'price'])->all())->toBe([
            ['product_topping_id' => $strawberries->id, 'name' => 'Frutillas', 'price' => 2500],
        ]);

    $this->get(route('orders.confirmed', $order->access_token))
        ->assertOk()
        ->assertSee(urlencode('Con Frutillas'), false);

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->get(route('private.orders.index'))
        ->assertSee('Con Frutillas');
});

test('a reservation rejects a topping that belongs to another product', function () {
    $this->seed();
    [$product, $otherProduct] = Product::where('is_custom', false)->where('active', true)->with('sizes')->take(2)->get()->all();
    $foreignTopping = $otherProduct->toppings()->create(['name' => 'Frutillas', 'price' => 2500]);

    $this->post(route('orders.store'), reservationPayloadWithToppings($product, $product->sizes->firstOrFail(), [$foreignTopping->id]))
        ->assertSessionHasErrors(['items' => 'Uno de los toppings elegidos para '.$product->name.' ya no está disponible. Volvé a agregarlo al carrito.']);

    expect(Order::count())->toBe(0);
});

test('removing a topping from a product keeps the orders that already include it', function () {
    $this->seed();
    $product = Product::where('is_custom', false)->where('active', true)->with('sizes')->firstOrFail();
    $size = $product->sizes->firstOrFail();
    $strawberries = $product->toppings()->create(['name' => 'Frutillas', 'price' => 2500]);
    $this->post(route('orders.store'), reservationPayloadWithToppings($product, $size, [$strawberries->id]))
        ->assertSessionHasNoErrors();

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->put(route('private.products.update', $product), productUpdatePayloadWithToppings($product, $size, []))
        ->assertRedirect(route('private.products.edit', $product));

    expect(ProductTopping::find($strawberries->id))->toBeNull()
        ->and(OrderItemTopping::sole()->only(['product_topping_id', 'name', 'price']))->toBe([
            'product_topping_id' => null,
            'name' => 'Frutillas',
            'price' => 2500,
        ])
        ->and(Order::sole()->subtotal)->toBe($size->price + 2500);
});

test('discount previews include the price of the chosen toppings', function () {
    $this->seed();
    $product = Product::where('is_custom', false)->where('active', true)->with('sizes')->firstOrFail();
    $size = $product->sizes->firstOrFail();
    $strawberries = $product->toppings()->create(['name' => 'Frutillas', 'price' => 2500]);
    DiscountCode::factory()->percentage(10)->create(['code' => 'DIEZ']);

    $this->postJson(route('discount-codes.preview'), [
        'code' => 'DIEZ',
        'items' => [['product_id' => $product->id, 'product_size_id' => $size->id, 'topping_ids' => [$strawberries->id], 'quantity' => 1]],
    ])
        ->assertOk()
        ->assertJsonPath('totals.subtotal', $size->price + 2500)
        ->assertJsonPath('totals.discount', intdiv(($size->price + 2500) * 10, 100));
});
