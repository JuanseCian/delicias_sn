<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\WhatsappAutomationService;
use App\Services\WhatsAppMessage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderAdminController extends Controller
{
    /** @var array<string, string> */
    private const STATUS_TABS = [
        Order::STATUS_PENDING => 'Pendientes',
        Order::STATUS_DELIVERED => 'Entregados',
        Order::STATUS_CANCELLED => 'Cancelados',
    ];

    private const PER_PAGE = 15;

    private const UPCOMING_DATES_LIMIT = 14;

    /** Abreviaturas de los días, de domingo (0) a sábado (6). */
    private const SHORT_WEEKDAYS = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

    public function index(Request $request, WhatsAppMessage $whatsAppMessage): View
    {
        $filters = $this->listFilters($request);
        $today = $this->today();

        $orders = $this->filteredOrders($filters)
            ->with(['items.product', 'items.size', 'items.color', 'items.toppings', 'review'])
            ->when($filters['estado'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['fecha'], fn (Builder $query, string $date) => $query->whereDate('delivery_date', $date))
            // Primero lo que hay que entregar de hoy en adelante (lo más cercano arriba), después lo pasado (lo más reciente arriba).
            ->orderByRaw('case when delivery_date >= ? then 0 else 1 end', [$today->toDateString()])
            ->orderByRaw('case when delivery_date >= ? then delivery_date end asc', [$today->toDateString()])
            ->orderByDesc('delivery_date')
            // Las franjas son texto ("9 a 12 h", "13 a 15 h"): ordenar por largo primero deja la de las 9 antes que la de las 13.
            ->orderByRaw('length(time_slot), time_slot')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('private.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'selectedStatus' => $filters['estado'],
            'hasListFilters' => $filters['q'] !== '' || $filters['fecha'] !== null,
            'statusTabs' => $this->statusTabs($filters),
            'deliveryDates' => $this->upcomingDeliveryDates($filters, $today),
            'reviewInviteUrls' => $orders->getCollection()->mapWithKeys(fn (Order $order): array => [
                $order->id => $whatsAppMessage->url($whatsAppMessage->reviewInvite($order), $order->phone),
            ]),
        ]);
    }

    /**
     * Filtros de la lista leídos de la URL; cualquier valor desconocido se ignora.
     *
     * @return array{estado: ?string, q: string, fecha: ?string}
     */
    private function listFilters(Request $request): array
    {
        $status = $request->string('estado')->toString();
        $date = $request->string('fecha')->toString();
        $isValidDate = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);

        return [
            'estado' => array_key_exists($status, self::STATUS_TABS) ? $status : null,
            'q' => Str::limit($request->string('q')->squish()->toString(), 80, ''),
            'fecha' => $isValidDate ? $date : null,
        ];
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('delicias.timezone'))->startOfDay();
    }

    /**
     * Pedidos que cumplen la búsqueda. Estado y fecha se aplican aparte, porque las pestañas
     * y los botones de fechas cuentan sobre este mismo resultado.
     *
     * @param  array{estado: ?string, q: string, fecha: ?string}  $filters
     * @return Builder<Order>
     */
    private function filteredOrders(array $filters): Builder
    {
        return Order::query()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $digits = preg_replace('/\D+/', '', $filters['q']);

                $query->where(function (Builder $search) use ($term, $digits): void {
                    $search->where('code', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->when(strlen($digits) >= 4, fn (Builder $phone) => $phone->orWhereRaw(
                            "replace(replace(replace(replace(phone, ' ', ''), '-', ''), '+', ''), '.', '') like ?",
                            ['%'.$digits.'%'],
                        ));
                });
            });
    }

    /**
     * Una pestaña por estado más "Todos", con la cantidad de pedidos que cumplen la búsqueda y la fecha elegida.
     *
     * @param  array{estado: ?string, q: string, fecha: ?string}  $filters
     * @return list<array{status: ?string, label: string, count: int, url: string, active: bool}>
     */
    private function statusTabs(array $filters): array
    {
        $counts = $this->filteredOrders($filters)
            ->when($filters['fecha'], fn (Builder $query, string $date) => $query->whereDate('delivery_date', $date))
            ->selectRaw('status, count(*) as orders_count')
            ->groupBy('status')
            ->pluck('orders_count', 'status');
        $keptFilters = array_filter(['q' => $filters['q'], 'fecha' => $filters['fecha']]);

        $tabs = [];
        foreach (self::STATUS_TABS as $status => $label) {
            $tabs[] = [
                'status' => $status,
                'label' => $label,
                'count' => (int) ($counts[$status] ?? 0),
                'url' => route('private.orders.index', [...$keptFilters, 'estado' => $status]),
                'active' => $filters['estado'] === $status,
            ];
        }

        $tabs[] = [
            'status' => null,
            'label' => 'Todos',
            'count' => (int) $counts->sum(),
            'url' => route('private.orders.index', $keptFilters),
            'active' => $filters['estado'] === null,
        ];

        return $tabs;
    }

    /**
     * Las próximas fechas (de hoy en adelante) que tienen entregas, según la pestaña y la búsqueda actuales.
     *
     * @param  array{estado: ?string, q: string, fecha: ?string}  $filters
     * @return list<array{date: string, label: string, count: int, url: string, active: bool}>
     */
    private function upcomingDeliveryDates(array $filters, CarbonImmutable $today): array
    {
        $keptFilters = array_filter(['estado' => $filters['estado'], 'q' => $filters['q']]);

        $rows = $this->filteredOrders($filters)
            ->when($filters['estado'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->whereDate('delivery_date', '>=', $today)
            ->selectRaw('date(delivery_date) as delivery_day, count(*) as orders_count')
            ->groupBy('delivery_day')
            ->orderBy('delivery_day')
            ->limit(self::UPCOMING_DATES_LIMIT)
            ->toBase()
            ->get();

        $dates = [];
        foreach ($rows as $row) {
            $date = CarbonImmutable::parse((string) $row->delivery_day);
            $day = $date->toDateString();

            $dates[] = [
                'date' => $day,
                'label' => match (true) {
                    $date->isSameDay($today) => 'Hoy',
                    $date->isSameDay($today->addDay()) => 'Mañana',
                    default => self::SHORT_WEEKDAYS[$date->dayOfWeek].' '.$date->day,
                },
                'count' => (int) $row->orders_count,
                'url' => route('private.orders.index', [...$keptFilters, 'fecha' => $day]),
                'active' => $filters['fecha'] === $day,
            ];
        }

        return $dates;
    }

    public function update(Request $request, Order $order, WhatsappAutomationService $automation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                Order::STATUS_PENDING,
                Order::STATUS_DELIVERED,
                Order::STATUS_CANCELLED,
            ])],
        ]);

        $wasDelivered = $order->status === Order::STATUS_DELIVERED;
        $order->update($data);
        $statusMessage = 'Estado del pedido actualizado.';

        if (! $wasDelivered && $order->status === Order::STATUS_DELIVERED && ! $order->review_invite_sent_at) {
            $message = $automation->dispatchForDelivered($order->fresh());

            if ($message) {
                $statusMessage .= ' La invitación para dejar una reseña quedó en cola de WhatsApp.';
            } elseif (! $order->whatsapp_consent_at) {
                $statusMessage .= ' No se programó WhatsApp porque el cliente no dio consentimiento.';
            } else {
                $statusMessage .= ' WhatsApp está deshabilitado o la automatización no está activa.';
            }
        }

        return back()->with('status', $statusMessage);
    }
}
