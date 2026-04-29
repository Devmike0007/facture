<?php
// ============================================================
// includes/fonctions-auth.php — Authentification & sessions
// ============================================================

require_once __DIR__ . '/../config/config.php';

// --- Lecture / écriture JSON générique ---

function lire_json(string $fichier): array {
    if (!file_exists($fichier)) return [];
    $contenu = file_get_contents($fichier);
    return json_decode($contenu, true) ?? [];
}

function ecrire_json(string $fichier, array $data): bool {
    return file_put_contents($fichier, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

// --- Session ---

function demarrer_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function est_connecte(): bool {
    demarrer_session();
    // Expiration manuelle de session
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        deconnecter();
        return false;
    }
    if (isset($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
        return true;
    }
    return false;
}

function get_utilisateur_connecte(): ?array {
    if (!est_connecte()) return null;
    return [
        'id'       => $_SESSION['user_id'],
        'nom'      => $_SESSION['user_nom'],
        'username' => $_SESSION['user_username'],
        'role'     => $_SESSION['user_role'],
    ];
}

function a_role(string ...$roles): bool {
    $user = get_utilisateur_connecte();
    return $user && in_array($user['role'], $roles, true);
}

// Redirige si non connecté ou rôle insuffisant
function exiger_auth(string ...$roles): void {
    if (!est_connecte()) {
        header('Location: /fac/login.php');
        exit;
    }
    if (!empty($roles) && !a_role(...$roles)) {
        http_response_code(403);
        include __DIR__ . '/../modules/403.php';
        exit;
    }
}

// --- Login / Logout ---

function connecter(string $username, string $password): array {
    $username = trim($username);

    if (empty($username) || empty($password)) {
        return ['succes' => false, 'message' => 'Identifiants requis.'];
    }

    $users = lire_json(FILE_USERS);
    foreach ($users as $user) {
        if ($user['username'] === $username && ($user['actif'] ?? false)) {
            if (password_verify($password, $user['password'])) {
                demarrer_session();
                session_regenerate_id(true);
                $_SESSION['user_id']       = $user['id'];
                $_SESSION['user_nom']      = $user['nom'];
                $_SESSION['user_username'] = $user['username'];
                $_SESSION['user_role']     = $user['role'];
                $_SESSION['last_activity'] = time();
                return ['succes' => true, 'role' => $user['role']];
            }
        }
    }
    return ['succes' => false, 'message' => 'Identifiants incorrects.'];
}

function deconnecter(): void {
    demarrer_session();
    $_SESSION = [];
    session_destroy();
}

// --- Gestion des utilisateurs (admin) ---

function lister_utilisateurs(): array {
    return array_map(function($u) {
        unset($u['password']); // Ne jamais exposer le hash
        return $u;
    }, lire_json(FILE_USERS));
}

function creer_utilisateur(array $data): array {
    $erreurs = valider_utilisateur($data);
    if (!empty($erreurs)) return ['succes' => false, 'erreurs' => $erreurs];

    $users = lire_json(FILE_USERS);

    // Vérifier unicité du username
    foreach ($users as $u) {
        if ($u['username'] === $data['username']) {
            return ['succes' => false, 'erreurs' => ['Username déjà utilisé.']];
        }
    }

    $users[] = [
        'id'         => 'U' . str_pad(count($users) + 1, 3, '0', STR_PAD_LEFT),
        'nom'        => htmlspecialchars($data['nom'], ENT_QUOTES),
        'username'   => htmlspecialchars($data['username'], ENT_QUOTES),
        'password'   => password_hash($data['password'], PASSWORD_BCRYPT),
        'role'       => $data['role'],
        'actif'      => true,
        'created_at' => date('c'),
    ];

    ecrire_json(FILE_USERS, $users);
    return ['succes' => true];
}

function modifier_utilisateur(string $id, array $data): array {
    $users = lire_json(FILE_USERS);
    foreach ($users as &$u) {
        if ($u['id'] === $id) {
            $u['nom']   = htmlspecialchars($data['nom'] ?? $u['nom'], ENT_QUOTES);
            $u['role']  = in_array($data['role'] ?? '', [ROLE_CAISSIER, ROLE_MANAGER, ROLE_ADMIN]) ? $data['role'] : $u['role'];
            $u['actif'] = isset($data['actif']) ? (bool)$data['actif'] : $u['actif'];
            if (!empty($data['password'])) {
                $u['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
            }
            ecrire_json(FILE_USERS, $users);
            return ['succes' => true];
        }
    }
    return ['succes' => false, 'erreurs' => ['Utilisateur introuvable.']];
}

function valider_utilisateur(array $data): array {
    $erreurs = [];
    if (empty($data['nom']))      $erreurs[] = 'Nom requis.';
    if (empty($data['username'])) $erreurs[] = 'Username requis.';
    if (empty($data['password']) || strlen($data['password']) < 6) $erreurs[] = 'Mot de passe min. 6 caractères.';
    if (!in_array($data['role'] ?? '', [ROLE_CAISSIER, ROLE_MANAGER, ROLE_ADMIN])) $erreurs[] = 'Rôle invalide.';
    return $erreurs;
}
