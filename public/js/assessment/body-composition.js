/*
 * Body Composition form: real-time mirror of App\Services\BodyCompositionCalculator.
 * The server recalculates every derived value on save, so this is display only.
 */
(function () {
  'use strict';

  const form = document.getElementById('bcForm');
  if (!form) return;

  const CM_PER_INCH = 2.54;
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

  function ageOn(dobStr, dateStr) {
    if (!dobStr || !dateStr) return 0;
    const dob = new Date(dobStr);
    const on = new Date(dateStr);
    if (isNaN(dob) || isNaN(on) || dob > on) return 0;
    let age = on.getFullYear() - dob.getFullYear();
    if (on.getMonth() < dob.getMonth() || (on.getMonth() === dob.getMonth() && on.getDate() < dob.getDate())) age--;
    return Math.max(0, age);
  }

  function calculate() {
    const age = ageOn(form.dataset.dob, field('measurement_date').value);
    const gender = (field('gender') || {}).value || form.dataset.profileGender || '';
    const weight = num('weight_kg');
    const height = num('height_cm');
    const bodyFat = num('body_fat_percentage');
    const muscle = num('muscle_mass_kg');
    const ecw = num('extracellular_water_kg');
    const metabolicAge = num('metabolic_age');
    const heightM = height > 0 ? height / 100 : null;

    put('age', age);
    put('bmi', weight > 0 && heightM ? round(weight / (heightM * heightM), 1) : null);

    let ffm = null;
    if (bodyFat !== null && weight > 0) {
      const fatMass = weight * bodyFat / 100;
      ffm = weight - fatMass;
      put('fat_mass_kg', round(fatMass, 1));
      put('fat_free_mass_kg', round(ffm, 1));
      put('ffmi', heightM ? round(ffm / (heightM * heightM), 1) : null);
      put('bmr_katch_kcal', Math.round(370 + 21.6 * ffm));
    } else {
      put('fat_mass_kg', null); put('fat_free_mass_kg', null); put('ffmi', null); put('bmr_katch_kcal', null);
    }

    put('muscle_mass_percentage', muscle !== null && weight > 0 ? round((muscle / weight) * 100, 1) : null);

    let tbw = null;
    if (weight > 0 && height > 0 && (gender === 'Male' || gender === 'Female')) {
      tbw = gender === 'Male'
        ? 2.447 - (0.09516 * age) + (0.1074 * height) + (0.3362 * weight)
        : -2.097 + (0.1069 * height) + (0.2466 * weight);
    }
    const tbwRounded = tbw !== null ? round(tbw, 1) : null;
    put('total_body_water_kg', tbwRounded);
    put('total_body_water_percentage', tbw !== null && weight > 0 ? round((tbw / weight) * 100, 1) : null);

    const icw = ecw !== null && tbwRounded !== null ? round(tbwRounded - ecw, 1) : null;
    put('intracellular_water_kg', icw);
    put('skeletal_muscle_mass_kg', icw > 0 ? round(1.34 * icw, 1) : null);
    put('ecw_icw_ratio', icw > 0 && ecw !== null ? round(ecw / icw, 2) : null);
    put('ecw_tbw_ratio', ecw !== null && tbwRounded > 0 ? round(ecw / tbwRounded, 3) : null);

    if (weight > 0 && height > 0 && (gender === 'Male' || gender === 'Female')) {
      put('bmr_kcal', Math.round(10 * weight + 6.25 * height - 5 * age + (gender === 'Male' ? 5 : -161)));
    } else {
      put('bmr_kcal', null);
    }

    // Device kJ is filled from kcal only while the kJ field has not been typed into.
    const kcal = num('tanita_bmr_kcal');
    const kj = field('tanita_bmr_kj');
    if (kj && kj.dataset.touched !== '1' && kcal !== null) kj.value = Math.round(kcal * 4.184);

    const diff = document.getElementById('metabolicAgeDiff');
    if (diff) {
      if (metabolicAge === null) diff.textContent = '—';
      else {
        const d = age - metabolicAge;
        diff.textContent = d > 0 ? d + ' yrs younger' : (d < 0 ? Math.abs(d) + ' yrs older' : 'same as actual');
      }
    }
  }

  // Height cm <-> inch stay in sync in both directions.
  const cm = field('height_cm');
  const inch = field('height_inch');
  cm.addEventListener('input', function () {
    const v = parseFloat(cm.value);
    inch.value = isFinite(v) ? round(v / CM_PER_INCH, 1) : '';
  });
  inch.addEventListener('input', function () {
    const v = parseFloat(inch.value);
    cm.value = isFinite(v) ? round(v * CM_PER_INCH, 1) : '';
    calculate();
  });

  const kjField = field('tanita_bmr_kj');
  if (kjField) kjField.addEventListener('input', function () { kjField.dataset.touched = kjField.value === '' ? '0' : '1'; });

  form.addEventListener('input', calculate);
  form.addEventListener('change', calculate);
  calculate();
})();
