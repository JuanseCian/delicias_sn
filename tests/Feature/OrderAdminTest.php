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

test('the order tabs count every status without showing amounts', function () {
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
        ->assertViewHas('statusTabs', fn (array $tabs) => expect(array_map(fn (array $tab): array => Arr::only($tab, ['label', 'count', 'active']), $tabs))->toBe([
            ['label' => 'Pendientes', 'count' => 2, 'active' => false],
            ['label' => 'Entregados', 'count' => 1, 'active' => false],
            ['label' => 'Cancelados', 'count' => 1, 'active' => false],
            ['label' => 'Todos', 'count' => 4, 'active' => true],
        ]) !== null)
        ->assertViewHas('statusTabs', fn (array $tabs) => collect($tabs)->every(fn (array $tab) => ! array_key_exists('amount', $tab)));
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

test('an admin can search orders by code, name or phone', function (string $search, string $expectedCode) {
    $this->seed();
    createAdminListOrder('DSN-2026-0301', Order::STATUS_PENDING, 10000)->update(['customer_name' => 'Ada Lovelace', 'phone' => '336 401-2851']);
    createAdminListOrder('DSN-2026-0302', Order::STATUS_PENDING, 10000)->update(['customer_name' => 'Grace Hopper', 'phone' => '11 5555 0000']);

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->get(route('private.orders.index', ['q' => $search]))
        ->assertOk()
        ->assertViewHas('orders', fn ($orders) => $orders->pluck('code')->all() === [$expectedCode]);
})->with([
    'order code' => ['0302', 'DSN-2026-0302'],
    'customer name' => ['lovelace', 'DSN-2026-0301'],
    'phone typed without spaces' => ['3364012851', 'DSN-2026-0301'],
]);

test('the upcoming delivery dates are offered as filters with their order count', function () {
    $this->travelTo(now(config('delicias.timezone'))->setTime(12, 0));
    $this->seed();
    $today = now(config('delicias.timezone'))->startOfDay();
    createAdminListOrder('DSN-2026-0401', Order::STATUS_PENDING, 10000)->update(['delivery_date' => $today->copy()->subDay()]);
    createAdminListOrder('DSN-2026-0402', Order::STATUS_PENDING, 10000)->update(['delivery_date' => $today]);
    createAdminListOrder('DSN-2026-0403', Order::STATUS_PENDING, 10000)->update(['delivery_date' => $today->copy()->addDays(3)]);
    createAdminListOrder('DSN-2026-0404', Order::STATUS_DELIVERED, 10000)->update(['delivery_date' => $today->copy()->addDays(3)]);
    $admin = User::where('email', 'admin@gmail.com')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('private.orders.index'))
        ->assertOk()
        ->assertViewHas('deliveryDates', fn (array $dates) => expect(array_map(fn (array $date): array => Arr::only($date, ['date', 'label', 'count']), $dates))->toBe([
            ['date' => $today->toDateString(), 'label' => 'Hoy', 'count' => 1],
            ['date' => $today->copy()->addDays(3)->toDateString(), 'label' => ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'][$today->copy()->addDays(3)->dayOfWeek].' '.$today->copy()->addDays(3)->day, 'count' => 2],
        ]) !== null);

    $this->actingAs($admin)
        ->get(route('private.orders.index', ['estado' => Order::STATUS_PENDING]))
        ->assertViewHas('deliveryDates', fn (array $dates) => array_column($dates, 'count') === [1, 1]);
});

test('there are no date filters when nothing is left to deliver', function () {
    $this->seed();
    createAdminListOrder('DSN-2026-0451', Order::STATUS_DELIVERED, 10000)->update(['delivery_date' => now()->subDays(3)]);

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->get(route('private.orders.index'))
        ->assertOk()
        ->assertViewHas('deliveryDates', [])
        ->assertDontSee('aria-label="Filtrar por fecha de entrega"', false);
});

test('an admin can see only the orders of one delivery date', function () {
    $this->seed();
    $date = now()->addDays(4)->startOfDay();
    createAdminListOrder('DSN-2026-0461', Order::STATUS_PENDING, 10000)->update(['delivery_date' => $date]);
    createAdminListOrder('DSN-2026-0462', Order::STATUS_PENDING, 10000)->update(['delivery_date' => $date->copy()->addDay()]);
    $admin = User::where('email', 'admin@gmail.com')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('private.orders.index', ['fecha' => $date->toDateString()]))
        ->assertOk()
        ->assertViewHas('orders', fn ($orders) => $orders->pluck('code')->all() === ['DSN-2026-0461']);

    $this->actingAs($admin)
        ->get(route('private.orders.index', ['fecha' => '2026-02-30']))
        ->assertOk()
        ->assertViewHas('orders', fn ($orders) => $orders->count() === 2);
});
test('orders are listed by delivery: upcoming first, then past ones, by time slot', function () {
    $this->travelTo(now(config('delicias.timezone'))->setTime(12, 0));
    $this->seed();
    $today = now(config('delicias.timezone'))->startOfDay();
    createAdminListOrder('DSN-2026-0501', Order::STATUS_DELIVERED, 10000)->update(['delivery_date' => $today->copy()->subDays(10)]);
    createAdminListOrder('DSN-2026-0502', Order::STATUS_PENDING, 10000)->update(['delivery_date' => $today->copy()->addDays(2), 'time_slot' => '15 a 18 h']);
    createAdminListOrder('DSN-2026-0503', Order::STATUS_PENDING, 10000)->update(['delivery_date' => $today->copy()->addDays(2), 'time_slot' => '9 a 12 h']);
    createAdminListOrder('DSN-2026-0504', Order::STATUS_PENDING, 10000)->update(['delivery_date' => $today]);
    createAdminListOrder('DSN-2026-0505', Order::STATUS_DELIVERED, 10000)->update(['delivery_date' => $today->copy()->subDays(2)]);

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->get(route('private.orders.index'))
        ->assertOk()
        ->assertViewHas('orders', fn ($orders) => $orders->pluck('code')->all() === ['DSN-2026-0504', 'DSN-2026-0503', 'DSN-2026-0502', 'DSN-2026-0505', 'DSN-2026-0501']);
});

test('the status tabs count only the orders that match the search and keep it in their links', function () {
    $this->seed();
    createAdminListOrder('DSN-2026-0601', Order::STATUS_PENDING, 10000)->update(['customer_name' => 'Ada Lovelace']);
    createAdminListOrder('DSN-2026-0602', Order::STATUS_DELIVERED, 20000)->update(['customer_name' => 'Ada Lovelace']);
    createAdminListOrder('DSN-2026-0603', Order::STATUS_PENDING, 30000)->update(['customer_name' => 'Grace Hopper']);

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->get(route('private.orders.index', ['q' => 'Ada']))
        ->assertOk()
        ->assertViewHas('statusTabs', function (array $tabs): bool {
            expect(array_map(fn (array $tab): array => Arr::only($tab, ['label', 'count']), $tabs))->toBe([
                ['label' => 'Pendientes', 'count' => 1],
                ['label' => 'Entregados', 'count' => 1],
                ['label' => 'Cancelados', 'count' => 0],
                ['label' => 'Todos', 'count' => 2],
            ])->and($tabs[0]['url'])->toBe(route('private.orders.index', ['q' => 'Ada', 'estado' => Order::STATUS_PENDING]));

            return true;
        });
});

test('the order list is paginated', function () {
    $this->seed();
    foreach (range(1, 17) as $number) {
        createAdminListOrder(sprintf('DSN-2026-%04d', 700 + $number), Order::STATUS_PENDING, 10000);
    }
    $admin = User::where('email', 'admin@gmail.com')->firstOrFail();

    $this->actingAs($admin)->get(route('private.orders.index'))
        ->assertOk()
        ->assertSee('17 pedidos')
        ->assertSee('mostrando 1–15')
        ->assertSee('Página 1 de 2');

    $this->actingAs($admin)->get(route('private.orders.index', ['page' => 2]))
        ->assertOk()
        ->assertViewHas('orders', fn ($orders) => $orders->count() === 2);
});

test('each order shows its total, deposit and balance due', function () {
    $this->seed();
    createAdminListOrder('DSN-2026-0801', Order::STATUS_PENDING, 30000, discount: 5000);

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->get(route('private.orders.index'))
        ->assertOk()
        ->assertSeeInOrder(['Desc.', format_price(5000), 'Total', format_price(25000), 'Seña', format_price(12500), 'Saldo', format_price(12500)]);
});

test('the search box updates the results in place', function () {
    $this->seed();
    createAdminListOrder('DSN-2026-0901', Order::STATUS_PENDING, 10000)->update(['customer_name' => 'Ada Lovelace']);

    $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail())
        ->get(route('private.orders.index', ['q' => 'Ada']), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertSee('x-data="ordersLiveSearch(', false)
        ->assertSee('@input.debounce.300ms="search()"', false)
        ->assertSee('data-orders-results', false)
        ->assertSee('Ada Lovelace');
});
