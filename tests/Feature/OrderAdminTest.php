<?php

use App\Jobs\SendWhatsappMessageJob;
use App\Models\Order;
use App\Models\User;
use App\Models\WhatsappSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Queue;

test('an admin can review and update order status', function () {
    $this->seed();
    $order = Order::create([
        'code' => 'DSN-2026-0099',
        'customer_name' => 'Ada Lovelace',
        'phone' => '11 1234 5678',
        'delivery_type' => 'retiro',
        'delivery_date' => now()->addDays(4),
        'time_slot' => '15 a 18 h',
        'payment_method' => 'transferencia',
        'subtotal' => 30000,
        'deposit' => 15000,
        'status' => Order::STATUS_PENDING,
    ]);
    $admin = User::where('email', 'admin@gmail.com')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('private.orders.index'))
        ->assertOk()
        ->assertSee($order->code)
        ->assertSee('Pendiente');

    $this->actingAs($admin)
        ->patch(route('private.orders.update', $order), ['status' => Order::STATUS_DELIVERED])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe(Order::STATUS_DELIVERED);
});

test('marking a consented order as delivered queues one review invitation', function () {
    $this->seed();
    $order = Order::create([
        'code' => 'DSN-2026-0100',
        'customer_name' => 'Ada Lovelace',
        'phone' => '11 1234 5678',
        'delivery_type' => 'retiro',
        'delivery_date' => now()->addDays(4),
        'time_slot' => '15 a 18 h',
        'payment_method' => 'transferencia',
        'subtotal' => 30000,
        'deposit' => 15000,
        'status' => Order::STATUS_PENDING,
        'whatsapp_consent_at' => now(),
    ]);
    $admin = User::where('email', 'admin@gmail.com')->firstOrFail();

    WhatsappSetting::put('global_enabled', true);
    Queue::fake();

    $this->actingAs($admin)
        ->patch(route('private.orders.update', $order), ['status' => Order::STATUS_DELIVERED])
        ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'quedó en cola'));

    expect($order->fresh()->review_invite_sent_at)->toBeNull();
    Queue::assertPushed(SendWhatsappMessageJob::class, 1);

    $this->actingAs($admin)
        ->patch(route('private.orders.update', $order), ['status' => Order::STATUS_DELIVERED])
        ->assertSessionHas('status', 'Estado del pedido actualizado.');

    Queue::assertPushed(SendWhatsappMessageJob::class, 1);
});

function createAdminListOrder(string $code, string $status, int $subtotal, int $discount = 0): Order
{
    return Order::create([
        'code' => $code,
        'customer_name' => 'Cliente '.$code,
        'phone' => '11 1234 5678',
        'delivery_type' => 'retiro',
        'delivery_date' => now()->addDays(4),
        'time_slot' => '15 a 18 h',
        'payment_method' => 'whatsapp',
        'subtotal' => $subtotal,
        'discount' => $discount,
        'deposit' => (int) ceil(($subtotal - $discount) / 2),
        'status' => $status,
    ]);
}

test('an admin can see only the orders of one status', function (string $status, string $expectedCode) {
    $this->seed();
    createAdminListOrder('DSN-2026-0201', Order::STATUS_PENDING, 10000);
    createAdminListOrder('DSN-2026-0202', Order::STATUS_DELIVERED, 20000);
    createAdminListOrder('DSN-2026-0203', Order::STATUS_CANCELLED, 30000);
    $admin = User::where('email', 'admin@gmail.com')->firstOrFail();

    $response = $this->actingAs($admin)->get(route('private.orders.index', ['estado' => $status]))->assertOk();

    $response->assertSee($expectedCode)
        ->assertViewHas('orders', fn ($orders) => $orders->pluck('code')->all() === [$expectedCode]);
})->with([
    'pending' => [Order::STATUS_PENDING, 'DSN-2026-0201'],
    'delivered' => [Order::STATUS_DELIVERED, 'DSN-2026-0202'],
    'cancelled' => [Order::STATUS_CANCELLED, 'DSN-2026-0203'],
]);

test('the order tabs count every status and the total leaves cancelled money out', function () {
    $this->seed();
    createAdminListOrder('DSN-2026-0201', Order::STATUS_PENDING, 10000);
    createAdminListOrder('DSN-2026-0202', Order::STATUS_PENDING, 5000, discount: 1000);
    createAdminListOrder('DSN-2026-0203', Order::STATUS_DELIVERED, 20000);
    createAdminListOrder('DSN-2026-0204', Order::STATUS_CANCELLED, 30000);
    $admin = User::where('email', 'admin@gmail.com')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('private.orders.index'))
        ->assertOk()
        ->assertViewHas('orders', fn ($orders) => $orders->count() === 4)
        ->assertViewHas('statusTabs', fn (array $tabs) => expect(array_map(fn (array $tab): array => Arr::only($tab, ['label', 'count', 'amount', 'active']), $tabs))->toBe([
            ['label' => 'Pendientes', 'count' => 2, 'amount' => 14000, 'active' => false],
            ['label' => 'Entregados', 'count' => 1, 'amount' => 20000, 'active' => false],
            ['label' => 'Cancelados', 'count' => 1, 'amount' => 30000, 'active' => false],
            ['label' => 'Todos', 'count' => 4, 'amount' => 34000, 'active' => true],
        ]) !== null);
});

test('an unknown status filter shows every order', function () {
    $this->seed();
    createAdminListOrder('DSN-2026-0201', Order::STATUS_PENDING, 10000);
    createAdminListOrder('DSN-2026-0202', Order::STATUS_CANCELLED, 20000);

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->get(route('private.orders.index', ['estado' => 'cualquiera']))
        ->assertOk()
        ->assertViewHas('selectedStatus', null)
        ->assertViewHas('orders', fn ($orders) => $orders->count() === 2);
});

test('changing an order status returns to the same filtered list', function () {
    $this->seed();
    $order = createAdminListOrder('DSN-2026-0201', Order::STATUS_PENDING, 10000);
    $pendingList = route('private.orders.index', ['estado' => Order::STATUS_PENDING]);

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->from($pendingList)
        ->patch(route('private.orders.update', $order), ['status' => Order::STATUS_CANCELLED])
        ->assertRedirect($pendingList);

    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED);
});
