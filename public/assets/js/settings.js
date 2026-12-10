/* Paramètres : photo de profil, suppression de compte */
(() => {
  'use strict';
  const { api, toast, confirm: ask } = window.Duelo;
  const $ = (s, r = document) => r.querySelector(s);

  const form = $('#avatarForm');
  form && form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = $('#avatarFile').files[0], err = $('[data-error-for="avatar"]', form);
    err.textContent = '';
    if (!f) { err.textContent = 'Choisissez une image.'; return; }
    const fd = new FormData(); fd.append('avatar', f);
    const btn = $('[type=submit]', form); btn.classList.add('is-busy');
    try { await api('/users/me/avatar', { method: 'POST', form: fd }); toast('ok', 'Photo mise à jour'); setTimeout(() => location.reload(), 600); }
    catch (ex) { err.textContent = (ex.fields && ex.fields.avatar) || ex.message; }
    finally { btn.classList.remove('is-busy'); }
  });
  const rm = $('#avatarRemove');
  rm && rm.addEventListener('click', async () => {
    if (!(await ask({ title: 'Retirer la photo ?', text: 'Vos initiales seront affichées à la place.', ok: 'Retirer' }))) return;
    try { await api('/users/me/avatar', { method: 'DELETE' }); location.reload(); } catch (e) { toast('err', 'Erreur', e.message); }
  });
  const file = $('#avatarFile');
  file && file.addEventListener('change', () => {
    const f = file.files[0]; if (!f) return;
    const box = $('#avatarPreview');
    box.innerHTML = ''; const span = document.createElement('span'); span.className = 'avatar avatar-xl';
    const img = document.createElement('img'); img.alt = ''; img.src = URL.createObjectURL(f); span.appendChild(img); box.appendChild(span);
  });
  const del = $('#deleteBtn'), dlg = $('#deleteDialog');
  del && del.addEventListener('click', () => dlg.showModal());
})();
