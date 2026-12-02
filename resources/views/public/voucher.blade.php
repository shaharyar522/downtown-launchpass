@extends('layouts.public')

@section('title', 'Your launch voucher')

@push('head')<meta name="robots" content="noindex, nofollow">@endpush

@section('content')
<section class="success-hero">
    <div class="container">
        <div class="text-center mb-4">
            <h1 class="font-display display-4 mb-1">Your launch voucher</h1>
            <p class="text-muted mb-0">We open on {{ opening_date_label() }} · {{ setting('restaurant_address') }}</p>
        </div>

        @if (in_array($voucher->effective_status, ['cancelled', 'expired', 'redeemed'], true))
            <div class="alert alert-warning text-center mx-auto" style="max-width:560px">
                This voucher is <strong>{{ strtolower($voucher->status_label) }}</strong> and can no longer be used.
            </div>
        @endif

        <x-voucher-display :voucher="$voucher" :name="$registration->full_name" />
    </div>
</section>
@endsection
