/* Inscription : jauge de robustesse du mot de passe */
(() => {
  'use strict';
  const pw = document.getElementById('password'), bar = document.getElementById('strength');
  if (!pw || !bar) return;
  pw.addEventListener('input', () => {
    const v = pw.value;
    let s = 0;
    if (v.length >= 8) s++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
    if (/\d/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
    bar.dataset.s = v ? s : 0;
  });
})();
