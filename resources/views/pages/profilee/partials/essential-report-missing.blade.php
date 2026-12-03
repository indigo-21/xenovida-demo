{{-- Bulleted list of incomplete sections with their field-level details. Input: $missing (section => list of lines) --}}
<ul class="mb-0">
    @foreach ($missing as $section => $details)
        <li>
            <strong>{{ $section }}</strong>
            @if ($details)
                <ul class="small mb-1">
                    @foreach ($details as $detail)
                        <li>{{ $detail }}</li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ul>
