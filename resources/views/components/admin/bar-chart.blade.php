@props(['series' => [], 'label' => '', 'money' => false])
@php
$max = max(1, ...array_column($series, 'value') ?: [0]);
$total = array_sum(array_column($series, 'value'));
$fmt = fn (int $v) => $money ? \App\Support\Plans::formatRupees($v) : number_format($v);
@endphp
<div class="adm-card">
    <h2>{{ $label }} <small class="text-muted" style="font-weight:400; font-size:13px;">· 30 days: {{ $fmt($total) }}</small></h2>
    <div class="adm-chart" role="img" aria-label="{{ $label }} per day">
        @foreach ($series as $point)
            <div class="bar {{ $point['value'] === 0 ? 'zero' : '' }}" style="height: {{ $point['value'] === 0 ? 2 : max(4, round($point['value'] / $max * 100)) }}%" title="{{ $point['date'] }}: {{ $fmt($point['value']) }}"></div>
        @endforeach
    </div>
    @if ($series)
        <div class="adm-chart-axis"><span>{{ \Illuminate\Support\Carbon::parse($series[0]['date'])->format('j M') }}</span><span>{{ \Illuminate\Support\Carbon::parse(end($series)['date'])->format('j M') }}</span></div>
    @endif
</div>
