/*
 * Body Composition: import a Tanita MC-780 file.
 *
 * Flow: select file -> upload -> server extracts and maps values -> fill the form -> the form's own calculators
 * run -> clinician reviews and adjusts -> clicks Save. This script never submits the Body Composition form.
 */
(function ($) {
  'use strict';

  var modalEl = document.getElementById('bcImportModal');
  var form = document.getElementById('bcForm');
  if (!modalEl || !form || !$) return;

  var importForm = document.getElementById('bcImportForm');
  var fileInput = document.getElementById('bcImportFile');
  var fileLabel = document.getElementById('bcImportFileLabel');
  var submit = document.getElementById('bcImportSubmit');
  var errorBox = document.getElementById('bcImportError');
  var resultBox = document.getElementById('bcImportResult');
  var stepEls = Array.prototype.slice.call(document.querySelectorAll('#bcImportSteps li'));
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

  // Bootstrap modals must sit directly under <body> to stack correctly inside tab panes.
  $(modalEl).appendTo('body');

  // ----------------------------------------------------------------- workflow indicator

  /** Marks steps before `active` as done, `active` as current, the rest as pending. */
  function setStep(active) {
    stepEls.forEach(function (li, i) {
      var badge = li.querySelector('.badge');
      badge.className = 'badge mr-1 ' + (i < active ? 'badge-success' : (i === active ? 'badge-primary' : 'badge-secondary'));
      li.classList.toggle('font-weight-bold', i === active);
    });
  }

  function showError(title, message, missing) {
    errorBox.textContent = '';
    var strong = document.createElement('strong');
    strong.textContent = title;
    errorBox.appendChild(strong);
    if (message) {
      var p = document.createElement('p');
      p.className = 'mb-1';
      p.textContent = message;
      errorBox.appendChild(p);
    }
    if (missing && missing.length) {
      var label = document.createElement('div');
      label.textContent = 'Missing Columns:';
      errorBox.appendChild(label);
      var ul = document.createElement('ul');
      ul.className = 'mb-0';
      missing.forEach(function (name) {
        var li = document.createElement('li');
        li.textContent = name;
        ul.appendChild(li);
      });
      errorBox.appendChild(ul);
    }
    errorBox.style.display = '';
  }

  function resetDialog() {
    importForm.reset();
    fileLabel.textContent = 'Choose a .csv, .xlsx or .xls file';
    errorBox.style.display = 'none';
    submit.disabled = true;
    submit.innerHTML = '<i class="fas fa-upload mr-1"></i> Import';
    setStep(0);
  }

  $(modalEl).on('show.bs.modal', resetDialog);

  fileInput.addEventListener('change', function () {
    var file = fileInput.files[0];
    errorBox.style.display = 'none';
    fileLabel.textContent = file ? file.name : 'Choose a .csv, .xlsx or .xls file';
    submit.disabled = !file;
    setStep(file ? 1 : 0);
  });

  // ------------------------------------------------------------------------- upload

  importForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var file = fileInput.files[0];
    if (!file) return;

    errorBox.style.display = 'none';
    submit.disabled = true;
    submit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Reading file…';
    setStep(1);

    var body = new FormData();
    body.append('file', file);

    fetch(modalEl.dataset.url, {
      method: 'POST',
      body: body,
      credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    })
      .then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (json) { return { status: response.status, json: json }; });
      })
      .then(function (res) {
        if (res.status >= 200 && res.status < 300 && res.json.ok) {
          setStep(2);
          return complete(res.json);
        }
        failed(res.status, res.json);
      })
      .catch(function () {
        failed(0, {});
      });
  });

  function failed(status, json) {
    setStep(1);
    submit.disabled = false;
    submit.innerHTML = '<i class="fas fa-upload mr-1"></i> Import';

    if (json && json.ok === false) {
      showError(json.title || 'Unable to import file.', json.message, json.missing);
    } else if (json && json.errors && json.errors.file) {
      showError('Unable to import file.', json.errors.file[0]);
    } else if (status === 419) {
      showError('Unable to import file.', 'Your session expired. Reload the page and try again.');
    } else if (status === 403) {
      showError('Unable to import file.', (json && json.message) || 'Complete the questionnaires and Measurement first.');
    } else if (status === 0) {
      showError('Unable to import file.', 'The server could not be reached. Check your connection and try again.');
    } else {
      showError('Unable to import file.', 'The file could not be processed (error ' + status + '). Nothing was changed.');
    }
  }

  // ------------------------------------------------------------- populate and calculate

  /** Sets a form field and fires the events the form's calculators listen to. Returns false if there is no such field. */
  function setField(name, value) {
    var el = form.querySelector('[name="' + name + '"]:not([type="hidden"])');
    if (!el || el.disabled || el.readOnly) return false;
    el.value = String(value);
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
    el.classList.add('import-filled');
    return true;
  }

  // A user edit clears the "imported" highlight; the script's own synthetic events are not trusted events.
  form.addEventListener('input', function (e) {
    if (e.isTrusted && e.target.classList) e.target.classList.remove('import-filled');
  });

  function complete(data) {
    setStep(3);

    // Date first, because age and the age-based formulas depend on it.
    var order = Object.keys(data.values).sort(function (a, b) {
      return (a === 'measurement_date' ? -1 : 0) - (b === 'measurement_date' ? -1 : 0);
    });

    var filled = 0;
    var skipped = [];
    order.forEach(function (name) {
      if (setField(name, data.values[name])) filled++; else skipped.push(name);
    });

    setStep(4);
    // One last pass so every derived field reflects the final set of inputs.
    form.dispatchEvent(new Event('input', { bubbles: true }));

    setStep(5);
    renderResult(data, filled, skipped);

    $(modalEl).one('hidden.bs.modal', function () {
      resultBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
    $(modalEl).modal('hide');
  }

  // ------------------------------------------------------------------------ review panel

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  function formatDate(iso) {
    if (!iso) return null;
    var p = iso.split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
  }

  function renderResult(data, filled, skipped) {
    resultBox.textContent = '';

    var box = el('div', 'alert alert-success alert-dismissible mb-2');
    var close = el('button', 'close');
    close.type = 'button';
    close.setAttribute('data-dismiss', 'alert');
    close.setAttribute('aria-label', 'Close');
    close.innerHTML = '&times;';
    box.appendChild(close);

    var title = el('h6', 'mb-1');
    title.innerHTML = '<i class="icon fas fa-check"></i> ';
    title.appendChild(document.createTextNode('Import complete: ' + filled + ' values filled from ' + data.file));
    box.appendChild(title);

    var when = [formatDate(data.info.date), data.info.time].filter(Boolean).join(' ');
    var details = [when ? 'Measured ' + when : null, data.info.machine, data.info.device_id ? 'ID ' + data.info.device_id : null].filter(Boolean);
    if (details.length) box.appendChild(el('div', 'small', details.join(' · ')));

    box.appendChild(el('p', 'mb-0 mt-1', 'The highlighted fields were imported and the calculated values have been updated. Review them, adjust anything you need, then click Save. Nothing has been saved yet.'));
    resultBox.appendChild(box);

    if (skipped.length) {
      data.notes.push({ level: 'warning', text: 'These values could not be placed in the form: ' + skipped.join(', ') + '.' });
    }

    var notes = (data.notes || []).filter(function (n) { return n.level === 'warning'; })
      .concat((data.notes || []).filter(function (n) { return n.level !== 'warning'; }));
    if (notes.length) {
      var callout = el('div', 'callout callout-warning py-2 mb-2');
      callout.appendChild(el('h6', 'mb-1', 'Please note'));
      var ul = el('ul', 'mb-0 pl-3 small');
      notes.forEach(function (n) {
        var li = el('li');
        if (n.level === 'warning') li.appendChild(el('i', 'fas fa-exclamation-triangle text-warning mr-1'));
        li.appendChild(document.createTextNode(n.text));
        ul.appendChild(li);
      });
      callout.appendChild(ul);
      resultBox.appendChild(callout);
    }

    renderComparison(data.device || {});
  }

  /** Device-reported derived values next to what the form calculated. The saved values are the calculated ones. */
  function renderComparison(device) {
    var keys = Object.keys(device);
    if (!keys.length) return;

    var rows = [];
    keys.forEach(function (field) {
      var target = form.querySelector('[data-calc="' + field + '"]');
      if (!target) return;
      var d = device[field];
      var calculated = target.value === '' ? null : parseFloat(target.value);
      rows.push({ label: d.label, device: d.value, calculated: calculated, decimals: d.decimals });
    });
    if (!rows.length) return;

    var wrap = el('div', 'card card-outline card-light mb-0');
    var header = el('div', 'card-header py-2');
    header.appendChild(el('h6', 'card-title', 'Device-reported values compared with the form'));
    wrap.appendChild(header);

    var body = el('div', 'card-body p-0 table-responsive');
    var table = el('table', 'table table-sm mb-0');
    var thead = el('thead', 'thead-light');
    var hr = el('tr');
    ['Value', 'Device reported', 'Calculated here', ''].forEach(function (h) { hr.appendChild(el('th', '', h)); });
    thead.appendChild(hr);
    table.appendChild(thead);

    var tbody = el('tbody');
    rows.forEach(function (r) {
      var tr = el('tr');
      tr.appendChild(el('td', '', r.label));
      tr.appendChild(el('td', '', r.device.toFixed(r.decimals)));
      tr.appendChild(el('td', 'font-weight-bold', r.calculated === null ? '—' : r.calculated.toFixed(r.decimals)));
      var tolerance = Math.pow(10, -r.decimals) * 1.5;
      var same = r.calculated !== null && Math.abs(r.calculated - r.device) <= tolerance;
      var flag = el('td', 'text-' + (same ? 'success' : 'muted'));
      flag.textContent = r.calculated === null ? 'not calculated' : (same ? 'matches' : 'differs');
      tr.appendChild(flag);
      tbody.appendChild(tr);
    });
    table.appendChild(tbody);
    body.appendChild(table);
    wrap.appendChild(body);

    var foot = el('div', 'card-footer py-2 small text-muted',
      'The form calculates these from Profilee, Measurement and the imported inputs, and the calculated values are what gets saved. The device may differ because it measures weight and water itself.');
    wrap.appendChild(foot);
    resultBox.appendChild(wrap);
  }
})(window.jQuery);
