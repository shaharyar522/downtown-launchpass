@props(['voucher', 'name' => null])
{{-- Shows the voucher in the admin-selected format: card, simple code, or both (always the same code). --}}
@php
    $pngData = json_encode([
        'code' => $voucher->voucher_code,
        'discount' => format_discount($voucher->discount_type, $voucher->discount_value, $voucher->currency),
        'heading' => $voucher->heading,
        'description' => $voucher->discount_description,
        'instructions' => $voucher->instructions,
        'expiry' => $voucher->expires_at?->format('j F Y'),
        'name' => $name,
        'restaurant' => setting('restaurant_name'),
        'logo' => brand_asset('logo_path'),
    ]);
@endphp

@if ($voucher->showsCard())
    <x-voucher-card :voucher="$voucher" :name="$name" />
    <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
        <a href="{{ $voucher->pdfUrl() }}" class="btn btn-dt-outline"><i class="bi bi-file-earmark-pdf me-1"></i> Download PDF</a>
        <button type="button" class="btn btn-dt-outline" data-voucher-png="{{ $pngData }}"><i class="bi bi-image me-1"></i> Download PNG</button>
    </div>
@endif

@if ($voucher->showsSimple())
    <div class="code-box mx-auto {{ $voucher->showsCard() ? 'mt-4' : '' }}" style="max-width:560px">
        <div class="text-uppercase small text-muted mb-1" style="letter-spacing:.12em">
            {{ $voucher->showsCard() ? 'Your voucher code' : $voucher->heading }} · {{ $voucher->discount_label }}
        </div>
        <div class="code">{{ $voucher->voucher_code }}</div>
        @if ($voucher->discount_description)<div class="small mt-1">{{ $voucher->discount_label }} {{ $voucher->discount_description }}</div>@endif
        @if ($voucher->expires_at)<div class="small text-muted">Valid until {{ $voucher->expires_at->format('j F Y') }}</div>@endif
        <button type="button" class="btn btn-sm btn-dark mt-2" data-copy="{{ $voucher->voucher_code }}"><i class="bi bi-clipboard"></i> Copy code</button>
    </div>
@endif

@if ($voucher->instructions && ! $voucher->showsCard())
    <p class="text-center mt-3 mb-0"><i class="bi bi-info-circle text-danger"></i> {{ $voucher->instructions }}</p>
@endif
@if ($voucher->terms)
    <p class="fine-print text-center mt-3 mx-auto" style="max-width:560px">{{ $voucher->terms }}</p>
@endif
