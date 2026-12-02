@extends('layouts.public')

@section('title', 'Too many attempts')

@section('content')
<section class="success-hero">
    <div class="container text-center" style="max-width:600px">
        <div class="success-icon mb-3" style="background:#141414"><i class="bi bi-hourglass-split"></i></div>
        <h1 class="font-display display-5">Whoa, slow down!</h1>
        <p class="lead text-muted">We've received too many attempts from your connection. Please wait a minute and try again.</p>
        <a href="{{ url('/register') }}" class="btn btn-dt-outline mt-2">Back to registration</a>
    </div>
</section>
@endsection
