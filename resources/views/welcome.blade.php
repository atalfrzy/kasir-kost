<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kantin Nav — Pesan makan tanpa antre</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="shop-page">
    <div class="page-shell" id="shopApp" data-checkout-url="{{ route('transactions.store') }}">
        <header class="site-header">
            <a href="{{ route('home') }}" class="brand" aria-label="Kantin Nav beranda">
                <span class="brand-mark">KN</span>
                <span><strong>Kantin Nav</strong><small>kantin mandiri kost</small></span>
            </a>
            <div class="header-actions">
                <span class="open-badge"><i></i> Buka sekarang</span>
                <button class="icon-button" type="button" aria-label="Lihat ringkasan pesanan" data-open-checkout>
                    <span class="bag-icon">🛍</span><b class="header-count" data-cart-count>0</b>
                </button>
            </div>
        </header>

        <main>
            <section class="hero-section">
                <div>
                    <p class="eyebrow">SELF-SERVICE CANTEEN <span></span></p>
                    <h1>Ambil yang kamu mau,<br><em>bayar dengan mudah.</em></h1>
                    <p class="hero-copy">Pilih menu favoritmu, cek totalnya, lalu ambil pesanan di meja pengambilan.</p>
                </div>
                <div class="hero-note"><span>✦</span><p><strong>Praktis tanpa antre</strong><br>Pesanan tercatat otomatis.</p></div>
            </section>

            <section class="quick-stats" aria-label="Informasi kantin">
                <div class="quick-stat"><span class="stat-icon orange">⌁</span><div><strong>{{ $todayTransactions }}</strong><small>pesanan hari ini</small></div></div>
                <div class="quick-stat"><span class="stat-icon green">✓</span><div><strong>100%</strong><small>self-service</small></div></div>
                <div class="quick-stat"><span class="stat-icon blue">◷</span><div><strong>24 jam</strong><small>siap kapan saja</small></div></div>
            </section>

            <section class="catalog-section">
                <div class="section-heading">
                    <div><p class="eyebrow">MENU HARI INI</p><h2>Pilih makananmu</h2></div>
                    <label class="search-box"><span>⌕</span><input type="search" id="productSearch" placeholder="Cari menu..." autocomplete="off"></label>
                </div>
                <nav class="category-tabs" aria-label="Filter kategori">
                    <button class="category-tab active" type="button" data-category="all">Semua Produk</button>
                    @foreach($categories as $category)
                        <button class="category-tab" type="button" data-category="{{ $category->name }}">{{ $category->name }}</button>
                    @endforeach
                </nav>

                <div class="product-grid" id="productGrid">
                    @foreach($products as $product)
                        @php
                            $stockState = $product->stock === 0 ? 'sold-out' : ($product->stock <= 5 ? 'low-stock' : 'in-stock');
                            $stockText = $product->stock === 0 ? 'Habis' : ($product->stock <= 5 ? 'Tersisa sedikit' : 'Tersedia');
                        @endphp
                        <article class="product-card {{ $stockState }}" data-product-card data-id="{{ $product->id }}" data-name="{{ strtolower($product->name) }}" data-category="{{ $product->category->name }}">
                            <div class="product-image accent-{{ $product->accent }}">
                                <img src="{{ asset($product->image_path ?: 'images/products/default.svg') }}" alt="{{ $product->name }}" loading="lazy" width="640" height="480">
                                <span class="category-label">{{ $product->category->name }}</span>
                            </div>
                            <div class="product-info">
                                <div class="product-topline"><h3>{{ $product->name }}</h3><span class="stock-dot {{ $stockState }}">{{ $stockText }}</span></div>
                                <div class="product-bottomline"><strong>Rp {{ number_format($product->price, 0, ',', '.') }}</strong><small>{{ $product->stock }} stok</small></div>
                                <div class="quantity-control" data-quantity-control="{{ $product->id }}">
                                    <button type="button" data-action="decrease" data-id="{{ $product->id }}" aria-label="Kurangi {{ $product->name }}">−</button>
                                    <span data-quantity="{{ $product->id }}">0</span>
                                    <button type="button" data-action="increase" data-id="{{ $product->id }}" aria-label="Tambah {{ $product->name }}" {{ $product->stock === 0 ? 'disabled' : '' }}>+</button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="empty-state" id="emptyProducts" hidden><span>⌕</span><strong>Menu tidak ditemukan</strong><p>Coba kata kunci atau kategori lain.</p></div>
            </section>
        </main>

        <div class="sticky-cart-bar" id="stickyCartBar">
            <div class="sticky-cart-info"><span class="cart-basket">🛍</span><div><strong><span data-cart-count>0</span> item</strong><small>Total pesanan</small></div></div>
            <strong class="sticky-total" data-cart-total>Rp 0</strong>
            <button class="primary-button sticky-view-button" type="button" data-open-checkout>Lihat Pesanan <span>→</span></button>
        </div>
    </div>

    <div class="sheet-backdrop" data-close-checkout></div>
    <aside class="checkout-sheet" id="checkoutSheet" aria-labelledby="checkoutTitle" aria-modal="true" role="dialog">
        <div class="sheet-handle"></div>
        <div class="sheet-header"><div><p class="eyebrow">RINGKASAN PESANAN</p><h2 id="checkoutTitle">Pesananmu</h2></div><button class="close-button" type="button" aria-label="Tutup" data-close-checkout>×</button></div>
        <div class="checkout-scroll">
            <div class="cart-list" id="cartList"><div class="cart-empty"><span>🛒</span><strong>Keranjang masih kosong</strong><p>Tambahkan menu favoritmu dulu.</p></div></div>
            <div class="total-row"><span>Total belanja</span><strong data-sheet-total>Rp 0</strong></div>
            <form id="checkoutForm" novalidate>
                <div class="form-section"><h3>Data pembeli</h3><label class="field-label" for="customerName">Nama penghuni <span>*</span></label><input class="form-input" id="customerName" name="customer_name" type="text" placeholder="Contoh: Atta" maxlength="80" autocomplete="name" required><p class="field-error" data-error-for="customer_name"></p><label class="field-label" for="roomNumber">Nomor kamar <small>(opsional)</small></label><input class="form-input" id="roomNumber" name="room_number" type="text" placeholder="Contoh: A-03" maxlength="20" inputmode="text"></div>
                <div class="form-section payment-section"><div class="section-title-row"><h3>Pembayaran</h3><span class="cash-chip">💵 Tunai</span></div><label class="field-label" for="paidAmount">Uang dibayarkan <span>*</span></label><div class="money-input"><span>Rp</span><input id="paidAmount" type="text" inputmode="numeric" placeholder="0" autocomplete="off" aria-describedby="paymentFeedback"></div><div class="quick-payments"><button type="button" data-quick-pay="exact">Pas</button><button type="button" data-quick-pay="10000">Rp10.000</button><button type="button" data-quick-pay="20000">Rp20.000</button><button type="button" data-quick-pay="50000">Rp50.000</button></div><p class="payment-feedback" id="paymentFeedback"></p></div>
                <button class="primary-button checkout-button" id="submitCheckout" type="submit" disabled><span class="button-spinner"></span><span class="button-label">Pesan Sekarang</span><span>→</span></button>
                <p class="secure-note">🔒 Data pesanan hanya dipakai untuk mencatat transaksi.</p>
            </form>
        </div>
    </aside>

    <div class="toast" id="toast" role="status" aria-live="polite"><span>✓</span><p></p></div>

    <script>
        window.kantinProducts = @json($catalog);
    </script>
</body>
</html>
