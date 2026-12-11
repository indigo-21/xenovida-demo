{{-- Physique Rating Chart: codes 11 to 69, FAT % rows against MUSCLE MASS bands. The profilee's code is outlined.
     Layout and colours follow the chart in documentation/.slider-bar-reference.md, section 11. --}}
@props(['physique'])

@php
    use App\Support\Reports\ReferenceRanges as R;

    $current = $physique['cell']['code'] ?? null;
    $rows = $physique['chart'];
    $rowLabels = R::PHYSIQUE_ROWS;
@endphp

<div class="rb-physique-wrap">
    <div class="rb-physique-axis-y" aria-hidden="true">FAT %</div>
    <div class="table-responsive">
        <table class="rb-physique" aria-label="Physique rating chart{{ $current ? ', rating '.$current.' highlighted' : '' }}">
            <tbody>
                @foreach ($rows as $i => $cells)
                    @php
                        $rowNumber = $i + 1;
                        [$fat, $fatStatus] = $rowLabels[$rowNumber];
                        // The two Healthy rows share one label, as in the chart.
                        $first = $rowNumber === 1 || $rowLabels[$rowNumber - 1][0] !== $fat;
                        $span = ($rowLabels[$rowNumber + 1][0] ?? null) === $fat ? 2 : 1;
                    @endphp
                    <tr>
                        @if ($first)
                            <th scope="row" rowspan="{{ $span }}" class="rb-physique-fat rb-{{ $fatStatus }}">{{ $fat }}</th>
                        @endif
                        @foreach ($cells as $cell)
                            <td class="rb-physique-cell rb-{{ $cell['status'] }} {{ $cell['code'] === $current ? 'rb-physique-on' : '' }}"
                                @if ($cell['code'] === $current) aria-current="true" @endif
                                title="{{ $cell['code'] }}: {{ $cell['label'] }}">{{ $cell['code'] }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td></td>
                    @foreach (R::PHYSIQUE_MUSCLE as [$band, $status, $from, $to])
                        <td colspan="{{ $to - $from + 1 }}" class="rb-physique-muscle rb-{{ $status }} {{ $band === '+' ? 'rb-physique-plus' : '' }}">{{ $band }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td></td>
                    <td colspan="9" class="rb-physique-axis-x">MUSCLE MASS</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
