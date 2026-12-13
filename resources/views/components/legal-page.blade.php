@props(['title', 'accent' => null, 'description' => null])
<x-layout :title="$title" :description="$description">
    <x-page-header :title="$title" :accent="$accent" :crumbs="[[$title]]" anim />
    <div class="in-app">
        <div class="container">
            <div class="in-app-narrow">{{ $slot }}</div>
        </div>
    </div>
</x-layout>
