<?php
// ============================================================
// modules/factures.php — Historique et détail des factures
// ============================================================

require_once __DIR__ . '/../includes/fonctions-auth.php';
require_once __DIR__ . '/../includes/fonctions-factures.php';

exiger_auth();

$id      = $_GET['id'] ?? '';
$facture = $id ? trouver_facture($id) : null;

$titre_page = 'Factures';
include __DIR__ . '/../includes/layout.php';
?>

<?php if ($facture): ?>
<!-- Détail d'une facture -->
<div class="card no-print" style="margin-bottom:12px">
  <a href="/fac/modules/factures.php" class="btn btn-warning btn-sm">← Retour</a>
  <button onclick="window.print()" class="btn btn-primary btn-sm" style="margin-left:8px">🖨️ Imprimer</button>
</div>
<div class="card">
  <div class="card-title">Facture <?= $facture['id'] ?></div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">
    <div>
      <p><strong>Client :</strong> <?= htmlspecialchars($facture['client']) ?></p>
      <p><strong>Caissier :</strong> <?= htmlspecialchars($facture['caissier']) ?></p>
    </div>
    <div>
      <p><strong>Date :</strong> <?= date('d/m/Y H:i', strtotime($facture['date'])) ?></p>
      <p><strong>TVA :</strong> <?= $facture['tva_taux'] ?>%</p>
    </div>
  </div>
  <table class="table">
    <thead><tr><th>Produit</th><th>Code</th><th>Qté</th><th>PU HT</th><th>S/Total HT</th><th>TVA</th><th>S/Total TTC</th></tr></thead>
    <tbody>
      <?php foreach ($facture['lignes'] as $l): ?>
      <tr>
        <td><?= htmlspecialchars($l['nom']) ?></td>
        <td><code><?= $l['code_barre'] ?></code></td>
        <td><?= $l['quantite'] ?></td>
        <td><?= number_format($l['prix_ht'], 0, ',', ' ') ?></td>
        <td><?= number_format($l['sous_total_ht'], 0, ',', ' ') ?></td>
        <td><?= number_format($l['tva'], 0, ',', ' ') ?></td>
        <td><?= number_format($l['sous_total_ttc'], 0, ',', ' ') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="4"></td><td><strong>Total HT</strong></td><td colspan="2"><?= number_format($facture['total_ht'], 0, ',', ' ') ?> <?= CURRENCY ?></td></tr>
      <tr><td colspan="4"></td><td><strong>TVA</strong></td><td colspan="2"><?= number_format($facture['total_tva'], 0, ',', ' ') ?> <?= CURRENCY ?></td></tr>
      <tr><td colspan="4"></td><td><strong>Total TTC</strong></td><td colspan="2" style="color:var(--primary);font-weight:700"><?= number_format($facture['total_ttc'], 0, ',', ' ') ?> <?= CURRENCY ?></td></tr>
    </tfoot>
  </table>
</div>

<?php else: ?>
<!-- Liste des factures -->
<?php
$factures = lister_factures();
usort($factures, fn($a, $b) => strcmp($b['date'], $a['date']));
?>
<div class="card">
  <div class="card-title">📋 Historique des factures (<?= count($factures) ?>)</div>
  <?php if (empty($factures)): ?>
    <p style="color:#999">Aucune facture enregistrée.</p>
  <?php else: ?>
  <table class="table">
    <thead><tr><th>N° Facture</th><th>Date</th><th>Client</th><th>Caissier</th><th>Total TTC</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($factures as $f): ?>
      <tr>
        <td><strong><?= $f['id'] ?></strong></td>
        <td><?= date('d/m/Y H:i', strtotime($f['date'])) ?></td>
        <td><?= htmlspecialchars($f['client']) ?></td>
        <td><?= htmlspecialchars($f['caissier']) ?></td>
        <td style="color:var(--primary);font-weight:600"><?= number_format($f['total_ttc'], 0, ',', ' ') ?> <?= CURRENCY ?></td>
        <td><a href="?id=<?= $f['id'] ?>" class="btn btn-primary btn-sm">👁️ Voir</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/layout-fin.php'; ?>
