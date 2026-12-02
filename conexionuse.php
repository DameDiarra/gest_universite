<?php
// Connexionuse.php — Formulaire de connexion
declare(strict_types=1);

require_once __DIR__ . '/Authentification.php';

$auth = new Authentification();

if ($auth->isLogged()) {
    header('Location: Espace_utilisateur.php');
    exit;
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->checkCsrf($_POST['csrf'] ?? null)) {
        $error = 'Session expirée. Rechargez la page.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $res = $auth->login($email, $password);
        if ($res['success']) {
            header('Location: Espace_utilisateur.php');
            exit;
        }
        $error = $res['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion — Gestion Université</title>
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: system-ui, sans-serif;
      background: #f0f2f5;
      min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
      margin: 0;
    }
    .card {
      background: #fff;
      padding: 2rem;
      border-radius: 10px;
      box-shadow: 0 4px 20px rgba(0,0,0,.08);
      width: 100%; max-width: 380px;
    }
    h1 { font-size: 1.35rem; margin: 0 0 1.2rem; color: #1a1a2e; }
    label { display: block; margin-bottom: .8rem; font-size: .9rem; color: #444; }
    input {
      display: block; width: 100%; padding: .7rem .8rem;
      border: 1px solid #ccc; border-radius: 6px; margin-top: .3rem;
      font-size: 1rem;
    }
    input:focus { outline: 2px solid #4a6cf7; border-color: transparent; }
    button {
      width: 100%; padding: .8rem;
      background: #4a6cf7; color: #fff; border: 0;
      border-radius: 6px; font-size: 1rem; cursor: pointer;
      margin-top: .5rem;
    }
    button:hover { background: #3b57c4; }
    .err {
      background: #fdecea; color: #b71c1c;
      padding: .6rem .8rem; border-radius: 6px;
      margin-bottom: 1rem; font-size: .9rem;
    }
    .hint { font-size: .8rem; color: #888; margin-top: 1rem; text-align: center; }
  </style>
</head>
<body>
  <div class="card">
    <h1>🔐 Connexion — Gestion Université</h1>

    <?php if ($error): ?>
      <div class="err"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
      <input type="hidden" name="csrf" value="<?= h($auth->csrfToken()) ?>">
      <label>Email
        <input type="email" name="email" required autofocus value="<?= h($email) ?>">
      </label>
      <label>Mot de passe
        <input type="password" name="password" required>
      </label>
      <button type="submit">Se connecter</button>
    </form>

    <p class="hint">Démo : admin@universite.com / Admin12345</p>
  </div>
</body>
</html>