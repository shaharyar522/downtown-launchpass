<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · {{ $brandName }} Admin</title>
    <link rel="icon" type="image/png" href="{{ brand_asset('logo_path') }}">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}?v=2" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="text-center mb-4">
            <img src="{{ brand_asset('logo_path') }}" alt="{{ $brandName }}" class="logo">
            <div class="text-uppercase text-muted small mt-2" style="letter-spacing:.16em">Launch Manager</div>
        </div>
        @if (session('toast'))<div class="alert alert-success small">{{ session('toast') }}</div>@endif
        @if (session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
        @yield('content')
    </div>
</div>
</body>
</html>
