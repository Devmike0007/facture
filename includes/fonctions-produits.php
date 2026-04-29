<?php
// ============================================================
// includes/fonctions-produits.php — CRUD produits JSON
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/fonctions-auth.php';

function lister_produits(): array {
    return lire_json(FILE_PRODUITS);
}

function trouver_produit_par_code(string $code_barre): ?array {
    foreach (lire_json(FILE_PRODUITS) as $p) {
        if ($p['code_barre'] === $code_barre) return $p;
    }
    return null;
}

function trouver_produit_par_id(string $id): ?array {
    foreach (lire_json(FILE_PRODUITS) as $p) {
        if ($p['id'] === $id) return $p;
    }
    return null;
}

function creer_produit(array $data): array {
    $erreurs = valider_produit($data);
    if (!empty($erreurs)) return ['succes' => false, 'erreurs' => $erreurs];

    $produits = lire_json(FILE_PRODUITS);

    // Unicité du code-barres
    foreach ($produits as $p) {
        if ($p['code_barre'] === $data['code_barre']) {
            return ['succes' => false, 'erreurs' => ['Code-barres déjà existant.']];
        }
    }

    $produits[] = [
        'id'          => 'P' . str_pad(count($produits) + 1, 3, '0', STR_PAD_LEFT),
        'code_barre'  => htmlspecialchars($data['code_barre'], ENT_QUOTES),
        'nom'         => htmlspecialchars($data['nom'], ENT_QUOTES),
        'categorie'   => htmlspecialchars($data['categorie'] ?? 'Divers', ENT_QUOTES),
        'prix_ht'     => (float)$data['prix_ht'],
        'stock'       => (int)$data['stock'],
        'unite'       => htmlspecialchars($data['unite'] ?? 'pièce', ENT_QUOTES),
    ];

    ecrire_json(FILE_PRODUITS, $produits);
    return ['succes' => true];
}

function modifier_produit(string $id, array $data): array {
    $produits = lire_json(FILE_PRODUITS);
    foreach ($produits as &$p) {
        if ($p['id'] === $id) {
            $p['nom']       = htmlspecialchars($data['nom'] ?? $p['nom'], ENT_QUOTES);
            $p['categorie'] = htmlspecialchars($data['categorie'] ?? $p['categorie'], ENT_QUOTES);
            $p['prix_ht']   = isset($data['prix_ht']) ? (float)$data['prix_ht'] : $p['prix_ht'];
            $p['stock']     = isset($data['stock'])   ? (int)$data['stock']     : $p['stock'];
            $p['unite']     = htmlspecialchars($data['unite'] ?? $p['unite'], ENT_QUOTES);
            ecrire_json(FILE_PRODUITS, $produits);
            return ['succes' => true];
        }
    }
    return ['succes' => false, 'erreurs' => ['Produit introuvable.']];
}

function supprimer_produit(string $id): array {
    $produits = lire_json(FILE_PRODUITS);
    $nouveaux = array_filter($produits, fn($p) => $p['id'] !== $id);
    if (count($nouveaux) === count($produits)) {
        return ['succes' => false, 'erreurs' => ['Produit introuvable.']];
    }
    ecrire_json(FILE_PRODUITS, array_values($nouveaux));
    return ['succes' => true];
}

function decrementer_stock(string $id, int $quantite): bool {
    $produits = lire_json(FILE_PRODUITS);
    foreach ($produits as &$p) {
        if ($p['id'] === $id) {
            if ($p['stock'] < $quantite) return false;
            $p['stock'] -= $quantite;
            return ecrire_json(FILE_PRODUITS, $produits);
        }
    }
    return false;
}

function valider_produit(array $data): array {
    $erreurs = [];
    if (empty($data['code_barre']))          $erreurs[] = 'Code-barres requis.';
    if (empty($data['nom']))                 $erreurs[] = 'Nom requis.';
    if (!isset($data['prix_ht']) || $data['prix_ht'] <= 0) $erreurs[] = 'Prix HT invalide.';
    if (!isset($data['stock'])   || $data['stock'] < 0)    $erreurs[] = 'Stock invalide.';
    return $erreurs;
}
