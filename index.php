<?php
// ============================================================
// index.php — Tableau de bord
// ============================================================

require_once __DIR__ . '/includes/fonctions-auth.php';
require_once __DIR__ . '/includes/fonctions-factures.php';
require_once __DIR__ . '/includes/fonctions-produits.php';

exiger_auth();

$titre_page = 'Tableau de bord';
$rapport    = rapport_journalier();
$produits   = lister_produits();
$stock_bas  = array_filter($produits, fn($p) => $p['stock'] <= 10);

include __DIR__ . '/includes/layout.php';
?>

<h2 style="margin-bottom:20px">Tableau de bord — <?= date('d/m/Y') ?></h2>

<div class="stats-grid">
  <div class="stat-card">
    <div class="value"><?= $rapport['nb_factures'] ?></div>
    <div class="label">Factures aujourd'hui</div>
  </div>
  <div class="stat-card">
    <div class="value"><?= number_format($rapport['total_ttc'], 0, ',', ' ') ?></div>
    <div class="label">Total TTC (<?= CURRENCY ?>)</div>
  </div>
  <div class="stat-card">
    <div class="value"><?= count($produits) ?></div>
    <div class="label">Produits en catalogue</div>
  </div>
  <div class="stat-card">
    <div class="value" style="color:<?= count($stock_bas) > 0 ? 'var(--danger)' : 'var(--success)' ?>">
      <?= count($stock_bas) ?>
    </div>
    <div class="label">Produits stock bas (≤10)</div>
  </div>
</div>

<?php if (!empty($stock_bas)): ?>
<div class="card">
  <div class="card-title">⚠️ Alertes stock</div>
  <table class="table">
    <thead><tr><th>Produit</th><th>Stock restant</th><th>Unité</th></tr></thead>
    <tbody>
      <?php foreach ($stock_bas as $p): ?>
      <tr>
        <td><?= htmlspecialchars($p['nom']) ?></td>
        <td style="color:var(--danger);font-weight:600"><?= $p['stock'] ?></td>
        <td><?= htmlspecialchars($p['unite']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php if (!empty($rapport['top_produits'])): ?>
<div class="card">
  <div class="card-title">🏆 Top ventes du jour</div>
  <table class="table">
    <thead><tr><th>Produit</th><th>Quantité vendue</th></tr></thead>
    <tbody>
      <?php foreach ($rapport['top_produits'] as $nom => $qte): ?>
      <tr><td><?= htmlspecialchars($nom) ?></td><td><?= $qte ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/layout-fin.php'; ?>
