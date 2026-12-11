{{-- Shared slider bar (every report indicator uses this).
     Bands in green / yellow / red, a value marker, threshold labels under the bar, then the band labels.
     Input: $metric from ProfileeReportDataService::metric(). Scale definitions: App\Support\Reports\ReferenceRanges. --}}
@props(['metric'])

@php
    $range = $metric['range'] ?? null;
    $position = $metric['position'] ?? null;
@endphp

@if ($range && $position !== null)
    @php
        $span = max($range['max'] - $range['min'], 0.000001);
        $pct = fn (float $v) => max(0, min(100, ($v - $range['min']) / $span * 100));
        $statusWord = ['good' => 'green', 'warn' => 'yellow', 'bad' => 'red'];
        $described = collect($range['bands'])->map(fn ($b) => $b['label'].' ('.$statusWord[$b['status']].')')->unique()->implode(', ');
    @endphp

    <div class="rb-slider" role="img"
         aria-label="{{ $metric['label'] }}: {{ $metric['display'] }}{{ ! empty($metric['unit']) && $metric['unit'] !== 'points' ? ' '.$metric['unit'] : '' }}, {{ $metric['classification'] }}. Scale: {{ $described }}.">
        <div class="rb-bar">
            <div class="rb-track" aria-hidden="true">
                @foreach ($range['bands'] as $band)
                    <span class="rb-band rb-{{ $band['status'] }}" style="width: {{ ($band['to'] - $band['from']) / $span * 100 }}%"></span>
                @endforeach
            </div>
            <span class="rb-marker rb-{{ $metric['status'] }}" style="left: {{ $position }}%" aria-hidden="true">
                <span class="rb-marker-value">{{ $metric['display'] }}</span>
            </span>
        </div>

        {{-- Threshold labels: scale minimum, every boundary, scale maximum --}}
        <div class="rb-ticks" aria-hidden="true">
            @foreach ($range['ticks'] as $tick)
                <span class="rb-tick {{ $loop->first ? 'rb-tick-first' : ($loop->last ? 'rb-tick-last' : '') }}"
                      style="left: {{ $pct($tick['at']) }}%">{{ $tick['label'] }}</span>
            @endforeach
        </div>

        {{-- Classification labels in band order --}}
        <div class="rb-legend" aria-hidden="true">
            @foreach (collect($range['bands'])->unique('label') as $band)
                <span class="rb-legend-item {{ $band['label'] === $metric['classification'] ? 'rb-legend-on' : '' }}">
                    <span class="rb-swatch rb-{{ $band['status'] }}"></span>{{ $band['label'] }}
                </span>
            @endforeach
        </div>
    </div>
@endif
