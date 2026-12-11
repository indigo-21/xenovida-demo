{{-- One indicator row: Metric name, Value, [ Slider + threshold labels ], Status.
     Fat and muscle mass (kg) also carry the clinician's editable desirable range in the builder. --}}
@props(['metric', 'editable' => false, 'ranges' => []])

@php
    $key = $metric['key'] ?? null;
    $custom = $editable && ($metric['editable_range'] ?? false);
    $unit = $metric['unit'] ?? '';
    $hasScale = ! empty($metric['range']) && $metric['value'] !== null;
@endphp

<div class="rb-metric row align-items-center">
    <div class="col-md-3 col-7">
        <div class="font-weight-bold">{{ $metric['label'] }}</div>
        @if (! empty($metric['desirable']) && ! $custom)
            <div class="small text-muted">Desirable range: {{ $metric['desirable'] }}</div>
        @endif
    </div>
    <div class="col-md-2 col-5 text-md-left text-right">
        <span class="rb-value">{{ $metric['display'] }}</span>
        @if ($metric['value'] !== null && $unit)
            <span class="text-muted small">{{ $unit }}</span>
        @endif
    </div>
    <div class="col-md-5 col-12">
        @if ($hasScale)
            <x-report.slider :metric="$metric" />
        @elseif ($metric['value'] !== null && ! empty($metric['no_scale']))
            <span class="small text-muted">{{ $metric['no_scale'] }}</span>
        @endif
    </div>
    <div class="col-md-2 col-12 rb-status-col">
        @if ($hasScale && $metric['classification'])
            <span class="rb-status">Status:</span>
            <span class="rb-badge rb-{{ $metric['status'] }}">{{ $metric['classification'] }}</span>
        @endif
    </div>

    @if ($custom)
        <div class="col-12 mt-1">
            <div class="form-inline small">
                <label class="mr-2 mb-0" for="range_{{ $key }}_min">Desirable range (kg)</label>
                <input type="number" step="0.1" min="0" id="range_{{ $key }}_min" name="ranges[{{ $key }}][min]" aria-label="{{ $metric['label'] }} range minimum"
                       class="form-control form-control-sm mr-1 @error('ranges.'.$key.'.min', 'report') is-invalid @enderror" style="width:6rem"
                       value="{{ $ranges[$key]['min'] ?? '' }}" placeholder="{{ $metric['range_min'] ?? 'min' }}">
                <span class="mr-1">to</span>
                <input type="number" step="0.1" min="0" id="range_{{ $key }}_max" name="ranges[{{ $key }}][max]" aria-label="{{ $metric['label'] }} range maximum"
                       class="form-control form-control-sm mr-2 @error('ranges.'.$key.'.max', 'report') is-invalid @enderror" style="width:6rem"
                       value="{{ $ranges[$key]['max'] ?? '' }}" placeholder="{{ $metric['range_max'] ?? 'max' }}">
                <span class="text-muted">
                    @if ($metric['range_source'] === 'clinician')
                        Set by the clinician. Clear both fields to use the reference range.
                    @elseif ($metric['range_source'] === 'default')
                        Reference range for this weight: {{ $metric['desirable'] }}. Enter a range to override it.
                    @else
                        No weight recorded, so no reference range. Enter one to see a classification.
                    @endif
                </span>
            </div>
            @error('ranges.'.$key.'.max', 'report') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
    @endif
</div>
