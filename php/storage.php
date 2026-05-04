<?php
/* ================================
   php/storage.php — Parties JSON
   ================================ */

function gamesDir(): string {
    return __DIR__ . '/../data/games';
}

function gameFile(string $code): string {
    return gamesDir() . '/' . strtoupper($code) . '.json';
}

function loadGame(string $code): ?array {
    $f = gameFile($code);
    if (!file_exists($f)) return null;
    return json_decode(file_get_contents($f), true);
}

function saveGame(array $game): void {
    file_put_contents(
        gameFile($game['code']),
        json_encode($game, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
}

function createGame(string $hostId, string $hostName): array {
    // Code de partie : 4 lettres majuscules
    do {
        $code = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ'), 0, 4));
    } while (file_exists(gameFile($code)));

    $game = [
        'code'       => $code,
        'host_id'    => $hostId,
        'host_name'  => $hostName,
        'guest_id'   => null,
        'guest_name' => null,
        'status'     => 'waiting',   // waiting | playing | finished
        'current_room' => 1,
        'rooms_solved' => [],         // [1,2,3,4]
        'created_at' => time(),
        'updated_at' => time(),
        'log'        => [],           // journal d'actions
        // État des énigmes
        'room1' => ['order' => null, 'solved' => false],
        'room2' => ['attempts' => 0, 'solved' => false],
        'room3' => ['selected' => [], 'solved' => false],
        'room4' => ['host_ready' => false, 'guest_ready' => false, 'solved' => false],
    ];
    saveGame($game);
    return $game;
}

function joinGame(string $code, string $guestId, string $guestName): array {
    $game = loadGame($code);
    if (!$game)                           return ['ok' => false, 'error' => 'Partie introuvable.'];
    if ($game['status'] !== 'waiting')    return ['ok' => false, 'error' => 'Cette partie a déjà commencé.'];
    if ($game['guest_id'])                return ['ok' => false, 'error' => 'Cette partie est complète.'];
    if ($game['host_id'] === $guestId)    return ['ok' => false, 'error' => 'Vous êtes déjà l\'hôte de cette partie.'];

    $game['guest_id']   = $guestId;
    $game['guest_name'] = $guestName;
    $game['status']     = 'playing';
    $game['updated_at'] = time();
    addLog($game, $guestName, 'a rejoint la partie');
    saveGame($game);
    return ['ok' => true, 'game' => $game];
}

function addLog(array &$game, string $player, string $action): void {
    array_unshift($game['log'], [
        'player' => $player,
        'action' => $action,
        'ts'     => time(),
    ]);
    // Garder les 30 derniers
    $game['log'] = array_slice($game['log'], 0, 30);
}

function playerRole(array $game, string $userId): string {
    if ($game['host_id']  === $userId) return 'host';
    if ($game['guest_id'] === $userId) return 'guest';
    return 'spectator';
}
