@props(['status', 'label' => null])
<span {{ $attributes->merge(['class' => 'badge badge-status st-'.$status]) }}>{{ $label ?? ucfirst($status) }}</span>
