<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('page-title')@yield('page-title') · @endif{{ $title ?? 'Kantin Nav' }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    @if(request()->is('admin*'))
        @vite('resources/css/admin.css')
    @endif
</head>
<body @class(['owner' => request()->is('admin*')])>
    @if(session('success'))
        <div class="position-fixed top-0 end-0 p-3" style="z-index:1080">
            <div class="toast show border-0 shadow"><div class="toast-body text-success">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            </div></div>
        </div>
    @endif
    @yield('content')
</body>
</html>
