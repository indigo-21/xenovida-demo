{{-- One editable row of the data summary. Reordered and renumbered by public/js/assessment/report.js --}}
<li class="rb-summary-row">
    <div class="input-group input-group-sm">
        <div class="input-group-prepend"><span class="input-group-text rb-row-number" aria-hidden="true">1.</span></div>
        <textarea name="summaries[]" rows="1" maxlength="2000" class="form-control" aria-label="Summary row">{{ $text }}</textarea>
        <div class="input-group-append">
            <button type="button" class="btn btn-outline-secondary" data-row-action="up" title="Move up" aria-label="Move row up"><i class="fas fa-arrow-up"></i></button>
            <button type="button" class="btn btn-outline-secondary" data-row-action="down" title="Move down" aria-label="Move row down"><i class="fas fa-arrow-down"></i></button>
            <button type="button" class="btn btn-outline-danger" data-row-action="remove" title="Remove row" aria-label="Remove row"><i class="fas fa-times"></i></button>
        </div>
    </div>
</li>
