<?php
/* ================================
   php/auth.php — Authentification
   ================================ */

if (session_status() === PHP_SESSION_NONE) session_start();

function isLoggedIn(): bool {
    return isset($_SESSION['user']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit;
    }
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function login(string $username, string $password): array {
    $users = loadUsers();
    foreach ($users as $u) {
        if ($u['username'] === $username && password_verify($password, $u['password'])) {
            $_SESSION['user'] = ['id' => $u['id'], 'username' => $u['username']];
            return ['ok' => true];
        }
    }
    return ['ok' => false, 'error' => 'Identifiants incorrects.'];
}

function register(string $username, string $password): array {
    if (strlen($username) < 3 || strlen($username) > 20)
        return ['ok' => false, 'error' => 'Nom : 3 à 20 caractères.'];
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username))
        return ['ok' => false, 'error' => 'Lettres, chiffres et _ uniquement.'];
    if (strlen($password) < 6)
        return ['ok' => false, 'error' => 'Mot de passe : 6 caractères minimum.'];

    $users = loadUsers();
    foreach ($users as $u) {
        if (strtolower($u['username']) === strtolower($username))
            return ['ok' => false, 'error' => 'Ce nom est déjà pris.'];
    }

    $newUser = [
        'id'        => uniqid('u_', true),
        'username'  => $username,
        'password'  => password_hash($password, PASSWORD_DEFAULT),
        'joined_at' => time(),
    ];
    $users[] = $newUser;
    saveUsers($users);

    $_SESSION['user'] = ['id' => $newUser['id'], 'username' => $newUser['username']];
    return ['ok' => true];
}

function loadUsers(): array {
    ensureDataDir();
    $file = __DIR__ . '/../data/users.json';
    if (!file_exists($file)) return [];
    return json_decode(file_get_contents($file), true) ?? [];
}

function saveUsers(array $users): void {
    ensureDataDir();
    file_put_contents(
        __DIR__ . '/../data/users.json',
        json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
}

function ensureDataDir(): void {
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $games = $dir . '/games';
    if (!is_dir($games)) mkdir($games, 0777, true);
}
