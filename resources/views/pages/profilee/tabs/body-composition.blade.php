{{-- Tab 4: Body Composition (height and weight come from the latest Measurement) --}}
@php
    use App\Models\BodyCompositionSegmental as Seg;

    $isNew = request('bc') === 'new';
    $record = $isNew ? null : $bc;
    $seg = $record?->segmental;
    $formId = 'bc';
    $bag = 'bodyComposition';

    $profileGender = $profilee->assessmentGender();
    $gender = $record?->gender ?? $profileGender;
    $height = $record?->height_cm ?? $latestMeasurement?->height_cm;
    $v = fn (string $k, $default = null) => $record?->{$k} ?? $default;
    $f = fn ($n) => $n === null ? null : (float) $n; // trims trailing zeros of DECIMAL strings

    $action = $record
        ? route('profilee.body-composition.update', [$profilee, $record])
        : route('profilee.body-composition.store', $profilee);
@endphp

@include('pages.profilee.partials.context', ['context' => $context])

<div class="row">
    <div class="col-lg-9">
        <form method="POST" action="{{ $action }}" id="bcForm" novalidate
              data-dob="{{ optional($profilee->dob)->format('Y-m-d') }}"
              data-profile-gender="{{ $profileGender }}">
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

            {{-- Filled by body-composition-import.js after a Tanita file is imported (nothing is saved at that point). --}}
            <div id="bcImportResult" class="mb-3" aria-live="polite"></div>

            <h6 class="text-muted text-uppercase mb-2">
                {{ $record ? 'Editing body composition of '.$record->measurement_date->format('d M Y') : 'New body composition' }}
            </h6>

            {{-- Basic information --}}
            <div class="card card-outline card-light mb-3">
                <div class="card-header d-flex justify-content-between">
                    <div class="left w-50">
                        <h6 class="card-title">Basic information</h6>
                    </div>
                    <div class="right w-50 text-right">
                        <button type="button" class="btn btn-sm btn-info" id="bcImportButton" data-toggle="modal" data-target="#bcImportModal">
                            <i class="fa fa-clipboard mr-1"></i> Import File
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <x-assess.field name="measurement_date" label="Measurement date" type="date" :form="$formId" :bag="$bag"
                                :required="true" :value="optional($record?->measurement_date)->format('Y-m-d') ?? $today" max="{{ $today }}" />
                        </div>
                        <div class="col-md-4">
                            <x-assess.field name="age" label="Age" unit="years" :form="$formId" :bag="$bag" calc="age"
                                :value="$record?->age ?? $bcAge"
                                hint="From date of birth ({{ optional($profilee->dob)->format('d M Y') ?? 'not recorded' }})." />
                        </div>
                        <div class="col-md-4">
                            @if ($profileGender)
                                <x-assess.field name="gender_display" label="Gender" :form="$formId" :bag="$bag" :readonly="true"
                                    :value="$profileGender" hint="From the Profilee record." class="bg-light" />
                                <input type="hidden" name="gender" value="{{ $profileGender }}">
                            @else
                                <x-assess.field name="gender" type="select" label="Gender" :form="$formId" :bag="$bag" :required="true"
                                    hint="Profilee gender is not Male/Female; choose the value for the formulas.">
                                    <option value="">— Select —</option>
                                    @foreach (['Male', 'Female'] as $g)
                                        <option value="{{ $g }}" @selected((old('_form') === $formId ? old('gender') : $gender) === $g)>{{ $g }}</option>
                                    @endforeach
                                </x-assess.field>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <x-assess.field name="height_cm" label="Height" unit="cm" type="number" step="0.1" min="20" max="250"
                                :form="$formId" :bag="$bag" :required="true" :value="$f($height)"
                                hint="From your latest Measurement; editable." />
                        </div>
                        <div class="col-md-3">
                            <x-assess.field name="height_inch" label="Height" unit="inch" type="number" step="0.1" min="7" max="99"
                                :form="$formId" :bag="$bag" :value="$f($record?->height_inch ?? \App\Services\BodyCompositionCalculator::cmToInch($f($height)))"
                                hint="Kept in sync with cm." />
                        </div>
                        <div class="col-md-3">
                            <x-assess.field name="weight_kg" label="Weight" unit="kg" type="number" step="0.1" min="20" max="350"
                                :form="$formId" :bag="$bag" :required="true" :value="$f($v('weight_kg', $latestMeasurement?->weight_kg))"
                                hint="From your latest Measurement; editable." />
                        </div>
                        <div class="col-md-3">
                            <x-assess.field name="body_type" type="select" label="Body type" :form="$formId" :bag="$bag" :required="true">
                                @foreach (['Normal', 'Athletic'] as $t)
                                    <option value="{{ $t }}" @selected((old('_form') === $formId ? old('body_type') : ($v('body_type', 'Normal'))) === $t)>{{ $t }}</option>
                                @endforeach
                            </x-assess.field>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Body fat, lean mass, BMI --}}
            <div class="card card-outline card-light mb-3">
                <div class="card-header"><h6 class="card-title">Body fat, lean mass &amp; BMI</h6></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3"><x-assess.field name="body_fat_percentage" label="Body fat" unit="%" type="number" step="0.1" min="3" max="75" :form="$formId" :bag="$bag" :value="$f($v('body_fat_percentage'))" /></div>
                        <div class="col-md-3"><x-assess.field name="fat_mass_kg" label="Fat mass" unit="kg" :form="$formId" :bag="$bag" calc="fat_mass_kg" :value="$f($v('fat_mass_kg'))" /></div>
                        <div class="col-md-3"><x-assess.field name="bmi" label="BMI" unit="kg/m²" :form="$formId" :bag="$bag" calc="bmi" :value="$f($v('bmi'))" /></div>
                        <div class="col-md-3"><x-assess.field name="fat_free_mass_kg" label="Fat-free mass (FFM)" unit="kg" :form="$formId" :bag="$bag" calc="fat_free_mass_kg" :value="$f($v('fat_free_mass_kg'))" /></div>
                        <div class="col-md-3"><x-assess.field name="lean_body_mass_kg" label="Lean body mass" unit="kg" type="number" step="0.1" min="15" max="150" :form="$formId" :bag="$bag" :value="$f($v('lean_body_mass_kg'))" /></div>
                        <div class="col-md-3"><x-assess.field name="muscle_mass_kg" label="Muscle mass" unit="kg" type="number" step="0.1" min="10" max="100" :form="$formId" :bag="$bag" :value="$f($v('muscle_mass_kg'))" /></div>
                        <div class="col-md-3"><x-assess.field name="muscle_mass_percentage" label="Muscle mass" unit="%" :form="$formId" :bag="$bag" calc="muscle_mass_percentage" :value="$f($v('muscle_mass_percentage'))" /></div>
                        <div class="col-md-3"><x-assess.field name="ffmi" label="FFMI" unit="kg/m²" :form="$formId" :bag="$bag" calc="ffmi" :value="$f($v('ffmi'))" /></div>
                        <div class="col-md-4"><x-assess.field name="skeletal_muscle_mass_kg" label="Skeletal muscle mass (SMM)" unit="kg" :form="$formId" :bag="$bag" calc="skeletal_muscle_mass_kg" :value="$f($v('skeletal_muscle_mass_kg'))" /></div>
                        <div class="col-md-4"><x-assess.field name="visceral_fat_score" label="Visceral fat score" type="number" step="1" min="1" max="59" :form="$formId" :bag="$bag" :value="$v('visceral_fat_score')" /></div>
                        <div class="col-md-4"><x-assess.field name="bone_mass_kg" label="Bone mass" unit="kg" type="number" step="0.1" min="0.5" max="5" :form="$formId" :bag="$bag" :value="$f($v('bone_mass_kg'))" /></div>
                    </div>
                </div>
            </div>

            {{-- Water and cellular integrity --}}
            <div class="card card-outline card-light mb-3">
                <div class="card-header"><h6 class="card-title">Water &amp; cellular integrity</h6></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3"><x-assess.field name="total_body_water_kg" label="Total body water (TBW)" unit="L" :form="$formId" :bag="$bag" calc="total_body_water_kg" :value="$f($v('total_body_water_kg'))" /></div>
                        <div class="col-md-3"><x-assess.field name="total_body_water_percentage" label="TBW share of weight" unit="%" :form="$formId" :bag="$bag" calc="total_body_water_percentage" :value="$f($v('total_body_water_percentage'))" /></div>
                        <div class="col-md-3"><x-assess.field name="extracellular_water_kg" label="Extracellular water (ECW)" unit="L" type="number" step="0.1" min="5" max="30" :form="$formId" :bag="$bag" :value="$f($v('extracellular_water_kg'))" /></div>
                        <div class="col-md-3"><x-assess.field name="intracellular_water_kg" label="Intracellular water (ICW)" unit="L" :form="$formId" :bag="$bag" calc="intracellular_water_kg" :value="$f($v('intracellular_water_kg'))" /></div>
                        <div class="col-md-4"><x-assess.field name="ecw_icw_ratio" label="ECW : ICW ratio" :form="$formId" :bag="$bag" calc="ecw_icw_ratio" :value="$f($v('ecw_icw_ratio'))" /></div>
                        <div class="col-md-4"><x-assess.field name="ecw_tbw_ratio" label="ECW : TBW ratio" :form="$formId" :bag="$bag" calc="ecw_tbw_ratio" :value="$f($v('ecw_tbw_ratio'))" /></div>
                        <div class="col-md-4"><x-assess.field name="phase_angle" label="Phase angle" unit="°" type="number" step="0.1" min="1" max="15" :form="$formId" :bag="$bag" :value="$f($v('phase_angle'))" /></div>
                    </div>
                </div>
            </div>

            {{-- Energy and metabolism --}}
            <div class="card card-outline card-light mb-3">
                <div class="card-header"><h6 class="card-title">Energy &amp; metabolism</h6></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4"><x-assess.field name="basal_metabolic_rate" label="BMR (analyser)" unit="kcal" type="number" step="1" min="0" :form="$formId" :bag="$bag" :value="$v('basal_metabolic_rate')" /></div>
                        <div class="col-md-4"><x-assess.field name="tanita_bmr_kcal" label="Device BMR" unit="kcal" type="number" step="1" min="0" :form="$formId" :bag="$bag" :value="$v('tanita_bmr_kcal')" /></div>
                        <div class="col-md-4"><x-assess.field name="tanita_bmr_kj" label="Device BMR" unit="kJ" type="number" step="1" min="0" :form="$formId" :bag="$bag" :value="$v('tanita_bmr_kj')" hint="Filled from kcal when left empty." /></div>
                        <div class="col-md-4"><x-assess.field name="metabolic_age" label="Metabolic age" unit="years" type="number" step="1" min="12" max="90" :form="$formId" :bag="$bag" :value="$v('metabolic_age')" /></div>
                        <div class="col-12">
                            <p class="mb-0 small">
                                <strong>Metabolic age difference:</strong>
                                <span id="metabolicAgeDiff">{{ $record?->metabolic_age_label ?? '—' }}</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Segmental analysis --}}
            <div class="card card-outline card-light mb-3">
                <div class="card-header"><h6 class="card-title">Segmental analysis</h6></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-3">
                            <thead class="thead-light">
                                <tr>
                                    <th>Segment</th>
                                    @foreach (Seg::ENTRY_SUFFIXES as $label)
                                        <th>{{ $label }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (Seg::SEGMENTS as $segKey => $segLabel)
                                    <tr>
                                        <th class="align-middle">{{ $segLabel }}</th>
                                        @foreach (Seg::ENTRY_SUFFIXES as $suffix => $label)
                                            @php $col = "{$segKey}_{$suffix}"; $hasErr = $errors->getBag($bag)->has($col); @endphp
                                            <td>
                                                <input type="number" step="0.01" min="{{ str_ends_with($suffix, 'score') ? -4 : 0 }}" max="{{ str_ends_with($suffix, 'score') ? 4 : 9999 }}" name="{{ $col }}" aria-label="{{ $segLabel }} {{ $label }}"
                                                       class="form-control form-control-sm {{ $hasErr ? 'is-invalid' : '' }}"
                                                       value="{{ old('_form') === $formId ? old($col) : $f($seg?->{$col}) }}">
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <x-assess.field name="physique_rating" label="Physique rating" type="number" step="1" min="11" max="69"
                                :form="$formId" :bag="$bag" :value="$seg?->physique_rating"
                                hint="Chart code 11 to 69: first digit fat row (1 Obese to 6 Low fat), second digit muscle column (1 to 9)." />
                            @if ($seg?->physique_rating !== null && ! \App\Support\Reports\ReferenceRanges::isPhysiqueCode($seg->physique_rating))
                                <div class="text-warning small mt-n2 mb-2">Saved as {{ $seg->physique_rating }} on the old 1 to 9 scale. Enter the chart code before saving.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mb-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> {{ $record ? 'Update body composition' : 'Save & view results' }}
                </button>
                @if ($record)
                    <a href="{{ route('profilee.show', [$profilee, 'tab' => 'body-composition', 'bc' => 'new']) }}" class="btn btn-secondary ml-2">New body composition</a>
                @endif
            </div>
        </form>
    </div>

    {{-- History + segmental summary --}}
    <div class="col-lg-3">
        <div class="card card-outline card-light">
            <div class="card-header"><h6 class="card-title">Body composition records</h6></div>
            <ul class="list-group list-group-flush">
                @forelse ($bcHistory as $item)
                    <li class="list-group-item d-flex justify-content-between align-items-center {{ $record && $record->id === $item->id ? 'active-history' : '' }}">
                        <a href="{{ route('profilee.show', [$profilee, 'tab' => 'body-composition', 'bc' => $item->id]) }}">
                            {{ $item->measurement_date->format('d M Y') }}
                            <small class="d-block text-muted">{{ (float) $item->weight_kg }} kg · BMI {{ (float) $item->bmi }}</small>
                        </a>
                        <form method="POST" action="{{ route('profilee.body-composition.destroy', [$profilee, $item]) }}"
                              onsubmit="return confirm('Delete this body composition record?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-xs btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No records yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

@if ($record && $seg && collect(Seg::segmentColumns(true))->contains(fn ($c) => $seg->{$c} !== null))
    <div class="card card-outline card-light mt-3">
        <div class="card-header"><h6 class="card-title">Segmental analysis summary ({{ $record->measurement_date->format('d M Y') }})</h6></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead class="thead-dark">
                    <tr><th>Segment</th><th>Muscle Score</th><th>Muscle Mass (kg)</th><th>Fat Score</th><th>Fat Mass (kg)</th></tr>
                </thead>
                <tbody>
                    @foreach (Seg::SEGMENTS as $segKey => $segLabel)
                        <tr>
                            <th>{{ $segLabel }}</th>
                            <td>{{ $f($seg->{$segKey.'_muscle_score'}) ?? '—' }}</td>
                            <td>{{ $f($seg->{$segKey.'_muscle_mass_kg'}) ?? '—' }}</td>
                            <td>{{ $f($seg->{$segKey.'_fat_score'}) ?? '—' }}</td>
                            <td>{{ $f($seg->displayFatMass($segKey)) ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@include('pages.profilee.partials.body-composition-import-modal')
