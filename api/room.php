<?php
/* ==========================================
   api/room.php — Créer / rejoindre une partie
   ========================================== */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../php/auth.php';
require_once __DIR__ . '/../php/storage.php';

if (!isLoggedIn()) {
    echo json_encode(['ok' => false, 'error' => 'Non connecté.']); exit;
}

$user   = currentUser();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

/* ---- CRÉER une partie ---- */
if ($action === 'create') {
    ensureDataDir();
    $game = createGame($user['id'], $user['username']);
    $_SESSION['game_code'] = $game['code'];
    echo json_encode(['ok' => true, 'code' => $game['code']]);
    exit;
}

/* ---- REJOINDRE une partie ---- */
if ($action === 'join') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    if (strlen($code) !== 4) {
        echo json_encode(['ok' => false, 'error' => 'Code invalide (4 lettres).']); exit;
    }
    $result = joinGame($code, $user['id'], $user['username']);
    if ($result['ok']) {
        $_SESSION['game_code'] = $code;
    }
    echo json_encode($result);
    exit;
}

/* ---- STATUT d'une partie (lobby polling) ---- */
if ($action === 'status') {
    $code = strtoupper(trim($_GET['code'] ?? ''));
    $game = $code ? loadGame($code) : null;
    if (!$game) { echo json_encode(['ok' => false, 'error' => 'Partie introuvable.']); exit; }
    echo json_encode([
        'ok'         => true,
        'status'     => $game['status'],
        'host_name'  => $game['host_name'],
        'guest_name' => $game['guest_name'],
    ]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Action inconnue.']);
