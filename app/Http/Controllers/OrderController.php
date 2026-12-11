<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\ProductTopping;
use App\Services\OrderCalculator;
use App\Services\WhatsAppMessage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * @phpstan-import-type ResolvedItem from OrderCalculator
 */
class OrderController extends Controller
{
    public function checkout(): View
    {
        return view('checkout', ['submissionToken' => (string) Str::uuid()]);
    }

    public function store(StoreOrderRequest $request, OrderCalculator $calculator): RedirectResponse
    {
        $submissionToken = $request->validated('submission_token');

        if ($existingOrder = $this->orderForSubmission($submissionToken)) {
            return $this->redirectToConfirmation($existingOrder);
        }

        $items = $calculator->resolveItems($request->validated('items'));

        try {
            $order = $this->createOrder($request, $items, $calculator, $submissionToken);
        } catch (UniqueConstraintViolationException $exception) {
            // Dos envíos del mismo formulario llegaron a la vez: el primero ya creó el pedido.
            $existingOrder = $this->orderForSubmission($submissionToken) ?? throw $exception;

            return $this->redirectToConfirmation($existingOrder);
        }

        return $this->redirectToConfirmation($order);
    }

    /**
     * @param  Collection<int, ResolvedItem>  $items
     */
    private function createOrder(StoreOrderRequest $request, Collection $items, OrderCalculator $calculator, ?string $submissionToken): Order
    {
        return DB::transaction(function () use ($request, $items, $calculator, $submissionToken): Order {
            $discountCode = $calculator->resolveDiscountCode(
                $request->validated('discount_code'),
                $items,
                lockForUpdate: true,
            );
            $totals = $calculator->totals($items, $discountCode);
            $year = now()->format('Y');
            $number = Order::whereYear('created_at', $year)->lockForUpdate()->count() + 1;
            $order = Order::create([
                'code' => sprintf('DSN-%s-%04d', $year, $number),
                'customer_name' => $request->validated('customer_name'),
                'phone' => $request->validated('phone'),
                'whatsapp_consent_at' => now(),
                'whatsapp_consent_ip' => $request->ip(),
                'delivery_type' => $request->validated('delivery_type'),
                'address' => $request->validated('address'),
                'delivery_date' => $request->validated('delivery_date'),
                'time_slot' => $request->validated('time_slot'),
                'payment_method' => 'whatsapp',
                'subtotal' => $totals['subtotal'],
                'discount_code_id' => $discountCode?->id,
                'discount_code' => $discountCode?->code,
                'discount' => $totals['discount'],
                'deposit' => $totals['deposit'],
                'status' => Order::STATUS_PENDING,
                'notes' => $request->validated('notes'),
                'submission_token' => $submissionToken,
            ]);

            foreach ($items as $item) {
                $orderItem = $order->items()->create([
                    'product_id' => $item['product']->id,
                    'product_size_id' => $item['size']->id,
                    'product_color_id' => $item['color']?->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'note' => $item['note'],
                ]);

                $orderItem->toppings()->createMany($item['toppings']->map(fn (ProductTopping $topping): array => [
                    'product_topping_id' => $topping->id,
                    'name' => $topping->name,
                    'price' => $topping->price,
                ])->all());
            }

            return $order;
        });
    }

    private function orderForSubmission(?string $submissionToken): ?Order
    {
        return filled($submissionToken) ? Order::firstWhere('submission_token', $submissionToken) : null;
    }

    /**
     * Lleva al comprobante y le avisa a la página que vacíe el carrito.
     */
    private function redirectToConfirmation(Order $order): RedirectResponse
    {
        return to_route('orders.confirmed', ['token' => $order->access_token])->with('order_placed', true);
    }

    public function confirmed(string $token, WhatsAppMessage $whatsAppMessage): View
    {
        $order = Order::with(['items.product', 'items.size', 'items.color', 'items.toppings'])->where('access_token', $token)->firstOrFail();

        return view('orders.confirmed', [
            'order' => $order,
            'whatsappUrl' => $whatsAppMessage->url($whatsAppMessage->forOrder($order)),
        ]);
    }
}
