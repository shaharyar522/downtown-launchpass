@extends('layouts.admin')

@section('title', 'Voucher Settings')

@section('content')
<div class="alert alert-light border small">
    <i class="bi bi-info-circle"></i> Changes apply to <strong>new</strong> vouchers only. Vouchers already issued keep their original code, discount and terms
    (you can explicitly update an individual voucher from its registration page).
</div>

<div class="row g-3">
    <div class="col-xl-6">
        <form method="POST" action="{{ route('admin.settings.voucher.update') }}">
            @csrf @method('PUT')
            <div class="card">
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="voucher_enabled" name="voucher_enabled" value="1" @checked(old('voucher_enabled', setting_bool('voucher_enabled')))>
                        <label class="form-check-label fw-semibold" for="voucher_enabled">Generate a voucher for every new registration</label>
                    </div>

                    <div class="settings-section-title">Offer / discount</div>
                    <div class="alert alert-light border small py-2 mb-3">
                        Current offer: <strong class="text-danger">{{ current_offer()['label'] }}</strong>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="discount_type">Offer type</label>
                            <select id="discount_type" name="discount_type" class="form-select">
                                <option value="percentage" @selected(old('discount_type', setting('discount_type')) === 'percentage')>Percentage (e.g. 10% OFF)</option>
                                <option value="fixed" @selected(old('discount_type', setting('discount_type')) === 'fixed')>Fixed amount (e.g. {{ currency_symbol() }}5 OFF)</option>
                                <option value="free_item" @selected(old('discount_type', setting('discount_type')) === 'free_item')>Free item – 100% free (e.g. 1 FREE BURGER)</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="discount-value-group">
                            <label class="form-label" for="discount_value">Discount value</label>
                            <div class="input-group">
                                <span class="input-group-text" id="discount-prefix">{{ currency_symbol() }}</span>
                                <input type="number" id="discount_value" name="discount_value" step="0.01" min="0.01" value="{{ old('discount_value', (float) setting('discount_value')) }}" class="form-control">
                                <span class="input-group-text" id="discount-suffix">%</span>
                            </div>
                            <div class="form-text">Currency is set in General Settings ({{ setting('currency') }}).</div>
                        </div>
                        <div class="col-md-6" id="free-item-group">
                            <label class="form-label" for="free_item_name">Free item</label>
                            <input type="text" id="free_item_name" name="free_item_name" maxlength="60" value="{{ old('free_item_name', setting('free_item_name')) }}" class="form-control" placeholder="e.g. Burger">
                            <div class="form-text">Shown as "1 FREE <span id="free-item-preview">{{ mb_strtoupper(setting('free_item_name')) }}</span>".</div>
                        </div>
                        <div class="col-md-6">
                            @php($expiryMode = old('voucher_expiry_mode', setting('voucher_expiry_mode')))
                            <span class="form-label d-block">Valid until</span>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="voucher_expiry_mode" id="expiry-opening" value="opening_date" @checked($expiryMode !== 'custom')>
                                <label class="form-check-label" for="expiry-opening">Launch date <span class="text-muted">({{ opening_date_label('j M Y') }})</span></label>
                            </div>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="voucher_expiry_mode" id="expiry-custom" value="custom" @checked($expiryMode === 'custom')>
                                <label class="form-check-label" for="expiry-custom">A different date</label>
                            </div>
                            <div id="expiry-date-wrap" class="{{ $expiryMode === 'custom' ? '' : 'd-none' }}">
                                <input type="date" id="voucher_expiry_date" name="voucher_expiry_date" value="{{ old('voucher_expiry_date', setting('voucher_expiry_date')) }}" class="form-control form-control-sm" aria-label="Custom expiry date">
                            </div>
                            <div class="form-text">Currently: <strong class="text-danger">valid until {{ current_voucher_expiry_label() }}</strong>. Saving updates every active voucher, including ones already sent.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="voucher_prefix">Code prefix</label>
                            <input type="text" id="voucher_prefix" name="voucher_prefix" value="{{ old('voucher_prefix', setting('voucher_prefix')) }}" maxlength="6" class="form-control text-uppercase" required>
                            <div class="form-text">Codes look like {{ setting('voucher_prefix') }}-{{ strtoupper(\Carbon\Carbon::parse(setting('opening_date'))->format('My')) }}-A8K92</div>
                        </div>
                    </div>

                    <div class="settings-section-title">Voucher display format</div>
                    @foreach (config('launchpass.voucher_formats') as $key => $label)
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="voucher_format" id="fmt-{{ $key }}" value="{{ $key }}" @checked(old('voucher_format', setting('voucher_format')) === $key)>
                            <label class="form-check-label" for="fmt-{{ $key }}">
                                <strong>{{ $label }}</strong>
                                <span class="d-block small text-muted">
                                    @switch($key)
                                        @case('card') Branded voucher card in the email, on the success page, plus PDF &amp; PNG downloads. @break
                                        @case('simple') Clean email with the voucher code clearly highlighted. No card. @break
                                        @default The voucher card and the highlighted code — same single voucher code.
                                    @endswitch
                                </span>
                            </label>
                        </div>
                    @endforeach

                    <div class="settings-section-title">Voucher wording</div>
                    <div class="mb-3">
                        <label class="form-label" for="voucher_heading">Voucher heading</label>
                        <input type="text" id="voucher_heading" name="voucher_heading" value="{{ old('voucher_heading', setting('voucher_heading')) }}" maxlength="100" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="voucher_description">Discount description</label>
                        <input type="text" id="voucher_description" name="voucher_description" value="{{ old('voucher_description', setting('voucher_description')) }}" maxlength="255" class="form-control">
                        <div class="form-text">Appears under the offer, e.g. "10% OFF <em>your first order…</em>" or "1 FREE BURGER <em>100% free – one burger on us</em>".</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="voucher_instructions">Instructions for customers</label>
                        <textarea id="voucher_instructions" name="voucher_instructions" rows="2" maxlength="1000" class="form-control">{{ old('voucher_instructions', setting('voucher_instructions')) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="voucher_terms">Voucher terms &amp; conditions</label>
                        <textarea id="voucher_terms" name="voucher_terms" rows="3" maxlength="3000" class="form-control">{{ old('voucher_terms', setting('voucher_terms')) }}</textarea>
                    </div>

                    <div class="settings-section-title">Customer email template</div>
                    <div class="mb-3">
                        <label class="form-label" for="customer_email_subject">Email subject</label>
                        <input type="text" id="customer_email_subject" name="customer_email_subject" value="{{ old('customer_email_subject', setting('customer_email_subject')) }}" maxlength="150" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="customer_email_intro">Opening paragraph</label>
                        <textarea id="customer_email_intro" name="customer_email_intro" rows="3" maxlength="2000" class="form-control" required>{{ old('customer_email_intro', setting('customer_email_intro')) }}</textarea>
                    </div>
                    <div class="mb-1">
                        <label class="form-label" for="customer_email_closing">Sign-off</label>
                        <textarea id="customer_email_closing" name="customer_email_closing" rows="2" maxlength="1000" class="form-control">{{ old('customer_email_closing', str_replace('\n', "\n", setting('customer_email_closing'))) }}</textarea>
                    </div>
                    <div class="form-text">Placeholders: <code>{name}</code> <code>{first_name}</code> <code>{restaurant}</code> <code>{opening_date}</code> <code>{visiting_time}</code> <code>{voucher_code}</code></div>
                </div>
                <div class="card-body border-top">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg"></i> Save voucher settings</button>
                </div>
            </div>
        </form>
    </div>

    <div class="col-xl-6">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                Email preview <span class="small text-muted fw-normal">(saved settings, sample customer)</span>
                <div class="ms-auto">
                    <a href="{{ route('admin.settings.voucher.preview-pdf') }}" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-file-earmark-pdf"></i> Card PDF</a>
                </div>
            </div>
            <div class="card-body">
                <ul class="nav nav-pills mb-3" role="tablist">
                    @foreach (['card' => 'Voucher card', 'simple' => 'Simple code', 'both' => 'Both'] as $key => $label)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#pv-{{ $key }}" type="button" role="tab">{{ $label }}{{ setting('voucher_format') === $key ? ' ✓' : '' }}</button>
                        </li>
                    @endforeach
                </ul>
                <div class="tab-content">
                    @foreach (['card', 'simple', 'both'] as $key)
                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="pv-{{ $key }}" role="tabpanel">
                            <iframe class="preview-frame" src="{{ route('admin.settings.voucher.preview', $key) }}" title="{{ $key }} preview" loading="lazy"></iframe>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
