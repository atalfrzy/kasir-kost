<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $transaction->invoice_no }} — Kantin Nav</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .receipt-page{min-height:100vh;display:grid;place-items:center;padding:36px 16px;background:#f3f8f3}.receipt-card{width:min(100%,480px);background:#fff;border:1px solid #e5ede7;border-radius:22px;padding:32px;box-shadow:0 18px 50px rgba(28,62,48,.08)}.success-mark{width:54px;height:54px;display:grid;place-items:center;margin:0 auto 16px;border-radius:50%;background:#e9f7ed;color:#4c9b63;font-size:26px}.receipt-card h1{font-family:Fraunces,Georgia,serif;text-align:center;font-size:30px;letter-spacing:-.04em;margin:0}.receipt-sub{text-align:center;color:#78827e;font-size:12px;line-height:1.6;margin:8px 0 25px}.receipt-meta{display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:16px 0;border-top:1px dashed #dce6df;border-bottom:1px dashed #dce6df}.receipt-meta small,.receipt-meta strong{display:block}.receipt-meta small{font-size:10px;color:#89948e;margin-bottom:4px}.receipt-meta strong{font-size:12px}.receipt-items{padding:10px 0}.receipt-item{display:flex;justify-content:space-between;gap:15px;padding:9px 0;font-size:12px}.receipt-item small{display:block;color:#89948e;font-size:10px;margin-top:3px}.receipt-item>strong{white-space:nowrap}.receipt-summary{border-top:1px dashed #dce6df;padding-top:13px}.receipt-line{display:flex;justify-content:space-between;padding:5px 0;color:#6f7b75;font-size:12px}.receipt-line.total{color:#17211d;font-weight:700;font-size:14px}.receipt-line.change{margin-top:8px;padding:13px 12px;border-radius:10px;background:#edf8ef;color:#36794c;font-weight:700;font-size:14px}.receipt-actions{display:flex;gap:9px;margin-top:24px}.receipt-actions a,.receipt-actions button{flex:1;text-align:center;border:0;border-radius:9px;padding:12px 8px;text-decoration:none;font-size:11px;font-weight:700;cursor:pointer}.receipt-actions a{background:#183e30;color:#fff}.receipt-actions button{border:1px solid #dfe7e1;background:#fff;color:#29634b}@media(max-width:480px){.receipt-card{padding:24px 18px}.receipt-actions{flex-direction:column}}
    </style>
</head>
<body>
    <main class="receipt-page">
        <section class="receipt-card" aria-label="Struk transaksi">
            <div class="success-mark">✓</div>
            <h1>Pesanan Berhasil!</h1>
            <p class="receipt-sub">Terima kasih sudah berbelanja di Kantin Nav.<br>Pesananmu sudah tercatat.</p>
            <div class="receipt-meta">
                <div><small>Nomor invoice</small><strong>{{ $transaction->invoice_no }}</strong></div>
                <div><small>Waktu transaksi</small><strong>{{ $transaction->created_at->format('d/m/Y H:i') }} WIB</strong></div>
                <div><small>Nama pembeli</small><strong>{{ $transaction->customer_name }}</strong></div>
                <div><small>Nomor kamar</small><strong>{{ $transaction->room_number ?: '—' }}</strong></div>
            </div>
            <div class="receipt-items">
                @foreach($transaction->items as $item)
                    <div class="receipt-item"><div>{{ $item->product_name }}<small>{{ $item->quantity }} x Rp {{ number_format($item->price, 0, ',', '.') }}</small></div><strong>Rp {{ number_format($item->line_total, 0, ',', '.') }}</strong></div>
                @endforeach
            </div>
            <div class="receipt-summary">
                <div class="receipt-line total"><span>Total belanja</span><span>Rp {{ number_format($transaction->total, 0, ',', '.') }}</span></div>
                <div class="receipt-line"><span>Uang dibayarkan</span><span>Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span></div>
                <div class="receipt-line change"><span>Kembalian</span><span>Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</span></div>
            </div>
            <div class="receipt-actions"><button type="button" onclick="window.print()">Cetak struk</button><a href="{{ route('home') }}">Kembali belanja</a></div>
        </section>
    </main>
</body>
</html>
