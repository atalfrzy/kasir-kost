@extends('layouts.admin')
@section('page-title','Riwayat transaksi')
@section('admin-content')
<div class="table-card">
    <form class="p-3 border-bottom d-flex flex-wrap gap-2" method="get">
        <input class="form-control" style="max-width:180px" type="date" name="date"
               aria-label="Tanggal" value="{{ request('date') }}">
        <select class="form-select" style="max-width:150px" name="month" aria-label="Bulan">
            <option value="">Bulan</option>
            @for($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" @selected(request('month') == $m)>
                    {{ now()->startOfYear()->month($m)->translatedFormat('F') }}
                </option>
            @endfor
        </select>
        <input class="form-control" style="max-width:120px" name="year" placeholder="Tahun"
               aria-label="Tahun" inputmode="numeric" pattern="[0-9]{4}" value="{{ request('year') }}">
        <button class="btn-nav">Filter</button>
        <a class="btn btn-light" href="{{ route('admin.transactions.index') }}">Reset</a>
    </form>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Invoice</th>
                    <th>Pembeli</th>
                    <th>Item</th>
                    <th>Total</th>
                    <th>Laba</th>
                    <th class="pe-4">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $transaction)
                    <tr>
                        <td class="ps-4">
                            <a class="fw-semibold" href="{{ route('admin.transactions.show', $transaction) }}">
                                {{ $transaction->invoice_no }}
                            </a>
                        </td>
                        <td>
                            {{ $transaction->customer_name }}
                            <small class="d-block text-secondary">{{ $transaction->room_number ?: '-' }}</small>
                        </td>
                        <td>{{ $transaction->items->sum('quantity') }}</td>
                        <td>{{ rupiah($transaction->total) }}</td>
                        <td class="text-success">{{ rupiah($transaction->profit) }}</td>
                        <td class="pe-4 text-secondary small">{{ short_date($transaction->created_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5">Tidak ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $transactions->links() }}</div>
</div>
@endsection
