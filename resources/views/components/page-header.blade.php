@props(['title', 'accent' => null, 'crumbs' => [], 'sm' => false, 'anim' => false])
<div class="page-header bg-section {{ $sm ? 'page-header-sm' : '' }}">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="page-header-box">
                    <h1 @class(['text-anime-style-2' => $anim])>{{ $title }}@if ($accent) <span>{{ $accent }}</span>@endif</h1>
                    <nav aria-label="Breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ url('/') }}">home</a></li>
                            @foreach ($crumbs as $crumb)
                                @if ($loop->last)
                                    <li class="breadcrumb-item active" aria-current="page">{{ $crumb[0] }}</li>
                                @else
                                    <li class="breadcrumb-item"><a href="{{ url($crumb[1]) }}">{{ $crumb[0] }}</a></li>
                                @endif
                            @endforeach
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>
