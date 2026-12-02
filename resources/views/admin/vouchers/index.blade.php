@extends('layouts.admin')

@section('title', 'Vouchers')

@section('content')
<div class="alert alert-light border small">
    <i class="bi bi-info-circle"></i> There is no till/POS integration — when a customer uses their voucher in store, mark it as <strong>Redeemed</strong> here.
    Vouchers past their expiry date show as <strong>Expired</strong> automatically.
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end" data-no-spinner>
            <div class="col-md-6">
                <label class="form-label" for="search">Search</label>
                <input type="search" id="search" name="search" value="{{ $search }}" class="form-control" placeholder="Voucher code, customer name or email">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="status">Status</label>
                <select id="status" name="status" class="form-select" data-autosubmit>
                    <option value="">All statuses</option>
                    @foreach (config('launchpass.voucher_statuses') as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-dark flex-grow-1" type="submit">Filter</button>
                @if ($search || $status)<a href="{{ route('admin.vouchers.index') }}" class="btn btn-light">Clear</a>@endif
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">{{ number_format($vouchers->total()) }} voucher{{ $vouchers->total() === 1 ? '' : 's' }}</div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Voucher code</th><th class="d-none d-sm-table-cell">Customer</th><th class="d-none d-xl-table-cell">Type</th><th class="d-none d-md-table-cell">Value</th><th class="d-none d-lg-table-cell">Issued</th><th class="d-none d-md-table-cell">Expires</th><th>Status</th><th class="d-none d-xl-table-cell">Email</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse ($vouchers as $v)
                <tr>
                    <td><span class="code-pill">{{ $v->voucher_code }}</span><div class="small text-muted d-sm-none mt-1">{{ $v->registration->full_name }} · {{ format_discount($v->discount_type, $v->discount_value, $v->currency) }}</div></td>
                    <td class="d-none d-sm-table-cell"><a href="{{ route('admin.registrations.show', $v->registration_id) }}" class="text-dark fw-semibold">{{ $v->registration->full_name }}</a></td>
                    <td class="d-none d-xl-table-cell">{{ $v->discount_type === 'percentage' ? 'Percentage' : 'Fixed amount' }}</td>
                    <td class="fw-semibold d-none d-md-table-cell">{{ format_discount($v->discount_type, $v->discount_value, $v->currency) }}</td>
                    <td class="small text-nowrap d-none d-lg-table-cell">{{ local_time($v->issued_at)->format('j M Y') }}</td>
                    <td class="small text-nowrap d-none d-md-table-cell">{{ $v->expires_at?->format('j M Y') ?? '—' }}</td>
                    <td><x-status-badge :status="$v->effective_status" :label="$v->status_label" /></td>
                    <td class="d-none d-xl-table-cell"><x-status-badge :status="$v->registration->customer_email_status" /></td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('admin.vouchers.status', $v) }}" class="d-inline-flex gap-1">
                            @csrf @method('PATCH')
                            @if ($v->status !== 'redeemed')
                                <button name="status" value="redeemed" class="btn btn-sm btn-success" title="Mark as redeemed"><i class="bi bi-check2-circle"></i> Redeem</button>
                            @else
                                <button name="status" value="sent" class="btn btn-sm btn-light" title="Undo redemption"><i class="bi bi-arrow-counterclockwise"></i></button>
                            @endif
                            @if ($v->status !== 'cancelled')
                                <button name="status" value="cancelled" class="btn btn-sm btn-light text-danger" title="Cancel voucher"><i class="bi bi-x-circle"></i></button>
                            @else
                                <button name="status" value="sent" class="btn btn-sm btn-light" title="Reactivate"><i class="bi bi-arrow-repeat"></i></button>
                            @endif
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-ticket-perforated"></i>No vouchers found.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($vouchers->hasPages())
        <div class="card-body border-top">{{ $vouchers->links() }}</div>
    @endif
</div>
@endsection
