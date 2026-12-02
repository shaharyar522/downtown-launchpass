@extends('layouts.admin')

@section('title', $registration->full_name)

@section('content')
@php($v = $registration->voucher)
<div class="mb-3"><a href="{{ route('admin.registrations.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> All registrations</a></div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center">
                Registration details
                <x-status-badge class="ms-auto" :status="$registration->registration_status" :label="$registration->status_label" />
            </div>
            <div class="card-body">
                <dl class="dl-grid">
                    <dt>Customer name</dt><dd>{{ $registration->full_name }}</dd>
                    <dt>Email</dt><dd><a href="mailto:{{ $registration->email }}">{{ $registration->email }}</a></dd>
                    <dt>Phone</dt><dd><a href="tel:{{ $registration->phone_normalized }}">{{ $registration->full_phone }}</a></dd>
                    <dt>Expected visiting time</dt><dd>{{ $registration->visiting_time_label }} @if ($registration->might_not_visit)<span class="badge text-bg-secondary ms-1">Might not visit</span>@endif</dd>
                    <dt>Registered</dt><dd>{{ local_time($registration->created_at)->format('l j F Y, H:i T') }}</dd>
                    <dt>Consent given</dt><dd>{{ local_time($registration->consent_at)->format('j M Y, H:i') }}</dd>
                    <dt>Voucher email</dt><dd><x-status-badge :status="$registration->customer_email_status" /></dd>
                    <dt>Admin notified</dt><dd>{{ $registration->admin_notified_at ? local_time($registration->admin_notified_at)->format('j M Y, H:i') : 'Not yet' }}</dd>
                </dl>
            </div>
            <div class="card-body border-top">
                <form method="POST" action="{{ route('admin.registrations.status', $registration) }}" class="row g-2 align-items-end">
                    @csrf @method('PATCH')
                    <div class="col-sm-6">
                        <label class="form-label" for="registration_status">Update status</label>
                        <select name="registration_status" id="registration_status" class="form-select">
                            @foreach (config('launchpass.statuses') as $key => $label)
                                <option value="{{ $key }}" @selected($registration->registration_status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6"><button class="btn btn-dark w-100" type="submit">Save status</button></div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Email history</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Type</th><th class="d-none d-sm-table-cell">Recipient</th><th>Status</th><th>When</th></tr></thead>
                    <tbody>
                    @forelse ($registration->emailLogs as $log)
                        <tr>
                            <td>{{ $log->type_label }}</td>
                            <td class="small d-none d-sm-table-cell">{{ $log->recipient }}</td>
                            <td><x-status-badge :status="$log->status" />@if ($log->error_message)<div class="small text-danger mt-1" style="max-width:280px">{{ \Illuminate\Support\Str::limit($log->error_message, 160) }}</div>@endif</td>
                            <td class="small text-nowrap">{{ local_time($log->created_at)->format('j M, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted small">No emails sent yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center">
                Voucher
                @if ($v)<x-status-badge class="ms-auto" :status="$v->effective_status" :label="$v->status_label" />@endif
            </div>
            <div class="card-body">
                @if ($v)
                    <div class="text-center mb-3">
                        <span class="code-pill fs-5">{{ $v->voucher_code }}</span>
                        <button type="button" class="btn btn-sm btn-light ms-1" data-copy="{{ $v->voucher_code }}"><i class="bi bi-clipboard"></i></button>
                    </div>
                    <dl class="dl-grid">
                        <dt>Discount</dt><dd>{{ $v->discount_label }} <span class="text-muted small">({{ $v->discount_type === 'percentage' ? 'percentage' : 'fixed amount' }})</span></dd>
                        <dt>Format</dt><dd>{{ config('launchpass.voucher_formats')[$v->display_format] ?? $v->display_format }}</dd>
                        <dt>Issued</dt><dd>{{ local_time($v->issued_at)->format('j M Y, H:i') }}</dd>
                        <dt>Expires</dt><dd>{{ $v->expires_at?->format('j M Y') ?? 'No expiry' }}</dd>
                        @if ($v->redeemed_at)<dt>Redeemed</dt><dd>{{ local_time($v->redeemed_at)->format('j M Y, H:i') }}</dd>@endif
                    </dl>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a href="{{ $v->publicUrl() }}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="bi bi-eye"></i> Customer view</a>
                        <a href="{{ $v->pdfUrl() }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                    </div>
                    <hr>
                    <form method="POST" action="{{ route('admin.vouchers.status', $v) }}" class="d-flex gap-2 flex-wrap">
                        @csrf @method('PATCH')
                        @if ($v->status !== 'redeemed')
                            <button name="status" value="redeemed" class="btn btn-sm btn-success"><i class="bi bi-check2-circle"></i> Mark redeemed</button>
                        @else
                            <button name="status" value="sent" class="btn btn-sm btn-outline-secondary">Undo redemption</button>
                        @endif
                        @if ($v->status !== 'cancelled')
                            <button name="status" value="cancelled" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i> Cancel voucher</button>
                        @else
                            <button name="status" value="sent" class="btn btn-sm btn-outline-secondary">Reactivate</button>
                        @endif
                    </form>
                @else
                    <p class="text-muted mb-3">No voucher was issued for this registration (voucher generation may have been disabled at the time).</p>
                    <form method="POST" action="{{ route('admin.registrations.voucher', $registration) }}">
                        @csrf
                        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="send_email" value="1" id="send_new" checked><label class="form-check-label" for="send_new">Email the voucher to the customer</label></div>
                        <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-plus-circle"></i> Issue voucher now</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Email actions</div>
            <div class="card-body d-grid gap-2">
                <form method="POST" action="{{ route('admin.registrations.resend', $registration) }}"
                      data-confirm="Re-send the confirmation email to {{ $registration->email }}? It will contain the same voucher code{{ $v ? ' ('.$v->voucher_code.')' : '' }}." data-confirm-button="Send email" data-confirm-class="btn-primary">
                    @csrf
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send"></i> Resend voucher email</button>
                </form>
                <form method="POST" action="{{ route('admin.registrations.notify-admin', $registration) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-dark w-100"><i class="bi bi-bell"></i> Resend admin notification</button>
                </form>
                <div class="form-text">Resending never creates a new voucher code.</div>
            </div>
        </div>

        @if ($v)
            <div class="card mb-3">
                <div class="card-header">Replace voucher <span class="text-muted small fw-normal">(advanced)</span></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.registrations.voucher', $registration) }}"
                          data-confirm="Replace this customer's voucher? If you choose a new code, the old code {{ $v->voucher_code }} will stop being valid." data-confirm-button="Replace voucher">
                        @csrf
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="new_code" value="1" id="new_code"><label class="form-check-label" for="new_code">Generate a new voucher code</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="apply_current_terms" value="1" id="apply_terms"><label class="form-check-label" for="apply_terms">Apply current discount, expiry, format &amp; terms</label></div>
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="send_email" value="1" id="send_email" checked><label class="form-check-label" for="send_email">Email the updated voucher to the customer</label></div>
                        <button class="btn btn-sm btn-outline-danger" type="submit">Replace voucher</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="card border border-danger-subtle">
            <div class="card-header text-danger">Delete customer data</div>
            <div class="card-body">
                <p class="small text-muted">Permanently removes this registration, its voucher and email history (e.g. for a data deletion request).</p>
                <form method="POST" action="{{ route('admin.registrations.destroy', $registration) }}"
                      data-confirm="Permanently delete all data for {{ $registration->full_name }}? This cannot be undone." data-confirm-button="Delete permanently">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete registration</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
