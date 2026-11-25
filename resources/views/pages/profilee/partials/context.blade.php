{{-- Read-only lifestyle / health indicators carried over from the questionnaires. --}}
@if (! empty($context))
    <div class="callout callout-info py-2 mb-3">
        <h6 class="mb-1"><i class="fas fa-link mr-1"></i> From the questionnaires</h6>
        <div class="d-flex flex-wrap small">
            @foreach ($context as $label => $value)
                <span class="mr-4"><span class="text-muted">{{ $label }}:</span> <strong>{{ $value }}</strong></span>
            @endforeach
        </div>
    </div>
@endif
