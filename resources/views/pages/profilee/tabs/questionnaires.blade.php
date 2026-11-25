{{-- Tab 2: Questionnaires --}}
@php
    $active = old('_form') && str_starts_with(old('_form'), 'q_') ? substr(old('_form'), 2) : $questionnaire;
    $icons = ['initial' => 'comment-medical', 'ghlq' => 'heartbeat', 'diet' => 'apple-alt', 'gppaq' => 'running'];
    $questionnaireService = app(\App\Services\QuestionnaireService::class);
@endphp

<p class="text-muted">
    Complete all four questionnaires to unlock Body Composition.
    <strong>{{ collect($questionnaireStatus)->filter()->count() }} of {{ count($questionnaireStatus) }}</strong> completed.
</p>

<ul class="nav nav-pills mb-3 flex-wrap" id="questionnairePills" role="tablist">
    @foreach ($questionnaireTypes as $type => $title)
        <li class="nav-item mr-2 mb-2">
            <a class="nav-link {{ $active === $type ? 'active' : '' }}" data-toggle="pill"
               href="#q-pane-{{ $type }}" role="tab" data-q="{{ $type }}">
                <i class="fas fa-{{ $icons[$type] }} mr-1"></i> {{ $title }}
                @if ($questionnaireStatus[$type])
                    <i class="fas fa-check-circle ml-1" title="Completed"></i>
                @endif
            </a>
        </li>
    @endforeach
</ul>

<div class="tab-content">
    @foreach ($definitions as $type => $definition)
        @php
            $formId = 'q_'.$type;
            $response = $responses->get($type);
            $values = old('_form') === $formId
                ? (array) old('answers', [])
                : ($response?->answers ?? $defaults[$type]);
            $scores = $response?->scores;
        @endphp

        <div class="tab-pane fade {{ $active === $type ? 'show active' : '' }}" id="q-pane-{{ $type }}" role="tabpanel">
            <form method="POST" action="{{ route('profilee.questionnaire.store', [$profilee, $type]) }}"
                  class="questionnaire-form" id="{{ $formId }}" novalidate>
                @csrf
                <input type="hidden" name="_form" value="{{ $formId }}">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-teal mb-0">{{ $definition['title'] }}</h5>
                    @if ($response?->completed_at)
                        <span class="badge badge-success p-2">
                            <i class="fas fa-check mr-1"></i> Completed {{ $response->completed_at->format('d M Y') }}
                        </span>
                    @else
                        <span class="badge badge-secondary p-2">Not completed</span>
                    @endif
                </div>

                @if (old('_form') === $formId && $errors->any())
                    <div class="alert alert-danger">
                        <h6><i class="icon fas fa-ban"></i> Please review the highlighted questions</h6>
                        <ul class="mb-0 pl-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Scores (diet / GPPAQ) --}}
                @if ($type === 'diet' && $scores)
                    <div class="row mb-3 text-center">
                        @foreach (['diet' => 'Diet Score', 'carbohydrate' => 'Carbohydrate Score', 'inflammation' => 'Inflammation Score', 'total' => 'Total Score'] as $k => $label)
                            <div class="col-6 col-md-3 mb-2">
                                <div class="info-box mb-0 {{ $k === 'total' ? 'bg-light' : '' }}">
                                    <div class="info-box-content">
                                        <span class="info-box-text">{{ $label }}</span>
                                        <span class="info-box-number">{{ number_format($scores[$k], 2) }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif ($type === 'gppaq' && ($scores['pai'] ?? null))
                    <div class="alert alert-info">
                        <strong>Physical Activity Index:</strong> {{ $scores['pai'] }}
                    </div>
                @endif

                @foreach ($definition['sections'] as $section)
                    <div class="card card-outline card-light mb-3">
                        <div class="card-header">
                            <h6 class="card-title">{{ $section['title'] }}</h6>
                        </div>
                        <div class="card-body">
                            @isset($section['intro'])
                                <p class="text-muted small">{{ $section['intro'] }}</p>
                            @endisset
                            @foreach ($section['questions'] as $q)
                                @include('pages.profilee.partials.question', ['q' => $q, 'values' => $values, 'formId' => $formId, 'service' => $questionnaireService])
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="text-center">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> {{ $response ? 'Update' : 'Save' }} {{ $definition['title'] }}
                    </button>
                </div>
            </form>
        </div>
    @endforeach
</div>
