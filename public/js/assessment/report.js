/*
 * Essential+ Report builder:
 *  - Data Summary rows: add, remove and reorder, with the numbering following the order
 *  - confirmation before generating (generating is billed and locks the report)
 *  - stops a second click while a request is running
 */
(function () {
  'use strict';

  var form = document.getElementById('reportForm');
  if (!form) return;

  // ----------------------------------------------------------------------- summary rows

  var list = document.getElementById('summaryRows');
  var template = document.getElementById('summaryRowTemplate');
  var addButton = document.getElementById('addSummaryRow');

  function rows() {
    return Array.prototype.slice.call(list.querySelectorAll('.rb-summary-row'));
  }

  /** Numbers the rows 1., 2., 3. in their current order and disables moves that are not possible. */
  function renumber() {
    var all = rows();
    all.forEach(function (row, i) {
      row.querySelector('.rb-row-number').textContent = (i + 1) + '.';
      row.querySelector('[data-row-action="up"]').disabled = i === 0;
      row.querySelector('[data-row-action="down"]').disabled = i === all.length - 1;
    });
    if (addButton) addButton.disabled = all.length >= parseInt(list.dataset.max || '50', 10);
  }

  if (list && template) {
    list.addEventListener('click', function (e) {
      var button = e.target.closest('[data-row-action]');
      if (!button) return;
      var row = button.closest('.rb-summary-row');
      var action = button.dataset.rowAction;

      if (action === 'remove') {
        row.remove();
      } else if (action === 'up' && row.previousElementSibling) {
        list.insertBefore(row, row.previousElementSibling);
      } else if (action === 'down' && row.nextElementSibling) {
        list.insertBefore(row.nextElementSibling, row);
      }
      renumber();
      button.blur();
    });

    addButton.addEventListener('click', function () {
      if (rows().length >= parseInt(list.dataset.max || '50', 10)) return;
      list.appendChild(template.content.cloneNode(true));
      renumber();
      var last = rows().pop();
      if (last) last.querySelector('textarea').focus();
    });

    renumber();
  }

  // -------------------------------------------------------------------- submit buttons

  var submitted = false;

  form.addEventListener('submit', function (e) {
    var trigger = e.submitter;

    if (submitted) {
      e.preventDefault();
      return;
    }

    if (trigger && trigger.dataset.confirm && !window.confirm(trigger.dataset.confirm)) {
      e.preventDefault();
      return;
    }

    submitted = true;
    if (trigger && trigger.value === 'generate') {
      trigger.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Generating…';
    }
    // Disabling after the browser has captured the clicked button keeps its name/value in the request.
    setTimeout(function () {
      form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
    }, 0);
  });
})();
