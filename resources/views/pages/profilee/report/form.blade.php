@php
    $isEdit = isset($report) && $report;
    $action = $isEdit ? route('profilee.report.update', [$profilee, $report]) : route('profilee.report.store', $profilee);
    $backUrl = route('profilee.show', ['profilee' => $profilee, 'tab' => 'results']);
    $blocked = session('report_blocked');
    $failed = session('report_failed');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">{{ $isEdit ? 'Edit' : 'Create' }} Essential+ Report</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('profilee.index') }}">Profilees</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('profilee.show', $profilee) }}">{{ $profilee->full_name }}</a></li>
                            <li class="breadcrumb-item"><a href="{{ $backUrl }}">Results &amp; Reports</a></li>
                            <li class="breadcrumb-item active">{{ $isEdit ? 'Edit' : 'Create' }}</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    <form method="POST" action="{{ $action }}" id="reportForm" novalidate>
        @csrf
        @if ($isEdit) @method('PUT') @endif

        {{-- Actions. "Save Report" comes first so it is what the Enter key triggers. --}}
        <div class="card card-primary card-outline rb-actions">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
                <div class="mb-2 mb-md-0 w-50">
                    <span class="badge {{ $isEdit && $report->isFailed() ? 'badge-danger' : 'badge-secondary' }} mr-1">{{ $isEdit ? ucfirst($report->status) : 'New draft' }}</span>
                    @if ($isEdit && $report->version > 1) <span class="badge badge-info mr-1">Version {{ $report->version }}</span> @endif
                    <span class="text-muted small">Saving keeps a draft. Nothing is sent to the Essential+ provider until you generate.</span>
                </div>
                <div class="w-50 text-right">
                    <button type="submit" name="action" value="save" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Save Report
                    </button>
                    <button type="submit" name="action" value="generate" class="btn btn-success ml-1" id="generateButton"
                            data-confirm="Generate the Essential+ Report now? Your notes are saved first, the report is sent to the provider (each successful request is billed) and, once generated, it is locked.">
                        <i class="fas fa-file-medical-alt mr-1"></i> Generate Essential+ Report
                    </button>
                    <a href="{{ $backUrl }}" class="btn btn-secondary ml-1">Cancel</a>
                </div>
            </div>
        </div>

        @if ($blocked)
            <div class="alert alert-danger" role="alert">
                <h6 class="mb-1"><i class="icon fas fa-ban"></i> Unable to generate Essential+ Report.</h6>
                <p class="mb-1">The following sections must be completed first:</p>
                @include('pages.profilee.partials.essential-report-missing', ['missing' => $blocked])
            </div>
        @endif

        @if ($failed)
            <div class="alert alert-danger" role="alert">
                <h6 class="mb-1"><i class="icon fas fa-exclamation-triangle"></i> The report could not be generated</h6>
                <p class="mb-1">{{ $failed['message'] }}</p>
                <a href="{{ route('profilee.essential-report.show', [$profilee, $failed['id']]) }}" class="alert-link">View error details</a>.
                Your notes were kept, so you can correct the problem and try again.
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        @if ($errors->getBag('report')->any())
            <div class="alert alert-danger" role="alert">
                <h6 class="mb-1"><i class="icon fas fa-ban"></i> Please review the highlighted fields</h6>
                <ul class="mb-0 pl-3">
                    @foreach ($errors->getBag('report')->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Which assessment records the report is built from --}}
        <div class="card card-outline card-light">
            <div class="card-body">
                <div class="form-row align-items-end">
                    <div class="col-md-4 mb-2">
                        <label for="measurement_id" class="small font-weight-bold mb-1">Measurement record</label>
                        <select name="measurement_id" id="measurement_id" class="form-control form-control-sm">
                            @foreach ($measurements as $m)
                                <option value="{{ $m->id }}" @selected($measurementId === $m->id)>{{ $m->measurement_date->format('d M Y') }}{{ $loop->first ? ' (latest)' : '' }} · {{ (float) $m->weight_kg }} kg</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label for="body_composition_id" class="small font-weight-bold mb-1">Body composition record</label>
                        <select name="body_composition_id" id="body_composition_id" class="form-control form-control-sm">
                            @foreach ($bodyCompositions as $b)
                                <option value="{{ $b->id }}" @selected($bodyCompositionId === $b->id)>{{ $b->measurement_date->format('d M Y') }}{{ $loop->first ? ' (latest)' : '' }} · BMI {{ (float) $b->bmi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <button type="submit" name="action" value="refresh" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-sync-alt mr-1"></i> Update data
                        </button>
                    </div>
                </div>
                <small class="text-muted">All figures below come from these records and the questionnaires, so nothing is entered twice. After choosing different records, press Update data (your notes are saved as a draft first).</small>
            </div>
        </div>

        @include('pages.profilee.report.partials.body', ['editable' => true])

        <div class="text-center mb-4">
            <button type="submit" name="action" value="save" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Report</button>
            <button type="submit" name="action" value="generate" class="btn btn-success ml-1" data-confirm="Generate the Essential+ Report now? Your notes are saved first, the report is sent to the provider (each successful request is billed) and, once generated, it is locked.">
                <i class="fas fa-file-medical-alt mr-1"></i> Generate Essential+ Report
            </button>
        </div>
    </form>

    <x-slot name="script">
        <script src="{{ asset('js/assessment/report.js') }}"></script>
        @if (session('success'))
            <x-alert type="success" :message="session('success')" />
        @endif
    </x-slot>
</x-app-layout>
