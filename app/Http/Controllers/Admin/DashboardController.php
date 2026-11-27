<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'range' => ['nullable', 'in:today,7d,30d,90d,custom'],
            'date_from' => [
                'required_if:range,custom',
                'nullable',
                'date_format:Y-m-d',
            ],
            'date_to' => [
                'required_if:range,custom',
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
                'before_or_equal:today',
            ],
        ]);

        [$start, $end] = $this->resolvePeriod($request);

        $hourly = $start->isSameDay($end);
        $lengthInSeconds = $start->diffInSeconds($end) + 1;
        $previousEnd = $start->copy()->subSecond();
        $previousStart = $previousEnd->copy()->subSeconds($lengthInSeconds - 1);

        $paidCheckouts = Order::checkouts()
            ->where('payment_status', 'paid')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['id', 'total_amount', 'paid_at']);

        $previousSales = Order::checkouts()
            ->where('payment_status', 'paid')
            ->whereBetween('paid_at', [$previousStart, $previousEnd])
            ->sum('total_amount');

        $pendingPayouts = FinancialTransaction::where('type', 'vendor_payout')
            ->whereIn('status', ['pending', 'available']);

        return response()->json([
            'data' => [
                'period' => [
                    'from' => $start->toDateString(),
                    'to' => $end->toDateString(),
                    'granularity' => $hourly ? 'hour' : 'day',
                ],
                'cards' => [
                    'paid_sales' => [
                        'amount' => number_format(
                            (float) $paidCheckouts->sum('total_amount'),
                            2,
                            '.',
                            ''
                        ),
                        'checkouts' => $paidCheckouts->count(),
                        'previous_amount' => number_format(
                            (float) $previousSales,
                            2,
                            '.',
                            ''
                        ),
                    ],
                    'orders_needing_follow_up' => Order::vendorSuborders()
                        ->where('payment_status', 'paid')
                        ->whereIn('status', ['paid', 'preparing', 'ready', 'delivered'])
                        ->count(),
                    'pending_vendor_applications' => User::vendors()
                        ->where('vendor_approval_status', 'pending')
                        ->count(),
                    'payouts_not_completed' => [
                        'count' => (clone $pendingPayouts)->count(),
                        'amount' => number_format(
                            (float) (clone $pendingPayouts)->sum('amount'),
                            2,
                            '.',
                            ''
                        ),
                    ],
                ],
                'sales_series' => $this->salesSeries(
                    $paidCheckouts,
                    $start,
                    $end,
                    $hourly
                ),
                'fulfillment' => $this->fulfillmentCounts($start, $end),
                'recent_orders' => OrderResource::collection(
                    Order::checkouts()
                        ->with(['customer', 'suborders'])
                        ->latest()
                        ->limit(8)
                        ->get()
                ),
            ],
        ]);
    }

    private function resolvePeriod(Request $request): array
    {
        $now = now();

        return match ($request->query('range', '30d')) {
            'today' => [
                $now->copy()->startOfDay(),
                $now->copy()->endOfDay(),
            ],
            '7d' => [
                $now->copy()->subDays(6)->startOfDay(),
                $now->copy()->endOfDay(),
            ],
            '90d' => [
                $now->copy()->subDays(89)->startOfDay(),
                $now->copy()->endOfDay(),
            ],
            'custom' => [
                Carbon::parse($request->query('date_from'))->startOfDay(),
                Carbon::parse($request->query('date_to'))->endOfDay(),
            ],
            default => [
                $now->copy()->subDays(29)->startOfDay(),
                $now->copy()->endOfDay(),
            ],
        };
    }

    private function salesSeries(
        $paidCheckouts,
        Carbon $start,
        Carbon $end,
        bool $hourly
    ): array {
        $format = $hourly ? 'Y-m-d H:00' : 'Y-m-d';

        $totals = $paidCheckouts
            ->groupBy(fn (Order $order) => $order->paid_at->format($format))
            ->map(fn ($orders) => [
                'amount' => (float) $orders->sum('total_amount'),
                'count' => $orders->count(),
            ]);

        $period = $hourly
            ? CarbonPeriod::create($start, '1 hour', $end)
            : CarbonPeriod::create($start->copy()->startOfDay(), '1 day', $end);

        $series = [];

        foreach ($period as $moment) {
            $key = $moment->format($format);

            $series[] = [
                'bucket' => $key,
                'amount' => round($totals[$key]['amount'] ?? 0, 2),
                'checkouts' => $totals[$key]['count'] ?? 0,
            ];
        }

        return $series;
    }

    private function fulfillmentCounts(Carbon $start, Carbon $end): array
    {
        $counts = Order::vendorSuborders()
            ->where('payment_status', 'paid')
            ->whereIn('status', Order::FULFILLMENT_STAGES)
            ->whereHas('parent', fn ($query) => $query->whereBetween(
                'paid_at',
                [$start, $end]
            ))
            ->pluck('status')
            ->countBy();

        return collect(Order::FULFILLMENT_STAGES)
            ->map(fn ($stage) => [
                'status' => $stage,
                'count' => $counts[$stage] ?? 0,
            ])
            ->values()
            ->all();
    }
}