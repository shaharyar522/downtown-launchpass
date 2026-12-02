@extends('layouts.public')

@section('title', 'Link not valid')

@section('content')
<section class="success-hero">
    <div class="container text-center" style="max-width:600px">
        <div class="success-icon mb-3" style="background:#141414"><i class="bi bi-shield-x"></i></div>
        <h1 class="font-display display-5">This link isn't valid</h1>
        <p class="lead text-muted">The link may be incomplete or has been changed. Please use the link from your voucher email.</p>
        <a href="{{ url('/register') }}" class="btn btn-dt-outline mt-2">Go to registration</a>
    </div>
</section>
@endsection
