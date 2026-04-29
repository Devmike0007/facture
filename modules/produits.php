<?php
// ============================================================
// modules/produits.php — Gestion du catalogue produits
// ============================================================

require_once __DIR__ . '/../includes/fonctions-auth.php';
require_once __DIR__ . '/../includes/fonctions-produits.php';

exiger_auth(ROLE_MANAGER, ROLE_ADMIN);

$message = '';
$type_msg = 'success';
$action   = $_GET['action'] ?? 'liste';
$id       = $_GET['id'] ?? '';

// Traitement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'code_barre' => trim($_POST['code_barre'] ?? ''),
        'nom'        => trim($_POST['nom'] ?? ''),
        'categorie'  => trim($_POST['categorie'] ?? ''),
        'prix_ht'    => $_POST['prix_ht'] ?? 0,
        'stock'      => $_POST['stock'] ?? 0,
        'unite'      => trim($_POST['unite'] ?? 'pièce'),
    ];

    if ($action === 'creer') {
        $res = creer_produit($data);
    } elseif ($action === 'modifier' && $id) {
        $res = modifier_produit($id, $data);
    } elseif ($action === 'supprimer' && $id) {
        $res = supprimer_produit($id);
    }

    if (isset($res)) {
        if ($res['succes']) {
            header('Location: /fac/modules/produits.php?ok=1');
            exit;
        }
        $message  = implode('<br>', $res['erreurs']);
        $type_msg = 'danger';
    }
}

if (isset($_GET['ok'])) $message = 'Opération réussie.';

$produits      = lister_produits();
$produit_edit  = $id ? trouver_produit_par_id($id) : null;
$titre_page    = 'Produits';

include __DIR__ . '/../includes/layout.php';
?>

<?php if ($message): ?>
  <div class="alert alert-<?= $type_msg ?>"><?= $message ?></div>
<?php endif; ?>

<?php if (in_array($action, ['creer', 'modifier'])): ?>
<!-- Formulaire ajout/modification -->
<div class="card" style="max-width:560px">
  <div class="card-title"><?= $action === 'creer' ? '➕ Nouveau produit' : '✏️ Modifier produit' ?></div>
  <form method="POST" action="/fac/modules/produits.php?action=<?= $action ?><?= $id ? "&id=$id" : '' ?>">
    <?php
    $v = $produit_edit ?? [];
    $f = fn($k) => htmlspecialchars($v[$k] ?? ($_POST[$k] ?? ''));
    ?>
    <div class="form-group">
      <label>Code-barres *</label>
      <input type="text" name="code_barre" class="form-control" required value="<?= $f('code_barre') ?>">
    </div>
    <div class="form-group">
      <label>Nom *</label>
      <input type="text" name="nom" class="form-control" required value="<?= $f('nom') ?>">
    </div>
    <div class="form-group">
      <label>Catégorie</label>
      <input type="text" name="categorie" class="form-control" value="<?= $f('categorie') ?>">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
      <div class="form-group">
        <label>Prix HT (<?= CURRENCY ?>) *</label>
        <input type="number" name="prix_ht" class="form-control" step="0.01" min="0" required value="<?= $f('prix_ht') ?>">
      </div>
      <div class="form-group">
        <label>Stock *</label>
        <input type="number" name="stock" class="form-control" min="0" required value="<?= $f('stock') ?>">
      </div>
      <div class="form-group">
        <label>Unité</label>
        <input type="text" name="unite" class="form-control" value="<?= $f('unite') ?: 'pièce' ?>">
      </div>
    </div>
    <button type="submit" class="btn btn-success">💾 Enregistrer</button>
    <a href="/fac/modules/produits.php" class="btn btn-warning">Annuler</a>
  </form>
</div>

<?php else: ?>
<!-- Liste des produits -->
<div class="card">
  <div class="card-title" style="display:flex;justify-content:space-between;align-items:center">
    📦 Catalogue produits (<?= count($produits) ?>)
    <a href="?action=creer" class="btn btn-primary btn-sm">➕ Ajouter</a>
  </div>
  <table class="table">
    <thead>
      <tr><th>Code-barres</th><th>Nom</th><th>Catégorie</th><th>Prix HT</th><th>Stock</th><th>Unité</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($produits as $p): ?>
      <tr>
        <td><code><?= htmlspecialchars($p['code_barre']) ?></code></td>
        <td><?= htmlspecialchars($p['nom']) ?></td>
        <td><?= htmlspecialchars($p['categorie']) ?></td>
        <td><?= number_format($p['prix_ht'], 0, ',', ' ') ?> <?= CURRENCY ?></td>
        <td style="color:<?= $p['stock'] <= 10 ? 'var(--danger)' : 'inherit' ?>;font-weight:<?= $p['stock'] <= 10 ? '700' : 'normal' ?>">
          <?= $p['stock'] ?>
        </td>
        <td><?= htmlspecialchars($p['unite']) ?></td>
        <td>
          <a href="?action=modifier&id=<?= $p['id'] ?>" class="btn btn-warning btn-sm">✏️</a>
          <form method="POST" action="?action=supprimer&id=<?= $p['id'] ?>" style="display:inline"
                onsubmit="return confirm('Supprimer ce produit ?')">
            <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/layout-fin.php'; ?>
