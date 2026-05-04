<?php
require_once __DIR__ . '/php/auth.php';
require_once __DIR__ . '/php/storage.php';
requireLogin();

$user = currentUser();
$code = strtoupper(trim($_GET['code'] ?? ''));
$game = $code ? loadGame($code) : null;

if (!$game) { header('Location: index.php?error=notfound'); exit; }
$role = playerRole($game, $user['id']);
if ($role === 'spectator') { header('Location: index.php?error=notplayer'); exit; }
if ($game['status'] === 'playing' || $game['status'] === 'finished') {
    header('Location: game.php?code=' . $code); exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Codex Obscura — Vestibule</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .lobby-wrap {
      min-height: calc(100vh - 56px);
      display: flex; align-items: center; justify-content: center;
      background: radial-gradient(ellipse at center, #1a1410 0%, #0a0805 70%);
      padding: 2rem;
    }
    .lobby-box { max-width: 540px; width: 100%; }
    .lobby-code {
      font-family: var(--font-titre); font-size: 3rem; color: var(--or);
      letter-spacing: 0.5em; text-align: center;
      text-shadow: 0 0 30px rgba(200,146,42,0.4);
      margin: 1rem 0;
    }
    .waiting-animation {
      display: flex; justify-content: center; gap: 0.4rem; margin: 1.5rem 0;
    }
    .waiting-dot {
      width: 8px; height: 8px; border-radius: 50%;
      background: var(--or-2);
      animation: waitBounce 1.2s ease-in-out infinite;
    }
    .waiting-dot:nth-child(2) { animation-delay: 0.2s; }
    .waiting-dot:nth-child(3) { animation-delay: 0.4s; }
    @keyframes waitBounce { 0%,100%{transform:translateY(0);opacity:0.4} 50%{transform:translateY(-8px);opacity:1} }

    .candle-flicker { display: inline-block; animation: flicker 2s ease-in-out infinite; font-size: 2.5rem; }
    @keyframes flicker {
      0%,100%{transform:scaleY(1) rotate(-1deg); filter:brightness(1);}
      25%{transform:scaleY(1.05) rotate(1deg); filter:brightness(1.2);}
      75%{transform:scaleY(0.95) rotate(-2deg); filter:brightness(0.9);}
    }
  </style>
</head>
<body>

<header class="site-header">
  <div class="header-inner">
    <a href="index.php" class="logo"><span>✦</span> Codex Obscura</a>
    <nav class="main-nav">
      <span class="player-badge">✦ <?= htmlspecialchars($user['username']) ?></span>
      <a href="index.php">Abandonner</a>
    </nav>
  </div>
</header>

<div class="lobby-wrap">
  <div class="lobby-box grimoire" style="padding: 2.5rem 2rem; text-align:center;">

    <div class="candle-flicker">🕯️</div>
    <h2 style="margin-top:1rem;">Le Vestibule</h2>
    <p class="text-muted" style="font-style:italic; margin-top:0.4rem; font-size:0.9rem;">
      Les deux moines doivent être présents avant de commencer l'enquête.
    </p>

    <div class="ruled-line" style="margin:1.5rem 0 0.5rem;">Code de la séance</div>
    <div class="lobby-code"><?= htmlspecialchars($code) ?></div>

    <!-- Joueurs -->
    <div class="lobby-grid" style="margin:1.5rem 0; display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
      <div class="player-slot occupied" id="slot-host">
        <div class="player-avatar"><?= strtoupper(substr($game['host_name'], 0, 2)) ?></div>
        <div style="font-family:var(--font-sous); font-size:0.8rem; letter-spacing:0.08em; color:var(--or-clair);">
          <?= htmlspecialchars($game['host_name']) ?>
        </div>
        <div style="font-size:0.72rem; color:rgba(242,232,213,0.45); margin-top:0.25rem;">Hôte</div>
      </div>
      <div class="player-slot waiting" id="slot-guest">
        <div class="player-avatar" style="background:rgba(242,232,213,0.05); border:1px dashed rgba(200,146,42,0.3); font-size:1.5rem;" id="guest-avatar">⌛</div>
        <div style="font-family:var(--font-sous); font-size:0.8rem; letter-spacing:0.08em; color:rgba(242,232,213,0.4);" id="guest-name">
          En attente…
        </div>
        <div style="font-size:0.72rem; color:rgba(242,232,213,0.3); margin-top:0.25rem;">Compagnon</div>
      </div>
    </div>

    <div id="waiting-msg">
      <div class="waiting-animation">
        <div class="waiting-dot"></div><div class="waiting-dot"></div><div class="waiting-dot"></div>
      </div>
      <p style="font-size:0.85rem; color:rgba(242,232,213,0.5); font-style:italic;">
        En attente du second moine…
      </p>
    </div>

    <div id="ready-msg" class="hidden">
      <div class="alert alert-success" style="text-align:left;">
        ✦ Les deux moines sont réunis. La partie va commencer…
      </div>
    </div>

    <div class="ornament" style="font-size:0.65rem; margin:1rem 0 0;">— ✦ —</div>
  </div>
</div>

<div id="toast-container"></div>
<script src="js/app.js"></script>
<script>
const CODE = '<?= $code ?>';
let pollTimer;

async function pollLobby() {
  const res = await apiFetch(`api/room.php?action=status&code=${CODE}`);
  if (!res.ok) return;

  if (res.guest_name) {
    // Guest arrived
    const slot = document.getElementById('slot-guest');
    slot.classList.remove('waiting'); slot.classList.add('occupied');
    document.getElementById('guest-avatar').textContent = res.guest_name.substring(0,2).toUpperCase();
    document.getElementById('guest-avatar').style.cssText = '';
    document.getElementById('guest-name').textContent = res.guest_name;
    document.getElementById('guest-name').style.color = 'var(--or-clair)';
  }

  if (res.status === 'playing' || res.status === 'finished') {
    clearInterval(pollTimer);
    document.getElementById('waiting-msg').classList.add('hidden');
    document.getElementById('ready-msg').classList.remove('hidden');
    setTimeout(() => { window.location.href = 'game.php?code=' + CODE; }, 1500);
  }
}

pollTimer = setInterval(pollLobby, 2000);
pollLobby();
</script>
</body>
</html>
