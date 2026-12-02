@props(['label', 'value', 'icon', 'tone' => 'red', 'href' => null])
<div class="card stat-card tone-{{ $tone }}">
    <div class="icon"><i class="bi {{ $icon }}"></i></div>
    <div class="flex-grow-1">
        <div class="value">{{ number_format($value) }}</div>
        <div class="label">
            @if ($href)<a href="{{ $href }}" class="stretched-link text-reset text-decoration-none">{{ $label }}</a>@else{{ $label }}@endif
        </div>
    </div>
</div>
