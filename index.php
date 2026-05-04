<?php
require_once __DIR__ . '/php/auth.php';
requireLogin();
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Codex Obscura — Accueil</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .hero {
      min-height: calc(100vh - 56px);
      display: flex; align-items: center; justify-content: center;
      background:
        radial-gradient(ellipse at 30% 40%, rgba(139,26,26,0.12) 0%, transparent 50%),
        radial-gradient(ellipse at 70% 60%, rgba(200,146,42,0.08) 0%, transparent 50%),
        linear-gradient(to bottom, #0a0805, #100d08);
      padding: 2rem;
    }
    .hero-inner {
      max-width: 860px; width: 100%; text-align: center;
    }
    .hero-emblem {
      font-size: 4rem; margin-bottom: 1.5rem;
      filter: drop-shadow(0 0 20px rgba(200,146,42,0.4));
      animation: float 4s ease-in-out infinite;
    }
    @keyframes float {
      0%,100% { transform: translateY(0); }
      50%      { transform: translateY(-8px); }
    }
    .game-cards {
      display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 3rem;
    }
    @media(max-width:600px){ .game-cards { grid-template-columns:1fr; } }
    .game-card {
      padding: 2rem;
      border: 1px solid rgba(200,146,42,0.25);
      border-radius: 2px;
      background: linear-gradient(135deg, rgba(30,24,18,0.9), rgba(20,16,8,0.95));
      text-align: left;
      transition: all .25s ease;
    }
    .game-card:hover { border-color: rgba(200,146,42,0.5); box-shadow: 0 8px 40px rgba(0,0,0,0.4); }
    .card-icon { font-size: 2rem; margin-bottom: 1rem; }
    .card-title {
      font-family: var(--font-sous); font-size: 0.75rem; letter-spacing: 0.2em;
      text-transform: uppercase; color: var(--or); margin-bottom: 0.5rem;
    }
    .card-desc { font-style: italic; color: rgba(242,232,213,0.6); font-size: 0.9rem; margin-bottom: 1.5rem; line-height: 1.6; }
    #join-code-row { margin-top: 0.75rem; display: flex; gap: 0.5rem; }
    #join-error { font-size: 0.8rem; color: #d97070; margin-top: 0.4rem; display: none; }
    .rooms-preview { margin-top: 3rem; }
    .rooms-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-top: 1.5rem; }
    @media(max-width:700px){ .rooms-grid { grid-template-columns: repeat(2,1fr); } }
    .room-preview-card {
      padding: 1.25rem 1rem;
      border: 1px solid rgba(200,146,42,0.15);
      border-radius: 2px;
      background: rgba(200,146,42,0.03);
      text-align: center;
    }
    .rp-icon { font-size: 2rem; margin-bottom: 0.5rem; }
    .rp-name { font-family: var(--font-sous); font-size: 0.72rem; letter-spacing: 0.12em; text-transform: uppercase; color: var(--or-2); margin-bottom: 0.25rem; }
    .rp-desc { font-size: 0.78rem; color: rgba(242,232,213,0.45); font-style: italic; }
  </style>
</head>
<body>

<header class="site-header">
  <div class="header-inner">
    <a href="index.php" class="logo"><span>✦</span> Codex Obscura</a>
    <nav class="main-nav">
      <span class="player-badge">✦ <?= htmlspecialchars($user['username']) ?></span>
      <a href="logout.php">Quitter l'abbaye</a>
    </nav>
  </div>
</header>

<div class="hero">
  <div class="hero-inner">
    <div class="hero-emblem">📜</div>
    <h1>Le Manuscrit Interdit</h1>
    <p style="font-family:var(--font-corps); font-style:italic; color:rgba(242,232,213,0.65); font-size:1.1rem; margin-top:0.75rem; max-width:560px; margin-left:auto; margin-right:auto; line-height:1.8;">
      Abbaye Saint-Guilhem, Anno Domini 1147. Un codex contenant les secrets de l'Ordre a disparu cette nuit. Deux moines doivent coopérer pour retrouver le coupable avant les Matines.
    </p>

    <div class="game-cards">
      <!-- CRÉER -->
      <div class="game-card">
        <div class="card-icon">🕯️</div>
        <div class="card-title">Fonder une partie</div>
        <p class="card-desc">Ouvrez les portes de l'abbaye et attendez votre compagnon avec le code de partie.</p>
        <button class="btn btn-or" id="btn-create" onclick="createGame()">
          Allumer la chandelle
        </button>
        <div id="create-result" style="margin-top:1rem; display:none;">
          <div class="ruled-line">Code de partie</div>
          <div id="game-code-display" style="font-family:var(--font-titre); font-size:2.5rem; color:var(--or); letter-spacing:0.4em; text-align:center; text-shadow: 0 0 20px rgba(200,146,42,0.4);"></div>
          <p style="font-size:0.8rem; color:rgba(242,232,213,0.5); text-align:center; margin-top:0.5rem; font-style:italic;">Communiquez ce code à votre compagnon</p>
          <a id="btn-to-lobby" href="#" class="btn btn-outline w-full" style="justify-content:center; margin-top:0.75rem;">
            Entrer dans le Vestibule
          </a>
        </div>
      </div>

      <!-- REJOINDRE -->
      <div class="game-card">
        <div class="card-icon">🗝️</div>
        <div class="card-title">Rejoindre une partie</div>
        <p class="card-desc">Entrez le code à 4 lettres que votre compagnon vous a transmis.</p>
        <div id="join-code-row">
          <input class="form-control" type="text" id="join-code" maxlength="4"
                 placeholder="ABCD" style="text-transform:uppercase; letter-spacing:0.3em; font-family:var(--font-titre); font-size:1.2rem; text-align:center;"
                 oninput="this.value=this.value.toUpperCase()">
          <button class="btn btn-sang" onclick="joinGame()">Entrer</button>
        </div>
        <div id="join-error"></div>
      </div>
    </div>

    <!-- Aperçu des salles -->
    <div class="rooms-preview">
      <div class="ruled-line">Les quatre épreuves</div>
      <div class="rooms-grid">
        <div class="room-preview-card">
          <div class="rp-icon">📚</div>
          <div class="rp-name">Bibliothèque</div>
          <div class="rp-desc">Remettre les chroniques dans l'ordre</div>
        </div>
        <div class="room-preview-card">
          <div class="rp-icon">🔐</div>
          <div class="rp-name">Scriptorium</div>
          <div class="rp-desc">Déchiffrer le code secret du scribe</div>
        </div>
        <div class="room-preview-card">
          <div class="rp-icon">⚗️</div>
          <div class="rp-name">Laboratoire</div>
          <div class="rp-desc">Trouver la formule alchimique</div>
        </div>
        <div class="room-preview-card">
          <div class="rp-icon">🗝️</div>
          <div class="rp-name">Crypte</div>
          <div class="rp-desc">Activer le sceau à deux voix</div>
        </div>
      </div>
    </div>

  </div>
</div>

<div id="toast-container"></div>
<script src="js/app.js"></script>
<script>
async function createGame() {
  const btn = document.getElementById('btn-create');
  setLoading(btn, true);
  const res = await apiFetch('api/room.php', 'POST', { action: 'create' });
  setLoading(btn, false);
  if (!res.ok) { showToast(res.error, 'error'); return; }
  document.getElementById('game-code-display').textContent = res.code;
  document.getElementById('create-result').style.display = 'block';
  document.getElementById('btn-to-lobby').href = 'lobby.php?code=' + res.code;
  btn.style.display = 'none';
}

async function joinGame() {
  const code = document.getElementById('join-code').value.trim().toUpperCase();
  const errEl = document.getElementById('join-error');
  errEl.style.display = 'none';
  if (code.length !== 4) { errEl.textContent = 'Code à 4 lettres requis.'; errEl.style.display = 'block'; return; }
  const btn = document.querySelector('[onclick="joinGame()"]');
  setLoading(btn, true);
  const res = await apiFetch('api/room.php', 'POST', { action: 'join', code });
  setLoading(btn, false);
  if (!res.ok) { errEl.textContent = res.error; errEl.style.display = 'block'; return; }
  window.location.href = 'lobby.php?code=' + code;
}
</script>
</body>
</html>
