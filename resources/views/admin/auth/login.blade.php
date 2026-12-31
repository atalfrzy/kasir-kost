@extends('layouts.app')
@section('content')
<main class="auth-page"><div class="col-11 col-sm-8 col-md-5 col-lg-4"><div class="text-center mb-4"><span class="brand-mark mx-auto mb-3"><i class="bi bi-shop"></i></span><h1 class="h3">Masuk ke Kantin Nav</h1><p class="text-secondary">Kelola kantinmu dengan ringkas.</p></div><div class="soft-card p-4"><form method="post" action="{{ route('admin.login.store') }}">
@csrf
@if($errors->any())<div class="alert alert-danger small">{{ $errors->first() }}</div>@endif
<label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="admin@kantin-nav.test"><label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required placeholder="********"><div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label small" for="remember">Ingat saya</label></div><button class="btn-nav w-100">Masuk <i class="bi bi-arrow-right ms-1"></i></button></form></div><a href="{{ route('home') }}" class="d-block text-center small text-secondary mt-3"><i class="bi bi-arrow-left me-1"></i>Kembali ke kasir</a></div></main>
@endsection
