{{-- Segmental score chart (see documentation/reference-images/segmental-analysis-report.png):
     scores from -4 to +4 for arms | trunk | legs, paired limbs joined by a line, with Score and Mass rows below. --}}
@props(['rows', 'type', 'title'])

@php
    // Column order and grouping follow the reference image.
    $columns = ['left_arm', 'right_arm', 'trunk', 'left_leg', 'right_leg'];
    $panels = [[0, 2], [2, 1], [3, 2]];          // [first column, column count]
    // Classification under each column: score 2 or more High, -2 or less Low, else Average (reference 8.2).
    $scoreKey = "{$type}_score";
    $massKey = "{$type}_mass_kg";
    $w = 100;                                     // width of one column in the SVG
    $top = 10;
    $height = 150;
    $y = fn (float $score) => $top + ((4 - max(-4, min(4, $score))) / 8) * $height;
    $x = fn (int $i) => $i * $w + $w / 2;
    $fmt = fn ($n, int $dp) => $n === null ? '—' : rtrim(rtrim(number_format((float) $n, $dp, '.', ''), '0'), '.');
@endphp

<div class="rb-segment rb-segment-{{ $type }}">
    <h6 class="rb-segment-title">{{ $title }}</h6>

    <div class="rb-segment-grid">
        <div></div>
        <div class="rb-segment-heads">
            @foreach ($columns as $c)
                <span>{{ $rows[$c]['label'] }}</span>
            @endforeach
        </div>

        <div class="rb-segment-axis">Score</div>
        <svg viewBox="-30 0 {{ 5 * $w + 30 }} {{ $top * 2 + $height }}" class="rb-segment-svg" role="img"
             aria-label="{{ $title }} score by segment">
            @foreach ([4, 3, 2, 1, 0, -1, -2, -3, -4] as $tick)
                <line x1="0" x2="{{ 5 * $w }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" class="{{ $tick === 0 ? 'rb-axis-zero' : 'rb-gridline' }}" />
                @if (in_array($tick, [4, 2, 0, -2, -4]))
                    <text x="-6" y="{{ $y($tick) + 3 }}" text-anchor="end" class="rb-axis-label">{{ $tick > 0 ? '+'.$tick : $tick }}</text>
                @endif
            @endforeach

            @foreach ($panels as [$first, $count])
                <rect x="{{ $first * $w }}" y="{{ $top }}" width="{{ $count * $w }}" height="{{ $height }}" class="rb-panel" />
            @endforeach

            {{-- Arms and legs are joined to show left against right. --}}
            @foreach ([[0, 1], [3, 4]] as [$a, $b])
                @php $sa = $rows[$columns[$a]][$scoreKey]; $sb = $rows[$columns[$b]][$scoreKey]; @endphp
                @if ($sa !== null && $sb !== null)
                    <line x1="{{ $x($a) }}" x2="{{ $x($b) }}" y1="{{ $y($sa) }}" y2="{{ $y($sb) }}" class="rb-link" />
                @endif
            @endforeach

            @foreach ($columns as $i => $c)
                @if ($rows[$c][$scoreKey] !== null)
                    <circle cx="{{ $x($i) }}" cy="{{ $y($rows[$c][$scoreKey]) }}" r="6" class="rb-dot rb-dot-{{ $type }}">
                        <title>{{ $rows[$c]['label'] }}: score {{ $fmt($rows[$c][$scoreKey], 2) }}</title>
                    </circle>
                @endif
            @endforeach
        </svg>

        <div class="rb-segment-rowlabel">Score</div>
        <div class="rb-segment-row">
            @foreach ($columns as $c)
                <span class="rb-cell">{{ $fmt($rows[$c][$scoreKey], 0) }}</span>
            @endforeach
        </div>

        <div class="rb-segment-rowlabel">Classification</div>
        <div class="rb-segment-row">
            @foreach ($columns as $c)
                <span class="rb-cell">{{ $rows[$c]["{$type}_class"] ?? '—' }}</span>
            @endforeach
        </div>

        <div class="rb-segment-rowlabel">Mass (kg)</div>
        <div class="rb-segment-row">
            @foreach ($columns as $c)
                <span class="rb-cell">{{ $rows[$c][$massKey] === null ? '—' : number_format($rows[$c][$massKey], 2) }}</span>
            @endforeach
        </div>
    </div>
</div>