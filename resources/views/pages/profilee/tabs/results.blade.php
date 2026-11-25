{{-- Tab 5: Results & Reports (Step 5 of the journey) --}}
@php
    use App\Models\BodyCompositionSegmental as Seg;

    $f = fn ($n, int $dp = 1) => $n === null ? '—' : rtrim(rtrim(number_format((float) $n, $dp, '.', ''), '0'), '.');
    $bc = $latestBc;
    $an = $latestAnthro;
    $diet = $responses->get('diet')?->scores;
    $gppaq = $responses->get('gppaq')?->scores;
    $rows = fn (array $items) => collect($items)->filter(fn ($i) => $i[1] !== null);
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h5 class="text-teal mb-0"><i class="fas fa-file-medical-alt mr-1"></i> Results &amp; Reports</h5>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
        <i class="fas fa-print mr-1"></i> Print / Save as PDF
    </button>
</div>

<div class="report">
    <div class="d-none d-print-block mb-3">
        <h3 class="mb-0">{{ config('app.name') }}</h3>
        <small class="text-muted">Assessment report · generated {{ now()->format('d M Y H:i') }}</small>
    </div>

    <div class="card card-outline card-light mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><span class="text-muted">Profilee</span><br><strong>{{ $profilee->full_name }}</strong></div>
                <div class="col-md-3"><span class="text-muted">Date of birth</span><br><strong>{{ optional($profilee->dob)->format('d M Y') ?? '—' }}</strong></div>
                <div class="col-md-3"><span class="text-muted">Age</span><br><strong>{{ $bcAge }} years</strong></div>
                <div class="col-md-3"><span class="text-muted">Gender</span><br><strong>{{ $profilee->gender ?? '—' }}</strong></div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Questionnaires --}}
        <div class="col-lg-6">
            <div class="card card-outline card-light h-100">
                <div class="card-header"><h6 class="card-title">Questionnaires</h6></div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        @foreach ($questionnaireTypes as $type => $title)
                            <li class="mb-1">
                                <i class="fas fa-check-circle text-success mr-1"></i> {{ $title }}
                                <small class="text-muted">· {{ optional($responses->get($type)?->completed_at)->format('d M Y') }}</small>
                            </li>
                        @endforeach
                    </ul>
                    @if ($diet)
                        <h6 class="mt-3">Diet scores</h6>
                        <table class="table table-sm mb-2">
                            <tr><td>Diet</td><td class="text-right">{{ number_format($diet['diet'], 2) }}</td></tr>
                            <tr><td>Carbohydrate</td><td class="text-right">{{ number_format($diet['carbohydrate'], 2) }}</td></tr>
                            <tr><td>Inflammation</td><td class="text-right">{{ number_format($diet['inflammation'], 2) }}</td></tr>
                            <tr class="font-weight-bold"><td>Total</td><td class="text-right">{{ number_format($diet['total'], 2) }}</td></tr>
                        </table>
                    @endif
                    @if ($gppaq['pai'] ?? null)
                        <p class="mb-0"><strong>Physical Activity Index:</strong> {{ $gppaq['pai'] }}</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Body composition --}}
        <div class="col-lg-6">
            <div class="card card-outline card-light h-100">
                <div class="card-header"><h6 class="card-title">Body composition · {{ $bc->measurement_date->format('d M Y') }}</h6></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped mb-0">
                        @foreach ($rows([
                            ['Weight (kg)', $f($bc->weight_kg)],
                            ['Height (cm)', $f($bc->height_cm)],
                            ['BMI (kg/m²)', $f($bc->bmi)],
                            ['Body fat (%)', $bc->body_fat_percentage !== null ? $f($bc->body_fat_percentage) : null],
                            ['Fat mass (kg)', $bc->fat_mass_kg !== null ? $f($bc->fat_mass_kg) : null],
                            ['Fat-free mass (kg)', $bc->fat_free_mass_kg !== null ? $f($bc->fat_free_mass_kg) : null],
                            ['FFMI (kg/m²)', $bc->ffmi !== null ? $f($bc->ffmi) : null],
                            ['Muscle mass (kg)', $bc->muscle_mass_kg !== null ? $f($bc->muscle_mass_kg) : null],
                            ['Muscle mass (%)', $bc->muscle_mass_percentage !== null ? $f($bc->muscle_mass_percentage) : null],
                            ['Skeletal muscle mass (kg)', $bc->skeletal_muscle_mass_kg !== null ? $f($bc->skeletal_muscle_mass_kg) : null],
                            ['Visceral fat score', $bc->visceral_fat_score],
                            ['Total body water (L / %)', $bc->total_body_water_kg !== null ? $f($bc->total_body_water_kg).' / '.$f($bc->total_body_water_percentage).'%' : null],
                            ['ECW : ICW ratio', $bc->ecw_icw_ratio !== null ? $f($bc->ecw_icw_ratio, 2) : null],
                            ['ECW : TBW ratio', $bc->ecw_tbw_ratio !== null ? $f($bc->ecw_tbw_ratio, 3) : null],
                            ['BMR · Mifflin-St Jeor (kcal)', $bc->bmr_kcal],
                            ['BMR · Katch-McArdle (kcal)', $bc->bmr_katch_kcal],
                            ['Metabolic age', $bc->metabolic_age !== null ? $bc->metabolic_age.' ('.$bc->metabolic_age_label.')' : null],
                        ]) as [$label, $value])
                            <tr><td>{{ $label }}</td><td class="text-right font-weight-bold">{{ $value }}</td></tr>
                        @endforeach
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Segmental analysis --}}
    @if ($bc->segmental && collect(Seg::segmentColumns(true))->contains(fn ($c) => $bc->segmental->{$c} !== null))
        <div class="card card-outline card-light mt-3">
            <div class="card-header"><h6 class="card-title">Segmental analysis</h6></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead class="thead-dark">
                        <tr><th>Segment</th><th>Muscle Score</th><th>Muscle Mass (kg)</th><th>Fat Score</th><th>Fat Mass (kg)</th></tr>
                    </thead>
                    <tbody>
                        @foreach (Seg::SEGMENTS as $segKey => $segLabel)
                            <tr>
                                <th>{{ $segLabel }}</th>
                                <td>{{ $f($bc->segmental->{$segKey.'_muscle_score'}, 2) }}</td>
                                <td>{{ $f($bc->segmental->{$segKey.'_muscle_mass_kg'}, 2) }}</td>
                                <td>{{ $f($bc->segmental->{$segKey.'_fat_score'}, 2) }}</td>
                                <td>{{ $f($bc->segmental->displayFatMass($segKey), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Anthropometrics --}}
    <div class="card card-outline card-light mt-3">
        <div class="card-header d-flex justify-content-between">
            <h6 class="card-title">Anthropometrics · {{ $an->measurement_date->format('d M Y') }}</h6>
            @if ($an->bp_alert_triggered)
                <span class="badge badge-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Blood pressure outside recommended range</span>
            @endif
        </div>
        <div class="card-body p-0">
            <table class="table table-sm table-striped mb-0">
                @foreach ($rows([
                    ['Height', $an->height_cm !== null ? $f($an->height_cm).' cm ('.$an->height_ft_in.')' : null],
                    ['Waist / Hip (cm)', $an->waist_circumference !== null || $an->hip_circumference !== null ? $f($an->waist_circumference, 2).' / '.$f($an->hip_circumference, 2) : null],
                    ['Waist-to-hip ratio', $an->waist_to_hip_ratio !== null ? $f($an->waist_to_hip_ratio, 3) : null],
                    ['Blood pressure (mmHg)', $an->systolic_bp !== null ? $an->systolic_bp.' / '.$an->diastolic_bp : null],
                    ['Mean arterial pressure (mmHg)', $an->mean_arterial_pressure !== null ? $f($an->mean_arterial_pressure, 2) : null],
                    ['Resting heart rate (bpm)', $an->heart_rate],
                    ['HbA1c', $an->hba1c_mmol !== null ? $f($an->hba1c_mmol, 2).' mmol/mol'.($an->hba1c_percent !== null ? ' ('.$f($an->hba1c_percent, 2).'%)' : '') : null],
                    ['Total cholesterol (mmol/L)', $an->cholesterol !== null ? $f($an->cholesterol, 2) : null],
                    ['HDL (mmol/L)', $an->hdl !== null ? $f($an->hdl, 2) : null],
                    ['Cholesterol : HDL ratio', $an->chol_hdl_ratio !== null ? $f($an->chol_hdl_ratio, 2) : null],
                    ['Triglycerides (mmol/L)', $an->triglycerides !== null ? $f($an->triglycerides, 2) : null],
                    ['LDL (mmol/L)', $an->ldl !== null ? $f($an->ldl, 2) : null],
                    ['LDL : HDL ratio', $an->ldl_hdl_ratio !== null ? $f($an->ldl_hdl_ratio, 2) : null],
                    ['Cardiac risk assessment', $an->cardiac_risk_assessment],
                    ['Measures taken by', $an->clinical_measures_taken_by],
                ]) as [$label, $value])
                    <tr><td style="width:40%">{{ $label }}</td><td class="font-weight-bold">{{ $value }}</td></tr>
                @endforeach
            </table>
        </div>
    </div>
</div>
