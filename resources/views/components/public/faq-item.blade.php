@props(['id', 'parent', 'question', 'open' => false])

<div class="accordion-item">
    <h3 class="accordion-header">
        <button class="accordion-button {{ $open ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse"
            data-bs-target="#{{ $id }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="{{ $id }}">
            {{ $question }}
        </button>
    </h3>
    <div id="{{ $id }}" class="accordion-collapse collapse {{ $open ? 'show' : '' }}" data-bs-parent="#{{ $parent }}">
        <div class="accordion-body">{{ $slot }}</div>
    </div>
</div>
