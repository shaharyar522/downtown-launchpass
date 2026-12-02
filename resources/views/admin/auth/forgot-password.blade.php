@extends('layouts.auth')

@section('title', 'Forgot password')

@section('content')
<h1 class="h5 fw-bold mb-2 text-center">Reset your password</h1>
<p class="text-muted small text-center">Enter your admin email and we'll send a reset link. (Requires working email settings.)</p>
<form method="POST" action="{{ route('admin.password.email') }}">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="form-control @error('email') is-invalid @enderror">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2">Send reset link</button>
</form>
<p class="text-center mt-3 mb-0 small"><a href="{{ route('admin.login') }}"><i class="bi bi-arrow-left"></i> Back to login</a></p>
@endsection
