@props(['voucher', 'name' => null])
{{-- Restaurant-branded voucher card (web). Email and PDF versions mirror this design. --}}
<div class="voucher-card" role="img" aria-label="{{ $voucher->discount_label }} voucher, code {{ $voucher->voucher_code }}">
    <span class="vc-notch top"></span><span class="vc-notch bottom"></span>
    <div class="vc-left">
        <div class="vc-heading">{{ $voucher->heading }}</div>
        <div class="vc-discount">{{ $voucher->offer['big'] }}</div>
        <div class="vc-off">{{ $voucher->offer['small'] }}</div>
        @if ($voucher->discount_description)<div class="vc-desc">{{ $voucher->discount_description }}</div>@endif
    </div>
    <div class="vc-right">
        <img src="{{ brand_asset('logo_path') }}" alt="{{ setting('restaurant_name') }}" class="vc-logo">
        <div>
            <div class="vc-label mb-1">Voucher code</div>
            <div class="vc-code">{{ $voucher->voucher_code }}</div>
        </div>
        <div class="vc-meta">
            @if ($name)<div><strong>Issued to:</strong> {{ $name }}</div>@endif
            <div><strong>Launch date:</strong> {{ opening_date_label('j F Y') }}</div>
        </div>
        @if ($voucher->instructions)<div class="vc-meta text-muted">{{ $voucher->instructions }}</div>@endif
    </div>
</div>
