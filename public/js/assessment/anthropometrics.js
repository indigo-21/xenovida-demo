/*
 * Anthropometrics form: real-time mirror of App\Services\AnthropometricCalculator.
 * The server recalculates on save; this keeps the displayed values live.
 */
(function () {
  'use strict';

  const form = document.getElementById('anthroForm');
  if (!form) return;

  const CM_PER_INCH = 2.54;
  // Keep in step with AnthropometricCalculator::BP_LIMITS.
  const LIMITS = {
    systolic: [90, 140], diastolic: [60, 90], map: [70, 100],
    hr: { Male: [50, 100], Female: [55, 100], def: [50, 100] },
  };

  const field = (name) => form.querySelector('[name="' + name + '"]');
  const num = (name) => {
    const el = field(name);
    if (!el || el.value === '') return null;
    const n = parseFloat(el.value);
    return isFinite(n) ? n : null;
  };
  const round = (v, dp) => { const f = Math.pow(10, dp); return Math.round((v + Number.EPSILON) * f) / f; };
  const put = (name, value) => {
    const el = form.querySelector('[data-calc="' + name + '"]');
    if (el) el.value = (value === null || value === undefined || isNaN(value)) ? '' : value;
  };

  function cmToFtIn(cm) {
    if (!(cm > 0)) return '';
    const total = cm / CM_PER_INCH;
    let feet = Math.floor(total / 12);
    let inches = Math.round(total % 12);
    if (inches === 12) { feet++; inches = 0; }
    return feet + "'" + inches + '"';
  }

  // Accepts 5'9, 5'9" and 5ft 9in. Feet 0-8, inches below 12.
  function ftInToCm(text) {
    const m = /^\s*(\d{1,2})\s*(?:'|ft|feet)\s*(?:(\d{1,2})\s*(?:"|in|inches)?)?\s*$/i.exec(text || '');
    if (!m) return null;
    const feet = parseInt(m[1], 10);
    const inches = parseInt(m[2] || '0', 10);
    if (feet > 8 || inches >= 12) return null;
    return round(((feet * 12) + inches) * CM_PER_INCH, 1);
  }

  const outside = (v, lim) => v !== null && (v < lim[0] || v > lim[1]);

  function calculate() {
    const waist = num('waist_circumference');
    const hip = num('hip_circumference');
    put('waist_to_hip_ratio', waist > 0 && hip > 0 ? round(waist / hip, 3) : null);

    const sbp = num('systolic_bp');
    const dbp = num('diastolic_bp');
    const hr = num('heart_rate');
    const map = sbp && dbp ? round(dbp + ((sbp - dbp) / 3), 2) : null;
    put('mean_arterial_pressure', map);

    const gender = form.dataset.gender;
    const hrLimit = LIMITS.hr[gender] || LIMITS.hr.def;
    const alert = outside(sbp, LIMITS.systolic) || outside(dbp, LIMITS.diastolic) || outside(map, LIMITS.map) || outside(hr, hrLimit);
    const badge = document.getElementById('bpAlertBadge');
    if (badge) badge.style.display = alert ? '' : 'none';

    const chol = num('cholesterol');
    const ldl = num('ldl');
    const hdl = num('hdl');
    put('chol_hdl_ratio', chol !== null && hdl > 0 ? round(chol / hdl, 2) : null);
    put('ldl_hdl_ratio', ldl !== null && hdl > 0 ? round(ldl / hdl, 2) : null);
  }

  // HbA1c: percent is filled from mmol/mol but stays editable; clearing mmol/mol clears it.
  const mmol = field('hba1c_mmol');
  const percent = field('hba1c_percent');
  mmol.addEventListener('input', function () {
    const v = parseFloat(mmol.value);
    percent.value = (mmol.value === '' || !isFinite(v)) ? '' : ((0.09148 * v) + 2.152).toFixed(2);
  });

  // Height cm <-> ft/in stay in sync.
  const cm = field('height_cm');
  const ftIn = field('height_ft_in');
  cm.addEventListener('input', function () {
    ftIn.value = cmToFtIn(parseFloat(cm.value));
    ftIn.classList.remove('is-invalid');
  });
  ftIn.addEventListener('change', function () {
    if (ftIn.value.trim() === '') { return; }
    const value = ftInToCm(ftIn.value);
    ftIn.classList.toggle('is-invalid', value === null);
    if (value !== null) {
      cm.value = value;
      ftIn.value = cmToFtIn(value);
    }
  });

  form.addEventListener('input', calculate);
  calculate();
})();
