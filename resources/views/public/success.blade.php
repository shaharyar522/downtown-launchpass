@extends('layouts.public')

@section('title', "You're registered!")

@section('content')
<section class="success-hero">
    <div class="container">
        <div class="text-center mx-auto" style="max-width:680px">
            <div class="success-icon mb-3"><i class="bi bi-check-lg"></i></div>
            <h1 class="font-display display-3 mb-2">You're on the list, {{ \Illuminate\Support\Str::before($registration->full_name, ' ') }}!</h1>
            <p class="lead text-muted">{{ setting('success_message') }}</p>
        </div>

        <div class="row g-3 justify-content-center my-4" style="max-width:820px;margin-inline:auto">
            <div class="col-sm-4"><div class="info-pill"><div class="k">Opening day</div><div class="v">{{ opening_date_label('D j M Y') }}</div></div></div>
            <div class="col-sm-4"><div class="info-pill"><div class="k">Your expected visit</div><div class="v">{{ $registration->visiting_time_label }}</div></div></div>
            <div class="col-sm-4"><div class="info-pill"><div class="k">Confirmation sent to</div><div class="v text-break">{{ $registration->email }}</div></div></div>
        </div>

        @if ($voucher)
            <div class="my-5">
                <x-voucher-display :voucher="$voucher" :name="$registration->full_name" />
            </div>
            @if ($registration->customer_email_status === 'failed')
                <div class="alert alert-warning mx-auto" style="max-width:560px">
                    We couldn't email your voucher just now, but it's saved — please keep this page or take a screenshot. Our team will resend it shortly.
                </div>
            @endif
        @endif

        <p class="text-center fine-print mt-4">
            <i class="bi bi-info-circle"></i> Your visiting time helps us prepare — it is not a table reservation or guaranteed seating.
        </p>
        <div class="text-center mt-3">
            <a href="{{ setting('website_url') ?: route('register') }}" class="btn btn-dt-outline">Visit {{ $brandName }}</a>
        </div>
    </div>
</section>
@endsection
