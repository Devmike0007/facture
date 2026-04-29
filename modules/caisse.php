<?php
// ============================================================
// modules/caisse.php — Interface de caisse avec scanner
// ============================================================

require_once __DIR__ . '/../includes/fonctions-auth.php';
require_once __DIR__ . '/../includes/fonctions-factures.php';
require_once __DIR__ . '/../includes/fonctions-produits.php';

exiger_auth(ROLE_CAISSIER, ROLE_MANAGER, ROLE_ADMIN);

$message = '';
$facture = null;

// Traitement de la soumission du panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['panier_json'])) {
    $lignes_brutes = json_decode($_POST['panier_json'], true);
    $client        = trim($_POST['client'] ?? 'Client comptoir');

    if (is_array($lignes_brutes)) {
        $resultat = creer_facture($lignes_brutes, $client);
        if ($resultat['succes']) {
            $facture = $resultat['facture'];
        } else {
            $message = implode('<br>', $resultat['erreurs']);
        }
    }
}

$titre_page = 'Caisse';
include __DIR__ . '/../includes/layout.php';
?>

<!-- Zone d'alerte dynamique -->
<div id="alerte-zone"></div>

<?php if ($message): ?>
  <div class="alert alert-danger"><?= $message ?></div>
<?php endif; ?>

<?php if ($facture): ?>
  <!-- Reçu de facture -->
  <div class="card" id="recu">
    <div class="card-title">✅ Facture <?= $facture['id'] ?> enregistrée</div>
    <p><strong>Client :</strong> <?= htmlspecialchars($facture['client']) ?></p>
    <p><strong>Caissier :</strong> <?= htmlspecialchars($facture['caissier']) ?></p>
    <p><strong>Date :</strong> <?= date('d/m/Y H:i', strtotime($facture['date'])) ?></p>
    <table class="table" style="margin-top:12px">
      <thead><tr><th>Produit</th><th>Qté</th><th>PU HT</th><th>Total HT</th><th>TVA</th><th>Total TTC</th></tr></thead>
      <tbody>
        <?php foreach ($facture['lignes'] as $l): ?>
        <tr>
          <td><?= htmlspecialchars($l['nom']) ?></td>
          <td><?= $l['quantite'] ?></td>
          <td><?= number_format($l['prix_ht'], 0, ',', ' ') ?></td>
          <td><?= number_format($l['sous_total_ht'], 0, ',', ' ') ?></td>
          <td><?= number_format($l['tva'], 0, ',', ' ') ?></td>
          <td><?= number_format($l['sous_total_ttc'], 0, ',', ' ') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="3"><strong>Total HT</strong></td><td colspan="3"><?= number_format($facture['total_ht'], 0, ',', ' ') ?> <?= CURRENCY ?></td></tr>
        <tr><td colspan="3"><strong>TVA (<?= $facture['tva_taux'] ?>%)</strong></td><td colspan="3"><?= number_format($facture['total_tva'], 0, ',', ' ') ?> <?= CURRENCY ?></td></tr>
        <tr><td colspan="3"><strong>Total TTC</strong></td><td colspan="3" style="font-size:1.1rem;color:var(--primary)"><strong><?= number_format($facture['total_ttc'], 0, ',', ' ') ?> <?= CURRENCY ?></strong></td></tr>
      </tfoot>
    </table>
    <div style="margin-top:12px">
      <button onclick="window.print()" class="btn btn-primary">🖨️ Imprimer</button>
      <a href="/fac/modules/caisse.php" class="btn btn-success">➕ Nouvelle vente</a>
    </div>
  </div>
<?php else: ?>

<!-- Interface de caisse -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

  <!-- Colonne gauche : scanner + recherche manuelle -->
  <div>
    <div class="card">
      <div class="card-title">📷 Scanner code-barres</div>
      <div id="scanner-container">
        <div id="scanner-video"></div>
        <div id="scanner-overlay"></div>
      </div>
      <div style="margin-top:10px;display:flex;gap:8px">
        <button id="btn-scanner" class="btn btn-primary" onclick="toggleScanner()">▶ Activer caméra</button>
        <button class="btn btn-warning" onclick="Scanner.arreter();document.getElementById('btn-scanner').textContent='▶ Activer caméra'">⏹ Arrêter</button>
      </div>
    </div>

    <div class="card">
      <div class="card-title">🔍 Recherche manuelle</div>
      <div style="display:flex;gap:8px">
        <input type="text" id="code-manuel" class="form-control" placeholder="Code-barres ou nom...">
        <button class="btn btn-primary" onclick="rechercherManuel()">Ajouter</button>
      </div>
      <div id="resultats-recherche" style="margin-top:10px"></div>
    </div>
  </div>

  <!-- Colonne droite : panier -->
  <div>
    <div class="card">
      <div class="card-title">🛒 Panier</div>
      <form method="POST" id="form-caisse">
        <div class="form-group">
          <label>Client</label>
          <input type="text" name="client" class="form-control" value="Client comptoir">
        </div>
        <input type="hidden" name="panier_json" id="panier-data" value="[]">
        <table class="table">
          <thead>
            <tr><th>Produit</th><th>PU HT</th><th>Qté</th><th>HT</th><th>TTC</th><th></th></tr>
          </thead>
          <tbody id="panier-tbody">
            <tr><td colspan="6" style="text-align:center;color:#999">Panier vide</td></tr>
          </tbody>
          <tfoot>
            <tr><td colspan="3"><strong>Total HT</strong></td><td colspan="3"><span id="total-ht">0</span> <?= CURRENCY ?></td></tr>
            <tr><td colspan="3"><strong>TVA (18%)</strong></td><td colspan="3"><span id="total-tva">0</span> <?= CURRENCY ?></td></tr>
            <tr><td colspan="3"><strong>Total TTC</strong></td><td colspan="3" style="color:var(--primary);font-weight:700"><span id="total-ttc">0</span> <?= CURRENCY ?></td></tr>
          </tfoot>
        </table>
        <div style="display:flex;gap:8px;margin-top:12px">
          <button type="submit" class="btn btn-success">✅ Valider la vente</button>
          <button type="button" class="btn btn-danger" onclick="Caisse.vider()">🗑️ Vider</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php endif; ?>

<!-- QuaggaJS CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js"></script>
<script src="/fac/assets/js/app.js"></script>
<script>
let scannerActif = false;

function toggleScanner() {
  if (scannerActif) return;
  scannerActif = true;
  document.getElementById('btn-scanner').textContent = '📷 Scan en cours...';
  Scanner.demarrer((code) => {
    Scanner.arreter();
    scannerActif = false;
    document.getElementById('btn-scanner').textContent = '▶ Activer caméra';
    Caisse.ajouterParCode(code);
  });
}

function rechercherManuel() {
  const code = document.getElementById('code-manuel').value.trim();
  if (!code) return;
  Caisse.ajouterParCode(code);
  document.getElementById('code-manuel').value = '';
}

// Permettre la saisie au clavier (douchette USB)
document.getElementById('code-manuel')?.addEventListener('keydown', (e) => {
  if (e.key === 'Enter') { e.preventDefault(); rechercherManuel(); }
});
</script>

<?php include __DIR__ . '/../includes/layout-fin.php'; ?>
