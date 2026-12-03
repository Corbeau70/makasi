/* MAKASI — Boutique : conversion, paiement mobile money simulé */
(function () {
  'use strict';
  const amountInput = document.getElementById('amount');
  const coinsDisplay = document.getElementById('coins-display');
  const xafDisplay = document.getElementById('xaf-display');
  const payAmount = document.getElementById('pay-amount');
  const btnPay = document.getElementById('btn-pay');
  let provider = 'airtel_money';
  let paymentId = null;

  const fmt = n => Number(n).toLocaleString('fr-FR');

  function currentAmount() {
    return Math.max(0, parseInt(amountInput.value, 10) || 0);
  }

  amountInput.addEventListener('input', () => {
    const a = currentAmount();
    xafDisplay.textContent = fmt(a);
    coinsDisplay.textContent = fmt(a * 17) + ' Coins';
    payAmount.textContent = fmt(a) + ' FCFA';
  });

  document.querySelectorAll('.provider').forEach(el => {
    el.addEventListener('click', () => {
      document.querySelectorAll('.provider').forEach(p => p.classList.remove('selected'));
      el.classList.add('selected');
      provider = el.dataset.provider;
    });
  });

  btnPay.addEventListener('click', async () => {
    const amount = currentAmount();
    if (amount < 100) return toast('Montant minimum : 100 FCFA', 'error');

    btnPay.disabled = true;
    btnPay.textContent = 'Création de la commande…';

    const order = await api('api/v1/shop/orders', { method: 'POST', body: { amount_xaf: amount, provider } });
    if (!order.ok) {
      toast(order.error || 'Erreur', 'error');
      btnPay.disabled = false;
      btnPay.textContent = 'Payer ' + fmt(amount) + ' FCFA ⚡';
      return;
    }
    paymentId = order.payment_id;
    showProcessing(order, amount);
  });

  function showProcessing(order, amount) {
    const modal = document.createElement('div');
    modal.className = 'modal-back';
    modal.innerHTML = `
      <div class="modal">
        <div class="pay-simulation">
          <div class="pay-phone">📱</div>
          <h3 style="font-family:var(--font-display);font-size:19px">Autorisation ${provider === 'airtel_money' ? 'Airtel Money' : 'Moov Money'}</h3>
          <p class="muted tiny mt-1">Commande <b>${escHtml(order.reference)}</b> — ${fmt(amount)} FCFA → ${fmt(order.coins)} Coins</p>
          <div class="pay-steps">
            <div class="pay-step" data-step="1"><span class="st">1</span> Envoi de la demande au serveur</div>
            <div class="pay-step" data-step="2"><span class="st">2</span> Demande de confirmation envoyée sur votre téléphone</div>
            <div class="pay-step" data-step="3"><span class="st">3</span> Vérification du paiement par l'opérateur</div>
            <div class="pay-step" data-step="4"><span class="st">4</span> Crédit des Coins sur votre portefeuille</div>
          </div>
        </div>
      </div>`;
    document.body.appendChild(modal);

    const steps = modal.querySelectorAll('.pay-step');
    let step = 0;
    const advance = () => {
      if (step < 2) {
        steps[step].classList.add('done');
        step++;
        if (steps[step]) steps[step].classList.add('active');
      }
    };
    steps[0].classList.add('active');
    setTimeout(advance, 700);
    setTimeout(advance, 1600);

    const poll = setInterval(async () => {
      const s = await api('api/v1/payments/' + paymentId + '/status');
      if (s.ok && s.status === 'confirmed') {
        clearInterval(poll);
        steps.forEach(st => { st.classList.remove('active'); st.classList.add('done'); });
        setTimeout(() => showSuccess(order, amount, modal), 450);
      }
    }, 900);
  }

  function showSuccess(order, amount, modal) {
    modal.innerHTML = `
      <div class="modal">
        <div class="success-burst">
          <div class="burst">✅</div>
          <h3 style="font-family:var(--font-display);font-size:22px">Paiement confirmé !</h3>
          <p class="muted tiny mt-1">${fmt(amount)} FCFA payés via ${provider === 'airtel_money' ? 'Airtel Money' : 'Moov Money'}</p>
          <div style="font-family:var(--font-display);font-size:34px;font-weight:800" class="gold mt-2">+${fmt(order.coins)} 🪙</div>
          <p class="tiny muted mt-1">crédités sur votre portefeuille</p>
          <div class="mt-3" style="display:flex;gap:10px;justify-content:center">
            <button class="btn btn-primary" id="shop-continue">Continuer</button>
            <a class="btn btn-ghost" href="${M.base}portefeuille">Voir le portefeuille</a>
          </div>
        </div>
      </div>`;
    document.getElementById('shop-continue').addEventListener('click', () => location.reload());
    refreshTopbar();
    toast('+' + fmt(order.coins) + ' Coins crédités !', 'success');
  }
})();
