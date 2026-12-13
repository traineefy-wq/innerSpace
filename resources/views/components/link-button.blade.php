@props(['href', 'variant' => 'primary', 'pendingLabel' => null, 'size' => null, 'arrow' => true, 'block' => false])
@php
$variants = [
    'primary' => '',
    'solid' => '',
    'gradient' => '',
    'light' => 'btn-highlighted',
    'white' => 'btn-highlighted',
    'outline' => 'btn-outline-in',
    'danger' => 'btn-danger-in',
];
$classes = trim('btn-default '.($variants[$variant] ?? '').' '.($arrow ? '' : 'btn-noarrow').' '.($size === 'sm' ? 'btn-sm-in' : '').' '.($block ? 'btn-block-in' : ''));
@endphp
<a href="{{ $href }}" data-pending @if ($pendingLabel) data-pending-label="{{ $pendingLabel }}" @endif {{ $attributes->merge(['class' => $classes]) }}><x-spinner /><span data-label>{{ $slot }}</span></a>
