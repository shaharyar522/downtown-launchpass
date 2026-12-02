@extends('layouts.admin')

@section('title', 'Registrations')

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.registrations.index') }}" class="row g-2 align-items-end" data-no-spinner>
            <div class="col-md-6 col-xl-3">
                <label class="form-label" for="search">Search</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Name, email, phone or code">
                </div>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label" for="status">Status</label>
                <select id="status" name="status" class="form-select" data-autosubmit>
                    <option value="">All statuses</option>
                    @foreach (config('launchpass.statuses') as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label" for="slot">Visiting time</label>
                <select id="slot" name="slot" class="form-select" data-autosubmit>
                    <option value="">All times</option>
                    @foreach ($slots as $slot)
                        <option value="{{ $slot->id }}" @selected(($filters['slot'] ?? '') == $slot->id)>{{ $slot->label }}{{ $slot->is_active ? '' : ' (inactive)' }}</option>
                    @endforeach
                    <option value="not_visiting" @selected(($filters['slot'] ?? '') === 'not_visiting')>{{ setting('not_visiting_label') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label" for="date_from">From</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label" for="date_to">To</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
            </div>
            <div class="col-md-6 col-xl-1 d-flex gap-2">
                <button class="btn btn-dark flex-grow-1" type="submit">Filter</button>
            </div>
            @if (array_filter($filters))
                <div class="col-12"><a href="{{ route('admin.registrations.index') }}" class="small"><i class="bi bi-x-circle"></i> Clear filters</a></div>
            @endif
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span>{{ number_format($registrations->total()) }} registration{{ $registrations->total() === 1 ? '' : 's' }} {{ array_filter($filters) ? '(filtered)' : '' }}</span>
        <div class="ms-auto d-flex gap-2">
            <a href="{{ route('admin.registrations.export', array_merge(array_filter($filters), ['format' => 'csv'])) }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-filetype-csv"></i> Export CSV</a>
            <a href="{{ route('admin.registrations.export', array_merge(array_filter($filters), ['format' => 'xlsx'])) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
            <tr><th class="d-none d-md-table-cell">#</th><th>Customer</th><th class="d-none d-lg-table-cell">Phone</th><th class="d-none d-md-table-cell">Visiting time</th><th class="d-none d-sm-table-cell">Voucher</th><th class="d-none d-xl-table-cell">Email</th><th>Status</th><th class="d-none d-md-table-cell">Registered</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            @forelse ($registrations as $r)
                <tr>
                    <td class="text-muted d-none d-md-table-cell">{{ $r->id }}</td>
                    <td>
                        <a href="{{ route('admin.registrations.show', $r) }}" class="fw-semibold text-dark">{{ $r->full_name }}</a>
                        <div class="small text-muted text-break">{{ $r->email }}</div>
                        <div class="small text-muted d-md-none"><i class="bi bi-clock"></i> {{ $r->visiting_time_label }} · {{ local_time($r->created_at)->format('j M') }}</div>
                    </td>
                    <td class="text-nowrap d-none d-lg-table-cell">{{ $r->full_phone }}</td>
                    <td class="d-none d-md-table-cell">{{ $r->visiting_time_label }}</td>
                    <td class="d-none d-sm-table-cell">@if ($r->voucher)<span class="code-pill">{{ $r->voucher->voucher_code }}</span>@else<span class="text-muted">—</span>@endif</td>
                    <td class="d-none d-xl-table-cell"><x-status-badge :status="$r->customer_email_status" /></td>
                    <td>
                        <form method="POST" action="{{ route('admin.registrations.status', $r) }}" data-no-spinner>
                            @csrf @method('PATCH')
                            <select name="registration_status" class="form-select form-select-sm" style="min-width:120px" data-autosubmit aria-label="Status for {{ $r->full_name }}">
                                @foreach (config('launchpass.statuses') as $key => $label)
                                    <option value="{{ $key }}" @selected($r->registration_status === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td class="text-nowrap small d-none d-md-table-cell">{{ local_time($r->created_at)->format('j M Y') }}<div class="text-muted">{{ local_time($r->created_at)->format('H:i') }}</div></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.registrations.show', $r) }}" class="btn btn-sm btn-light" title="View details"><i class="bi bi-eye"></i></a>
                        <form method="POST" action="{{ route('admin.registrations.destroy', $r) }}" class="d-inline"
                              data-confirm="Permanently delete the registration for {{ $r->full_name }}? Their voucher will also be deleted. This cannot be undone." data-confirm-button="Delete">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-light text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-search"></i>No registrations match your filters.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($registrations->hasPages())
        <div class="card-body border-top">{{ $registrations->links() }}</div>
    @endif
</div>
@endsection
