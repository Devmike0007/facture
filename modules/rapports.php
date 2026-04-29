<?php
// ============================================================
// modules/rapports.php — Rapports journalier et mensuel
// ============================================================

require_once __DIR__ . '/../includes/fonctions-auth.php';
require_once __DIR__ . '/../includes/fonctions-factures.php';

exiger_auth(ROLE_MANAGER, ROLE_ADMIN);

$type  = $_GET['type'] ?? 'jour';
$date  = $_GET['date'] ?? date('Y-m-d');
$mois  = $_GET['mois'] ?? date('Y-m');

$rapport = $type === 'mois' ? rapport_mensuel($mois) : rapport_journalier($date);

$titre_page = 'Rapports';
include __DIR__ . '/../includes/layout.php';
?>

<div class="card no-print">
  <div class="card-title">📊 Générer un rapport</div>
  <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
    <div class="form-group" style="margin:0">
      <label>Type</label>
      <select name="type" class="form-control" onchange="this.form.submit()">
        <option value="jour"  <?= $type === 'jour'  ? 'selected' : '' ?>>Journalier</option>
        <option value="mois"  <?= $type === 'mois'  ? 'selected' : '' ?>>Mensuel</option>
      </select>
    </div>
    <?php if ($type === 'mois'): ?>
    <div class="form-group" style="margin:0">
      <label>Mois</label>
      <input type="month" name="mois" class="form-control" value="<?= $mois ?>">
    </div>
    <?php else: ?>
    <div class="form-group" style="margin:0">
      <label>Date</label>
      <input type="date" name="date" class="form-control" value="<?= $date ?>">
    </div>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary">Afficher</button>
    <button type="button" onclick="window.print()" class="btn btn-warning">🖨️ Imprimer</button>
  </form>
</div>

<h3 style="margin-bottom:16px"><?= htmlspecialchars($rapport['titre']) ?></h3>

<div class="stats-grid">
  <div class="stat-card">
    <div class="value"><?= $rapport['nb_factures'] ?></div>
    <div class="label">Factures</div>
  </div>
  <div class="stat-card">
    <div class="value"><?= number_format($rapport['total_ht'], 0, ',', ' ') ?></div>
    <div class="label">Total HT (<?= CURRENCY ?>)</div>
  </div>
  <div class="stat-card">
    <div class="value"><?= number_format($rapport['total_tva'], 0, ',', ' ') ?></div>
    <div class="label">TVA collectée (<?= CURRENCY ?>)</div>
  </div>
  <div class="stat-card">
    <div class="value"><?= number_format($rapport['total_ttc'], 0, ',', ' ') ?></div>
    <div class="label">Total TTC (<?= CURRENCY ?>)</div>
  </div>
</div>

<?php if (!empty($rapport['top_produits'])): ?>
<div class="card">
  <div class="card-title">🏆 Top 5 produits vendus</div>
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

<?php if (!empty($rapport['factures'])): ?>
<div class="card">
  <div class="card-title">📋 Détail des factures</div>
  <table class="table">
    <thead><tr><th>N°</th><th>Date</th><th>Client</th><th>Caissier</th><th>HT</th><th>TVA</th><th>TTC</th></tr></thead>
    <tbody>
      <?php foreach ($rapport['factures'] as $f): ?>
      <tr>
        <td><?= $f['id'] ?></td>
        <td><?= date('d/m/Y H:i', strtotime($f['date'])) ?></td>
        <td><?= htmlspecialchars($f['client']) ?></td>
        <td><?= htmlspecialchars($f['caissier']) ?></td>
        <td><?= number_format($f['total_ht'], 0, ',', ' ') ?></td>
        <td><?= number_format($f['total_tva'], 0, ',', ' ') ?></td>
        <td><?= number_format($f['total_ttc'], 0, ',', ' ') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php else: ?>
  <div class="alert alert-warning">Aucune facture pour cette période.</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/layout-fin.php'; ?>
