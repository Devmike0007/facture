<?php
// ============================================================
// api/produit.php — Endpoint AJAX : recherche par code-barres
// ============================================================

require_once __DIR__ . '/../includes/fonctions-auth.php';
require_once __DIR__ . '/../includes/fonctions-produits.php';

header('Content-Type: application/json');

if (!est_connecte()) {
    http_response_code(401);
    echo json_encode(['succes' => false, 'message' => 'Non authentifié.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['succes' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$body       = json_decode(file_get_contents('php://input'), true);
$code_barre = trim($body['code_barre'] ?? '');

if (empty($code_barre)) {
    echo json_encode(['succes' => false, 'message' => 'Code-barres manquant.']);
    exit;
}

$produit = trouver_produit_par_code($code_barre);
if (!$produit) {
    echo json_encode(['succes' => false, 'message' => "Produit introuvable : $code_barre"]);
    exit;
}

echo json_encode(['succes' => true, 'produit' => $produit]);
