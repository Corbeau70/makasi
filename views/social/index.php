<?php $title = 'Espace social'; ?>
<div class="page-head">
  <div>
    <h1><?= icon("users") ?> Espace social</h1>
    <p>Amis, messagerie et défis directs entre amis.</p>
  </div>
</div>

<div class="social-grid">
  <div class="side-stack">
    <div class="card">
      <div class="card-title">Rechercher des joueurs</div>
      <div class="search-bar" style="max-width:none">
        <input type="search" id="user-search" placeholder="Pseudonyme…" autocomplete="off">
      </div>
      <div class="friend-list mt-2" id="search-results"></div>
    </div>

    <div class="card hidden" id="requests-card">
      <div class="card-title">Demandes d'amitié <span class="unread-badge hidden" id="req-count">0</span></div>
      <div id="requests-list"></div>
    </div>

    <div class="card hidden" id="invitations-card">
      <div class="card-title">Défis reçus <?= icon('gamepad') ?></div>
      <div id="invitations-list"></div>
    </div>

    <div class="card">
      <div class="card-title">Mes amis <span class="tiny muted" id="friends-count"></span></div>
      <div class="friend-list" id="friends-list">
        <div class="notif-empty">Chargement…</div>
      </div>
    </div>
  </div>

  <div class="chat-panel">
    <div class="chat-head" id="chat-head">
      <span class="muted tiny" id="chat-placeholder">Sélectionnez un ami pour ouvrir la conversation.</span>
    </div>
    <div class="chat-body" id="chat-body">
      <div class="chat-empty">
        <div><div style="font-size:40px;margin-bottom:10px">💬</div>
        La messagerie est réservée aux amis ayant accepté mutuellement leur demande.</div>
      </div>
    </div>
    <form class="chat-foot hidden" id="chat-form">
      <input type="text" id="chat-input" placeholder="Écrivez un message…" maxlength="1000" autocomplete="off">
      <button class="btn btn-primary btn-sm" type="submit">Envoyer</button>
    </form>
  </div>
</div>

<?php ob_start(); ?>
<script src="<?= asset('js/social.js') ?>"></script>
<?php $scripts = ob_get_clean(); ?>
