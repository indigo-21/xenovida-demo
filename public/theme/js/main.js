(() => {
  'use strict';

  const MIN_MEALS = 7;
  const DISCOUNT = 0.5; // GOALS50 on first box
  const LARGE_EXTRA = 1.5;
  const LARGE_CAL = 1.35;

  const CATEGORIES = ['All', 'Mains', 'Starters', 'Desserts'];
  const DIETS = ['High Protein', 'Low Carb', 'Gluten Free', 'Dairy Free', 'Vegetarian'];

  // Sample menu data (demo only)
  const MEALS = [
    { id: 1, name: 'Chicken Tikka with Basmati Rice', cat: 'Mains', price: 6.95, cals: 480, p: 45, c: 42, f: 12, diet: ['High Protein', 'Gluten Free'], tag: 'Best seller', hue: '#e0883a', icon: 'bi-fire' },
    { id: 2, name: 'Beef Chilli with Rice', cat: 'Mains', price: 7.45, cals: 520, p: 46, c: 48, f: 14, diet: ['High Protein', 'Gluten Free', 'Dairy Free'], hue: '#a8402c', icon: 'bi-fire' },
    { id: 3, name: 'Lemon Herb Chicken & Greens', cat: 'Mains', price: 6.95, cals: 390, p: 44, c: 18, f: 15, diet: ['High Protein', 'Low Carb', 'Gluten Free'], tag: 'New', hue: '#28b4ab', icon: 'bi-flower1' },
    { id: 4, name: 'Teriyaki Salmon with Noodles', cat: 'Mains', price: 8.45, cals: 540, p: 41, c: 50, f: 18, diet: ['High Protein', 'Dairy Free'], hue: '#d9695f', icon: 'bi-water' },
    { id: 5, name: 'Turkey Meatballs & Pasta', cat: 'Mains', price: 6.95, cals: 510, p: 47, c: 52, f: 11, diet: ['High Protein'], hue: '#c0562f', icon: 'bi-circle-fill' },
    { id: 6, name: 'Thai Green Chicken Curry', cat: 'Mains', price: 7.25, cals: 495, p: 43, c: 40, f: 16, diet: ['High Protein', 'Gluten Free', 'Dairy Free'], hue: '#4f9d4a', icon: 'bi-fire' },
    { id: 7, name: 'Chickpea & Spinach Dhal', cat: 'Mains', price: 6.45, cals: 430, p: 40, c: 45, f: 9, diet: ['High Protein', 'Vegetarian', 'Gluten Free'], hue: '#d5a21c', icon: 'bi-flower2' },
    { id: 8, name: 'Steak & Peppercorn Mash', cat: 'Mains', price: 8.95, cals: 560, p: 48, c: 38, f: 22, diet: ['High Protein', 'Gluten Free'], hue: '#7a4630', icon: 'bi-fire' },
    { id: 9, name: 'Greek Chicken Salad Bowl', cat: 'Starters', price: 4.45, cals: 260, p: 28, c: 12, f: 11, diet: ['High Protein', 'Low Carb', 'Gluten Free'], hue: '#3aa66b', icon: 'bi-flower3' },
    { id: 10, name: 'Mini Protein Wraps', cat: 'Starters', price: 4.25, cals: 290, p: 26, c: 28, f: 8, diet: ['High Protein', 'Dairy Free'], hue: '#b6a34a', icon: 'bi-box' },
    { id: 11, name: 'Chocolate Protein Brownie', cat: 'Desserts', price: 2.95, cals: 210, p: 15, c: 20, f: 8, diet: ['High Protein', 'Vegetarian'], tag: 'Treat', hue: '#5b3a29', icon: 'bi-cake2' },
    { id: 12, name: 'Vanilla Protein Pot', cat: 'Desserts', price: 2.75, cals: 160, p: 20, c: 12, f: 3, diet: ['High Protein', 'Vegetarian', 'Gluten Free'], hue: '#d8b86b', icon: 'bi-cup-straw' }
  ];

  const PLANS = [
    { name: 'Starter', meals: 7, blurb: 'A week of dinners.', featured: false },
    { name: 'Gym Regular', meals: 14, blurb: 'Lunch and dinner sorted.', featured: true },
    { name: 'Muscle Gain', meals: 21, blurb: 'Large portions, all week.', featured: false }
  ];

  const state = { cat: 'All', diets: new Set(), q: '', sort: 'featured', portion: 'regular', cart: {} };
  const $ = (s, el = document) => el.querySelector(s);
  const money = n => '₱' + n.toFixed(2);
  const mealPrice = m => m.price + (state.portion === 'large' ? LARGE_EXTRA : 0);
  const mealCals = m => Math.round(m.cals * (state.portion === 'large' ? LARGE_CAL : 1));
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // Persist cart
  const save = () => { try { localStorage.setItem('pk-cart', JSON.stringify(state.cart)); } catch (e) { /* ignore */ } };
  const load = () => { try { state.cart = JSON.parse(localStorage.getItem('pk-cart')) || {}; } catch (e) { state.cart = {}; } };

  /* ---------- Filters UI ---------- */
  function renderControls() {
    $('#categoryTabs').innerHTML = CATEGORIES.map(c =>
      `<li class="nav-item"><button type="button" class="nav-link ${c === state.cat ? 'active' : ''}" data-cat="${c}" aria-pressed="${c === state.cat}">${c}</button></li>`).join('');
    $('#dietChips').innerHTML = DIETS.map(d =>
      `<button type="button" class="chip" data-diet="${d}" aria-pressed="${state.diets.has(d)}">${d}</button>`).join('');
  }

  function filtered() {
    const q = state.q.trim().toLowerCase();
    const list = MEALS.filter(m =>
      (state.cat === 'All' || m.cat === state.cat) &&
      [...state.diets].every(d => m.diet.includes(d)) &&
      (!q || m.name.toLowerCase().includes(q)));
    const sorts = {
      protein: (a, b) => b.p - a.p,
      cals: (a, b) => a.cals - b.cals,
      price: (a, b) => a.price - b.price
    };
    if (sorts[state.sort]) list.sort(sorts[state.sort]);
    return list;
  }

  /* ---------- Meal grid ---------- */
  function cardHTML(m) {
    const qty = state.cart[m.id] || 0;
    const action = qty
      ? `<div class="qty" role="group" aria-label="Quantity of ${esc(m.name)}"><button data-act="dec" data-id="${m.id}" aria-label="Remove one">−</button><span>${qty}</span><button data-act="inc" data-id="${m.id}" aria-label="Add one">+</button></div>`
      : `<button class="btn btn-brand btn-sm" data-act="inc" data-id="${m.id}">Add</button>`;
    return `<div class="col-12 col-sm-6 col-lg-4 col-xl-3">
      <article class="card meal-card">
        <div class="meal-img" style="background:linear-gradient(135deg, ${m.hue}, ${m.hue}cc)" role="img" aria-label="${esc(m.name)} illustration">
          ${m.tag ? `<span class="meal-tag">${esc(m.tag)}</span>` : ''}
          <i class="bi ${m.icon}"></i>
        </div>
        <div class="card-body d-flex flex-column">
          <h3 class="h6 fw-bold mb-2">${esc(m.name)}</h3>
          <div class="d-flex flex-wrap gap-1 mb-2">${m.diet.slice(0, 3).map(d => `<span class="diet-badge">${d}</span>`).join('')}</div>
          <div class="macros mb-3">
            <div><b>${mealCals(m)}</b><span>kcal</span></div>
            <div><b>${m.p}g</b><span>Protein</span></div>
            <div><b>${m.c}g</b><span>Carbs</span></div>
            <div><b>${m.f}g</b><span>Fat</span></div>
          </div>
          <div class="d-flex justify-content-between align-items-center mt-auto">
            <span class="price">${money(mealPrice(m))}</span>${action}
          </div>
        </div>
      </article></div>`;
  }

  function renderGrid() {
    const list = filtered();
    $('#mealGrid').innerHTML = list.map(cardHTML).join('');
    $('#emptyState').classList.toggle('d-none', list.length > 0);
    $('#resultCount').textContent = `${list.length} meal${list.length === 1 ? '' : 's'}`;
    $('#clearFilters').classList.toggle('d-none', !(state.diets.size || state.q || state.cat !== 'All'));
  }

  /* ---------- Plans ---------- */
  function renderPlans() {
    $('#planGrid').innerHTML = PLANS.map(p => {
      const was = p.meals * 6.95, now = was * (1 - DISCOUNT);
      return `<div class="col-12 col-md-6 col-lg-4"><div class="card plan-card ${p.featured ? 'featured' : ''} text-center p-4">
        ${p.featured ? '<span class="plan-ribbon">Most popular</span>' : ''}
        <h3 class="h5 fw-bold">${p.name}</h3>
        <p class="text-muted">${p.blurb}</p>
        <div class="plan-price">${money(now / p.meals)}<small class="fs-6 fw-normal text-muted">/meal</small></div>
        <p class="small text-muted mb-3">${p.meals} meals &middot; <s>${money(was)}</s> ${money(now)} first box</p>
        <a href="#menu" class="btn btn-brand mt-auto" data-plan="${p.meals}">Choose ${p.meals} meals</a>
      </div></div>`;
    }).join('');
  }

  /* ---------- Cart ---------- */
  const count = () => Object.values(state.cart).reduce((a, b) => a + b, 0);

  function renderCart() {
    const n = count();
    const items = Object.entries(state.cart).map(([id, q]) => ({ m: MEALS.find(x => x.id == id), q })).filter(i => i.m);
    const sub = items.reduce((s, i) => s + i.q * mealPrice(i.m), 0);
    const disc = n >= MIN_MEALS ? sub * DISCOUNT : 0;
    $('#cartCount').textContent = n;
    $('#cartItems').innerHTML = items.length ? items.map(({ m, q }) =>
      `<div class="cart-line"><div class="thumb" style="background:${m.hue}"></div>
        <div class="flex-grow-1"><div class="small fw-bold">${esc(m.name)}</div><div class="small text-muted">${money(mealPrice(m))} each</div></div>
        <div class="qty"><button data-act="dec" data-id="${m.id}" aria-label="Remove one">−</button><span>${q}</span><button data-act="inc" data-id="${m.id}" aria-label="Add one">+</button></div></div>`).join('')
      : '<p class="text-muted">Your box is empty. Add meals from the menu.</p>';
    $('#cartSub').textContent = money(sub);
    $('#cartDisc').textContent = '-' + money(disc);
    $('#cartTotal').textContent = money(sub - disc);
    $('#cartProgress').style.width = Math.min(100, n / MIN_MEALS * 100) + '%';
    $('#cartHint').textContent = n >= MIN_MEALS ? 'GOALS50 applied: 50% off your first box.' : `Add ${MIN_MEALS - n} more meal${MIN_MEALS - n === 1 ? '' : 's'} to unlock 50% off.`;
    $('#checkoutBtn').disabled = n < MIN_MEALS;
  }

  function change(id, delta) {
    const q = Math.max(0, (state.cart[id] || 0) + delta);
    q ? state.cart[id] = q : delete state.cart[id];
    save(); renderGrid(); renderCart();
  }

  function toast(msg) {
    $('#toastBody').textContent = msg;
    bootstrap.Toast.getOrCreateInstance($('#appToast'), { delay: 2500 }).show();
  }

  /* ---------- Events ---------- */
  function bind() {
    document.addEventListener('click', e => {
      const act = e.target.closest('[data-act]');
      if (act) return change(+act.dataset.id, act.dataset.act === 'inc' ? 1 : -1);
      const cat = e.target.closest('[data-cat]');
      if (cat) { state.cat = cat.dataset.cat; renderControls(); return renderGrid(); }
      const chip = e.target.closest('[data-diet]');
      if (chip) {
        const d = chip.dataset.diet;
        state.diets.has(d) ? state.diets.delete(d) : state.diets.add(d);
        renderControls(); return renderGrid();
      }
      if (e.target.closest('#clearFilters')) {
        Object.assign(state, { cat: 'All', q: '' }); state.diets.clear();
        $('#searchInput').value = ''; renderControls(); renderGrid();
      }
    });

    let t;
    $('#searchInput').addEventListener('input', e => {
      clearTimeout(t);
      t = setTimeout(() => { state.q = e.target.value; renderGrid(); }, 150);
    });
    $('#sortSelect').addEventListener('change', e => { state.sort = e.target.value; renderGrid(); });
    document.querySelectorAll('input[name="portion"]').forEach(r =>
      r.addEventListener('change', e => { state.portion = e.target.value; renderGrid(); renderCart(); }));

    $('#checkoutBtn').addEventListener('click', () => toast('Demo only: checkout is not connected.'));

  }

  load();
  renderControls();
  renderGrid();
  renderPlans();
  renderCart();
  bind();
})();
