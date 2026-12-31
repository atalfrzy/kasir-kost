@extends('layouts.admin')
@section('page-title','Pengaturan')
@section('admin-content')
@if(session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif
<div class="row g-4">
    <div class="col-lg-6">
        <div class="table-card p-4 h-100">
            <h2 class="h6"><i class="bi bi-envelope me-1"></i>Ganti email</h2>
            <p class="small text-secondary">Email dipakai untuk masuk ke halaman admin. Masukkan password sekarang untuk konfirmasi.</p>
            @if($errors->updateEmail->any())
                <div class="alert alert-danger small py-2">{{ $errors->updateEmail->first() }}</div>
            @endif
            <form method="post" action="{{ route('admin.settings.email') }}">
                @csrf
                @method('PUT')
                <label class="form-label">Email baru</label>
                <input class="form-control mb-3" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                <label class="form-label">Password sekarang</label>
                <input class="form-control mb-3" type="password" name="current_password" required placeholder="********">
                <button class="btn-nav">Simpan email <i class="bi bi-arrow-right ms-1"></i></button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="table-card p-4 h-100">
            <h2 class="h6"><i class="bi bi-lock me-1"></i>Ganti password</h2>
            <p class="small text-secondary">Password baru minimal 8 karakter. Masukkan password sekarang untuk konfirmasi.</p>
            @if($errors->updatePassword->any())
                <div class="alert alert-danger small py-2">{{ $errors->updatePassword->first() }}</div>
            @endif
            <form method="post" action="{{ route('admin.settings.password') }}">
                @csrf
                @method('PUT')
                <label class="form-label">Password sekarang</label>
                <input class="form-control mb-3" type="password" name="current_password" required placeholder="********">
                <label class="form-label">Password baru</label>
                <input class="form-control mb-3" type="password" name="password" required placeholder="********">
                <label class="form-label">Ulangi password baru</label>
                <input class="form-control mb-3" type="password" name="password_confirmation" required placeholder="********">
                <button class="btn-nav">Simpan password <i class="bi bi-arrow-right ms-1"></i></button>
            </form>
        </div>
    </div>
</div>
@endsection
