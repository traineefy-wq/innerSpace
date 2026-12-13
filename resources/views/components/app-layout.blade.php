@props(['active' => '', 'title' => null, 'heading' => null, 'accent' => null])
@php $pageTitle = $heading ?? $active; @endphp
<x-layout :title="$title ?? $pageTitle">
    <x-page-header :title="$pageTitle" :accent="$accent" :crumbs="[[$pageTitle]]" sm />
    <div class="in-app">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 mb-4"><x-sidebar :active="$active" /></div>
                <div class="col-lg-9">
                    @if (session('status'))
                        <div class="in-note"><i class="fa-solid fa-circle-check"></i>{{ session('status') }}</div>
                    @endif
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</x-layout>
