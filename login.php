<?php
// ============================================================
// login.php — Login Page
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
session_init();

// Already logged in
if (is_logged_in()) {
    redirect(is_admin() ? '/admin/' : '/');
}

$error = '';
$username_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Erreur de sécurité. Rechargez la page.';
    } else {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $username_val = $username;

        $result = attempt_login($username, $password);
        if ($result['success']) {
            $redirect = $_GET['redirect'] ?? ($result['user']['role'] === 'admin' ? '/admin/' : '/');
            redirect($redirect);
        } else {
            $error = $result['error'];
        }
    }
}

$church_name = get_setting('church_name', 'Église Cité de Refuge');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion — <?= h($church_name) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background:
        radial-gradient(ellipse 80% 60% at 30% 20%, rgba(26,86,219,.18) 0%, transparent 60%),
        radial-gradient(ellipse 60% 50% at 80% 90%, rgba(59,130,246,.12) 0%, transparent 60%),
        var(--gray-50);
      padding: var(--s5);
    }

    .login-box {
      width: 100%;
      max-width: 420px;
    }

    .login-logo {
      text-align: center;
      margin-bottom: var(--s7);
    }

    .login-logo .cross {
      width: 64px;
      height: 64px;
      background: linear-gradient(135deg, var(--blue-600), var(--blue-400));
      border-radius: var(--r-xl);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 28px;
      color: white;
      margin: 0 auto var(--s4);
      box-shadow: 0 8px 24px rgba(26,86,219,.35);
    }

    .login-logo h1 {
      font-family: var(--font-display);
      font-size: 1.5rem;
      color: var(--blue-900);
      margin-bottom: var(--s1);
    }

    .login-logo p {
      font-size: .85rem;
      color: var(--text-muted);
    }

    .show-pass {
      position: absolute;
      right: var(--s4);
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      font-size: 16px;
      color: var(--gray-400);
      padding: var(--s2);
    }

    .pass-wrap { position: relative; }
  </style>
</head>
<body>
<div class="login-box animate-in">
  <div class="login-logo">
    <div class="cross">✝</div>
    <h1><?= h($church_name) ?></h1>
    <p>Connectez-vous à votre espace membre</p>
  </div>

  <div class="glass-card">
    <h2 style="font-family:var(--font-display);font-size:1.3rem;margin-bottom:var(--s5);color:var(--gray-900)">Connexion</h2>

    <?php if ($error): ?>
    <div class="alert alert-error" role="alert">❌ <?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/login.php" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="form-label" for="username">Nom d'utilisateur</label>
        <input
          type="text"
          name="username"
          id="username"
          class="form-control"
          value="<?= h($username_val) ?>"
          autocomplete="username"
          autofocus
          required
          aria-required="true"
          placeholder="Votre identifiant"
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Mot de passe</label>
        <div class="pass-wrap">
          <input
            type="password"
            name="password"
            id="password"
            class="form-control"
            autocomplete="current-password"
            required
            aria-required="true"
            placeholder="••••••••"
          >
          <button type="button" class="show-pass" onclick="togglePassword()" aria-label="Afficher/Masquer le mot de passe">👁</button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100" style="margin-top:var(--s3)">
        Se connecter →
      </button>
    </form>
  </div>

  <div class="text-center" style="margin-top:var(--s5)">
    <a href="/" class="text-muted text-small">← Retour au site</a>
  </div>
</div>

<script>
function togglePassword() {
  const p = document.getElementById('password');
  p.type = p.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
