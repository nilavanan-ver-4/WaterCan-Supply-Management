<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * GET /api/v1/admin/dashboard?date=YYYY-MM-DD
     * Daily orders, cans delivered, pending deliveries, revenue, outstanding.
     */
    public function index(Request $request)
    {
        $date = $request->query('date', Carbon::today()->format('Y-m-d'));

        $ordersQuery = Order::whereDate('delivery_date', $date);
        $dailyOrders = (clone $ordersQuery)->whereNotIn('status_message', [Order::STATUS_CANCELLED])->count();
        $cansDelivered = (int) (clone $ordersQuery)->where('status_message', Order::STATUS_DELIVERED)->sum('total_cans');
        $cansOrdered = (int) (clone $ordersQuery)->whereNotIn('status_message', [Order::STATUS_CANCELLED])->sum('total_cans');
        $pendingDeliveries = (clone $ordersQuery)->whereIn('status_message', [
            Order::STATUS_PLACED,
            Order::STATUS_CONFIRMED,
            Order::STATUS_OUT_FOR_DELIVERY,
        ])->count();

        $revenue = (float) (clone $ordersQuery)->whereNotIn('status_message', [Order::STATUS_CANCELLED])->sum('amount_paid');
        $orderValue = (float) (clone $ordersQuery)->whereNotIn('status_message', [Order::STATUS_CANCELLED])->sum('total_amount');

        $outstanding = (float) User::where('role_as', User::ROLE_CUSTOMER)
            ->whereHas('userDetail', fn ($q) => $q->where('outstanding_balance', '>', 0))
            ->with('userDetail')
            ->get()
            ->sum(fn ($u) => (float) ($u->userDetail?->outstanding_balance ?? 0));

        $totalCustomers = User::where('role_as', User::ROLE_CUSTOMER)->count();
        $blockedCustomers = User::where('role_as', User::ROLE_CUSTOMER)
            ->whereHas('userDetail', fn ($q) => $q->where('is_blocked', true))->count();
        $lowStock = Product::whereRaw('quantity <= low_stock_threshold')->count();
        $totalProducts = Product::count();

        $byStatus = Order::whereDate('delivery_date', $date)
            ->selectRaw('status_message, COUNT(*) as total')
            ->groupBy('status_message')
            ->pluck('total', 'status_message');

        $byArea = Order::whereDate('delivery_date', $date)
            ->whereNotIn('status_message', [Order::STATUS_CANCELLED])
            ->selectRaw('area, COUNT(*) as total, SUM(total_cans) as cans')
            ->groupBy('area')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return response()->json([
            'data' => [
                'date' => $date,
                'daily_orders' => $dailyOrders,
                'cans_ordered' => $cansOrdered,
                'cans_delivered' => $cansDelivered,
                'pending_deliveries' => $pendingDeliveries,
                'revenue_collected' => $revenue,
                'order_value' => $orderValue,
                'outstanding_balance' => $outstanding,
                'total_customers' => $totalCustomers,
                'blocked_customers' => $blockedCustomers,
                'low_stock_products' => $lowStock,
                'total_products' => $totalProducts,
                'orders_by_status' => $byStatus,
                'orders_by_area' => $byArea,
            ],
        ]);
    }
}
