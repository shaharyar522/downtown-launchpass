@extends('layouts.public')

@section('title', 'Temporarily unavailable')

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="success-hero">
    <div class="container text-center" style="max-width:640px">
        <div class="success-icon mb-3" style="background:#141414"><i class="bi bi-qr-code-scan"></i></div>
        <h1 class="font-display display-4">This link is currently unavailable</h1>
        <p class="lead text-muted">Thanks for scanning! This QR code isn't active right now. Please check back soon or get in touch with us.</p>
        @if (setting('contact_phone'))<p class="mb-1"><i class="bi bi-telephone-fill text-danger"></i> {{ setting('contact_phone') }}</p>@endif
        @if (setting('contact_email'))<p><i class="bi bi-envelope-fill text-danger"></i> {{ setting('contact_email') }}</p>@endif
        @if (setting('website_url'))<a href="{{ setting('website_url') }}" class="btn btn-dt-outline mt-2">Visit our website</a>@endif
    </div>
</section>
@endsection
