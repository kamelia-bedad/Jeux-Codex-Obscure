<?php
/* ==========================================
   api/action.php — POST action d'un joueur
   ========================================== */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../php/auth.php';
require_once __DIR__ . '/../php/storage.php';
require_once __DIR__ . '/../php/game_logic.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'POST requis.']); exit;
}
if (!isLoggedIn()) {
    echo json_encode(['ok' => false, 'error' => 'Non connecté.']); exit;
}

$user   = currentUser();
$code   = strtoupper(trim($_POST['code'] ?? ''));
$action = $_POST['action'] ?? '';

if (!$code || !$action) {
    echo json_encode(['ok' => false, 'error' => 'Paramètres manquants.']); exit;
}

$game = loadGame($code);
if (!$game) { echo json_encode(['ok' => false, 'error' => 'Partie introuvable.']); exit; }

$role = playerRole($game, $user['id']);
if ($role === 'spectator') { echo json_encode(['ok' => false, 'error' => 'Vous ne faites pas partie de cette partie.']); exit; }
if ($game['status'] === 'finished') { echo json_encode(['ok' => false, 'error' => 'La partie est terminée.']); exit; }
if ($game['status'] === 'waiting')  { echo json_encode(['ok' => false, 'error' => 'En attente du second joueur.']); exit; }

$playerName = $user['username'];

/* ============================
   SALLE 1 — Valider l'ordre
   ============================ */
if ($action === 'room1_submit') {
    if ($game['room1']['solved']) { echo json_encode(['ok' => false, 'error' => 'Déjà résolue.']); exit; }

    $orderRaw = $_POST['order'] ?? '';
    $order = array_map('intval', explode(',', $orderRaw));

    if (count($order) !== 5 || count(array_unique($order)) !== 5) {
        echo json_encode(['ok' => false, 'error' => 'Ordre invalide.']); exit;
    }

    if (checkRoom1($order)) {
        $game['room1']['solved'] = true;
        $game['rooms_solved'][]  = 1;
        $game['current_room']    = 2;
        $game['updated_at']      = time();
        addLog($game, $playerName, 'a résolu la Bibliothèque ! ✦');
        saveGame($game);
        echo json_encode(['ok' => true, 'correct' => true, 'message' => 'Exact ! Les annales révèlent leur secret.']);
    } else {
        addLog($game, $playerName, 'a tenté l\'ordre des parchemins…');
        saveGame($game);
        echo json_encode(['ok' => true, 'correct' => false, 'message' => 'L\'ordre n\'est pas bon. Remémorez-vous les chroniques…']);
    }
    exit;
}

/* ============================
   SALLE 2 — Valider le décalage César
   ============================ */
if ($action === 'room2_submit') {
    if ($game['room2']['solved']) { echo json_encode(['ok' => false, 'error' => 'Déjà résolue.']); exit; }

    $shift = (int)($_POST['shift'] ?? 0);
    $game['room2']['attempts']++;

    if (checkRoom2($shift)) {
        $game['room2']['solved'] = true;
        $game['rooms_solved'][]  = 2;
        $game['current_room']    = 3;
        $game['updated_at']      = time();
        addLog($game, $playerName, 'a percé le code du Scriptorium ! ✦');
        saveGame($game);
        echo json_encode(['ok' => true, 'correct' => true, 'message' => 'Lumen Veritatis — La Lumière de la Vérité. Vous avez trouvé !']);
    } else {
        $decoded = caesarDecode(getRoom2Cipher(), $shift);
        addLog($game, $playerName, 'a essayé le décalage ' . $shift . '…');
        saveGame($game);
        echo json_encode([
            'ok'      => true,
            'correct' => false,
            'decoded' => $decoded,
            'message' => 'Ce n\'est pas le bon décalage. Tentative ' . $game['room2']['attempts'] . '.',
        ]);
    }
    exit;
}

/* ============================
   SALLE 3 — Sélectionner ingrédients
   ============================ */
if ($action === 'room3_toggle') {
    if ($game['room3']['solved']) { echo json_encode(['ok' => false, 'error' => 'Déjà résolue.']); exit; }

    $ingredient = trim($_POST['ingredient'] ?? '');
    $validIds   = array_column(getRoom3Ingredients(), 'id');
    if (!in_array($ingredient, $validIds)) {
        echo json_encode(['ok' => false, 'error' => 'Ingrédient invalide.']); exit;
    }

    $selected = $game['room3']['selected'];
    if (in_array($ingredient, $selected)) {
        $selected = array_values(array_filter($selected, fn($i) => $i !== $ingredient));
    } else {
        if (count($selected) >= 3) {
            echo json_encode(['ok' => false, 'error' => 'Maximum 3 ingrédients.']); exit;
        }
        $selected[] = $ingredient;
    }
    $game['room3']['selected'] = $selected;
    $game['updated_at'] = time();
    addLog($game, $playerName, 'manipule les ingrédients…');
    saveGame($game);
    echo json_encode(['ok' => true, 'selected' => $selected]);
    exit;
}

if ($action === 'room3_submit') {
    if ($game['room3']['solved']) { echo json_encode(['ok' => false, 'error' => 'Déjà résolue.']); exit; }

    $selected = $game['room3']['selected'];
    if (count($selected) !== 3) {
        echo json_encode(['ok' => false, 'error' => 'Sélectionnez exactement 3 ingrédients.']); exit;
    }

    if (checkRoom3($selected)) {
        $game['room3']['solved'] = true;
        $game['rooms_solved'][]  = 3;
        $game['current_room']    = 4;
        $game['updated_at']      = time();
        addLog($game, $playerName, 'a trouvé la formule du Laboratoire ! ✦');
        saveGame($game);
        echo json_encode(['ok' => true, 'correct' => true, 'message' => 'Tria Prima ! La mixture s\'illumine d\'or.']);
    } else {
        $game['room3']['selected'] = [];
        $game['updated_at'] = time();
        addLog($game, $playerName, 'a raté la combinaison…');
        saveGame($game);
        echo json_encode(['ok' => true, 'correct' => false, 'message' => 'La mixture noircit. Recommencez…']);
    }
    exit;
}

/* ============================
   SALLE 4 — Prêt (activation simultanée)
   ============================ */
if ($action === 'room4_ready') {
    if ($game['room4']['solved']) { echo json_encode(['ok' => false, 'error' => 'Déjà résolue.']); exit; }

    $now = time();
    if ($role === 'host') {
        $game['room4']['host_ready'] = true;
        $game['room4']['host_ts']    = $now;
        addLog($game, $playerName, 'a posé sa main sur le sceau…');
    } else {
        $game['room4']['guest_ready'] = true;
        $game['room4']['guest_ts']    = $now;
        addLog($game, $playerName, 'a posé sa main sur le sceau…');
    }

    // Vérifier la synchronisation
    if (checkRoom4Sync($game)) {
        $game['room4']['solved'] = true;
        $game['rooms_solved'][]  = 4;
        $game['status']          = 'finished';
        $game['updated_at']      = time();
        addLog($game, 'Les deux moines', 'ont brisé le sceau — le manuscrit est révélé ! ✦✦✦');
        saveGame($game);
        echo json_encode(['ok' => true, 'synced' => true, 'message' => 'Synchronisation parfaite ! Le codex s\'ouvre…']);
    } else {
        $game['updated_at'] = time();
        saveGame($game);
        echo json_encode(['ok' => true, 'synced' => false, 'message' => 'En attente de votre compagnon…']);
    }
    exit;
}

if ($action === 'room4_cancel') {
    if ($role === 'host') {
        $game['room4']['host_ready'] = false;
        $game['room4']['host_ts']    = null;
    } else {
        $game['room4']['guest_ready'] = false;
        $game['room4']['guest_ts']    = null;
    }
    $game['updated_at'] = time();
    saveGame($game);
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Action inconnue.']);
