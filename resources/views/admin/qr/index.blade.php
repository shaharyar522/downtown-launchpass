@extends('layouts.admin')

@section('title', 'QR Code')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card text-center">
            <div class="card-body">
                <div class="mb-2">
                    @if (setting_bool('qr_enabled'))
                        <span class="badge text-bg-success"><i class="bi bi-check-circle"></i> Active</span>
                    @else
                        <span class="badge text-bg-secondary"><i class="bi bi-pause-circle"></i> Disabled – scans show an "unavailable" page</span>
                    @endif
                </div>
                <div class="qr-box my-2">{!! $svg !!}</div>
                <p class="small text-muted mb-3">Permanent QR link</p>
                <div class="input-group input-group-sm mb-3">
                    <input type="text" class="form-control" value="{{ $permanentUrl }}" readonly aria-label="Permanent URL">
                    <button class="btn btn-outline-dark" type="button" data-copy="{{ $permanentUrl }}"><i class="bi bi-clipboard"></i> Copy</button>
                </div>
                <div class="d-flex gap-2 justify-content-center">
                    <a href="{{ route('admin.qr.png') }}" class="btn btn-primary"><i class="bi bi-image"></i> Download PNG</a>
                    <a href="{{ route('admin.qr.pdf') }}" class="btn btn-dark"><i class="bi bi-file-earmark-pdf"></i> Download PDF poster</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Where should the QR code go?</div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Current destination: <a href="{{ $destination }}" target="_blank" rel="noopener" class="text-break">{{ $destination }}</a>
                </p>
                <form method="POST" action="{{ route('admin.qr.update') }}">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label" for="qr_destination">Destination URL</label>
                        <input type="text" id="qr_destination" name="qr_destination" value="{{ old('qr_destination', setting('qr_destination')) }}" class="form-control @error('qr_destination') is-invalid @enderror" placeholder="Leave blank for the registration page ({{ route('register') }})">
                        @error('qr_destination')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Must start with https:// or http://, or be a path on this site such as /register.</div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="qr_enabled" name="qr_enabled" value="1" @checked(setting_bool('qr_enabled'))>
                        <label class="form-check-label" for="qr_enabled">QR code enabled</label>
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save QR settings</button>
                </form>
            </div>
        </div>
        <div class="alert alert-light border small mb-0">
            <i class="bi bi-lightbulb"></i> <strong>No reprinting needed.</strong> The QR code always points to the permanent link above.
            When scanned, the system checks the destination you set here and redirects instantly — so you can change where it goes at any time.
        </div>
    </div>
</div>
@endsection
