@extends('layouts.admin')
@section('page-title','WhatsApp')
@section('admin-content')
@error('whatsapp')
    <div class="alert alert-danger" role="alert">{{ $message }}</div>
@enderror
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="table-card p-4 h-100 d-flex align-items-center gap-3 flex-wrap">
            <div class="kpi-icon"><i class="bi bi-whatsapp"></i></div>
            <div>
                <h2 class="h6 mb-1">Status bot</h2>
                <div class="small text-secondary">Tujuan {{ $ownerNumber }}</div>
            </div>
            <span class="ms-auto badge {{ $connected ? 'text-bg-success' : 'text-bg-secondary' }}" id="botStatus">
                {{ $connected ? 'Terhubung' : 'Belum terhubung' }}
            </span>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="table-card p-4 h-100">
            <h2 class="h6">Riwayat pengiriman</h2>
            <p class="small text-secondary mb-0">Hanya notifikasi ke nomor aktif yang dapat dikirim ulang. Jika bot memakai nomor tujuan, buka chat dengan diri sendiri di WhatsApp.</p>
        </div>
    </div>
</div>
<div class="table-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th class="ps-4">Invoice</th><th>Penerima</th><th>Status</th><th>Percobaan</th><th class="pe-4">Keterangan</th></tr></thead>
            <tbody>
            @forelse($notifications as $notification)
                @php
                    $active = $notification->recipient === $ownerNumber;
                    $sent = $notification->status === 'sent';
                    $failed = $notification->status === 'failed';
                @endphp
                <tr>
                    <td class="ps-4">{{ $notification->transaction?->invoice_no ?: '—' }}</td>
                    <td>{{ $notification->recipient }}</td>
                    <td>
                        @if(!$active)
                            <span class="badge text-bg-secondary">Nomor lama</span>
                        @elseif($sent)
                            <span class="badge text-bg-success">Terkirim</span>
                        @elseif($failed)
                            <span class="badge text-bg-danger">Gagal</span>
                        @else
                            <span class="badge text-bg-warning">Menunggu</span>
                        @endif
                    </td>
                    <td>{{ $notification->attempts }}</td>
                    <td class="pe-4 small text-secondary">
                        @if($sent)
                            Terkirim {{ $notification->sent_at?->format('d/m/Y H:i') }} WIB
                        @elseif(!$active)
                            {{ $failed ? 'Gagal' : 'Tertunda' }} · Diarsipkan
                        @else
                            @if($failed)
                                <div class="text-wrap mb-2">{{ $notification->failureReason() }}</div>
                            @endif
                            <form method="post" action="{{ route('admin.whatsapp.retry', $notification) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary text-nowrap">Kirim ulang</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada notifikasi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $notifications->links() }}</div>
</div>
@endsection
