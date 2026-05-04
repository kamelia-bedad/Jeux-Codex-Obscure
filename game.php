<?php
require_once __DIR__ . '/php/auth.php';
require_once __DIR__ . '/php/storage.php';
require_once __DIR__ . '/php/game_logic.php';
requireLogin();

$user = currentUser();
$code = strtoupper(trim($_GET['code'] ?? ''));
$game = $code ? loadGame($code) : null;

if (!$game) { header('Location: index.php?error=notfound'); exit; }

$role = playerRole($game, $user['id']);
if ($role === 'spectator') { header('Location: index.php?error=notplayer'); exit; }
if ($game['status'] === 'waiting') { header('Location: lobby.php?code=' . $code); exit; }

$partner = $role === 'host' ? $game['guest_name'] : $game['host_name'];
$events  = getRoom1Events();
$ingredients = getRoom3Ingredients();
$cipher = getRoom2Cipher();
$room3hint = getRoom3Hint();
$room2hint = getRoom2Hint();

// Mélanger les événements pour l'affichage (pas triés)
$shuffled = $events;
shuffle($shuffled);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Codex Obscura — Séance <?= $code ?></title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="site-header">
  <div class="header-inner">
    <a href="index.php" class="logo"><span>✦</span> Codex Obscura</a>
    <nav class="main-nav">
      <span class="player-badge">✦ <?= htmlspecialchars($user['username']) ?></span>
      <span style="font-family:var(--font-sous); font-size:0.72rem; letter-spacing:0.1em; color:rgba(242,232,213,0.4);">
        Séance : <strong style="color:var(--or);"><?= $code ?></strong>
      </span>
      <a href="index.php" onclick="return confirm('Quitter la partie ?')">Abandonner</a>
    </nav>
  </div>
</header>

<div class="game-layout">

  <!-- ===== SIDEBAR GAUCHE : Progression ===== -->
  <aside class="game-sidebar-left">
    <div>
      <div style="font-family:var(--font-sous); font-size:0.68rem; letter-spacing:0.15em; text-transform:uppercase; color:var(--or-2); margin-bottom:0.75rem;">
        Progression
      </div>
      <div class="progress-wrap"><div class="progress-bar" id="progress-bar" style="width:0%"></div></div>
      <ul class="room-list" style="margin-top:0.75rem;">
        <li class="room-item" id="nav-room-1" onclick="showRoom(1)">
          <span class="room-icon">📚</span> Bibliothèque
        </li>
        <li class="room-item locked" id="nav-room-2" onclick="showRoom(2)">
          <span class="room-icon">🔐</span> Scriptorium
        </li>
        <li class="room-item locked" id="nav-room-3" onclick="showRoom(3)">
          <span class="room-icon">⚗️</span> Laboratoire
        </li>
        <li class="room-item locked" id="nav-room-4" onclick="showRoom(4)">
          <span class="room-icon">🗝️</span> Crypte Finale
        </li>
      </ul>
    </div>

    <div style="border-top:1px solid rgba(200,146,42,0.15); padding-top:1rem;">
      <div style="font-family:var(--font-sous); font-size:0.68rem; letter-spacing:0.15em; text-transform:uppercase; color:var(--or-2); margin-bottom:0.75rem;">
        Compagnons
      </div>
      <div style="font-size:0.85rem; color:rgba(242,232,213,0.7);">
        <div style="margin-bottom:0.4rem;">
          🕯️ <strong style="color:var(--or-clair);"><?= htmlspecialchars($user['username']) ?></strong>
          <span style="font-size:0.7rem; color:var(--or-2);"> (vous)</span>
        </div>
        <div>
          🕯️ <strong style="color:var(--or-clair);" id="partner-name"><?= htmlspecialchars($partner ?? '…') ?></strong>
        </div>
      </div>
    </div>

    <!-- Journal -->
    <div class="journal" id="journal">
      <div class="journal-title flex-between">
        <span>Chroniques</span>
        <span class="live"><span class="live-dot"></span> LIVE</span>
      </div>
      <div id="journal-entries">
        <div class="journal-entry"><span class="je-time">—</span> La séance commence…</div>
      </div>
    </div>
  </aside>

  <!-- ===== MAIN : Salles ===== -->
  <main class="game-main">

    <!-- ====== SALLE 1 : BIBLIOTHÈQUE ====== -->
    <section id="room-1" class="room-section">
      <div class="room-header">
        <div class="room-number">I</div>
        <div class="room-title-block">
          <h2>La Bibliothèque</h2>
          <div class="room-subtitle">Remettre les annales dans l'ordre chronologique</div>
        </div>
      </div>

      <div class="grimoire" style="padding:1.25rem 1.5rem; margin-bottom:1.5rem;">
        <p class="drop-cap" style="font-family:var(--font-corps); font-style:italic; font-size:0.95rem; color:rgba(242,232,213,0.75); line-height:1.8;">
          En cherchant dans la bibliothèque, vous trouvez cinq parchemins épars sur le sol.
          Chacun relate un événement clé de l'histoire de l'Ordre. Le scribe devait les classer
          par ordre chronologique avant de disparaître…
        </p>
      </div>

      <div id="room1-solved-msg" class="alert alert-success hidden">
        ✦ Les annales sont en ordre ! La bibliothèque révèle un passage secret vers le Scriptorium.
      </div>

      <div id="room1-error-msg" class="alert alert-error hidden"></div>

      <div class="timeline-container" id="timeline-list">
        <?php foreach ($shuffled as $i => $ev): ?>
        <div class="timeline-item" draggable="true" data-id="<?= $ev['id'] ?>"
             ondragstart="dragStart(event)" ondragover="dragOver(event)"
             ondrop="drop(event)" ondragleave="dragLeave(event)">
          <span class="timeline-num"><?= $i + 1 ?></span>
          <span style="flex:1;"><?= htmlspecialchars($ev['text']) ?></span>
          <span class="timeline-handle">⠿</span>
        </div>
        <?php endforeach; ?>
      </div>

      <div id="room1-actions">
        <button class="btn btn-or" onclick="submitRoom1()">
          Valider l'ordre des parchemins
        </button>
      </div>
    </section>

    <!-- ====== SALLE 2 : SCRIPTORIUM ====== -->
    <section id="room-2" class="room-section hidden">
      <div class="room-header">
        <div class="room-number">II</div>
        <div class="room-title-block">
          <h2>Le Scriptorium</h2>
          <div class="room-subtitle">Déchiffrer le message secret du scribe</div>
        </div>
      </div>

      <div class="grimoire" style="padding:1.25rem 1.5rem; margin-bottom:1.5rem;">
        <p style="font-family:var(--font-corps); font-style:italic; font-size:0.95rem; color:rgba(242,232,213,0.75); line-height:1.8;">
          Sur la table du scribe, une phrase est gravée dans la cire.
          Les lettres semblent décalées — un code que seul un initié peut lire.
          <em style="color:var(--or-2);"><?= htmlspecialchars($room2hint) ?></em>
        </p>
      </div>

      <div id="room2-solved-msg" class="alert alert-success hidden">
        ✦ Lumen Veritatis — La Lumière de la Vérité. Le Scriptorium est percé !
      </div>
      <div id="room2-error-msg" class="alert alert-error hidden"></div>

      <!-- Message chiffré -->
      <div class="cipher-display" id="cipher-text"><?= htmlspecialchars($cipher) ?></div>

      <p class="cipher-hint">Faites glisser le curseur pour tester un décalage de 1 à 25</p>

      <input type="range" class="caesar-slider" id="caesar-shift" min="1" max="25" value="1"
             oninput="updateDecoder(this.value)">
      <div style="text-align:center; font-family:var(--font-sous); font-size:0.75rem; letter-spacing:0.1em; color:var(--or-2); margin-bottom:0.5rem;">
        Décalage : <span id="shift-display">1</span>
      </div>
      <div class="decoded-preview" id="decoded-preview">—</div>

      <div id="room2-actions" style="margin-top:1.5rem;">
        <button class="btn btn-or" onclick="submitRoom2()">
          Soumettre ce déchiffrage
        </button>
        <span style="font-size:0.8rem; color:rgba(242,232,213,0.4); margin-left:1rem; font-style:italic;">
          Tentatives : <span id="attempts-count">0</span>
        </span>
      </div>
    </section>

    <!-- ====== SALLE 3 : LABORATOIRE ====== -->
    <section id="room-3" class="room-section hidden">
      <div class="room-header">
        <div class="room-number">III</div>
        <div class="room-title-block">
          <h2>Le Laboratoire</h2>
          <div class="room-subtitle">Trouver la formule alchimique des Tria Prima</div>
        </div>
      </div>

      <div class="grimoire" style="padding:1.25rem 1.5rem; margin-bottom:1.5rem;">
        <p style="font-family:var(--font-corps); font-style:italic; font-size:0.95rem; color:rgba(242,232,213,0.75); line-height:1.8;">
          Le laboratoire est rempli d'ingrédients mystérieux. Une note griffonnée indique :
          <em style="color:var(--or-2);">"<?= htmlspecialchars($room3hint) ?>"</em>
          Sélectionnez les trois composants et versez-les dans le chaudron.
        </p>
      </div>

      <div id="room3-solved-msg" class="alert alert-success hidden">
        ✦ La mixture s'illumine d'or ! La formule est trouvée — le Laboratoire est résolu.
      </div>
      <div id="room3-error-msg" class="alert alert-error hidden"></div>

      <!-- Chaudron -->
      <div class="cauldron">
        🫕
        <div class="cauldron-slots" id="cauldron-slots">
          <div class="slot" id="slot-0"></div>
          <div class="slot" id="slot-1"></div>
          <div class="slot" id="slot-2"></div>
        </div>
      </div>

      <!-- Ingrédients -->
      <div class="alchemy-bench" id="alchemy-bench">
        <?php foreach ($ingredients as $ing): ?>
        <div class="ingredient" id="ing-<?= $ing['id'] ?>"
             onclick="toggleIngredient('<?= $ing['id'] ?>')">
          <span class="ingredient-icon"><?= $ing['icon'] ?></span>
          <?= htmlspecialchars($ing['name']) ?>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Ingrédients sélectionnés côté serveur -->
      <div id="room3-selection-info" style="font-size:0.8rem; color:rgba(242,232,213,0.5); font-style:italic; margin:0.5rem 0;">
        Sélection actuelle : <span id="selected-count">0</span>/3
      </div>

      <div id="room3-actions">
        <button class="btn btn-or" id="btn-room3-submit" onclick="submitRoom3()" disabled>
          Verser dans le chaudron
        </button>
        <button class="btn btn-outline btn-sm" style="margin-left:0.5rem;" onclick="clearRoom3()">
          Tout vider
        </button>
      </div>
    </section>

    <!-- ====== SALLE 4 : CRYPTE ====== -->
    <section id="room-4" class="room-section hidden">
      <div class="room-header">
        <div class="room-number">IV</div>
        <div class="room-title-block">
          <h2>La Crypte Finale</h2>
          <div class="room-subtitle">Les deux moines doivent poser la main sur le sceau simultanément</div>
        </div>
      </div>

      <div class="grimoire" style="padding:1.25rem 1.5rem; margin-bottom:1.5rem;">
        <p style="font-family:var(--font-corps); font-style:italic; font-size:0.95rem; color:rgba(242,232,213,0.75); line-height:1.8;">
          Au fond de la crypte, un sceau ancien ferme le reliquaire où se cache le codex volé.
          Seule une action simultanée des deux gardiens peut le briser.
          Coordonnez-vous avec votre compagnon — puis posez la main ensemble.
        </p>
      </div>

      <div id="room4-solved-msg" class="alert alert-success hidden">
        ✦✦✦ Le sceau se brise ! Le codex est révélé.
      </div>

      <div class="sync-area">
        <div class="sync-players">
          <div class="sync-player">
            <div class="sync-indicator" id="sync-you"></div>
            <div style="color:var(--or-clair);"><?= htmlspecialchars($user['username']) ?></div>
            <div style="font-size:0.72rem; color:rgba(242,232,213,0.4); margin-top:0.2rem;">Vous</div>
          </div>
          <div style="font-family:var(--font-titre); font-size:1.5rem; color:var(--or-2); align-self:center; opacity:0.5;">✦</div>
          <div class="sync-player">
            <div class="sync-indicator" id="sync-partner"></div>
            <div style="color:var(--or-clair);" id="sync-partner-name"><?= htmlspecialchars($partner ?? '…') ?></div>
            <div style="font-size:0.72rem; color:rgba(242,232,213,0.4); margin-top:0.2rem;">Compagnon</div>
          </div>
        </div>

        <button class="sync-btn" id="sync-btn" onclick="pressSync()">
          <span class="sync-btn-icon">🤲</span>
          <span>Poser la main</span>
        </button>

        <p style="margin-top:1.5rem; font-size:0.85rem; color:rgba(242,232,213,0.4); font-style:italic;" id="sync-status-text">
          Appuyez quand votre compagnon est prêt…
        </p>
      </div>
    </section>

    <!-- ====== VICTOIRE ====== -->
    <section id="room-victory" class="room-section hidden">
      <div class="victory-screen">
        <span class="victory-seal">📜</span>
        <h1 style="color:var(--or);">Codex Revelatum !</h1>
        <p style="font-family:var(--font-corps); font-style:italic; font-size:1.1rem; color:rgba(242,232,213,0.8); margin:1.5rem auto; max-width:480px; line-height:1.8;">
          Grâce à votre perspicacité et votre coopération, le manuscrit interdit est retrouvé.
          Le coupable — le sacristain Aldric de Metz — est démasqué avant les Matines.
        </p>
        <div class="ornament">— ✦ —</div>
        <div style="margin-top:1.5rem; font-family:var(--font-sous); font-size:0.75rem; letter-spacing:0.12em; text-transform:uppercase; color:var(--or-2);">
          Séance complétée avec
          <strong style="color:var(--or);"><?= htmlspecialchars($user['username']) ?></strong>
          &amp; <strong style="color:var(--or);" id="victory-partner"><?= htmlspecialchars($partner ?? '') ?></strong>
        </div>
        <div style="margin-top:2rem;">
          <a href="index.php" class="btn btn-or btn-lg">Nouvelle enquête</a>
        </div>
      </div>
    </section>

  </main>

  <!-- ===== SIDEBAR DROITE ===== -->
  <aside class="game-sidebar-right">
    <div style="font-family:var(--font-sous); font-size:0.68rem; letter-spacing:0.15em; text-transform:uppercase; color:var(--or-2); margin-bottom:0.5rem;">
      Indices
    </div>
    <div id="hints-panel" style="font-size:0.82rem; color:rgba(242,232,213,0.55); font-style:italic; line-height:1.6;">
      <div id="hint-room-1">
        📚 Rappelez-vous vos cours d'histoire médiévale. Pensez aux siècles.
      </div>
      <div id="hint-room-2" class="hidden">
        🔐 <?= htmlspecialchars($room2hint) ?>
      </div>
      <div id="hint-room-3" class="hidden">
        ⚗️ <?= htmlspecialchars($room3hint) ?>
      </div>
      <div id="hint-room-4" class="hidden">
        🗝️ Coordonnez-vous via le tchat. Comptez à trois ensemble.
      </div>
    </div>
  </aside>

</div><!-- end game-layout -->

<div id="toast-container"></div>

<script src="js/app.js"></script>
<script src="js/polling.js"></script>
<script src="js/room1.js"></script>
<script src="js/room2.js"></script>
<script src="js/room3.js"></script>
<script src="js/room4.js"></script>

<script>
// Variables globales injectées par PHP
const GAME_CODE = '<?= $code ?>';
const MY_ROLE   = '<?= $role ?>';
const MY_NAME   = '<?= htmlspecialchars($user['username']) ?>';
const PARTNER   = '<?= htmlspecialchars($partner ?? '') ?>';

// État local (synchronisé par polling)
let gameState = {
  currentRoom:  <?= $game['current_room'] ?>,
  roomsSolved:  <?= json_encode($game['rooms_solved']) ?>,
  room1Solved:  <?= $game['room1']['solved'] ? 'true' : 'false' ?>,
  room2Solved:  <?= $game['room2']['solved'] ? 'true' : 'false' ?>,
  room2Attempts:<?= $game['room2']['attempts'] ?>,
  room3Solved:  <?= $game['room3']['solved'] ? 'true' : 'false' ?>,
  room3Selected:<?= json_encode($game['room3']['selected']) ?>,
  room4Solved:  <?= $game['room4']['solved'] ? 'true' : 'false' ?>,
  room4HostReady: <?= $game['room4']['host_ready'] ? 'true' : 'false' ?>,
  room4GuestReady: <?= $game['room4']['guest_ready'] ? 'true' : 'false' ?>,
  status:       '<?= $game['status'] ?>',
};

// Afficher la bonne salle au chargement
document.addEventListener('DOMContentLoaded', () => {
  if (gameState.status === 'finished') {
    showRoom('victory');
  } else {
    showRoom(gameState.currentRoom);
  }
  updateNav();
  updateRoom3UI(gameState.room3Selected);
  updateRoom4UI(gameState);
  updateProgress();
});
</script>
</body>
</html>
