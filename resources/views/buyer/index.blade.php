@extends('layouts.app')
@section('content')
<main class="buyer-shell" id="buyerApp" data-store-url="{{ route('transactions.store') }}"><nav class="buyer-nav"><div class="container d-flex align-items-center justify-content-between"><a href="{{ route('home') }}" class="d-flex align-items-center gap-2"><span class="brand-mark"><i class="bi bi-shop"></i></span><span><b>Kantin Nav</b><small class="d-block text-secondary">Ambil, Bayar, Nikmati.</small></span></a><a href="{{ route('admin.login') }}" class="small text-secondary"><i class="bi bi-shield-lock me-1"></i>Masuk pemilik</a></div></nav>
<section class="container pb-5 pt-2">
    <h1 class="visually-hidden">Katalog Kantin Nav</h1>
    <div class="row g-4">
        <div class="col-lg-8">
            <label class="search-box d-flex align-items-center gap-2 mb-3">
                <i class="bi bi-search text-secondary"></i>
                <input type="search" id="productSearch" aria-label="Cari produk" placeholder="Cari mi, telur, camilan, atau minuman…">
            </label>
            <div class="d-flex gap-2 mb-3 category-scroll">
                <button class="category-pill active category-filter" data-category="all">Semua</button>
                @foreach($categories as $category)
                    <button class="category-pill category-filter" data-category="{{ $category->id }}">
                        <i class="bi {{ $category->icon }} me-1"></i>{{ $category->name }}
                    </button>
                @endforeach
            </div>
            <div class="row row-cols-2 row-cols-md-3 g-3" id="productGrid">
                @foreach($products as $product)
                    <div class="col product-item" data-category="{{ $product->category_id }}"
                         data-search="{{ strtolower($product->name.' '.$product->category->name) }}">
                        <article class="soft-card product-card">
                            <div class="product-photo">
                                <img src="{{ asset($product->image_path) }}" alt="{{ $product->name }}" loading="lazy">
                            </div>
                            <div class="product-info">
                                <h2 class="h6">{{ $product->name }}</h2>
                                <div class="small text-secondary stock">{{ $product->stock ? 'Stok '.$product->stock : 'Stok habis' }}</div>
                                @if(in_array($product->slug, ['sosis-vigo', 'momogi', 'nabati-rolls'], true))
                                    <div class="small text-secondary">Harga per 3 pcs</div>
                                @endif
                                <div class="product-actions">
                                    <b>{{ rupiah($product->selling_price) }}@if($product->slug === 'telur-ayam')<small class="fw-normal"> / butir</small>@elseif($product->category->slug === 'mi-instan')<small class="fw-normal"> / bungkus</small>@endif</b>
                                    <div class="stepper">
                                        <button class="remove-one" aria-label="Kurangi {{ $product->name }}" hidden>−</button>
                                        <output hidden>0</output>
                                        <button class="add-to-cart" aria-label="Tambah {{ $product->name }}"
                                            data-id="{{ $product->id }}" data-name="{{ $product->name }}"
                                            data-price="{{ $product->selling_price }}" data-stock="{{ $product->stock }}"
                                            @disabled(!$product->stock || !$product->selling_price)>+</button>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            <div id="emptyProducts" class="text-center py-5 d-none">Produk tidak ditemukan.</div>
        </div>
<div class="col-lg-4 desktop-checkout"><div class="checkout soft-card"><div class="checkout-head p-4"><div class="d-flex justify-content-between align-items-center"><div><div class="small opacity-75">Pesanan kamu</div><h2 class="h4 mb-0">Keranjang</h2></div><span class="badge text-bg-light" id="cartCount">0 item</span></div></div><div class="checkout-body p-4"><div id="cartItems" class="mb-3"><div class="text-center text-secondary py-4" id="cartEmpty"><i class="bi bi-bag fs-2 d-block mb-2"></i>Belum ada pesanan</div></div><div class="border-top pt-3"><div class="d-flex justify-content-between mb-3"><span class="text-secondary">Total belanja</span><strong class="fs-5" id="cartTotal">Rp0</strong></div><button class="btn-nav w-100" data-bs-toggle="modal" data-bs-target="#checkoutModal" id="checkoutButton" disabled>Lanjut bayar <i class="bi bi-arrow-right ms-1"></i></button></div></div></div></div></div></section><div class="mobile-cart-bar"><div><small class="text-secondary d-block">Total belanja</small><b id="mobileTotal">Rp0</b></div><button class="btn-nav" data-bs-toggle="modal" data-bs-target="#checkoutModal" id="mobileCheckout" disabled>Checkout <i class="bi bi-arrow-right ms-1"></i></button></div><footer class="container py-4 text-center text-secondary small">© {{ date('Y') }} Alfarizi</footer></main>
<div class="modal fade" id="checkoutModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 rounded-4"><div class="modal-header border-0"><div><div class="eyebrow">Langkah terakhir</div><h5 class="modal-title">Selesaikan pesanan</h5></div><button class="btn-close" data-bs-dismiss="modal"></button></div><form id="checkoutForm"><div class="modal-body pt-0"><div id="orderSummary" class="mb-3"></div><div id="checkoutError" class="alert alert-danger d-none"></div><label class="form-label">Nama penghuni <span class="text-danger">*</span></label><input name="customer_name" class="form-control mb-3" required maxlength="80" placeholder="Contoh: Atta"><label class="form-label">Nomor kamar <span class="text-secondary">(opsional)</span></label><input name="room_number" class="form-control mb-3" maxlength="30" placeholder="Contoh: A03"><label class="form-label">Uang dibayarkan <span class="text-danger">*</span></label><div class="d-flex flex-wrap gap-2 mb-2"><button type="button" class="btn btn-outline-secondary quick-pay" data-value="0">Pas</button><button type="button" class="btn btn-outline-secondary quick-pay" data-value="10000">Rp10.000</button><button type="button" class="btn btn-outline-secondary quick-pay" data-value="20000">Rp20.000</button><button type="button" class="btn btn-outline-secondary quick-pay" data-value="50000">Rp50.000</button></div><input type="number" name="paid_amount" id="paidAmount" class="form-control" min="0" required><div class="d-flex justify-content-between mt-3"><span class="text-secondary">Kembalian</span><strong id="changeAmount">Rp0</strong></div></div><div class="modal-footer border-0"><button class="btn-nav w-100" id="submitOrder" type="submit"><span class="submit-label">Pesan Sekarang</span><span class="spinner-border spinner-border-sm d-none" id="submitSpinner"></span></button></div></form></div></div></div>
<div class="modal fade" id="receiptModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 rounded-4"><div class="modal-body p-4"><div class="text-center mb-3"><div class="brand-mark mx-auto mb-2"><i class="bi bi-check-lg"></i></div><h4>Pesanan berhasil!</h4><p class="text-secondary mb-0">Simpan struk ini sebagai bukti pembayaran.</p></div><div class="receipt border rounded-3 p-3" id="receiptContent"></div><div class="d-flex gap-2 mt-3"><button class="btn btn-outline-secondary flex-fill" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button><button class="btn-nav flex-fill" data-bs-dismiss="modal">Selesai</button></div></div></div></div></div>
@endsection
