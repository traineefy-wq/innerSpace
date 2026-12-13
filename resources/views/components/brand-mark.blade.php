@props(['compact' => false, 'light' => false])
<span {{ $attributes->class(['brand-mark', 'compact' => $compact, 'on-light' => $light]) }}>
    <svg viewBox="0 0 64 64" role="img" aria-label="InnerSpace Global">
        <ellipse class="leaf-a" cx="24" cy="29" rx="8.5" ry="18" transform="rotate(-45 24 29)" />
        <ellipse class="leaf-b" cx="40" cy="29" rx="8.5" ry="18" transform="rotate(45 40 29)" />
        <ellipse class="leaf-c" cx="32" cy="47" rx="6.5" ry="10" />
    </svg>
    @unless ($compact)
        <span>
            <span class="brand-name">InnerSpace</span>
            <span class="brand-sub">Global</span>
        </span>
    @endunless
</span>
