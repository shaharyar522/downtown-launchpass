<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $brandName }} Admin</title>
    <link rel="icon" type="image/png" href="{{ brand_asset('logo_path') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}?v=1" rel="stylesheet">
    @stack('head')
</head>
<body>
@php
    $nav = [
        ['Dashboard', 'admin.dashboard', 'bi-speedometer2', 'admin.dashboard'],
        ['Registrations', 'admin.registrations.index', 'bi-people', 'admin.registrations.*'],
        ['Vouchers', 'admin.vouchers.index', 'bi-ticket-perforated', 'admin.vouchers.*'],
        ['Time Slots', 'admin.time-slots.index', 'bi-clock', 'admin.time-slots.*'],
        ['section' => 'Settings'],
        ['Launch Settings', 'admin.settings.launch', 'bi-rocket-takeoff', 'admin.settings.launch*'],
        ['Voucher Settings', 'admin.settings.voucher', 'bi-sliders', 'admin.settings.voucher*'],
        ['QR Code', 'admin.qr.index', 'bi-qr-code', 'admin.qr.*'],
        ['Email Settings', 'admin.settings.email', 'bi-envelope-at', 'admin.settings.email*'],
        ['General Settings', 'admin.settings.general', 'bi-shop', 'admin.settings.general*'],
        ['section' => 'Account'],
        ['Admin Profile', 'admin.profile', 'bi-person-circle', 'admin.profile*'],
    ];
@endphp
<aside class="sidebar" aria-label="Admin navigation">
    <div class="brand">
        <button type="button" class="sidebar-close" data-toggle-sidebar aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
        <a href="{{ route('admin.dashboard') }}"><img src="{{ brand_asset('logo_path') }}" alt="{{ $brandName }}"></a>
        <small>Launch Manager</small>
    </div>
    <nav class="nav flex-column">
        @foreach ($nav as $item)
            @isset($item['section'])
                <div class="nav-section">{{ $item['section'] }}</div>
            @else
                <a href="{{ route($item[1]) }}" class="nav-link {{ request()->routeIs($item[3]) ? 'active' : '' }}" @if(request()->routeIs($item[3])) aria-current="page" @endif>
                    <i class="bi {{ $item[2] }}"></i> {{ $item[0] }}
                </a>
            @endisset
        @endforeach
        <a href="{{ route('register') }}" target="_blank" rel="noopener" class="nav-link mt-2"><i class="bi bi-box-arrow-up-right"></i> View public form</a>
    </nav>
    <div class="logout">
        <form method="POST" action="{{ route('admin.logout') }}" data-no-spinner>
            @csrf
            <button type="submit" class="nav-link"><i class="bi bi-box-arrow-left"></i> Logout</button>
        </form>
    </div>
</aside>
<div class="sidebar-backdrop"></div>

<div class="main">
    <header class="topbar">
        <button class="btn btn-light d-lg-none" type="button" data-toggle-sidebar aria-label="Open menu"><i class="bi bi-list fs-5"></i></button>
        <h1 class="page-title">@yield('title', 'Dashboard')</h1>
        <div class="ms-auto d-flex align-items-center gap-3">
            @if (! setting_bool('registration_open'))
                <span class="badge text-bg-dark d-none d-md-inline"><i class="bi bi-lock-fill"></i> Registrations closed</span>
            @endif
            <span class="text-muted small d-none d-sm-inline"><i class="bi bi-person-circle"></i> {{ auth()->user()->name }}</span>
        </div>
    </header>

    <main class="content">
        @if ($errors->any() && ! View::hasSection('suppress-error-summary'))
            <div class="alert alert-danger">
                <strong><i class="bi bi-exclamation-triangle"></i> Please fix the following:</strong>
                <ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</div>

{{-- Toasts --}}
<div class="toast-container position-fixed top-0 end-0 p-3">
    @foreach (['toast' => 'text-bg-success', 'toast_error' => 'text-bg-danger'] as $key => $class)
        @if (session($key))
            <div class="toast align-items-center {{ $class }} border-0" role="status" aria-live="polite" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body"><i class="bi {{ $key === 'toast' ? 'bi-check-circle' : 'bi-exclamation-octagon' }} me-1"></i> {{ session($key) }}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        @endif
    @endforeach
</div>

{{-- Shared confirmation dialog --}}
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius:16px">
            <div class="modal-header border-0 pb-0"><h5 class="modal-title">Please confirm</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><p class="confirm-message mb-0"></p></div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger confirm-ok">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="{{ asset('js/admin.js') }}?v=1"></script>
@stack('scripts')
</body>
</html>
