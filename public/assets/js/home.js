/* Accueil : carrousel, recherche/filtres du catalogue, vérification d'e-mail */
(() => {
  'use strict';
  const { api, toast } = window.Duelo;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  /* Carrousel */
  const car = $('#carousel');
  if (car) {
    const slides = $$('.slide', car), dots = $$('.dot', car);
    let i = 0, timer = null;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const go = (n) => {
      i = (n + slides.length) % slides.length;
      slides.forEach((s, k) => { const on = k === i; s.classList.toggle('is-active', on); s.setAttribute('aria-hidden', String(!on)); $$('a', s).forEach((a) => (a.tabIndex = on ? 0 : -1)); });
      dots.forEach((d, k) => d.classList.toggle('is-active', k === i));
    };
    const play = () => { if (reduce) return; stop(); timer = setInterval(() => go(i + 1), 4500); };
    const stop = () => { clearInterval(timer); timer = null; };
    car.addEventListener('click', (e) => {
      const b = e.target.closest('[data-car]'), d = e.target.closest('[data-dot]');
      if (b) go(i + (b.dataset.car === 'next' ? 1 : -1)); else if (d) go(+d.dataset.dot); else return;
      play();
    });
    ['mouseenter', 'focusin'].forEach((ev) => car.addEventListener(ev, stop));
    ['mouseleave', 'focusout'].forEach((ev) => car.addEventListener(ev, play));
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : play()));
    play();
  }

  /* Recherche + filtre de catégorie */
  const input = $('#gameSearch'), none = $('#noResults');
  let cat = 'all';
  const apply = () => {
    const q = (input ? input.value : '').trim().toLowerCase();
    let total = 0;
    $$('.cat-section').forEach((sec) => {
      let n = 0;
      $$('.game-card', sec).forEach((c) => {
        const ok = (!q || c.dataset.name.includes(q)) && (cat === 'all' || c.dataset.category === cat);
        c.hidden = !ok; if (ok) n++;
      });
      sec.hidden = n === 0; total += n;
    });
    if (none) none.hidden = total > 0;
  };
  input && input.addEventListener('input', apply);
  $$('.filter[data-filter]').forEach((b) => b.addEventListener('click', () => {
    cat = b.dataset.filter;
    $$('.filter[data-filter]').forEach((x) => x.classList.toggle('is-active', x === b));
    apply();
  }));

  /* Vérification de l'adresse (mode simulation : le lien est affiché) */
  const link = $('#verifyLink'), resend = $('#resendVerify');
  const stored = sessionStorage.getItem('duelo.verifyUrl');
  if (link && stored) { link.href = stored; link.hidden = false; }
  resend && resend.addEventListener('click', async () => {
    resend.classList.add('is-busy');
    try {
      const r = await api('/auth/verify/resend', { method: 'POST' });
      if (r.verification_url) { link.href = r.verification_url; link.hidden = false; toast('ok', 'Lien généré', 'Mode simulation : utilisez « Confirmer maintenant ».'); }
      else toast('ok', 'E-mail envoyé', 'Consultez votre boîte de réception.');
    } catch (e) { toast('err', 'Envoi impossible', e.message); }
    finally { resend.classList.remove('is-busy'); }
  });
})();
