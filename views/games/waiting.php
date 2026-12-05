<?php $title = 'Salle d\'attente'; ?>
<div class="waiting-wrap">
  <div class="waiting-card">
    <div class="pulse-ring"><div class="core"><?= icon('gamepad') ?></div></div>
    <h2 style="font-family:var(--font-display);font-size:24px">Recherche d'un adversaire<span class="dots"></span></h2>
    <p class="muted mt-1" style="font-size:14px">
      <?= e($entry['game_name']) ?> · File <b class="violet"><?= e($entry['queue_name']) ?></b> ·
      Engagement <b class="gold"><?= coins((int)$entry['reserved_amount']) ?> Coins</b>
    </p>
    <div class="wait-timer mt-2" id="wait-timer">00:00</div>
    <div class="tiny muted">Temps d'attente</div>
    <div class="mt-3">
      <button class="btn btn-danger" id="btn-cancel">✕ Annuler la recherche</button>
    </div>
    <p class="tiny muted mt-2">Vos Coins sont simplement <b>réservés</b> : ils seront libérés si vous annulez avant la création de la partie.</p>
  </div>
</div>
<?php ob_start(); ?>
<script>
(function () {
  const start = new Date('<?= e($entry['joined_at']) ?>'.replace(' ', 'T'));
  const timer = document.getElementById('wait-timer');
  let stop = false;

  setInterval(() => {
    if (stop) return;
    const s = Math.max(0, Math.floor((Date.now() - start.getTime()) / 1000));
    timer.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
  }, 500);

  async function poll() {
    if (stop) return;
    const d = await api('api/v1/queues/current');
    if (d.ok && d.status === 'matched') {
      stop = true;
      toast('Adversaire trouvé ! ⚔️', 'success');
      setTimeout(() => location.href = d.redirect, 600);
      return;
    }
    setTimeout(poll, 1800);
  }
  poll();

  document.getElementById('btn-cancel').addEventListener('click', async function () {
    this.disabled = true;
    this.textContent = 'Annulation…';
    const d = await api('api/v1/queues/cancel', { method: 'POST' });
    if (d.ok) {
      stop = true;
      toast('Recherche annulée, Coins libérés.', 'success');
      setTimeout(() => location.href = M.base + 'jeu/puissance4', 700);
    } else {
      toast(d.error || 'Erreur', 'error');
      this.disabled = false;
      this.textContent = '✕ Annuler la recherche';
    }
  });
})();
</script>
<?php $scripts = ob_get_clean(); ?>
