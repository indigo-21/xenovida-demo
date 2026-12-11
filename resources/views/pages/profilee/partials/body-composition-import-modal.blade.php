{{-- Import dialog for a Tanita MC-780 export. Reading the file never saves anything: it only fills the form. --}}
<div class="modal fade" id="bcImportModal" tabindex="-1" role="dialog" aria-labelledby="bcImportTitle" aria-hidden="true"
     data-url="{{ route('profilee.body-composition.import', $profilee) }}">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bcImportTitle"><i class="fas fa-file-import mr-1"></i> Import Tanita MC-780 file</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>

            <form id="bcImportForm" novalidate>
                <div class="modal-body">
                    <p class="text-muted mb-2">
                        Upload the export from the analyser (<code>.csv</code>, <code>.xlsx</code> or <code>.xls</code>, up to 5&nbsp;MB).
                        The values fill the form below so you can check and adjust them. <strong>Nothing is saved until you click Save.</strong>
                    </p>
                    <ul class="small text-muted pl-3 mb-3">
                        <li>Gender, age, height and weight in the file are ignored. They come from the Profilee record and Measurement.</li>
                        <li>Calculated values (BMI, fat mass, body water, BMR and so on) are recalculated by the form.</li>
                    </ul>

                    {{-- Workflow indicator --}}
                    <ol class="bc-import-steps list-unstyled d-flex flex-wrap small mb-3" id="bcImportSteps">
                        @foreach (['Select file', 'Upload', 'Extract values', 'Populate form', 'Calculate', 'Review'] as $i => $label)
                            <li class="mr-3" data-step="{{ $i }}"><span class="badge badge-secondary mr-1">{{ $i + 1 }}</span>{{ $label }}</li>
                        @endforeach
                    </ol>

                    <div class="form-group mb-2">
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="bcImportFile" name="file" accept=".csv,.xlsx,.xls" required>
                            <label class="custom-file-label text-truncate" for="bcImportFile" id="bcImportFileLabel">Choose a .csv, .xlsx or .xls file</label>
                        </div>
                    </div>

                    <div id="bcImportError" class="alert alert-danger mb-0 mt-3" role="alert" style="display:none"></div>
                </div>

                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="bcImportSubmit" disabled>
                        <i class="fas fa-upload mr-1"></i> Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
