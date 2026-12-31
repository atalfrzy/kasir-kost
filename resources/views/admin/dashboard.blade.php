@extends('layouts.admin')
@section('page-title','Dashboard')
@section('period-picker')
<nav class="period-picker" aria-label="Periode penjualan">
    @foreach($periods as $key => $text)
        <a href="{{ route('admin.dashboard', ['period' => $key]) }}" @if($period === $key) aria-current="true" @endif>{{ $text }}</a>
    @endforeach
</nav>
@endsection
@section('admin-content')
@php
    $metrics = [
        ['Omzet', rupiah((int)$summary->revenue), 'dompet'],
        ['Laba penjualan', rupiah((int)$summary->profit), 'koin'],
        ['Transaksi', $summary->orders, 'struk'],
        ['Produk terjual', $productSold, 'tas'],
    ];
    $rangeLabel = match ($period) {
        'today' => 'Jam penjualan (WIB)',
        'month' => $today->locale('id')->translatedFormat('F Y'),
        default => $start->locale('id')->translatedFormat('j M').' – '.$today->locale('id')->translatedFormat('j M Y'),
    };
    $max = max(0, $chart->max('revenue'), $chart->max('profit'));
    $min = min(0, $chart->min('profit'));
    $unit = 10 ** floor(log10(max(1, ($max - $min) / 4)));
    $step = max(1, ceil(($max - $min) / (4 * $unit)) * $unit);
    $top = $max === 0 && $min === 0 ? 4 : ceil($max / $step);
    $bottom = floor($min / $step);
    $span = ($top - $bottom) * $step;
    $baseline = 100 * (-$bottom) / ($top - $bottom);
@endphp
<div class="metrics">
    @foreach($metrics as [$label, $value, $picture])
        <div class="metric metric-{{ $picture }}">
            <span>{{ $label }}</span>
            <strong @class(['long-amount'=>strlen((string)$value)>10])>{{ $value }}</strong>
            <img src="{{ asset('images/admin/'.$picture.'.svg') }}" alt="" width="76" height="76">
        </div>
    @endforeach
</div>
@if($failedNotifications)
    <a class="alert alert-warning d-block mt-3 mb-0" href="{{ route('admin.whatsapp.index') }}">
        <i class="bi bi-wifi-off me-2"></i>{{ $failedNotifications }} notifikasi WhatsApp gagal. Periksa pengiriman <i class="bi bi-arrow-right"></i>
    </a>
@endif
<div class="dashboard-grid">
    <section class="panel chart-panel">
        <div class="panel-head">
            <div><h2>Grafik penjualan</h2><small>{{ $rangeLabel }}</small></div>
            <div class="legend"><span>Omzet</span><span>Laba</span></div>
        </div>
        @if($summary->orders)
            <div class="plot" role="group" aria-label="Omzet dan laba dalam rupiah">
                @for($tick = $bottom; $tick <= $top; $tick++)
                    @php($amount = $tick * $step)
                    <div class="grid-line" style="bottom:{{ 100 * ($tick - $bottom) / ($top - $bottom) }}%" aria-hidden="true">
                        <span>{{ abs($amount) >= 1000000 ? str_replace('.', ',', $amount / 1000000).' jt' : number_format($amount,0,',','.') }}</span>
                    </div>
                @endfor
                @foreach($chart as $point)
                    <div class="plot-pair" tabindex="0" aria-label="{{ $point['label'] }}, omzet {{ rupiah($point['revenue']) }}, laba {{ rupiah($point['profit']) }}">
                        @foreach(['revenue','profit'] as $metric)
                            @php($v = $point[$metric])
                            <span class="bar {{ $metric }} {{ $v < 0 ? 'loss' : '' }}" style="height:{{ abs($v) * 100 / $span }}%;bottom:{{ $baseline + min($v,0) * 100 / $span }}%"></span>
                        @endforeach
                        <span class="plot-day">{{ $point['label'] }}</span>
                        <span class="plot-tip" aria-hidden="true">{{ $point['label'] }}<br>Omzet {{ rupiah($point['revenue']) }}<br>Laba {{ rupiah($point['profit']) }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-panel"><i class="bi bi-bar-chart"></i>Belum ada penjualan pada periode ini.</div>
        @endif
    </section>
    <section class="panel ranking">
        <div class="panel-head"><div><h2>Produk terlaris</h2><small>{{ $period === 'week' ? '7 hari terakhir' : $periods[$period] }}</small></div>
            <i class="bi bi-trophy trophy"></i>
        </div>
        <ol class="ranking-list">
        @forelse($bestSellers as $item)
            <li>
                <span class="rank">{{ $loop->iteration }}</span>
                <img src="{{ asset($item->product?->image_path ?? 'images/products/default.svg') }}" alt="" width="56" height="46" loading="lazy">
                <div><strong>{{ $item->product_name }}</strong><small>{{ rupiah($item->revenue) }}</small></div>
                <span class="units">{{ $item->units }} <small>pcs</small></span>
            </li>
        @empty
            <li class="empty-panel"><i class="bi bi-bag"></i>Belum ada produk terjual.</li>
        @endforelse
        </ol>
    </section>
    <section class="panel latest">
        <div class="panel-head">
            <h2>Transaksi terbaru</h2>
            <a href="{{ route('admin.transactions.index') }}">Lihat semua <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Pembeli</th><th>Waktu</th><th>Item</th><th class="text-end">Total</th><th aria-label="Detail"></th></tr></thead>
                <tbody>
                @forelse($recentTransactions as $transaction)
                    <tr>
                        <td><a href="{{ route('admin.transactions.show', $transaction) }}" class="buyer-detail">
                            <span class="initial">{{ mb_strtoupper(mb_substr($transaction->customer_name,0,1)) }}</span>
                            <span><strong>{{ $transaction->customer_name }}</strong><small>{{ $transaction->invoice_no }}</small></span>
                        </a></td>
                        <td>{{ $transaction->created_at->locale('id')->translatedFormat('j M, H:i') }}</td>
                        <td>{{ $transaction->items_sum_quantity }}</td>
                        <td class="text-end fw-bold">{{ rupiah($transaction->total) }}</td>
                        <td><a href="{{ route('admin.transactions.show', $transaction) }}" aria-label="Detail {{ $transaction->invoice_no }}"><i class="bi bi-chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4">Belum ada transaksi.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel inventory">
        <div class="panel-head">
            <h2>Stok produk</h2>
            <a href="{{ route('admin.products.index') }}">Kelola <i class="bi bi-arrow-right"></i></a>
        </div>
        @if($lowStock->isNotEmpty())
            <ul>
                @foreach($lowStock->take(5) as $product)
                    <li>{{ $product->name }}<span class="badge {{ $product->stock ? 'text-bg-warning' : 'text-bg-danger' }}">{{ $product->stock ? 'Sisa '.$product->stock : 'Habis' }}</span></li>
                @endforeach
            </ul>
            @if($lowStock->count() > 5)
                <a href="{{ route('admin.products.index') }}">+{{ $lowStock->count() - 5 }} produk lainnya</a>
            @endif
        @else
            <div class="stock-ok">
                <i class="bi bi-box2-heart"></i>
                <div><strong>{{ $activeCount ? 'Semua stok aman' : 'Belum ada produk aktif' }}</strong>
                <small>{{ $activeCount ? $activeCount.' produk di atas batas minimum.' : 'Tambahkan produk di menu Produk.' }}</small></div>
            </div>
        @endif
    </section>
</div>
@endsection
