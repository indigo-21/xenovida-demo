@php
    $questionnairesDone = ! in_array(false, $questionnaireStatus, true);
    $steps = [
        ['key' => 'info', 'label' => 'Profilee', 'icon' => 'id-card', 'done' => true],
        ['key' => 'questionnaires', 'label' => 'Questionnaires', 'icon' => 'clipboard-list', 'done' => $questionnairesDone],
        ['key' => 'measurement', 'label' => 'Measurement', 'icon' => 'ruler-combined', 'done' => $measurementHistory->isNotEmpty()],
        ['key' => 'body-composition', 'label' => 'Body Composition', 'icon' => 'weight', 'done' => $bcHistory->isNotEmpty()],
        ['key' => 'results', 'label' => 'Results & Reports', 'icon' => 'file-medical-alt', 'done' => $unlocked['results']],
        ['key' => 'report', 'label' => 'Essential+ Report', 'icon' => 'file-pdf', 'done' => $hasEssentialReport],
    ];
    $tabs = [
        'info' => ['Profilee Information', 'id-card'],
        'questionnaires' => ['Questionnaires', 'clipboard-list'],
        'measurement' => ['Measurement', 'ruler-combined'],
        'body-composition' => ['Body Composition', 'weight'],
        'results' => ['Results & Reports', 'file-medical-alt'],
    ];
    $lockedHint = [
        'measurement' => 'Complete all four questionnaires first',
        'body-composition' => 'Complete Measurement first',
        'results' => 'Complete Body Composition first',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">{{ $profilee->full_name }}</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item">
                                <a href="{{ route('dashboard') }}">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item">
                                <a href="{{ route('profilee.index') }}">Profilees</a>
                            </li>
                            <li class="breadcrumb-item active">{{ $profilee->full_name }}</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    {{-- Workflow progress --}}
    <ol class="assess-steps list-unstyled d-flex flex-wrap mb-3" aria-label="Assessment progress">
        @foreach ($steps as $i => $step)
            @php
                $open = $step['key'] === 'info' || ($unlocked[$step['key'] === 'report' ? 'results' : $step['key']] ?? false);
                $state = $step['done'] ? 'done' : ($tab === $step['key'] ? 'current' : ($open ? 'open' : 'locked'));
            @endphp
            <li class="assess-step assess-step--{{ $state }}" @if ($tab === $step['key']) aria-current="step" @endif>
                <span class="assess-step__icon">
                    <i class="fas fa-{{ $step['done'] ? 'check' : ($open ? $step['icon'] : 'lock') }}"></i>
                </span>
                <span class="assess-step__label">{{ $i + 1 }}. {{ $step['label'] }}</span>
            </li>
        @endforeach
    </ol>

    <div class="card card-primary card-outline card-outline-tabs">
        <div class="card-header p-0 border-bottom-0">
            <ul class="nav nav-tabs" id="profileeTabs" role="tablist">
                @foreach ($tabs as $key => [$label, $icon])
                    @php $open = $key === 'info' || ($unlocked[$key] ?? false); @endphp
                    <li class="nav-item">
                        @if ($open)
                            <a class="nav-link {{ $tab === $key ? 'active' : '' }}" id="tab-{{ $key }}-link"
                               data-toggle="pill" href="#tab-{{ $key }}" role="tab" data-tab="{{ $key }}"
                               aria-controls="tab-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}">
                                <i class="fas fa-{{ $icon }} mr-1"></i> {{ $label }}
                            </a>
                        @else
                            <span class="nav-link disabled text-muted" title="{{ $lockedHint[$key] ?? '' }}"
                                  aria-disabled="true" style="cursor:not-allowed">
                                <i class="fas fa-lock mr-1"></i> {{ $label }}
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card-body">
            <div class="tab-content">
                <div class="tab-pane fade {{ $tab === 'info' ? 'show active' : '' }}" id="tab-info" role="tabpanel">
                    @include('pages.profilee.tabs.info')
                </div>

                <div class="tab-pane fade {{ $tab === 'questionnaires' ? 'show active' : '' }}" id="tab-questionnaires" role="tabpanel">
                    @include('pages.profilee.tabs.questionnaires')
                </div>

                @if ($unlocked['measurement'])
                    <div class="tab-pane fade {{ $tab === 'measurement' ? 'show active' : '' }}" id="tab-measurement" role="tabpanel">
                        @include('pages.profilee.tabs.measurement')
                    </div>
                @endif

                @if ($unlocked['body-composition'])
                    <div class="tab-pane fade {{ $tab === 'body-composition' ? 'show active' : '' }}" id="tab-body-composition" role="tabpanel">
                        @include('pages.profilee.tabs.body-composition')
                    </div>
                @endif

                @if ($unlocked['results'])
                    <div class="tab-pane fade {{ $tab === 'results' ? 'show active' : '' }}" id="tab-results" role="tabpanel">
                        @include('pages.profilee.tabs.results')
                    </div>
                @endif
            </div>
        </div>
    </div>

    <x-slot name="script">
        <script src="{{ asset('js/assessment/assessment.js') }}"></script>
        @if ($unlocked['measurement'])
            <script src="{{ asset('js/assessment/measurement.js') }}"></script>
        @endif
        @if ($unlocked['body-composition'])
            <script src="{{ asset('js/assessment/body-composition.js') }}"></script>
            <script src="{{ asset('js/assessment/body-composition-import.js') }}"></script>
        @endif

        @if (session('success'))
            <x-alert type="success" :message="session('success')" />
        @endif
        @if (session('error'))
            <x-alert type="error" :message="session('error')" />
        @endif
    </x-slot>
</x-app-layout>
