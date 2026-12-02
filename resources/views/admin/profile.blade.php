@extends('layouts.admin')

@section('title', 'Admin Profile')

@section('content')
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Your details</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.profile.update') }}">
                    @csrf @method('PUT')
                    <div class="mb-3"><label class="form-label" for="name">Name</label><input type="text" id="name" name="name" value="{{ old('name', $admin->name) }}" maxlength="100" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label" for="email">Login email</label><input type="email" id="email" name="email" value="{{ old('email', $admin->email) }}" class="form-control" required></div>
                    @if ($admin->last_login_at)<p class="small text-muted">Last login: {{ local_time($admin->last_login_at)->format('j M Y, H:i') }}</p>@endif
                    <button class="btn btn-primary">Save details</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Change password</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.profile.password') }}">
                    @csrf @method('PUT')
                    <div class="mb-3"><label class="form-label" for="current_password">Current password</label><input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password"></div>
                    <div class="mb-3"><label class="form-label" for="password">New password</label><input type="password" id="password" name="password" class="form-control" required autocomplete="new-password"><div class="form-text">At least 10 characters with letters and numbers.</div></div>
                    <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm new password</label><input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
                    <button class="btn btn-dark">Change password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
