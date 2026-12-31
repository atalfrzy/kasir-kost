<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\WhatsAppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $periods = ['today' => 'Hari ini', 'week' => '7 hari', 'month' => 'Bulan ini'];
        $period = $request->string('period')->toString();
        if (! isset($periods[$period])) {
            $period = 'week';
        }

        $today = today()->toImmutable();
        $start = match ($period) {
            'today' => $today,
            'month' => $today->startOfMonth(),
            default => $today->subDays(6),
        };
        $range = [$start, $today->endOfDay()];
        $sales = Transaction::whereBetween('created_at', $range);
        $summary = (clone $sales)->selectRaw('COUNT(*) AS orders, SUM(total) AS revenue, SUM(profit) AS profit')->first();
        $items = TransactionItem::whereIn('transaction_id', (clone $sales)->select('id'));
        $productSold = (clone $items)->sum('quantity');
        $bestSellers = $items->with('product:id,image')->select('product_id', 'product_name')
            ->selectRaw('SUM(quantity) AS units, SUM(subtotal) AS revenue')
            ->groupBy('product_id', 'product_name')->orderByDesc('units')->orderByDesc('revenue')
            ->orderBy('product_name')->limit(3)->get();

        // Aggregate in SQL so a busy day doesn't load every transaction into memory.
        // HOUR() hanya ada di MySQL; PostgreSQL pakai EXTRACT, SQLite pakai strftime.
        $bucket = match (true) {
            $period !== 'today' => 'DATE(created_at)',
            DB::getDriverName() === 'sqlite' => "CAST(strftime('%H', created_at) AS INTEGER)",
            DB::getDriverName() === 'pgsql' => 'EXTRACT(HOUR FROM created_at)',
            default => 'HOUR(created_at)',
        };
        $totals = $sales->selectRaw("$bucket AS slot, SUM(total) AS revenue, SUM(profit) AS profit")
            ->groupByRaw($bucket)->toBase()->get()->keyBy('slot');
        $chart = collect();
        $slots = match ($period) {
            'today' => 6, 'month' => (int) ceil($today->day / 7), default => 7,
        };
        for ($i = 0; $i < $slots; $i++) {
            if ($period === 'today') {
                $keys = range(4 * $i, 4 * $i + 3);
                $label = sprintf('%02d–%02d', $keys[0], $keys[3]);
            } elseif ($period === 'month') {
                $first = $i * 7 + 1;
                $last = min($first + 6, $today->day);
                $keys = array_map(fn ($day) => $start->day($day)->toDateString(), range($first, $last));
                $label = $first === $last ? (string) $first : "{$first}–{$last}";
            } else {
                $day = $start->addDays($i);
                $keys = [$day->toDateString()];
                $label = $day->locale('id')->translatedFormat('D');
            }
            $rows = $totals->only($keys);
            $chart->push(['label' => $label, 'revenue' => $rows->sum('revenue'), 'profit' => $rows->sum('profit')]);
        }

        $inventory = Product::where('is_active', true);
        $activeCount = (clone $inventory)->count();
        $lowStock = $inventory->whereColumn('stock', '<=', 'low_stock_threshold')
            ->orderBy('stock')->orderBy('name')->get(['id', 'name', 'stock']);

        return view('admin.dashboard', compact('summary', 'productSold', 'bestSellers', 'chart',
            'periods', 'period', 'start', 'today', 'activeCount', 'lowStock') + [
            'recentTransactions' => Transaction::withSum('items', 'quantity')->latest()->latest('id')->limit(5)->get(),
            'failedNotifications' => WhatsAppNotification::forCurrentOwner()->where('status', 'failed')->count(),
        ]);
    }
}
