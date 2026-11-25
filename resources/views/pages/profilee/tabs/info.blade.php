{{-- Tab 1: Profilee Information (single source of truth for personal data) --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="text-muted mb-0"><i class="fas fa-id-card mr-1"></i> Profilee Information</h5>
    <a href="{{ route('profilee.edit', $profilee->id) }}" class="btn btn-sm btn-info">
        <i class="fas fa-edit mr-1"></i> Edit
    </a>
</div>

<div class="row">
    @foreach ([
        ['First Name', $profilee->firstname, 'col-md-6'],
        ['Last Name', $profilee->lastname, 'col-md-6'],
        ['Email Address', $profilee->email, 'col-md-6'],
        ['Date of Birth', optional($profilee->dob)->format('Y-m-d'), 'col-md-6'],
        ['Gender', $profilee->gender, 'col-md-4'],
        ['Postcode', $profilee->postcode, 'col-md-4'],
        ['Mobile Number', $profilee->mobile, 'col-md-4'],
    ] as [$label, $value, $col])
        <div class="{{ $col }} mb-3">
            <label class="text-muted mb-0">{{ $label }}</label>
            <p class="mb-0">{{ $value ?: '—' }}</p>
        </div>
    @endforeach
</div>

<p class="small text-muted mb-3">
    Age ({{ $bcAge }} years) and gender are taken from this record by the assessments, so they are never entered twice.
</p>

<div class="text-center border-top pt-3">
    <a href="{{ route('profilee.index') }}" class="btn btn-secondary">Back to List</a>
    <a href="{{ route('profilee.destroy', $profilee->id) }}"
       landto="{{ route('profilee.index') }}"
       class="btn btn-danger delete-data-btn ml-2">
        <i class="fas fa-trash mr-1"></i> Delete Profilee
    </a>
</div>
