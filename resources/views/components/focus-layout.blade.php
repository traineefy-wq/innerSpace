@props(['title' => null, 'heading' => null, 'accent' => null, 'wide' => false])
@php $pageTitle = $heading ?? $title; @endphp
<x-layout :title="$title">
    <x-page-header :title="$pageTitle" :accent="$accent" :crumbs="[[$pageTitle]]" sm />
    <div class="in-app">
        <div class="container">
            <div @class(['in-app-narrow' => ! $wide])>{{ $slot }}</div>
        </div>
    </div>
</x-layout>
