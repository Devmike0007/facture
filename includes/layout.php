<?php
// ============================================================
// includes/layout.php — En-tête HTML + sidebar partagée
// Utilisation : inclure en haut de chaque page avec $titre_page
// ============================================================

$user = get_utilisateur_connecte();
$role = $user['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($titre_page ?? APP_NAME) ?> — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="/fac/assets/css/style.css">
</head>
<body>
<div class="wrapper">
  <aside class="sidebar">
    <h2>🛒 <?= APP_NAME ?></h2>
    <nav>
      <a href="/fac/index.php">🏠 Tableau de bord</a>
      <a href="/fac/modules/caisse.php">🧾 Caisse</a>
      <a href="/fac/modules/factures.php">📋 Factures</a>
      <?php if (in_array($role, [ROLE_MANAGER, ROLE_ADMIN])): ?>
      <a href="/fac/modules/produits.php">📦 Produits</a>
      <a href="/fac/modules/rapports.php">📊 Rapports</a>
      <?php endif; ?>
      <?php if ($role === ROLE_ADMIN): ?>
      <a href="/fac/modules/utilisateurs.php">👥 Utilisateurs</a>
      <?php endif; ?>
    </nav>
    <div class="role-badge">
      <?= htmlspecialchars($user['nom']) ?><br>
      <strong><?= strtoupper($role) ?></strong>
    </div>
    <nav style="margin-top:auto; padding-top:20px;">
      <a href="/fac/logout.php" style="color:#ff6b6b;">🚪 Déconnexion</a>
    </nav>
  </aside>
  <main class="main">
