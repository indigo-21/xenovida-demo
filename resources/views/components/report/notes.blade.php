{{-- "YOUR DATA": one clinician narrative per section (interpretation, observations, recommendations, advice,
     follow-up and concerns together). Editable in the builder, plain text in the view.
     $field is clinician_notes for every section; only the Diet "Things you wish to change" box uses another column. --}}
@props([
    'section',
    'content' => [],
    'editable' => false,
    'field' => 'clinician_notes',
    'heading' => 'YOUR DATA',
    'rows' => 4,
])

@php
    $value = data_get($content[$section] ?? null, $field);
    $id = 'sec_'.$section.'_'.$field;
    $prompt = $field === 'clinician_notes' ? \App\Support\Reports\ReportSections::prompt($section) : null;
@endphp

@if ($editable || filled($value))
    <div class="rb-notes mt-3" data-section="{{ $section }}">
        <label class="rb-your-data d-block mb-1" for="{{ $id }}"><i class="fas fa-user-md mr-1"></i> {{ $heading }}</label>
        @if ($editable)
            @if ($prompt)
                <p class="small text-muted mb-2">{{ $prompt }}</p>
            @endif
            <textarea id="{{ $id }}" name="sections[{{ $section }}][{{ $field }}]" rows="{{ $rows }}"
                      maxlength="{{ \App\Support\Reports\ReportSections::MAX_LENGTH }}"
                      class="form-control form-control-sm @error('sections.'.$section.'.'.$field, 'report') is-invalid @enderror">{{ $value }}</textarea>
            @error('sections.'.$section.'.'.$field, 'report') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @else
            <div class="rb-text">{{ $value }}</div>
        @endif
    </div>
@endif
