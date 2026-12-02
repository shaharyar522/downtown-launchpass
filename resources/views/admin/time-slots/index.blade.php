@extends('layouts.admin')

@section('title', 'Time Slots')

@section('content')
<div class="alert alert-light border small">
    <i class="bi bi-info-circle"></i> These are the "expected visiting time" options on the public form. This is interest registration only —
    there is no seat capacity or booking confirmation. Hidden slots disappear from the form but existing registrations keep their choice.
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">Visiting time slots</div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th style="width:70px">Order</th><th>Label shown to customers</th><th>Start</th><th>End</th><th>Registrations</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    @forelse ($slots as $slot)
                        <tr>
                            <td class="text-nowrap">
                                <form method="POST" action="{{ route('admin.time-slots.move', [$slot, 'up']) }}" class="d-inline" data-no-spinner>@csrf @method('PATCH')<button class="btn btn-sm btn-light px-1" @disabled($loop->first) title="Move up" aria-label="Move up"><i class="bi bi-arrow-up"></i></button></form>
                                <form method="POST" action="{{ route('admin.time-slots.move', [$slot, 'down']) }}" class="d-inline" data-no-spinner>@csrf @method('PATCH')<button class="btn btn-sm btn-light px-1" @disabled($loop->last) title="Move down" aria-label="Move down"><i class="bi bi-arrow-down"></i></button></form>
                            </td>
                            <td class="fw-semibold">{{ $slot->label }}</td>
                            <td>{{ $slot->start_time_short }}</td>
                            <td>{{ $slot->end_time_short }}</td>
                            <td>{{ $slot->registrations_count }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.time-slots.toggle', $slot) }}" data-no-spinner>
                                    @csrf @method('PATCH')
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" role="switch" @checked($slot->is_active) onchange="this.form.submit()" aria-label="Active">
                                        <span class="small {{ $slot->is_active ? 'text-success' : 'text-muted' }}">{{ $slot->is_active ? 'Active' : 'Hidden' }}</span>
                                    </div>
                                </form>
                            </td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#edit-{{ $slot->id }}" aria-label="Edit"><i class="bi bi-pencil"></i></button>
                                <form method="POST" action="{{ route('admin.time-slots.destroy', $slot) }}" class="d-inline"
                                      data-confirm="Delete the time slot &quot;{{ $slot->label }}&quot;? {{ $slot->registrations_count }} existing registration(s) will keep this label." data-confirm-button="Delete">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger" aria-label="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <tr class="collapse" id="edit-{{ $slot->id }}">
                            <td colspan="7" class="bg-light">
                                <form method="POST" action="{{ route('admin.time-slots.update', $slot) }}" class="row g-2 align-items-end">
                                    @csrf @method('PUT')
                                    <div class="col-6 col-md-2"><label class="form-label">Start</label><input type="time" name="start_time" value="{{ $slot->start_time_short }}" class="form-control form-control-sm" required></div>
                                    <div class="col-6 col-md-2"><label class="form-label">End</label><input type="time" name="end_time" value="{{ $slot->end_time_short }}" class="form-control form-control-sm" required></div>
                                    <div class="col-md-5"><label class="form-label">Label <span class="text-muted fw-normal">(blank = automatic)</span></label><input type="text" name="label" value="{{ $slot->label }}" maxlength="100" class="form-control form-control-sm"></div>
                                    <div class="col-md-3"><button class="btn btn-sm btn-dark w-100">Save changes</button></div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-clock"></i>No time slots yet. Add one using the form.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header">Add a time slot</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.time-slots.store') }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label" for="start_time">Start time</label><input type="time" id="start_time" name="start_time" value="{{ old('start_time') }}" class="form-control" required></div>
                        <div class="col-6"><label class="form-label" for="end_time">End time</label><input type="time" id="end_time" name="end_time" value="{{ old('end_time') }}" class="form-control" required></div>
                        <div class="col-12">
                            <label class="form-label" for="label">Label <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" id="label" name="label" value="{{ old('label') }}" maxlength="100" class="form-control" placeholder="Automatic, e.g. 9:00 PM – 10:00 PM">
                        </div>
                        <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i> Add slot</button></div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">"Might not visit" option</div>
            <div class="card-body">
                <p class="small text-muted">Shown separately below the time slots for customers who want the voucher but may not make opening day.</p>
                <form method="POST" action="{{ route('admin.time-slots.not-visiting') }}">
                    @csrf @method('PUT')
                    <div class="mb-2">
                        <label class="form-label" for="not_visiting_label">Option text</label>
                        <input type="text" id="not_visiting_label" name="not_visiting_label" value="{{ old('not_visiting_label', setting('not_visiting_label')) }}" maxlength="100" class="form-control" required>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="not_visiting_enabled" name="not_visiting_enabled" value="1" @checked(setting_bool('not_visiting_enabled'))>
                        <label class="form-check-label" for="not_visiting_enabled">Show this option on the form</label>
                    </div>
                    <button class="btn btn-dark w-100">Save option</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
