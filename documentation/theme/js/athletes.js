/* Athletes page: daily protein estimator. */
(() => {
  'use strict';
  const form = document.getElementById('proteinForm');
  if (!form) return;

  const weight = document.getElementById('weight');
  const goal = document.getElementById('goal');
  const target = document.getElementById('protTarget');
  const bar = document.getElementById('protBar');
  const hint = document.getElementById('protHint');
  const MEAL_PROTEIN = 45; // typical grams per main meal

  function update() {
    const kg = parseFloat(weight.value);
    const valid = kg >= 30 && kg <= 250;
    weight.classList.toggle('is-invalid', !valid);
    if (!valid) return;
    const grams = Math.round(kg * parseFloat(goal.value));
    const meals = (grams / MEAL_PROTEIN).toFixed(1);
    target.textContent = grams + 'g';
    bar.style.width = Math.min(100, grams / 250 * 100) + '%';
    hint.textContent = `About ${meals} Prep Kitchen mains a day at roughly ${MEAL_PROTEIN}g protein each, before other foods.`;
  }

  form.addEventListener('submit', e => e.preventDefault());
  weight.addEventListener('input', update);
  goal.addEventListener('change', update);
  update();
})();
