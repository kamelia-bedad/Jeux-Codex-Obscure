<?php
/* ==========================================
   api/state.php — GET état de la partie
   Appelé toutes les 2s par le polling AJAX
   ========================================== */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once __DIR__ . '/../php/auth.php';
require_once __DIR__ . '/../php/storage.php';
require_once __DIR__ . '/../php/game_logic.php';

if (!isLoggedIn()) {
    echo json_encode(['ok' => false, 'error' => 'Non connecté.']);
    exit;
}

$user = currentUser();
$code = strtoupper(trim($_GET['code'] ?? ''));
if (!$code) { echo json_encode(['ok' => false, 'error' => 'Code manquant.']); exit; }

$game = loadGame($code);
if (!$game) { echo json_encode(['ok' => false, 'error' => 'Partie introuvable.']); exit; }

$role = playerRole($game, $user['id']);

// Log filtré (depuis un timestamp)
$since = (int)($_GET['since'] ?? 0);
$newLog = array_values(array_filter($game['log'], fn($e) => $e['ts'] > $since));

// Réponse publique (sans mots de passe etc.)
echo json_encode([
    'ok'           => true,
    'code'         => $game['code'],
    'status'       => $game['status'],
    'role'         => $role,
    'host_name'    => $game['host_name'],
    'guest_name'   => $game['guest_name'],
    'current_room' => $game['current_room'],
    'rooms_solved' => $game['rooms_solved'],
    'room1'        => ['solved' => $game['room1']['solved']],
    'room2'        => ['solved' => $game['room2']['solved'], 'attempts' => $game['room2']['attempts']],
    'room3'        => ['solved' => $game['room3']['solved'], 'selected' => $game['room3']['selected']],
    'room4'        => [
        'solved'       => $game['room4']['solved'],
        'host_ready'   => $game['room4']['host_ready'],
        'guest_ready'  => $game['room4']['guest_ready'],
    ],
    'log'          => $newLog,
    'server_ts'    => time(),
]);
