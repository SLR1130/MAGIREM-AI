@props([
    'variant' => 'emblem',
    'alt' => null,
    'class' => '',
])

@php
    $isFull = $variant === 'full';
    $assetPath = 'assets/branding/magirem-intro-icon-512.png';
    $logoAlt = $alt ?? (config('branding.name') . ' emblem');
@endphp

<img
    class="magirem-logo magirem-logo--{{ $isFull ? 'full' : 'emblem' }} {{ $class }}"
    src="{{ asset($assetPath) }}"
    alt="{{ $logoAlt }}"
    width="512"
    height="512"
    decoding="async"
>
