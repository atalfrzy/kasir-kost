@extends('layouts.app')
@section('content')
@php
    $navigation = [
        'Kantin' => [
            ['dashboard', 'grid-1x2', 'Dashboard'],
            ['products', 'box-seam', 'Produk'],
            ['categories', 'tags', 'Kategori'],
        ],
        'Penjualan' => [
            ['transactions', 'receipt', 'Riwayat transaksi'],
            ['reports', 'bar-chart-line', 'Laporan'],
            ['whatsapp', 'whatsapp', 'WhatsApp'],
        ],
        'Akun' => [
            ['settings', 'gear-wide', 'Pengaturan'],
        ],
    ];
@endphp
<aside class="owner-nav offcanvas-lg offcanvas-start" id="ownerNav" tabindex="-1" aria-label="Menu pemilik">
    <div class="owner-menu">
        <div class="d-flex align-items-center justify-content-between">
            <a class="owner-logo" href="{{ route('admin.dashboard') }}">
                <img src="{{ asset('images/admin/kios.svg') }}" width="39" height="39" alt="">Kantin Nav
            </a>
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#ownerNav" aria-label="Tutup menu"></button>
        </div>
        <nav aria-label="Navigasi utama">
            @foreach($navigation as $title => $links)
                <div class="nav-group">{{ $title }}</div>
                @foreach($links as [$key, $icon, $label])
                    @php($active = request()->routeIs('admin.'.$key, 'admin.'.$key.'.*'))
                    <a class="owner-link" href="{{ route('admin.'.$key.($key === 'dashboard' ? '' : '.index')) }}" @if($active) aria-current="page" @endif>
                        <i class="bi bi-{{ $icon }}"></i>{{ $label }}
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="account">
            <span class="initial">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span>
            <div class="overflow-hidden"><strong class="text-truncate d-block">{{ auth()->user()->name }}</strong><small>Pemilik kantin</small></div>
            <form action="{{ route('admin.logout') }}" method="post">
                @csrf
                <button type="submit" class="plain-button" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></button>
            </form>
        </div>
    </div>
</aside>
<main class="owner-main">
    <header class="owner-heading">
        <button class="plain-button d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#ownerNav" aria-label="Buka menu" aria-controls="ownerNav"><i class="bi bi-list"></i></button>
        <div>
            <h1>@yield('page-title', 'Dashboard')</h1>
            <div class="owner-date">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</div>
        </div>
        @yield('period-picker')
        <a class="open-shop" href="{{ route('home') }}" target="_blank" rel="noopener">
            <i class="bi bi-shop"></i> Buka kasir <i class="bi bi-arrow-up-right"></i>
        </a>
    </header>
    @yield('admin-content')
</main>
@endsection
