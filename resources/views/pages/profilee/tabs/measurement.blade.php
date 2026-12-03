{{-- Tab 3: Measurement (source of height and weight for Body Composition) --}}
@php
    $isNewMeasurement = request('measurement') === 'new';
    $record = $isNewMeasurement ? null : $measurement;
    $formId = 'measurement';
    $bag = 'measurement';

    $f = fn ($n) => $n === null ? null : (float) $n;
    $v = fn (string $k) => $record?->{$k};

    // A new record starts from the previous measurement's height, which rarely changes.
    $height = $record?->height_cm ?? $latestMeasurement?->height_cm;
    $heightFtIn = $record?->height_ft_in ?? \App\Services\MeasurementCalculator::cmToFtIn($f($height));

    $action = $record
        ? route('profilee.measurement.update', [$profilee, $record])
        : route('profilee.measurement.store', $profilee);

    $check = fn (string $k) => old('_form') === $formId ? (bool) old($k) : (bool) ($record?->{$k});
@endphp

@include('pages.profilee.partials.context', ['context' => $context])

<div class="row">
    <div class="col-lg-9">
        <form method="POST" action="{{ $action }}" id="measurementForm" novalidate
              data-gender="{{ $profilee->assessmentGender() }}">
            @csrf
            @if ($record) @method('PUT') @endif
            <input type="hidden" name="_form" value="{{ $formId }}">

            @if (old('_form') === $formId && $errors->getBag($bag)->any())
                <div class="alert alert-danger">
                    <h6><i class="icon fas fa-ban"></i> Please review the highlighted fields</h6>
                    <ul class="mb-0 pl-3">
                        @foreach ($errors->getBag($bag)->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Read-only values carried over from the Profilee record --}}
            <div class="row mb-2 small">
                <div class="col-sm-3"><span class="text-muted">Age:</span> <strong>{{ $bcAge }} yrs</strong></div>
                <div class="col-sm-3"><span class="text-muted">Gender:</span> <strong>{{ $profilee->gender ?? '—' }}</strong></div>
                <div class="col-sm-6 text-muted">Height and weight entered here are reused by Body Composition.</div>
            </div>

            <h6 class="text-muted text-uppercase mb-2">
                {{ $record ? 'Editing measurement of '.$record->measurement_date->format('d M Y') : 'New measurement' }}
            </h6>

            {{-- Measurements --}}
            <div class="card card-outline card-light mb-3">
                <div class="card-header"><h6 class="card-title">Measurements</h6></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <x-assess.field name="measurement_date" label="Measurement date" type="date" :form="$formId" :bag="$bag"
                                :required="true" :value="optional($record?->measurement_date)->format('Y-m-d') ?? $today" max="{{ $today }}" />
                        </div>
                        <div class="col-md-4 pt-4">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="measurement_electrical_implant" name="electrical_implant" value="1" @checked($check('electrical_implant'))>
                                <label class="custom-control-label" for="measurement_electrical_implant">Has an electrical implant</label>
                            </div>
                        </div>
                        <div class="col-md-4 pt-4">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="measurement_exercised" name="exercised_this_morning" value="1" @checked($check('exercised_this_morning'))>
                                <label class="custom-control-label" for="measurement_exercised">Exercised this morning</label>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <x-assess.field name="height_cm" label="Height" unit="cm" type="number" step="0.01" min="20" max="250" :form="$formId" :bag="$bag"
                                :required="true" :value="$f($height)"  />
                        </div>
                        <div class="col-md-3">
                            <x-assess.field name="height_ft_in" label="Height" unit="ft / in" :form="$formId" :bag="$bag" :value="$heightFtIn"
                                placeholder="5'9" hint="Examples: 5'9 or 5ft 9in. Kept in sync with cm." />
                        </div>
                        <div class="col-md-3">
                            <x-assess.field name="weight_kg" label="Weight" unit="kg" type="number" step="0.1" min="20" max="350" :form="$formId" :bag="$bag"
                                :required="true" :value="$f($v('weight_kg'))" />
                        </div>
                        <div class="col-md-3">
                            <x-assess.field name="waist_circumference" label="Waist" unit="cm" type="number" step="0.01" min="0" :form="$formId" :bag="$bag" :value="$f($v('waist_circumference'))" />
                        </div>
                        <div class="col-md-4">
                            <x-assess.field name="hip_circumference" label="Hip" unit="cm" type="number" step="0.01" min="0" :form="$formId" :bag="$bag" :value="$f($v('hip_circumference'))" />
                        </div>
                        <div class="col-md-4">
                            <x-assess.field name="waist_to_hip_ratio" label="Waist-to-hip ratio" :form="$formId" :bag="$bag" calc="waist_to_hip_ratio" :value="$f($v('waist_to_hip_ratio'))" />
                        </div>
                        <div class="col-12">
                            <x-assess.field name="type_of_exercise" type="textarea" label="Type of exercise" rows="2" :form="$formId" :bag="$bag" :value="$v('type_of_exercise')" />
                        </div>
                        <div class="col-12">
                            <x-assess.field name="body_analyser_comments" type="textarea" label="Body analyser comments" rows="2" :form="$formId" :bag="$bag" :value="$v('body_analyser_comments')" />
                        </div>
                    </div>
                </div>
            </div>

            {{-- Blood pressure --}}
            <div class="card card-outline card-light mb-3">
                <div class="card-header d-flex justify-content-between">
                    <h6 class="card-title">Blood pressure</h6>
                    <span id="bpAlertBadge" class="badge badge-danger" style="{{ $record?->bp_alert_triggered ? '' : 'display:none' }}">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Outside recommended range
                    </span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3"><x-assess.field name="systolic_bp" label="Systolic" unit="mmHg" type="number" step="1" :form="$formId" :bag="$bag" :value="$v('systolic_bp')" /></div>
                        <div class="col-md-3"><x-assess.field name="diastolic_bp" label="Diastolic" unit="mmHg" type="number" step="1" :form="$formId" :bag="$bag" :value="$v('diastolic_bp')" /></div>
                        <div class="col-md-3"><x-assess.field name="heart_rate" label="Resting heart rate" unit="bpm" type="number" step="1" :form="$formId" :bag="$bag" :value="$v('heart_rate')" /></div>
                        <div class="col-md-3"><x-assess.field name="mean_arterial_pressure" label="Mean arterial pressure (MAP)" unit="mmHg" :form="$formId" :bag="$bag" calc="mean_arterial_pressure" :value="$f($v('mean_arterial_pressure'))" /></div>
                        <div class="col-md-9"><x-assess.field name="blood_pressure_comments" type="textarea" label="Blood pressure comments" rows="2" :form="$formId" :bag="$bag" :value="$v('blood_pressure_comments')" /></div>
                        <div class="col-md-3 pt-4">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="measurement_patient_advised" name="patient_advised" value="1" @checked($check('patient_advised'))>
                                <label class="custom-control-label" for="measurement_patient_advised">Advised to see a GP</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bloods --}}
            <div class="card card-outline card-light mb-3">
                <div class="card-header"><h6 class="card-title">HbA1c &amp; lipids</h6></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3"><x-assess.field name="hba1c_mmol" label="HbA1c" unit="mmol/mol" type="number" step="0.01" min="0" :form="$formId" :bag="$bag" :value="$f($v('hba1c_mmol'))" /></div>
                        <div class="col-md-3"><x-assess.field name="hba1c_percent" label="HbA1c" unit="%" type="number" step="0.01" min="0" :form="$formId" :bag="$bag" :value="$f($v('hba1c_percent'))" hint="Filled from mmol/mol; you can still edit it." /></div>
                        <div class="col-md-3"><x-assess.field name="cholesterol" label="Total cholesterol" unit="mmol/L" type="number" step="0.01" min="0" :form="$formId" :bag="$bag" :value="$f($v('cholesterol'))" /></div>
                        <div class="col-md-3"><x-assess.field name="hdl" label="HDL cholesterol" unit="mmol/L" type="number" step="0.01" min="0" :form="$formId" :bag="$bag" :value="$f($v('hdl'))" /></div>
                        <div class="col-md-3"><x-assess.field name="chol_hdl_ratio" label="Cholesterol : HDL ratio" :form="$formId" :bag="$bag" calc="chol_hdl_ratio" :value="$f($v('chol_hdl_ratio'))" /></div>
                        <div class="col-md-3"><x-assess.field name="triglycerides" label="Triglycerides" unit="mmol/L" type="number" step="0.01" min="0" :form="$formId" :bag="$bag" :value="$f($v('triglycerides'))" /></div>
                        <div class="col-md-3"><x-assess.field name="ldl" label="LDL cholesterol" unit="mmol/L" type="number" step="0.01" min="0" :form="$formId" :bag="$bag" :value="$f($v('ldl'))" /></div>
                        <div class="col-md-3"><x-assess.field name="ldl_hdl_ratio" label="LDL : HDL ratio" :form="$formId" :bag="$bag" calc="ldl_hdl_ratio" :value="$f($v('ldl_hdl_ratio'))" /></div>
                        <div class="col-md-8"><x-assess.field name="cardiac_risk_assessment" type="textarea" label="Cardiac risk assessment" rows="2" :form="$formId" :bag="$bag" :value="$v('cardiac_risk_assessment')" /></div>
                        <div class="col-md-4"><x-assess.field name="clinical_measures_taken_by" label="Clinical measures taken by" :form="$formId" :bag="$bag" :value="$v('clinical_measures_taken_by')" /></div>
                    </div>
                </div>
            </div>

            <div class="text-center mb-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> {{ $record ? 'Update measurement' : 'Save & continue to Body Composition' }}
                </button>
                @if ($record)
                    <a href="{{ route('profilee.show', [$profilee, 'tab' => 'measurement', 'measurement' => 'new']) }}" class="btn btn-secondary ml-2">New measurement</a>
                @endif
            </div>
        </form>
    </div>

    <div class="col-lg-3">
        <div class="card card-outline card-light">
            <div class="card-header"><h6 class="card-title">Measurements</h6></div>
            <ul class="list-group list-group-flush">
                @forelse ($measurementHistory as $item)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="{{ route('profilee.show', [$profilee, 'tab' => 'measurement', 'measurement' => $item->id]) }}">
                            {{ $item->measurement_date->format('d M Y') }}
                            @if ($item->bp_alert_triggered)
                                <small class="d-block text-danger"><i class="fas fa-exclamation-triangle"></i> BP alert</small>
                            @endif
                        </a>
                        <form method="POST" action="{{ route('profilee.measurement.destroy', [$profilee, $item]) }}"
                              onsubmit="return confirm('Delete this measurement?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-xs btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No measurements yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
