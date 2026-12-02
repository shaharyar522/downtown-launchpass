@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
<h1 class="h5 fw-bold mb-3 text-center">Choose a new password</h1>
<form method="POST" action="{{ route('admin.password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required class="form-control @error('email') is-invalid @enderror">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">New password</label>
        <input id="password" type="password" name="password" required autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">At least 10 characters, including letters and numbers.</div>
    </div>
    <div class="mb-4">
        <label for="password_confirmation" class="form-label">Confirm new password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2">Reset password</button>
</form>
@endsection
