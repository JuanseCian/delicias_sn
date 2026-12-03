<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderCalculator;
use App\Services\WhatsAppMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function checkout(): View
    {
        $products = Product::with(['category', 'sizes'])
            ->where('active', true)
            ->where('is_custom', false)
            ->get();
        $catalog = $products->map(fn (Product $product): array => [
            'id' => $product->id,
            'name' => $product->name,
            'image' => product_image_url($product->image),
            'category' => $product->category->name,
            'sizes' => $product->sizes->map(fn ($size): array => ['id' => $size->id, 'label' => $size->label, 'price' => $size->price])->values(),
        ])->values();

        return view('checkout', compact('catalog'));
    }

    public function store(StoreOrderRequest $request, OrderCalculator $calculator): RedirectResponse
    {
        $items = $calculator->resolveItems($request->validated('items'));

        $order = DB::transaction(function () use ($request, $items, $calculator): Order {
            $discountCode = $calculator->resolveDiscountCode(
                $request->validated('discount_code'),
                (int) $items->sum('total'),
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
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'product_size_id' => $item['size']->id,
                    'product_color_id' => $item['color']?->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'note' => $item['note'],
                ]);
            }

            return $order;
        });

        return to_route('orders.confirmed', ['token' => $order->access_token]);
    }

    public function confirmed(string $token, WhatsAppMessage $whatsAppMessage): View
    {
        $order = Order::with(['items.product', 'items.size', 'items.color'])->where('access_token', $token)->firstOrFail();

        return view('orders.confirmed', [
            'order' => $order,
            'whatsappUrl' => $whatsAppMessage->url($whatsAppMessage->forOrder($order)),
        ]);
    }
}
