/* Shared behaviour for every page: nav, newsletter form, scroll reveal. */
(() => {
  'use strict';

  // Close the mobile nav after a link tap.
  const nav = document.getElementById('mainNav');
  if (nav) {
    nav.addEventListener('click', e => {
      if (e.target.closest('a') && nav.classList.contains('show')) {
        bootstrap.Collapse.getOrCreateInstance(nav).hide();
      }
    });
  }

  // Mark the current page in the nav.
  const page = location.pathname.split('/').pop() || 'index.html';
  document.querySelectorAll('.site-nav [data-page]').forEach(a => {
    const on = a.dataset.page === page;
    a.classList.toggle('active', on);
    if (on) a.setAttribute('aria-current', 'page');
  });

  // Newsletter form.
  const form = document.getElementById('newsletter');
  if (form) {
    form.addEventListener('submit', e => {
      e.preventDefault();
      const input = form.querySelector('input');
      const ok = input.checkValidity();
      input.classList.toggle('is-invalid', !ok);
      document.getElementById('newsMsg').textContent = ok ? 'Thanks! You are on the list (demo).' : '';
      if (ok) form.reset();
    });
  }

  // Fade-in on scroll for elements with .reveal.
  const items = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const io = new IntersectionObserver(entries => entries.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
    }), { threshold: 0.15 });
    items.forEach(el => io.observe(el));
  } else {
    items.forEach(el => el.classList.add('in'));
  }
})();
