{{--
    form: id of the owning form (scopes old() input so tabs never share state)
    bag:  named error bag of the owning form
    type: text | number | date | select | textarea
    calc: data-calc key, filled live by the assessment scripts (field becomes read-only)
--}}
@props([
    'name',
    'label',
    'form' => 'default',
    'bag' => 'default',
    'type' => 'text',
    'value' => null,
    'unit' => null,
    'required' => false,
    'readonly' => false,
    'hint' => null,
    'calc' => null,
    'rows' => 3,
])

@php
    $errs = $errors->getBag($bag);
    $has = $errs->has($name);
    $current = old('_form') === $form ? old($name, $value) : $value;
    $id = $form.'_'.$name;
    $class = 'form-control form-control-sm'.($has ? ' is-invalid' : '').($calc ? ' bg-light' : '');
@endphp

<div class="form-group">
    <label for="{{ $id }}" class="mb-1">
        {{ $label }}
        @if ($required)<span class="text-danger">*</span>@endif
        @if ($unit)<small class="text-muted font-weight-normal">({{ $unit }})</small>@endif
        @if ($calc)<small class="text-teal font-weight-normal"><i class="fas fa-calculator" title="Calculated automatically"></i></small>@endif
    </label>

    @if ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @disabled($readonly)
            {{ $attributes->merge(['class' => $class]) }}>
            {{ $slot }}
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @readonly($readonly)
            {{ $attributes->merge(['class' => $class]) }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}"
            @readonly($readonly || $calc) @if ($calc) data-calc="{{ $calc }}" tabindex="-1" @endif
            {{ $attributes->merge(['class' => $class]) }}>
    @endif

    @if ($has)
        <div class="invalid-feedback d-block">{{ $errs->first($name) }}</div>
    @endif
    @if ($hint)
        <small class="form-text text-muted">{{ $hint }}</small>
    @endif
</div>
