{{-- Essential+ Report body. Inputs: $data, $content, $summaries, $ranges, $editable --}}
@php
    $d = $data;
    $yesNo = fn ($v) => $v === null ? ['Unknown', 'unknown'] : ($v ? ['Yes', 'bad'] : ['No', 'good']);
@endphp

{{-- 1. Assessment overview --}}
<x-report.section number="1" title="Assessment Overview" id="rb-overview">
    <div class="row mb-2">
        <div class="col-md-3"><span class="text-muted">Profilee</span><br><strong>{{ $d['meta']['name'] }}</strong></div>
        <div class="col-md-3"><span class="text-muted">Age</span><br><strong>{{ $d['meta']['age'] }} years</strong></div>
        <div class="col-md-3"><span class="text-muted">Gender</span><br><strong>{{ $d['meta']['gender'] ?? '—' }}</strong></div>
        <div class="col-md-3"><span class="text-muted">Measurement date</span><br><strong>{{ $d['meta']['measurement_date'] ?? '—' }}</strong></div>
    </div>

    <h6 class="mt-3">Initial questionnaire summary</h6>
    @if (! $d['overview']['has_initial'])
        <p class="text-muted mb-0">The Initial questionnaire has no answers.</p>
    @else
        <div class="row">
            <div class="col-md-6">
                <div class="small font-weight-bold text-muted">Why are you interested in a health check?</div>
                <ul class="pl-3">
                    @forelse ($d['overview']['interest'] as $item) <li>{{ $item }}</li> @empty <li>None selected</li> @endforelse
                    @if ($d['overview']['interest_other']) <li>Other: {{ $d['overview']['interest_other'] }}</li> @endif
                </ul>
            </div>
            <div class="col-md-6">
                <div class="small font-weight-bold text-muted">Do you suffer from any of the following?</div>
                <ul class="pl-3">
                    @forelse ($d['overview']['suffer'] as $item) <li>{{ $item }}</li> @empty <li>None selected</li> @endforelse
                    @if ($d['overview']['suffer_other']) <li>Other: {{ $d['overview']['suffer_other'] }}</li> @endif
                </ul>
            </div>
        </div>
    @endif
</x-report.section>

{{-- 2. Anthropometrics & body composition --}}
<x-report.section number="2" title="Anthropometrics & Body Composition" id="rb-body">
    <p class="mb-3"><span class="text-muted">Body type:</span> <strong>{{ $d['body']['body_type'] ?? '—' }}</strong></p>
    @foreach ($d['body']['metrics'] as $metric)
        <x-report.metric :metric="$metric" :editable="$editable" :ranges="$ranges" />
    @endforeach
    <x-report.notes section="body_composition" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 3. Body distribution --}}
<x-report.section number="3" title="Body Distribution" id="rb-distribution">
    @foreach ($d['distribution']['metrics'] as $metric)
        <x-report.metric :metric="$metric" />
    @endforeach

    <div class="row mt-3 align-items-start">
        <div class="col-lg-4">
            @php $physique = $d['distribution']['physique']; @endphp
            <h6>Physique rating</h6>
            @if ($physique['cell'])
                <p class="mb-1"><span class="rb-value">{{ $physique['cell']['code'] }}</span>
                    <span class="rb-badge rb-{{ $physique['cell']['status'] }}">{{ $physique['cell']['fat'] }}</span></p>
                <p class="small text-muted mb-2">{{ $physique['cell']['label'] }}</p>
            @elseif ($physique['legacy'])
                <div class="alert alert-warning py-2 small">
                    The saved rating ({{ $physique['rating'] }}) uses the old 1 to 9 scale and cannot be placed on this chart.
                    Re-enter the code (11 to 69) from the analyser in Body Composition.
                </div>
            @else
                <p class="text-muted">No physique rating recorded.</p>
            @endif
        </div>
        <div class="col-lg-8">
            <x-report.physique-grid :physique="$d['distribution']['physique']" />
        </div>
    </div>
    <x-report.notes section="body_distribution" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 4. Segmental analysis --}}
<x-report.section number="4" title="Segmental Analysis" id="rb-segmental">
    @if ($d['segmental']['available'])
        <x-report.segment-chart :rows="$d['segmental']['rows']" type="muscle" title="MUSCLE DISTRIBUTION" />
        <x-report.segment-chart :rows="$d['segmental']['rows']" type="fat" title="FAT DISTRIBUTION" />
    @else
        <p class="text-muted">No segmental analysis was recorded for this body composition.</p>
    @endif
    <x-report.notes section="segmental" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 5. Water distribution & cellular integrity --}}
<x-report.section number="5" title="Water Distribution & Cellular Integrity" id="rb-water">
    @foreach ($d['water']['metrics'] as $metric)
        <x-report.metric :metric="$metric" />
    @endforeach
    <x-report.notes section="water" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 6. Cardiovascular & healthy ageing --}}
<x-report.section number="6" title="Cardiovascular & Healthy Ageing" id="rb-cardio">
    <h6>Blood pressure</h6>
    @if ($d['blood_pressure']['alert'])
        <div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle mr-1"></i> At least one reading was outside the recommended range when the measurement was saved.</div>
    @endif
    @foreach ($d['blood_pressure']['metrics'] as $metric)
        <x-report.metric :metric="$metric" />
    @endforeach
    <x-report.notes section="blood_pressure" :content="$content" :editable="$editable" />

    <hr>
    <h6>Lipids</h6>
    @foreach ($d['lipids']['metrics'] as $metric)
        <x-report.metric :metric="$metric" />
    @endforeach
    <x-report.notes section="lipids" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 7. Healthy ageing: heart age --}}
@php $h = $d['heart_age']; @endphp
<x-report.section number="7" title="Healthy Ageing (Heart Age)" id="rb-heart">
    <div class="row mb-2">
        <div class="col-md-4"><span class="text-muted">Chronological age</span><br><span class="rb-value">{{ $h['age'] }}</span> <span class="small text-muted">years</span></div>
        <div class="col-md-4"><span class="text-muted">{{ $h['heart_age']['label'] }}</span><br><span class="rb-pending"><i class="fas fa-info-circle mr-1"></i>{{ $h['heart_age']['note'] }}</span></div>
        <div class="col-md-4"><span class="text-muted">{{ $h['risk']['label'] }} (%)</span><br><span class="rb-pending"><i class="fas fa-info-circle mr-1"></i>{{ $h['risk']['note'] }}</span></div>
    </div>

    <div class="alert alert-secondary py-2 {{ $h['excluded'] ? 'border-warning' : '' }}">
        <strong>NB:</strong> Your heart age and cardiovascular risk cannot be calculated if you have reported a previous heart attack, angina, stroke, or TIA.
        @if ($h['excluded'])
            <div class="mt-1 text-danger font-weight-bold"><i class="fas fa-exclamation-triangle mr-1"></i> This profilee reported one of these, so heart age and risk will not be available.</div>
        @endif
    </div>

    <p class="mb-3"><span class="text-muted">{{ $h['benchmark']['label'] }}:</span> <span class="rb-pending"><i class="fas fa-info-circle mr-1"></i>{{ $h['benchmark']['note'] }}</span></p>

    <div class="row">
        <div class="col-md-6">
            <h6>Uncontrollable risk factors</h6>
            <ul class="list-unstyled rb-yesno">
                @foreach ($h['uncontrollable'] as $factor)
                    @php [$text, $status] = $yesNo($factor['value']); @endphp
                    <li><span class="rb-badge rb-{{ $status === 'bad' ? 'warn' : $status }}">{{ $text }}</span> {{ $factor['label'] }}</li>
                @endforeach
            </ul>
        </div>
        <div class="col-md-6">
            <h6>Controllable risk factors</h6>
            <ul class="list-unstyled rb-yesno">
                @foreach ($h['controllable'] as $factor)
                    @php [$text, $status] = $yesNo($factor['value']); @endphp
                    <li><span class="rb-badge rb-{{ $status }}">{{ $text }}</span> {{ $factor['label'] }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    <x-report.notes section="heart_age" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 8. Healthy ageing: metabolic age --}}
<x-report.section number="8" title="Healthy Ageing (Metabolic Age)" id="rb-metabolic">
    @foreach ($d['metabolic_age']['metrics'] as $metric)
        <x-report.metric :metric="$metric" />
    @endforeach
    @if ($d['metabolic_age']['difference'])
        <p class="mt-2 mb-0"><span class="text-muted">Metabolic age compared with your actual age:</span> <strong>{{ $d['metabolic_age']['difference'] }}</strong></p>
    @endif
    <x-report.notes section="metabolic_age" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 9. Diabetes risk --}}
@php $db = $d['diabetes']; @endphp
<x-report.section number="9" title="Diabetes Risk" id="rb-diabetes">
    <x-report.metric :metric="$db['score']" />
    @if ($db['risk']['complete'])
        <p class="small mb-2">
            <span class="text-muted">Chance of having type 2 diabetes now:</span> <strong>{{ $db['risk']['chance_now'] }}</strong>
            <span class="text-muted ml-3">in the next 10 years:</span> <strong>{{ $db['risk']['chance_10y'] }}</strong>
        </p>
    @else
        <div class="alert alert-warning py-2 small mb-2">
            The Diabetes UK Risk Score cannot be calculated yet. Missing: {{ implode(', ', $db['risk']['missing']) }}.
        </div>
    @endif

    <x-report.metric :metric="$db['hba1c']" />
    @if ($db['hba1c_mmol'] !== null)
        <p class="small text-muted mb-2">HbA1c recorded as {{ rtrim(rtrim(number_format($db['hba1c_mmol'], 2, '.', ''), '0'), '.') }} mmol/mol.</p>
    @endif

    <h6 class="mt-3">Risk breakdown</h6>
    <table class="table table-sm rb-breakdown mb-0">
        <thead class="thead-light"><tr><th>Question</th><th>Answer</th><th class="text-right" style="width:15%">Points</th></tr></thead>
        <tbody>
            @foreach ($db['risk']['items'] as $row)
                <tr>
                    <th scope="row" class="font-weight-normal text-muted" style="width:40%">{{ $row['label'] }}</th>
                    <td>{{ $row['answer'] }}</td>
                    <td class="text-right">{{ $row['points'] ?? '—' }}</td>
                </tr>
            @endforeach
            <tr class="font-weight-bold"><td colspan="2">Total</td><td class="text-right">{{ $db['risk']['total'] ?? '—' }} / 47</td></tr>
        </tbody>
    </table>
    <x-report.notes section="diabetes_risk" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 10. Behaviours --}}
<x-report.section number="10" title="Behaviours" id="rb-behaviours">
    @foreach ($d['behaviours']['items'] as $item)
        <div class="rb-behaviour">
            <div class="font-weight-bold">{{ $item['label'] }}</div>
            @foreach ($item['lines'] as $line)
                <div>{{ $line }}</div>
            @endforeach
        </div>
    @endforeach
    <x-report.notes section="behaviours" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 11. Physical activity --}}
@php $a = $d['activity']; @endphp
<x-report.section number="11" title="Physical Activity (GPPAQ)" id="rb-activity">
    <table class="table table-sm rb-breakdown">
        <tbody>
            @foreach ($a['items'] as $row)
                <tr><th scope="row" class="font-weight-normal text-muted" style="width:40%">{{ $row['label'] }}</th><td>{{ $row['display'] }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <x-report.metric :metric="$a['pai']" />
    <x-report.metric :metric="$a['lifestyle']" />
    <p class="small text-muted mb-0">Lifestyle Activity Score: walking hours, walking pace, housework/childcare and gardening/DIY, each scored 0 to 3.</p>
    <x-report.notes section="physical_activity" :content="$content" :editable="$editable" />
</x-report.section>

{{-- 12. Diet assessment --}}
@php $diet = $d['diet']; @endphp
<x-report.section number="12" title="Diet Assessment" id="rb-diet">
    @foreach ($diet['metrics'] as $metric)
        <x-report.metric :metric="$metric" />
    @endforeach
    @if ($diet['points'])
        <p class="small text-muted mb-0">Scores are points: the sum of every answer's value (each ticked cooking oil counts). Higher is better.</p>
    @endif
    <x-report.notes section="diet" :content="$content" :editable="$editable" />

    <h6 class="mt-4 text-uppercase">Your diet questionnaire responses</h6>
    <div class="table-responsive">
        <table class="table table-sm table-striped rb-responses mb-0">
            <tbody>
                @foreach ($diet['responses'] as $row)
                    <tr><td style="width:65%">{{ $row['question'] }}</td><td class="font-weight-bold">{{ $row['answer'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-report.notes section="diet" :content="$content" :editable="$editable" field="additional_commentary" heading="THINGS YOU WISH TO CHANGE" :rows="3" />
</x-report.section>

{{-- 13. Data summary --}}
<x-report.section number="13" title="Data Summary" id="rb-summary">
    @if ($editable)
        <p class="small text-muted">Add the key points of this report. Use the arrows to reorder rows; the numbering follows the order.</p>
        <ol class="rb-summary-list" id="summaryRows" data-max="{{ \App\Support\Reports\ReportSections::MAX_SUMMARY_ROWS }}">
            @foreach ($summaries as $text)
                @include('pages.profilee.report.partials.summary-row', ['text' => $text])
            @endforeach
        </ol>
        <template id="summaryRowTemplate">
            @include('pages.profilee.report.partials.summary-row', ['text' => ''])
        </template>
        <button type="button" class="btn btn-sm btn-outline-primary" id="addSummaryRow"><i class="fas fa-plus mr-1"></i> Add row</button>
        @error('summaries', 'report') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
        @error('summaries.*', 'report') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    @elseif ($summaries)
        <ol class="rb-summary-view">
            @foreach ($summaries as $text)
                <li>{{ $text }}</li>
            @endforeach
        </ol>
    @else
        <p class="text-muted mb-0">No summary rows.</p>
    @endif
</x-report.section>

{{-- 14. Recommendations --}}
<x-report.section number="14" title="Recommendations" id="rb-recommendations">
    <x-report.notes section="recommendations" :content="$content" :editable="$editable" :rows="8" />
    @if (! $editable && blank(data_get($content['recommendations'] ?? null, 'clinician_notes')))
        <p class="text-muted mb-0">No recommendations were entered.</p>
    @endif
</x-report.section>
