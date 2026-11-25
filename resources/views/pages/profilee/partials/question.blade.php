{{-- Renders one questionnaire question from its definition. Inputs: $q, $values, $formId, $service --}}
@php
    $key = $q['key'];
    $name = 'answers['.str_replace('.', '][', $key).']';
    $id = $formId.'_'.str_replace('.', '_', $key);
    $value = data_get($values, $key);
    $options = $q['options'] ?? [];
    $isRequired = $q['required'] ?? true;
    $cond = $q['show_if'] ?? null;
    $visible = $service->isVisible($q, (array) $values);
    $errorKey = 'answers.'.$key;
    $hasError = $errors->has($errorKey) || collect($errors->keys())->contains(fn ($k) => str_starts_with($k, $errorKey.'.'));
    $condJson = $cond ? json_encode(['name' => 'answers['.str_replace('.', '][', $cond['key']).']'] + $cond) : null;
@endphp

<div class="form-group q-item {{ $cond ? 'q-conditional pl-3 border-left' : '' }}"
     data-q-key="{{ $key }}"
     @if ($condJson) data-show-if="{{ $condJson }}" @endif
     @if (! $visible) style="display:none" @endif>

    <label class="d-block font-weight-bold {{ $hasError ? 'text-danger' : '' }}" @if (! in_array($q['type'], ['radio', 'checkbox', 'rank'])) for="{{ $id }}" @endif>
        {{ $q['label'] }}
        @if ($isRequired && $q['type'] !== 'textarea' || ($isRequired && $cond))<span class="text-danger">*</span>@endif
    </label>
    @isset($q['help'])
        <small class="form-text text-muted mb-1">{{ $q['help'] }}</small>
    @endisset

    @switch($q['type'])
        @case('radio')
            @foreach ($options as $o)
                <div class="custom-control custom-radio {{ count($options) <= 4 && strlen(implode('', array_column($options, 'label'))) < 60 ? 'custom-control-inline' : '' }}">
                    <input type="radio" class="custom-control-input" id="{{ $id }}_{{ $loop->index }}"
                           name="{{ $name }}" value="{{ $o['value'] }}" @checked((string) $value === (string) $o['value'])>
                    <label class="custom-control-label" for="{{ $id }}_{{ $loop->index }}">{{ $o['label'] }}</label>
                </div>
            @endforeach
            @break

        @case('checkbox')
            @php $checked = array_map('strval', (array) $value); @endphp
            <div class="row">
                @foreach ($options as $o)
                    <div class="col-md-6">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="{{ $id }}_{{ $loop->index }}"
                                   name="{{ $name }}[]" value="{{ $o['value'] }}" @checked(in_array((string) $o['value'], $checked, true))>
                            <label class="custom-control-label" for="{{ $id }}_{{ $loop->index }}">{{ $o['label'] }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
            @break

        @case('select')
            <select id="{{ $id }}" name="{{ $name }}" class="form-control form-control-sm {{ $hasError ? 'is-invalid' : '' }}">
                <option value="">— Select —</option>
                @foreach ($options as $o)
                    <option value="{{ $o['value'] }}" @selected((string) $value === (string) $o['value'])>{{ $o['label'] }}</option>
                @endforeach
            </select>
            @break

        @case('rank')
            <div class="rank-group" data-rank-group>
                @foreach ($options as $o)
                    @php $rank = data_get($values, $key.'.'.$o['value']); @endphp
                    <div class="d-flex align-items-center mb-1">
                        <select name="{{ $name }}[{{ $o['value'] }}]" class="form-control form-control-sm mr-2 rank-select"
                                style="width:5.5rem" aria-label="Rank for {{ $o['label'] }}">
                            <option value="">—</option>
                            @foreach ([1, 2, 3] as $n)
                                <option value="{{ $n }}" @selected((string) $rank === (string) $n)>{{ $n }}</option>
                            @endforeach
                        </select>
                        <span>{{ $o['label'] }}</span>
                    </div>
                @endforeach
            </div>
            @break

        @case('textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $q['rows'] ?? 3 }}"
                      class="form-control form-control-sm {{ $hasError ? 'is-invalid' : '' }}"
                      placeholder="{{ $q['placeholder'] ?? '' }}">{{ is_scalar($value) ? $value : '' }}</textarea>
            @break

        @case('number')
            <input type="number" id="{{ $id }}" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}"
                   min="{{ $q['min'] ?? 0 }}" @isset($q['max']) max="{{ $q['max'] }}" @endisset step="{{ $q['step'] ?? 1 }}"
                   class="form-control form-control-sm w-auto {{ $hasError ? 'is-invalid' : '' }}">
            @break

        @default
            <input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}"
                   class="form-control form-control-sm {{ $hasError ? 'is-invalid' : '' }}">
    @endswitch

    @if ($hasError)
        <div class="text-danger small mt-1">{{ $errors->first($errorKey) ?: 'Please check this answer.' }}</div>
    @endif
</div>
