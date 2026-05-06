/* amonet · boutique theme.js — Tomeu Marqueño */
(function () {
  'use strict';

  // Quantity steppers
  document.addEventListener('click', function (ev) {
    var trg = ev.target.closest('[data-amn-qty]');
    if (!trg) return;
    var line = trg.closest('.amn-qty');
    if (!line) return;
    var input = line.querySelector('input[name="qty"], input.num') || line.querySelector('.num');
    var step = trg.getAttribute('data-amn-qty') === 'plus' ? 1 : -1;
    if (input && input.tagName === 'INPUT') {
      var v = Math.max(1, parseInt(input.value || '1', 10) + step);
      input.value = v;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }
  });

  // Wishlist toggle (visual only — real action is the link/form)
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.amn-product__wishlist[data-toggle]');
    if (!btn) return;
    btn.classList.toggle('is-active');
  });

  // Sticky utility-bar marquee (no-op — pure CSS)

  // Smooth scroll for in-page anchors
  document.addEventListener('click', function (ev) {
    var a = ev.target.closest('a[href^="#"]');
    if (!a) return;
    var id = a.getAttribute('href').slice(1);
    if (!id) return;
    var t = document.getElementById(id);
    if (t) {
      ev.preventDefault();
      t.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
})();
