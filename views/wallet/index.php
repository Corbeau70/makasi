<?php
$title = 'Portefeuille';
$typeLabels = [
    'purchase_credit' => 'Achat de Coins', 'reservation' => 'Réservation',
    'reservation_release' => 'Libération', 'match_entry' => 'Engagement partie',
    'match_reward' => 'Gain de victoire', 'match_refund' => 'Remboursement (nul)', 'correction' => 'Correction',
];
?>
<div class="page-head">
  <div>
    <h1>Portefeuille 🪙</h1>
    <p>Toutes vos opérations de Coins, tracées et historisées.</p>
  </div>
  <a class="btn btn-gold" href="<?= url('boutique') ?>">＋ Acheter des Coins</a>
</div>

<div class="stats-grid mb-2" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
  <div class="stat-box" style="text-align:left;padding:20px">
    <b class="gold"><?= coins((int)$wallet['balance_available']) ?></b><span>Coins disponibles</span>
  </div>
  <div class="stat-box" style="text-align:left;padding:20px">
    <b class="violet"><?= coins((int)$wallet['balance_reserved']) ?></b><span>Coins réservés</span>
  </div>
  <div class="stat-box" style="text-align:left;padding:20px">
    <b><?= coins((int)$wallet['balance_available'] + (int)$wallet['balance_reserved']) ?></b><span>Total du portefeuille</span>
  </div>
</div>

<div class="card">
  <div class="card-title">Historique des opérations</div>
  <?php if (!$transactions): ?>
    <div class="empty-state"><div class="es-ico">🧾</div>Aucune opération pour l'instant.</div>
  <?php else: ?>
    <div class="table-scroll"><table class="table">
      <thead><tr><th>Date</th><th>Type</th><th>Montant</th><th>Statut</th><th>Référence</th></tr></thead>
      <tbody>
      <?php foreach ($transactions as $t): $positive = in_array($t['type'], ['purchase_credit', 'match_reward', 'match_refund', 'reservation_release', 'correction'], true); ?>
        <tr>
          <td class="tiny muted"><?= e(date('d/m/Y H:i', strtotime($t['created_at']))) ?></td>
          <td><?= e($typeLabels[$t['type']] ?? $t['type']) ?><?= $t['match_id'] ? ' <span class="tiny muted">#'.$t['match_id'].'</span>' : '' ?></td>
          <td class="num <?= $positive ? 'green' : 'red' ?>"><?= ($positive ? '+' : '−') . coins((int)$t['amount']) ?></td>
          <td><span class="status-pill sp-<?= e($t['status']) ?>"><?= e(ucfirst($t['status'])) ?></span></td>
          <td class="tiny muted"><?= e($t['reference']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
