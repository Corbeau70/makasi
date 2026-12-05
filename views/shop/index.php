<?php $title = 'Boutique'; ?>
<div class="page-head">
  <div>
    <h1>Boutique de Coins 🪙</h1>
    <p>Convertissez vos FCFA en Coins et créditez instantanément votre portefeuille.</p>
  </div>
</div>

<div class="shop-grid">
  <div>
    <div class="quote-box">
      <div class="field quote-amount">
        <label for="amount">Montant à convertir (FCFA)</label>
        <input type="number" id="amount" min="<?= (int)config('economy.min_purchase') ?>" max="<?= (int)config('economy.max_purchase') ?>" step="100" value="1000" inputmode="numeric">
      </div>
      <div class="conversion-line">
        <div class="c-val"><span id="xaf-display">1 000</span> FCFA</div>
        <div class="arrow">→</div>
        <div class="c-val c-coins" id="coins-display">17 000 Coins</div>
      </div>
      <div class="rate-note">Taux officiel : 1 FCFA = <?= (int)$rate ?> Coins</div>

      <div class="field" style="margin-bottom:6px">
        <label>Moyen de paiement</label>
      </div>
      <div class="providers" id="providers">
        <?php foreach ($providers as $key => $p): ?>
          <div class="provider <?= $key === 'airtel_money' ? 'selected' : '' ?>" data-provider="<?= e($key) ?>">
            <div class="p-ico" style="background:<?= e($p['color']) ?>"><?= e(mb_substr($p['label'], 0, 1)) ?></div>
            <div><b><?= e($p['label']) ?></b><small>Mobile Money · <?= e($p['ussd']) ?></small></div>
            <span class="check">✓</span>
          </div>
        <?php endforeach; ?>
      </div>

      <button class="btn btn-gold btn-block btn-lg" id="btn-pay">Payer <span id="pay-amount">1 000 FCFA</span></button>
      <p class="tiny muted center mt-2"><?php echo icon('shield') ?> Paiement <b>simulé</b> pour cette version de démonstration — aucun débit réel n'est effectué.</p>
    </div>
  </div>

  <div class="side-stack">
    <div class="card">
      <div class="card-title">Solde actuel</div>
      <div style="font-family:var(--font-display);font-size:30px;font-weight:800" class="gold"><?= coins((int)$user['balance_available']) ?> 🪙</div>
      <div class="tiny muted mt-1">+ <?= coins((int)$user['balance_reserved']) ?> Coins réservés</div>
    </div>

    <div class="card">
      <div class="card-title">Historique des achats</div>
      <?php if (!$orders): ?>
        <div class="empty-state" style="padding:22px"><div class="es-ico">🧾</div>Aucun achat pour l'instant.</div>
      <?php else: ?>
        <div class="table-scroll"><table class="table">
          <thead><tr><th>Date</th><th>Montant</th><th>Coins</th><th>Statut</th></tr></thead>
          <tbody>
          <?php foreach (array_slice($orders, 0, 8) as $o): ?>
            <tr>
              <td class="tiny"><?= e(date('d/m H:i', strtotime($o['created_at']))) ?></td>
              <td class="num"><?= coins((int)$o['amount_xaf']) ?> F</td>
              <td class="num gold"><?= coins((int)$o['coins_amount']) ?></td>
              <td><span class="status-pill sp-<?= e($o['status']) ?>"><?= ['pending' => 'En attente', 'confirmed' => 'Confirmé', 'failed' => 'Échoué'][$o['status']] ?? e($o['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <div class="center mt-1"><a class="link-btn tiny" href="<?= url('portefeuille') ?>">Voir tout →</a></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php ob_start(); ?>
<script src="<?= asset('js/shop.js') ?>"></script>
<?php $scripts = ob_get_clean(); ?>
