<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'payment_status' => ['nullable', 'in:'.implode(',', Order::PAYMENT_STATUSES)],
            'fulfillment_status' => ['nullable', 'in:'.implode(',', Order::FULFILLMENT_STAGES)],
        ] + $this->dateRangeRules());

        $query = Order::checkouts()->with(['customer', 'suborders']);

        if ($request->filled('search')) {
            $term = $this->likeTerm($request->query('search'));
            $query->where(function ($q) use ($term) {
                $q->where('order_reference', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c
                        ->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term));
            });
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->query('payment_status'));
        }

        if ($request->filled('fulfillment_status')) {
            $stage = $request->query('fulfillment_status');
            $query->where('payment_status', 'paid')
                ->whereHas('suborders', fn ($s) => $s->where('status', $stage))
                ->whereDoesntHave('suborders', fn ($s) => $s
                    ->whereIn('status', Order::stagesBefore($stage)));
        }

        $this->applyDateRange($query, $request, 'created_at');

        return OrderResource::collection(
            $query->latest()
                ->paginate($this->perPage($request))
                ->withQueryString()
        );
    }

    public function show(Order $order): JsonResponse
    {
        $checkout = $order->type === Order::TYPE_VENDOR
            ? $order->parent
            : $order;

        abort_unless($checkout, 404, 'Order not found.');

        $checkout->load([
            'customer',
            'transactions' => fn ($q) => $q
                ->where('type', 'customer_payment')
                ->latest(),
            'suborders.vendor',
            'suborders.items.service.category',
        ]);

        return response()->json([
            'data' => [
                'order' => new OrderResource($checkout),
                'customer' => [
                    'id' => $checkout->customer?->id,
                    'name' => $checkout->customer?->name,
                    'email' => $checkout->customer?->email,
                    'phone' => $checkout->customer?->phone,
                ],
                'payments' => $checkout->transactions->map(fn ($t) => [
                    'id' => $t->id,
                    'amount' => (string) $t->amount,
                    'status' => $t->status,
                    'method' => $t->payment_method,
                    'reference' => $t->transaction_reference,
                    'paid_at' => $t->paid_at?->toIso8601String(),
                ]),
                'suborders' => $checkout->suborders->map(fn (Order $sub) => [
                    'id' => $sub->id,
                    'reference' => $sub->order_reference,
                    'vendor' => [
                        'id' => $sub->vendor?->id,
                        'business_name' => $sub->vendor?->business_name,
                        'name' => $sub->vendor?->name,
                    ],
                    'total_amount' => (string) $sub->total_amount,
                    'status' => $sub->status,
                    'items' => $sub->items->map(fn ($item) => [
                        'id' => $item->id,
                        'service_name' => $item->service_name_snapshot,
                        'category' => $item->service?->category?->name,
                        'quantity' => $item->quantity,
                        'event_date' => $item->event_date?->toDateString(),
                        'unit_price' => (string) $item->unit_price_snapshot,
                        'total_price' => (string) $item->total_price_snapshot,
                        'status' => $item->status,
                    ]),
                ])->values(),
            ],
        ]);
    }
}