<?php
// ============================================================
// modules/utilisateurs.php — Gestion des utilisateurs (admin)
// ============================================================

require_once __DIR__ . '/../includes/fonctions-auth.php';

exiger_auth(ROLE_ADMIN);

$message  = '';
$type_msg = 'success';
$action   = $_GET['action'] ?? 'liste';
$id       = $_GET['id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nom'      => trim($_POST['nom'] ?? ''),
        'username' => trim($_POST['username'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'role'     => $_POST['role'] ?? '',
        'actif'    => isset($_POST['actif']),
    ];

    if ($action === 'creer') {
        $res = creer_utilisateur($data);
    } elseif ($action === 'modifier' && $id) {
        $res = modifier_utilisateur($id, $data);
    }

    if (isset($res)) {
        if ($res['succes']) {
            header('Location: /fac/modules/utilisateurs.php?ok=1');
            exit;
        }
        $message  = implode('<br>', $res['erreurs']);
        $type_msg = 'danger';
    }
}

if (isset($_GET['ok'])) $message = 'Opération réussie.';

$users     = lister_utilisateurs();
$user_edit = null;
if ($id) {
    foreach ($users as $u) {
        if ($u['id'] === $id) { $user_edit = $u; break; }
    }
}

$titre_page = 'Utilisateurs';
include __DIR__ . '/../includes/layout.php';
?>

<?php if ($message): ?>
  <div class="alert alert-<?= $type_msg ?>"><?= $message ?></div>
<?php endif; ?>

<?php if (in_array($action, ['creer', 'modifier'])): ?>
<div class="card" style="max-width:480px">
  <div class="card-title"><?= $action === 'creer' ? '➕ Nouvel utilisateur' : '✏️ Modifier utilisateur' ?></div>
  <form method="POST" action="/fac/modules/utilisateurs.php?action=<?= $action ?><?= $id ? "&id=$id" : '' ?>">
    <?php $v = $user_edit ?? []; ?>
    <div class="form-group">
      <label>Nom complet *</label>
      <input type="text" name="nom" class="form-control" required value="<?= htmlspecialchars($v['nom'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label>Username *</label>
      <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($v['username'] ?? '') ?>"
             <?= $action === 'modifier' ? 'readonly' : '' ?>>
    </div>
    <div class="form-group">
      <label>Mot de passe <?= $action === 'modifier' ? '(laisser vide = inchangé)' : '*' ?></label>
      <input type="password" name="password" class="form-control" <?= $action === 'creer' ? 'required' : '' ?> minlength="6">
    </div>
    <div class="form-group">
      <label>Rôle *</label>
      <select name="role" class="form-control" required>
        <?php foreach ([ROLE_CAISSIER, ROLE_MANAGER, ROLE_ADMIN] as $r): ?>
          <option value="<?= $r ?>" <?= ($v['role'] ?? '') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($action === 'modifier'): ?>
    <div class="form-group">
      <label><input type="checkbox" name="actif" <?= ($v['actif'] ?? true) ? 'checked' : '' ?>> Compte actif</label>
    </div>
    <?php endif; ?>
    <button type="submit" class="btn btn-success">💾 Enregistrer</button>
    <a href="/fac/modules/utilisateurs.php" class="btn btn-warning">Annuler</a>
  </form>
</div>

<?php else: ?>
<div class="card">
  <div class="card-title" style="display:flex;justify-content:space-between;align-items:center">
    👥 Utilisateurs (<?= count($users) ?>)
    <a href="?action=creer" class="btn btn-primary btn-sm">➕ Ajouter</a>
  </div>
  <table class="table">
    <thead><tr><th>Nom</th><th>Username</th><th>Rôle</th><th>Statut</th><th>Créé le</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td><?= htmlspecialchars($u['nom']) ?></td>
        <td><code><?= htmlspecialchars($u['username']) ?></code></td>
        <td><span style="background:var(--primary);color:#fff;padding:2px 8px;border-radius:12px;font-size:.8rem"><?= $u['role'] ?></span></td>
        <td><?= $u['actif'] ? '<span style="color:var(--success)">✅ Actif</span>' : '<span style="color:var(--danger)">❌ Inactif</span>' ?></td>
        <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
        <td><a href="?action=modifier&id=<?= $u['id'] ?>" class="btn btn-warning btn-sm">✏️</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/layout-fin.php'; ?>
