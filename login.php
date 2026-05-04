<?php
require_once __DIR__ . '/php/auth.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'login') {
        $res = login($_POST['username'] ?? '', $_POST['password'] ?? '');
        if ($res['ok']) { header('Location: index.php'); exit; }
        $error = $res['error'];
    } elseif ($action === 'register') {
        $res = register($_POST['username'] ?? '', $_POST['password'] ?? '');
        if ($res['ok']) { header('Location: index.php'); exit; }
        $error = $res['error'];
    }
}
$activeTab = (isset($_POST['action']) && $_POST['action'] === 'register') ? 'register' : 'login';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Codex Obscura — Entrer dans l'Abbaye</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-box">

    <div class="login-seal">
      <div class="login-seal-circle">✦</div>
      <h1 style="margin-top:1rem; font-size:1.8rem;">Codex Obscura</h1>
      <p class="text-muted" style="font-family:var(--font-corps); font-style:italic; margin-top:0.3rem; font-size:0.9rem;">
        Abbaye Saint-Guilhem, Anno Domini 1147
      </p>
    </div>

    <div class="grimoire" style="padding: 2rem;">
      <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <!-- TABS -->
      <div style="display:flex; border-bottom:1px solid rgba(200,146,42,0.2); margin-bottom:1.5rem;">
        <button class="tab-btn <?= $activeTab==='login'?'active':'' ?>" onclick="switchTab('login',this)"
          style="flex:1; padding:0.6rem; background:none; border:none; font-family:var(--font-sous); font-size:0.75rem; letter-spacing:0.12em; text-transform:uppercase; cursor:pointer; border-bottom:2px solid transparent; margin-bottom:-1px; transition:all .2s; color:rgba(242,232,213,0.5);">
          Entrer
        </button>
        <button class="tab-btn <?= $activeTab==='register'?'active':'' ?>" onclick="switchTab('register',this)"
          style="flex:1; padding:0.6rem; background:none; border:none; font-family:var(--font-sous); font-size:0.75rem; letter-spacing:0.12em; text-transform:uppercase; cursor:pointer; border-bottom:2px solid transparent; margin-bottom:-1px; transition:all .2s; color:rgba(242,232,213,0.5);">
          Rejoindre l'Ordre
        </button>
      </div>

      <!-- LOGIN -->
      <form id="tab-login" method="POST" class="<?= $activeTab==='register'?'hidden':'' ?>">
        <input type="hidden" name="action" value="login">
        <div class="form-group">
          <label class="form-label">Nom du moine</label>
          <input class="form-control" type="text" name="username" required
                 placeholder="votre_pseudo" autocomplete="username"
                 value="<?= $activeTab==='login' ? htmlspecialchars($_POST['username']??'') : '' ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Mot de passe</label>
          <input class="form-control" type="password" name="password" required placeholder="••••••" autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-or w-full" style="justify-content:center;">
          Pénétrer dans l'Abbaye
        </button>
      </form>

      <!-- REGISTER -->
      <form id="tab-register" method="POST" class="<?= $activeTab==='login'?'hidden':'' ?>">
        <input type="hidden" name="action" value="register">
        <div class="form-group">
          <label class="form-label">Choisir un nom de moine</label>
          <input class="form-control" type="text" name="username" required
                 minlength="3" maxlength="20" pattern="[a-zA-Z0-9_]+"
                 placeholder="3-20 caractères"
                 value="<?= $activeTab==='register' ? htmlspecialchars($_POST['username']??'') : '' ?>"
                 oninvalid="this.setCustomValidity('3-20 caractères, lettres/chiffres/_')"
                 oninput="this.setCustomValidity('')">
        </div>
        <div class="form-group">
          <label class="form-label">Mot de passe</label>
          <input class="form-control" type="password" name="password" required
                 minlength="6" placeholder="6 caractères minimum"
                 oninvalid="this.setCustomValidity('6 caractères minimum')"
                 oninput="this.setCustomValidity('')">
        </div>
        <button type="submit" class="btn btn-or w-full" style="justify-content:center;">
          Prononcer ses vœux
        </button>
      </form>

      <div class="ornament" style="font-size:0.7rem; margin:1rem 0 0;">— ✦ —</div>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script>
const activeBorderStyle = 'border-bottom-color: var(--or); color: var(--or)';
document.querySelectorAll('.tab-btn').forEach(b => {
  if (b.classList.contains('active')) b.style.cssText = activeBorderStyle;
});
function switchTab(tab, btn) {
  document.querySelectorAll('.tab-btn').forEach(b => { b.classList.remove('active'); b.style.cssText = ''; });
  btn.classList.add('active'); btn.style.cssText = activeBorderStyle;
  document.getElementById('tab-login').classList.add('hidden');
  document.getElementById('tab-register').classList.add('hidden');
  document.getElementById('tab-' + tab).classList.remove('hidden');
}
</script>
</body>
</html>
