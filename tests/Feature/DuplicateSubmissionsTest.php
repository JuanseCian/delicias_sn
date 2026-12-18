<?php

use App\Models\CakeDesignRequest;
use App\Models\CustomizerOption;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderCalculator;

/**
 * @return array<string, mixed>
 */
function duplicateCheckReservationPayload(string $submissionToken): array
{
    $product = Product::with('sizes')->where('is_custom', false)->where('active', true)->firstOrFail();
    $size = $product->sizes->firstOrFail();
    $date = app(OrderCalculator::class)->minimumDateForItems([
        ['product_id' => $product->id, 'product_size_id' => $size->id, 'quantity' => 1],
    ]);

    return [
        'items' => [['product_id' => $product->id, 'product_size_id' => $size->id, 'quantity' => 1]],
        'customer_name' => 'Ada Lovelace',
        'phone' => '11 1234 5678',
        'whatsapp_consent' => '1',
        'delivery_type' => 'retiro',
        'delivery_date' => $date->format('Y-m-d'),
        'time_slot' => $date->isWeekend() ? '15 a 18 h' : '13 a 15 h',
        'submission_token' => $submissionToken,
    ];
}

/**
 * @return array<string, mixed>
 */
function duplicateCheckCakeDesignPayload(string $submissionToken): array
{
    return [
        'submission_token' => $submissionToken,
        'configuration' => [
            'size_id' => CustomizerOption::where('kind', 'size')->firstOrFail()->id,
            'coverage_id' => CustomizerOption::where('kind', 'coverage')->firstOrFail()->id,
            'color_ids' => [CustomizerOption::where('kind', 'color')->firstOrFail()->id],
            'topping_ids' => [],
        ],
    ];
}

test('the checkout form carries a one-time submission token', function () {
    $this->seed();

    $this->get(route('checkout'))
        ->assertOk()
        ->assertSee('name="submission_token"', false)
        ->assertSee('startOrderSubmission($event)', false)
        ->assertSee('Enviando tu pedido…');
});

test('sending the same order form twice creates a single order', function () {
    $this->seed();
    $payload = duplicateCheckReservationPayload('token-pedido-1');

    $first = $this->post(route('orders.store'), $payload);
    $order = Order::sole();
    $second = $this->post(route('orders.store'), $payload);

    $first->assertRedirect(route('orders.confirmed', $order->access_token));
    $second->assertRedirect(route('orders.confirmed', $order->access_token))
        ->assertSessionHas('order_placed', true);
    expect(Order::count())->toBe(1);
});

test('different order forms create different orders', function () {
    $this->seed();

    $this->post(route('orders.store'), duplicateCheckReservationPayload('token-pedido-1'))->assertSessionHasNoErrors();
    $this->post(route('orders.store'), duplicateCheckReservationPayload('token-pedido-2'))->assertSessionHasNoErrors();

    expect(Order::count())->toBe(2);
});

test('the cart is emptied only right after placing the order', function () {
    $this->seed();
    $this->post(route('orders.store'), duplicateCheckReservationPayload('token-pedido-1'));
    $order = Order::sole();

    $this->get(route('orders.confirmed', $order->access_token))
        ->assertOk()
        ->assertSee('x-init="clearCart()"', false);

    $this->get(route('orders.confirmed', $order->access_token))
        ->assertOk()
        ->assertDontSee('x-init="clearCart()"', false);
});

test('sending the same custom cake design twice saves a single request', function () {
    $this->seed();
    config(['delicias.custom_cakes_enabled' => true]);
    $payload = duplicateCheckCakeDesignPayload('token-diseno-1');

    $first = $this->postJson(route('custom-design-requests.store'), $payload)->assertCreated();
    $this->postJson(route('custom-design-requests.store'), $payload)
        ->assertOk()
        ->assertJsonPath('id', $first->json('id'));

    expect(CakeDesignRequest::count())->toBe(1);
});

test('a new custom cake design saves a new request', function () {
    $this->seed();
    config(['delicias.custom_cakes_enabled' => true]);

    $this->postJson(route('custom-design-requests.store'), duplicateCheckCakeDesignPayload('token-diseno-1'))->assertCreated();
    $this->postJson(route('custom-design-requests.store'), duplicateCheckCakeDesignPayload('token-diseno-2'))->assertCreated();

    expect(CakeDesignRequest::count())->toBe(2);
});
