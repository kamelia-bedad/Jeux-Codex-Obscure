<?php
/* ================================
   php/game_logic.php — Énigmes
   ================================ */

/* ---- SALLE 1 : TIMELINE ----
   Remettre 5 événements médiévaux dans l'ordre chronologique.
   La solution est l'ordre des indices [0..4] triés par date croissante. */

function getRoom1Events(): array {
    return [
        ['id' => 0, 'text' => 'Fondation de l\'abbaye de Cluny',        'year' => 910],
        ['id' => 1, 'text' => 'Bataille de Hastings — Guillaume le Conquérant', 'year' => 1066],
        ['id' => 2, 'text' => 'Première Croisade — prise de Jérusalem', 'year' => 1099],
        ['id' => 3, 'text' => 'Construction de Notre-Dame de Paris',     'year' => 1163],
        ['id' => 4, 'text' => 'Magna Carta — Charte des libertés',       'year' => 1215],
    ];
}

function getRoom1Solution(): array {
    // Indices triés par année croissante : [0, 1, 2, 3, 4]
    return [0, 1, 2, 3, 4];
}

function checkRoom1(array $order): bool {
    return $order === getRoom1Solution();
}

/* ---- SALLE 2 : CODE CÉSAR ----
   Message chiffré avec décalage 7. La réponse : "LUMEN VERITATIS" */

function getRoom2Cipher(): string {
    // "LUMEN VERITATIS" chiffré ROT+7
    return caesarEncode('LUMEN VERITATIS', 7);
}

function caesarEncode(string $text, int $shift): string {
    $result = '';
    foreach (str_split(strtoupper($text)) as $c) {
        if ($c >= 'A' && $c <= 'Z') {
            $result .= chr((ord($c) - 65 + $shift) % 26 + 65);
        } else {
            $result .= $c;
        }
    }
    return $result;
}

function caesarDecode(string $text, int $shift): string {
    return caesarEncode($text, 26 - ($shift % 26));
}

function checkRoom2(int $shift): bool {
    $decoded = caesarDecode(getRoom2Cipher(), $shift);
    return $decoded === 'LUMEN VERITATIS';
}

function getRoom2Hint(): string {
    return 'Le scribe aimait le chiffre des péchés capitaux...';
    // Indice : 7 péchés capitaux → décalage 7
}

/* ---- SALLE 3 : ALCHIMIE ----
   Trouver la bonne combinaison de 3 ingrédients parmi 6. */

function getRoom3Ingredients(): array {
    return [
        ['id' => 'soufre',    'name' => 'Soufre',       'icon' => '🔥'],
        ['id' => 'mercure',   'name' => 'Mercure',      'icon' => '💧'],
        ['id' => 'sel',       'name' => 'Sel',          'icon' => '🧂'],
        ['id' => 'belladone', 'name' => 'Belladone',    'icon' => '🌿'],
        ['id' => 'cendre',    'name' => 'Cendre',       'icon' => '🪨'],
        ['id' => 'sang',      'name' => 'Sang de bœuf', 'icon' => '🩸'],
    ];
}

function getRoom3Solution(): array {
    // Les trois piliers de l'alchimie : soufre, mercure, sel (Paracelse)
    return ['soufre', 'mercure', 'sel'];
}

function checkRoom3(array $selected): bool {
    sort($selected);
    $solution = getRoom3Solution();
    sort($solution);
    return $selected === $solution;
}

function getRoom3Hint(): string {
    return '"Tria Prima" — les trois principes d\'après le grand alchimiste Paracelse.';
}

/* ---- SALLE 4 : ACTIVATION SIMULTANÉE ----
   Les deux joueurs doivent appuyer dans une fenêtre de 3 secondes. */

define('SYNC_WINDOW_SECONDS', 4);

function checkRoom4Sync(array $game): bool {
    if (!$game['room4']['host_ready'] || !$game['room4']['guest_ready']) return false;
    $diff = abs($game['room4']['host_ts'] - $game['room4']['guest_ts']);
    return $diff <= SYNC_WINDOW_SECONDS;
}
