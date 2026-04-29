<?php
// modules/403.php — Accès refusé
$titre_page = 'Accès refusé';
include __DIR__ . '/../includes/layout.php';
?>
<div class="card" style="text-align:center;padding:48px">
  <div style="font-size:4rem">🚫</div>
  <h2 style="margin:16px 0 8px">Accès refusé</h2>
  <p style="color:#666">Vous n'avez pas les droits nécessaires pour accéder à cette page.</p>
  <a href="/fac/index.php" class="btn btn-primary" style="margin-top:16px">← Retour au tableau de bord</a>
</div>
<?php include __DIR__ . '/../includes/layout-fin.php'; ?>
