@extends('layouts.public')

@section('title', 'Page expired')

@section('content')
<section class="success-hero">
    <div class="container text-center" style="max-width:600px">
        <div class="success-icon mb-3" style="background:#141414"><i class="bi bi-arrow-clockwise"></i></div>
        <h1 class="font-display display-5">This page has expired</h1>
        <p class="lead text-muted">For your security the form timed out. Please go back, refresh the page and submit again.</p>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/register') }}" class="btn btn-dt-outline mt-2">Go back</a>
    </div>
</section>
@endsection
