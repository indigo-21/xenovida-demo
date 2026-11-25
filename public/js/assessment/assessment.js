/*
 * Shared behaviour for the Profilee assessment page:
 *  - keeps ?tab= and ?q= in the URL so a refresh or redirect lands on the same step
 *  - shows/hides conditional questionnaire questions (data-show-if)
 *  - keeps the "rank top 3" selects unique
 */
(function ($) {
  'use strict';

  function setParam(key, value) {
    const url = new URL(window.location.href);
    url.searchParams.set(key, value);
    window.history.replaceState({}, '', url);
  }

  $('#profileeTabs a[data-toggle="pill"]').on('shown.bs.tab', function () {
    setParam('tab', $(this).data('tab'));
  });
  $('#questionnairePills a[data-toggle="pill"]').on('shown.bs.tab', function () {
    setParam('q', $(this).data('q'));
  });

  /** Current answer(s) for a field name, as an array of strings. */
  function valuesOf(form, name) {
    const out = [];
    form.querySelectorAll('[name="' + name + '"], [name="' + name + '[]"]').forEach(function (el) {
      if (el.type === 'radio' || el.type === 'checkbox') {
        if (el.checked) out.push(String(el.value));
      } else if (el.value !== '') {
        out.push(String(el.value));
      }
    });
    return out;
  }

  function isVisible(form, cond) {
    const values = valuesOf(form, cond.name);
    if (cond.in) return values.some(function (v) { return cond.in.map(String).indexOf(v) !== -1; });
    if (cond.contains) return values.indexOf(String(cond.contains)) !== -1;
    if (cond.filled) return values.length > 0;
    return true;
  }

  function refreshConditionals(form) {
    form.querySelectorAll('[data-show-if]').forEach(function (el) {
      let cond;
      try { cond = JSON.parse(el.getAttribute('data-show-if')); } catch (e) { return; }
      el.style.display = isVisible(form, cond) ? '' : 'none';
    });
  }

  document.querySelectorAll('.questionnaire-form').forEach(function (form) {
    refreshConditionals(form);
    form.addEventListener('change', function (e) {
      // A rank can be used once per group: clear the same rank elsewhere.
      if (e.target.classList.contains('rank-select') && e.target.value) {
        form.querySelectorAll('.rank-select').forEach(function (other) {
          if (other !== e.target && other.value === e.target.value) other.value = '';
        });
      }
      refreshConditionals(form);
    });
    form.addEventListener('input', function () { refreshConditionals(form); });
  });
})(window.jQuery);
