@props([
    'size' => 'sm',
    'state' => 'idle',
    'label' => 'MAGI AI companion',
    'animated' => false,
    'priority' => false,
])

@php
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'sm';
    $state = in_array($state, ['welcome', 'idle', 'thinking', 'responding', 'completed', 'error'], true) ? $state : 'idle';
    $dimensions = ['sm' => 31, 'md' => 42, 'lg' => 54];
    $intro = filter_var($attributes->get('data-intro', 'false'), FILTER_VALIDATE_BOOLEAN);
@endphp

@once
    @push('head')
    <link rel="stylesheet" href="{{ asset('css/magi-avatar.css') }}?v=atlas3">
    <script src="{{ asset('js/magi-sprite.js') }}?v=atlas6" defer></script>
    @endpush
@endonce

<span {{ $attributes->merge([
    'class' => "magi-avatar magi-avatar--{$size}",
    'data-magi-avatar' => '',
    'data-state' => $state,
    'data-animated' => $animated ? 'true' : 'false',
    'data-intro' => $intro ? 'true' : 'false',
    'role' => 'img',
    'aria-label' => $label,
]) }}>
    <img
        class="magi-avatar__static"
        src="{{ asset('assets/branding/magi-avatar-static.png') }}"
        width="{{ $dimensions[$size] }}"
        height="{{ $dimensions[$size] }}"
        alt=""
        aria-hidden="true"
        loading="{{ $priority || !$animated ? 'eager' : 'lazy' }}"
        @if($priority) fetchpriority="high" @endif
        decoding="async"
    >
    @if($animated)
        <span class="magi-avatar__motion" aria-hidden="true">
            <canvas
                class="magi-avatar__canvas"
                width="{{ $dimensions[$size] }}"
                height="{{ $dimensions[$size] }}"
                data-sprite-src="{{ asset('assets/branding/magi-sprite-normalized.png') }}"
                aria-hidden="true"
            ></canvas>
        </span>
    @endif
</span>
