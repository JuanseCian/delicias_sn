<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\WhatsappAutomationService;
use App\Services\WhatsAppMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function index(Request $request, WhatsAppMessage $whatsAppMessage): View
    {
        $selectedStatus = $request->string('estado')->toString();
        $selectedStatus = array_key_exists($selectedStatus, self::STATUS_TABS) ? $selectedStatus : null;

        $orders = Order::query()
            ->with(['items.product', 'items.size', 'items.color', 'items.toppings', 'review'])
            ->when($selectedStatus, fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->get();

        return view('private.orders.index', [
            'orders' => $orders,
            'selectedStatus' => $selectedStatus,
            'statusTabs' => $this->statusTabs($selectedStatus),
            'reviewInviteUrls' => $orders->mapWithKeys(fn (Order $order): array => [
                $order->id => $whatsAppMessage->url($whatsAppMessage->reviewInvite($order), $order->phone),
            ]),
        ]);
    }

    /**
     * Una pestaña por estado más "Todos", con la cantidad de pedidos y lo que suman.
     * El monto de "Todos" no cuenta los cancelados, porque esa plata no se cobra.
     *
     * @return list<array{status: ?string, label: string, count: int, amount: int, amount_hint: ?string, url: string, active: bool}>
     */
    private function statusTabs(?string $selectedStatus): array
    {
        $summary = Order::query()
            ->selectRaw('status, count(*) as orders_count, coalesce(sum(subtotal - discount), 0) as orders_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $tabs = [];
        foreach (self::STATUS_TABS as $status => $label) {
            $tabs[] = [
                'status' => $status,
                'label' => $label,
                'count' => (int) ($summary[$status]->orders_count ?? 0),
                'amount' => (int) ($summary[$status]->orders_amount ?? 0),
                'amount_hint' => null,
                'url' => route('private.orders.index', ['estado' => $status]),
                'active' => $selectedStatus === $status,
            ];
        }

        $tabs[] = [
            'status' => null,
            'label' => 'Todos',
            'count' => (int) $summary->sum('orders_count'),
            'amount' => (int) $summary->where('status', '!=', Order::STATUS_CANCELLED)->sum('orders_amount'),
            'amount_hint' => 'sin cancelados',
            'url' => route('private.orders.index'),
            'active' => $selectedStatus === null,
        ];

        return $tabs;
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
