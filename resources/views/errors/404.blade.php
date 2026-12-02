@extends('layouts.public')

@section('title', 'Page not found')

@section('content')
<section class="success-hero">
    <div class="container text-center" style="max-width:600px">
        <div class="success-icon mb-3" style="background:#141414"><i class="bi bi-signpost-split"></i></div>
        <h1 class="font-display display-5">Page not found</h1>
        <p class="lead text-muted">The page you're looking for doesn't exist or the link has expired.</p>
        <a href="{{ url('/register') }}" class="btn btn-dt-outline mt-2">Go to registration</a>
    </div>
</section>
@endsection
