@props(['variant' => 'primary', 'type' => 'button', 'size' => null, 'arrow' => false, 'block' => false])
@php
// Variants map onto the template's .btn-default (see public/css/innerspace.css for the extras).
$variants = [
    'primary' => '',
    'gradient' => '',
    'light' => 'btn-highlighted',
    'outline' => 'btn-outline-in',
    'secondary' => 'btn-outline-in',
    'danger' => 'btn-danger-in',
];
$classes = trim('btn-default '.($variants[$variant] ?? '').' '.($arrow ? '' : 'btn-noarrow').' '.($size === 'sm' ? 'btn-sm-in' : '').' '.($block ? 'btn-block-in' : ''));
@endphp
{{-- data-async: app.js disables it and shows the spinner once its form is submitted. --}}
<button type="{{ $type }}" data-async {{ $attributes->merge(['class' => $classes]) }}><x-spinner /><span data-label>{{ $slot }}</span></button>
