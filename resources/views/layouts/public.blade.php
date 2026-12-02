<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', setting('form_heading')) · {{ $brandName }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(setting('form_description'), 155) }}">
    <meta name="theme-color" content="#e30326">
    <meta property="og:title" content="{{ $brandName }} – {{ setting('form_heading') }}">
    <meta property="og:description" content="{{ setting('form_description') }}">
    <meta property="og:image" content="{{ brand_asset('hero_image_path') }}">
    <link rel="icon" type="image/png" href="{{ brand_asset('logo_path') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/public.css') }}?v=6" rel="stylesheet">
    @stack('head')
</head>
<body>
    @php($announcement = app(\App\Services\SettingsService::class)->render((string) setting('announcement_text')))
    @if (trim($announcement) !== '' && ! View::hasSection('hide_announcement'))
        <div class="announce"><i class="bi bi-megaphone-fill me-1 text-warning"></i> {{ $announcement }}</div>
    @endif

    <header class="site-header">
        <div class="container d-flex align-items-center justify-content-between py-2">
            <a href="{{ route('register') }}" aria-label="{{ $brandName }} home">
                <img src="{{ brand_asset('logo_path') }}" alt="{{ $brandName }}" class="logo">
            </a>
            @if (setting('restaurant_tagline'))
                <span class="tagline d-none d-sm-inline">{{ setting('restaurant_tagline') }}</span>
            @endif
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="row g-4 align-items-start">
                <div class="col-md-5">
                    <div class="brand">{{ $brandName }}</div>
                    @if (setting('restaurant_tagline'))<div class="text-uppercase small" style="letter-spacing:.15em">{{ setting('restaurant_tagline') }}</div>@endif
                    @unless (View::hasSection('hide_announcement'))<p class="mt-3 mb-0 small">Opening {{ opening_date_label() }}</p>@endunless
                </div>
                <div class="col-md-4">
                    @if (setting('restaurant_address'))<p class="mb-2"><i class="bi bi-geo-alt-fill me-2 text-danger"></i>{{ setting('restaurant_address') }}</p>@endif
                    @if (setting('contact_phone'))<p class="mb-2"><i class="bi bi-telephone-fill me-2 text-danger"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact_phone')) }}">{{ setting('contact_phone') }}</a></p>@endif
                    @if (setting('contact_email'))<p class="mb-2"><i class="bi bi-envelope-fill me-2 text-danger"></i><a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></p>@endif
                </div>
                <div class="col-md-3 text-md-end">
                    @if (setting('instagram_url'))<a href="{{ setting('instagram_url') }}" class="me-3" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram fs-4"></i></a>@endif
                    @if (setting('website_url'))<a href="{{ setting('website_url') }}" target="_blank" rel="noopener" aria-label="Website"><i class="bi bi-globe2 fs-4"></i></a>@endif
                    <div class="mt-3 small">
                        <a href="{{ route('privacy') }}">Privacy Policy</a> · <a href="{{ route('terms') }}">Terms</a>
                    </div>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <p class="small mb-0 text-white-50">&copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.</p>
        </div>
    </footer>

    <script src="{{ asset('js/public.js') }}?v=7" defer></script>
    @stack('scripts')
</body>
</html>
