@php($banner = app(\App\Services\SiteMedia::class)->announcement())
@if ($banner)
    <div class="site-announcement" role="note" style="background:#0d4035;color:#fff;text-align:center;padding:9px 16px;font-size:14px;line-height:1.4;">
        {{ $banner['text'] }}
        @if ($banner['link_url'])
            <a href="{{ $banner['link_url'] }}" style="color:#f2c46d;font-weight:700;text-decoration:underline;margin-left:6px;">{{ $banner['link_label'] ?: 'Learn more' }}</a>
        @endif
    </div>
@endif
