@extends('layouts.public')

@section('title', $title)

@section('content')
<section class="py-5">
    <div class="container" style="max-width:820px">
        <div class="content-page">
            <h1>{{ $title }}</h1>
            <div class="mt-3">{!! nl2br(e($body)) !!}</div>
            @if (setting('contact_email'))
                <p class="mt-4 mb-0 small text-muted">Questions? Contact {{ $brandName }} at <a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a>{{ setting('contact_phone') ? ' or '.setting('contact_phone') : '' }}.</p>
            @endif
        </div>
        <div class="text-center mt-4"><a href="{{ route('register') }}" class="btn btn-dt-outline"><i class="bi bi-arrow-left"></i> Back to registration</a></div>
    </div>
</section>
@endsection
