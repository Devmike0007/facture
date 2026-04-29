<?php
// ============================================================
// includes/fonctions-factures.php — Facturation & calculs
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/fonctions-auth.php';
require_once __DIR__ . '/fonctions-produits.php';

// --- Calculs ---

function calculer_ligne(array $produit, int $quantite): array {
    $sous_total_ht  = round($produit['prix_ht'] * $quantite, 2);
    $tva            = round($sous_total_ht * TVA_RATE, 2);
    $sous_total_ttc = round($sous_total_ht + $tva, 2);
    return [
        'produit_id'    => $produit['id'],
        'code_barre'    => $produit['code_barre'],
        'nom'           => $produit['nom'],
        'prix_ht'       => $produit['prix_ht'],
        'quantite'      => $quantite,
        'sous_total_ht' => $sous_total_ht,
        'tva'           => $tva,
        'sous_total_ttc'=> $sous_total_ttc,
    ];
}

function calculer_totaux(array $lignes): array {
    $total_ht  = array_sum(array_column($lignes, 'sous_total_ht'));
    $total_tva = array_sum(array_column($lignes, 'tva'));
    return [
        'total_ht'  => round($total_ht, 2),
        'total_tva' => round($total_tva, 2),
        'total_ttc' => round($total_ht + $total_tva, 2),
    ];
}

// --- Création de facture ---

function creer_facture(array $lignes_brutes, string $client = 'Client comptoir'): array {
    if (empty($lignes_brutes)) {
        return ['succes' => false, 'erreurs' => ['Aucun article dans la facture.']];
    }

    $lignes = [];
    foreach ($lignes_brutes as $item) {
        $produit  = trouver_produit_par_id($item['produit_id'] ?? '');
        $quantite = (int)($item['quantite'] ?? 0);

        if (!$produit) return ['succes' => false, 'erreurs' => ["Produit {$item['produit_id']} introuvable."]];
        if ($quantite <= 0) return ['succes' => false, 'erreurs' => ['Quantité invalide.']];
        if ($produit['stock'] < $quantite) {
            return ['succes' => false, 'erreurs' => ["Stock insuffisant pour {$produit['nom']} (dispo: {$produit['stock']})."]];
        }
        $lignes[] = calculer_ligne($produit, $quantite);
    }

    $totaux   = calculer_totaux($lignes);
    $user     = get_utilisateur_connecte();
    $factures = lire_json(FILE_FACTURES);

    $facture = [
        'id'          => 'FAC' . str_pad(count($factures) + 1, 5, '0', STR_PAD_LEFT),
        'date'        => date('c'),
        'client'      => htmlspecialchars($client, ENT_QUOTES),
        'caissier_id' => $user['id'],
        'caissier'    => $user['nom'],
        'lignes'      => $lignes,
        'total_ht'    => $totaux['total_ht'],
        'total_tva'   => $totaux['total_tva'],
        'total_ttc'   => $totaux['total_ttc'],
        'tva_taux'    => TVA_RATE * 100,
    ];

    // Décrémenter le stock de chaque produit
    foreach ($lignes as $ligne) {
        decrementer_stock($ligne['produit_id'], $ligne['quantite']);
    }

    $factures[] = $facture;
    ecrire_json(FILE_FACTURES, $factures);

    return ['succes' => true, 'facture' => $facture];
}

// --- Lecture ---

function lister_factures(): array {
    return lire_json(FILE_FACTURES);
}

function trouver_facture(string $id): ?array {
    foreach (lire_json(FILE_FACTURES) as $f) {
        if ($f['id'] === $id) return $f;
    }
    return null;
}

// --- Rapports ---

function rapport_journalier(string $date = ''): array {
    $date     = $date ?: date('Y-m-d');
    $factures = array_filter(lire_json(FILE_FACTURES), fn($f) => str_starts_with($f['date'], $date));
    return _compiler_rapport(array_values($factures), "Rapport du $date");
}

function rapport_mensuel(string $mois = ''): array {
    $mois     = $mois ?: date('Y-m');
    $factures = array_filter(lire_json(FILE_FACTURES), fn($f) => str_starts_with($f['date'], $mois));
    return _compiler_rapport(array_values($factures), "Rapport de $mois");
}

function _compiler_rapport(array $factures, string $titre): array {
    $nb_factures = count($factures);
    $total_ht    = array_sum(array_column($factures, 'total_ht'));
    $total_tva   = array_sum(array_column($factures, 'total_tva'));
    $total_ttc   = array_sum(array_column($factures, 'total_ttc'));

    // Top produits vendus
    $ventes = [];
    foreach ($factures as $f) {
        foreach ($f['lignes'] as $l) {
            $ventes[$l['nom']] = ($ventes[$l['nom']] ?? 0) + $l['quantite'];
        }
    }
    arsort($ventes);

    return [
        'titre'       => $titre,
        'nb_factures' => $nb_factures,
        'total_ht'    => round($total_ht, 2),
        'total_tva'   => round($total_tva, 2),
        'total_ttc'   => round($total_ttc, 2),
        'top_produits'=> array_slice($ventes, 0, 5, true),
        'factures'    => $factures,
    ];
}
