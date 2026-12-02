@extends('layouts.public')

@section('title', 'Registrations closed')

@section('content')
<section class="success-hero">
    <div class="container text-center" style="max-width:640px">
        <div class="success-icon mb-3" style="background:#141414"><i class="bi bi-door-closed"></i></div>
        <h1 class="font-display display-4">Registrations are closed</h1>
        <p class="lead text-muted">{{ setting('registration_closed_message') }}</p>
        <p class="mb-1"><strong>Opening:</strong> {{ opening_date_label() }}</p>
        <p class="text-muted">{{ setting('restaurant_address') }}</p>
    </div>
</section>
@endsection
