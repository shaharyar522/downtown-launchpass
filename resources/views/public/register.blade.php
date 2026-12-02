@extends('layouts.public')

@section('title', setting('form_heading'))

@php
    $voucherOn = setting_bool('voucher_enabled');
    $discount = format_discount(setting('discount_type'), setting('discount_value'));
    $heading = setting('form_heading');
    // Split "WE'RE OPENING SOON!" so the final word gets the brand-red accent.
    $words = preg_split('/\s+/', trim($heading));
    $last = count($words) > 1 ? array_pop($words) : null;
@endphp

@section('content')
<section class="hero">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <span class="hero-chip"><i class="bi bi-stars"></i> New location · {{ opening_date_label('j F Y') }}</span>
                <h1 class="hero-title">
                    {{ implode(' ', $words) }}
                    @if ($last)<span class="accent">{{ $last }}</span>@endif
                </h1>
                <p class="hero-lead">{{ setting('form_description') }}</p>

                <ul class="perks">
                    @if ($voucherOn)
                        <li><i class="bi bi-ticket-perforated-fill"></i><span>An exclusive <strong>{{ $discount }} off</strong> launch voucher, emailed instantly</span></li>
                    @endif
                    <li><i class="bi bi-lightning-charge-fill"></i><span>Be the first to try our new location</span></li>
                    <li><i class="bi bi-geo-alt-fill"></i><span>{{ setting('restaurant_address') }}</span></li>
                </ul>

                <div id="countdown" class="countdown" data-target="{{ \Carbon\Carbon::parse(setting('opening_date'), setting('timezone'))->toIso8601String() }}" aria-label="Countdown to opening day">
                    <div class="unit"><span class="num" data-u="d">–</span><span class="lbl">Days</span></div>
                    <div class="unit"><span class="num" data-u="h">–</span><span class="lbl">Hours</span></div>
                    <div class="unit"><span class="num" data-u="m">–</span><span class="lbl">Mins</span></div>
                    <div class="unit"><span class="num" data-u="s">–</span><span class="lbl">Secs</span></div>
                </div>

                <div class="hero-visual d-none d-lg-block">
                    <img src="{{ brand_asset('hero_image_path') }}" alt="{{ $brandName }} food" loading="eager">
                    @if ($voucherOn)
                        <div class="hero-badge"><span class="big">{{ $discount }}</span><span class="small">OFF</span></div>
                    @endif
                </div>
            </div>

            <div class="col-lg-6">
                <div class="form-card" id="register">
                    <div class="form-card-head">
                        <h2>{{ $voucherOn ? 'Claim your '.$discount.' off' : 'Register your interest' }}</h2>
                        <p>Takes 30 seconds. No account needed.</p>
                    </div>
                    <div class="form-card-body">
                        @if (session('form_error'))
                            <div class="alert alert-warning">{{ session('form_error') }}</div>
                        @endif
                        @if (session('duplicate'))
                            <div class="alert alert-info d-flex gap-2" role="alert">
                                <i class="bi bi-info-circle-fill"></i>
                                <div>You're already on our list! Your voucher was emailed when you first registered. Need help? Contact us at {{ setting('contact_email') }}.</div>
                            </div>
                        @endif

                        <form id="registration-form" method="POST" action="{{ route('register.store') }}" novalidate>
                            @csrf
                            <input type="hidden" name="submission_token" value="{{ old('submission_token', $submissionToken) }}">
                            <div class="hp-field" aria-hidden="true">
                                <label for="website">Website</label>
                                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full name</label>
                                <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required minlength="2" maxlength="100" autocomplete="name"
                                       class="form-control @error('full_name') is-invalid @enderror" placeholder="e.g. Sarah Ahmed">
                                @error('full_name')<div class="invalid-feedback">{{ $message }}</div>@else<div class="invalid-feedback">Please enter your full name.</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" inputmode="email"
                                       class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@else<div class="invalid-feedback">Please enter a valid email address.</div>@enderror
                                <div class="form-text">Your voucher will be sent here.</div>
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone number</label>
                                <div class="input-group has-validation">
                                    <select name="phone_country_code" class="form-select cc @error('phone_country_code') is-invalid @enderror" aria-label="Country code" required>
                                        @foreach (config('launchpass.country_codes') as $code => $label)
                                            <option value="{{ $code }}" title="{{ $label }}" @selected(old('phone_country_code', '+44') === $code)>{{ $code }} {{ \Illuminate\Support\Str::before($label, ' (') === 'United Kingdom' ? 'UK' : \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before($label, ' ('), 10, '') }}</option>
                                        @endforeach
                                    </select>
                                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel-national" inputmode="tel" pattern="[0-9\s\-\(\)\+]{6,20}"
                                           class="form-control @error('phone') is-invalid @enderror" placeholder="07700 900123">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@else<div class="invalid-feedback">Please enter a valid phone number.</div>@enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <span class="form-label d-block" id="slot-label">Expected visiting time on opening day</span>
                                <div id="slot-group" role="radiogroup" aria-labelledby="slot-label" class="@error('visiting_time') is-invalid-group @enderror">
                                    @if ($slots->isEmpty() && ! setting_bool('not_visiting_enabled'))
                                        <p class="text-muted small mb-0">Visiting times will be announced soon.</p>
                                    @endif
                                    <div class="slot-grid">
                                        @foreach ($slots as $slot)
                                            <div>
                                                <input type="radio" class="btn-check" name="visiting_time" id="slot-{{ $slot->id }}" value="{{ $slot->id }}" autocomplete="off" required @checked(old('visiting_time') == (string) $slot->id)>
                                                <label class="btn btn-slot" for="slot-{{ $slot->id }}">{{ $slot->label }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                    @if (setting_bool('not_visiting_enabled'))
                                        <div class="slot-divider">or</div>
                                        <input type="radio" class="btn-check" name="visiting_time" id="slot-none" value="not_visiting" autocomplete="off" required @checked(old('visiting_time') === 'not_visiting')>
                                        <label class="btn btn-not-visiting" for="slot-none"><i class="bi bi-calendar-x me-2"></i>{{ setting('not_visiting_label') }}</label>
                                    @endif
                                </div>
                                <div id="slot-error" class="text-danger small mt-1 {{ $errors->has('visiting_time') ? '' : 'd-none' }}">{{ $errors->first('visiting_time') ?: 'Please choose an expected visiting time.' }}</div>
                                <div class="form-text"><i class="bi bi-info-circle"></i> This just helps us prepare — it is not a table reservation or guaranteed seating.</div>
                            </div>

                            <div class="consent-box mb-3">
                                <div class="form-check">
                                    <input class="form-check-input @error('consent') is-invalid @enderror" type="checkbox" value="1" id="consent" name="consent" required @checked(old('consent'))>
                                    <label class="form-check-label" for="consent">
                                        {{ setting('consent_text') }} <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Read the Privacy Policy</a>.
                                    </label>
                                    @error('consent')<div class="invalid-feedback">{{ $message }}</div>@else<div class="invalid-feedback">Please tick this box to continue.</div>@enderror
                                </div>
                                <div class="text-muted mt-2" style="font-size:.76rem">
                                    <i class="bi bi-shield-lock"></i> Why we ask: we use your details only to send your launch voucher and contact you about the opening. We never sell your data.
                                </div>
                            </div>

                            <button type="submit" class="btn btn-dt">
                                <span class="spinner-border spinner-border-sm me-2 d-none" aria-hidden="true"></span>
                                <span class="label">{{ $voucherOn ? 'Claim my voucher' : 'Register my interest' }}</span>
                            </button>
                            <p class="fine-print text-center mt-3 mb-0">One registration per person. <a href="{{ route('terms') }}" target="_blank" rel="noopener">Terms apply</a>.</p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
