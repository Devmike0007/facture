<?php
// ============================================================
// login.php — Page de connexion
// ============================================================

require_once __DIR__ . '/includes/fonctions-auth.php';

demarrer_session();
if (est_connecte()) {
    header('Location: /fac/index.php');
    exit;
}

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultat = connecter($_POST['username'] ?? '', $_POST['password'] ?? '');
    if ($resultat['succes']) {
        header('Location: /fac/index.php');
        exit;
    }
    $erreur = $resultat['message'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="/fac/assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <h1>🛒 <?= APP_NAME ?></h1>
    <?php if ($erreur): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Nom d'utilisateur</label>
        <input type="text" name="username" class="form-control" required autofocus
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Mot de passe</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%">Se connecter</button>
    </form>
  </div>
</div>
</body>
</html>
