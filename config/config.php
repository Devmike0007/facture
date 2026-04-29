<?php
// ============================================================
// config.php — Constantes globales de l'application
// ============================================================

define('APP_NAME',    'SuperMarché Facturation');
define('APP_VERSION', '1.0.0');
define('TVA_RATE',    0.18);
define('CURRENCY',    'CDF'); // Franc Congolais

// Chemins vers les fichiers JSON
define('DATA_DIR',       __DIR__ . '/../data/');
define('FILE_PRODUITS',  DATA_DIR . 'produits.json');
define('FILE_USERS',     DATA_DIR . 'utilisateurs.json');
define('FILE_FACTURES',  DATA_DIR . 'factures.json');

// Rôles disponibles
define('ROLE_CAISSIER', 'caissier');
define('ROLE_MANAGER',  'manager');
define('ROLE_ADMIN',    'admin');

// Durée de session (secondes)
define('SESSION_LIFETIME', 3600);

// Timezone
date_default_timezone_set('Africa/Kinshasa');
