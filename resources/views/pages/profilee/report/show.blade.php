@php
    $badge = ['draft' => 'badge-secondary', 'generated' => 'badge-success', 'failed' => 'badge-danger'][$report->status] ?? 'badge-secondary';
    $backUrl = route('profilee.show', ['profilee' => $profilee, 'tab' => 'results']);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Essential+ Report</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('profilee.index') }}">Profilees</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('profilee.show', $profilee) }}">{{ $profilee->full_name }}</a></li>
                            <li class="breadcrumb-item"><a href="{{ $backUrl }}">Results &amp; Reports</a></li>
                            <li class="breadcrumb-item active">View</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <div class="card card-primary card-outline no-print">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
            <div class="mb-2 mb-md-0 w-50">
                <span class="badge {{ $badge }} p-2 mr-1">{{ ucfirst($report->status) }}</span>
                @if ($report->version > 1) <span class="badge badge-info p-2 mr-1">Version {{ $report->version }}</span> @endif
                <span class="text-muted small">
                    {{ $report->isGenerated() ? 'Generated '.$report->generated_at->format('d M Y H:i').' by '.($report->generator?->full_name ?? '—').'. Locked.' : 'Created '.$report->created_at->format('d M Y H:i').' by '.($report->creator?->full_name ?? '—').'.' }}
                </span>
            </div>
            <div class="w-50 text-right">
                @if ($report->hasDocument())
                    <a href="{{ route('profilee.report.download', [$profilee, $report]) }}" class="btn btn-primary btn-sm"><i class="fas fa-download mr-1"></i> Download PDF</a>
                @endif
                @if ($report->isEditable())
                    <a href="{{ route('profilee.report.edit', [$profilee, $report]) }}" class="btn btn-info btn-sm"><i class="fas fa-edit mr-1"></i> Edit</a>
                @else
                    <form method="POST" action="{{ route('profilee.report.revise', [$profilee, $report]) }}" class="d-inline"
                          onsubmit="return confirm('This report is locked. Start a new draft version from it? The generated report stays unchanged.')">
                        @csrf
                        <button type="submit" class="btn btn-info btn-sm"><i class="fas fa-edit mr-1"></i> Edit (new version)</button>
                    </form>
                @endif
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()"><i class="fas fa-print mr-1"></i> Print</button>
                <a href="{{ $backUrl }}" class="btn btn-light btn-sm">Back</a>
            </div>
        </div>
    </div>

    @if ($report->essentialReports->isNotEmpty())
        <div class="card card-outline card-light no-print">
            <div class="card-header"><h6 class="card-title">Generation attempts</h6></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        @foreach ($report->essentialReports as $attempt)
                            <tr>
                                <td style="width:20%">{{ ($attempt->generated_at ?? $attempt->created_at)->format('Y-m-d H:i') }}</td>
                                <td style="width:15%"><span class="badge {{ ['success' => 'badge-success', 'failed' => 'badge-danger', 'pending' => 'badge-warning'][$attempt->status] ?? 'badge-secondary' }}">{{ ucfirst($attempt->status) }}</span></td>
                                <td>{{ $attempt->isFailed() ? $attempt->error_message : 'Provider request and response' }}</td>
                                <td class="text-right"><a href="{{ route('profilee.essential-report.show', [$profilee, $attempt]) }}" class="btn btn-xs {{ $attempt->isFailed() ? 'btn-outline-danger' : 'btn-outline-primary' }}">{{ $attempt->isFailed() ? 'View Error' : 'View' }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($report->isGenerated())
        <div class="callout callout-info py-2 no-print">
            <small>The figures below are the ones this report was generated with and do not change if the assessment is edited later. The clinician notes are kept here; the current provider PDF does not include them.</small>
        </div>
    @endif

    <div class="report-view">
        @include('pages.profilee.report.partials.body', ['editable' => false])
    </div>

    <x-slot name="script">
        @if (session('success'))
            <x-alert type="success" :message="session('success')" />
        @endif
    </x-slot>
</x-app-layout>
