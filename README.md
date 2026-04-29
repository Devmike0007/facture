# 🛒 SuperMarché Facturation

Application web de facturation pour supermarché développée en **PHP procédural**, sans base de données. Toutes les données sont stockées dans des fichiers JSON.

---

## 📋 Table des matières

- [Fonctionnalités](#-fonctionnalités)
- [Arborescence](#-arborescence)
- [Prérequis](#-prérequis)
- [Installation](#-installation)
- [Comptes par défaut](#-comptes-par-défaut)
- [Rôles et permissions](#-rôles-et-permissions)
- [Modules](#-modules)
- [Scanner de code-barres](#-scanner-de-code-barres)
- [Calcul de la TVA](#-calcul-de-la-tva)
- [Structure des fichiers JSON](#-structure-des-fichiers-json)
- [Sécurité](#-sécurité)
- [Évolutions possibles](#-évolutions-possibles)

---

## ✅ Fonctionnalités

- 🔐 Authentification avec sessions PHP et hachage `bcrypt`
- 👥 Gestion des rôles : **caissier**, **manager**, **admin**
- 📷 Lecture de code-barres via caméra (QuaggaJS) ou douchette USB
- 🧾 Création de factures avec calcul HT / TVA (18%) / TTC
- 📦 Gestion du stock (décrémentation automatique à la vente)
- 📋 Historique et impression des factures
- 📊 Rapports journaliers et mensuels
- ⚠️ Alertes de stock bas (≤ 10 unités)
- 🖨️ Impression des factures et rapports via `window.print()`

---

## 📁 Arborescence

```
fac/
├── api/
│   └── produit.php              # Endpoint AJAX : recherche produit par code-barres
├── assets/
│   ├── css/
│   │   └── style.css            # Styles globaux de l'application
│   └── js/
│       └── app.js               # Scanner QuaggaJS + gestion du panier
├── config/
│   └── config.php               # Constantes : TVA, chemins JSON, rôles, timezone
├── data/
│   ├── produits.json            # Catalogue des produits
│   ├── utilisateurs.json        # Comptes utilisateurs (mots de passe hachés)
│   └── factures.json            # Historique des factures
├── includes/
│   ├── fonctions-auth.php       # Login, logout, sessions, RBAC
│   ├── fonctions-produits.php   # CRUD produits
│   ├── fonctions-factures.php   # Facturation, calculs, rapports
│   ├── layout.php               # En-tête HTML + sidebar partagée
│   └── layout-fin.php           # Fermeture HTML
├── modules/
│   ├── caisse.php               # Interface de caisse avec scanner
│   ├── factures.php             # Historique et détail des factures
│   ├── produits.php             # Gestion du catalogue (manager/admin)
│   ├── rapports.php             # Rapports journalier et mensuel
│   ├── utilisateurs.php         # Gestion des utilisateurs (admin)
│   └── 403.php                  # Page accès refusé
├── index.php                    # Tableau de bord
├── login.php                    # Page de connexion
├── logout.php                   # Déconnexion
└── README.md
```

---

## 🛠️ Prérequis

| Outil | Version minimale |
|---|---|
| PHP | 8.0+ |
| Serveur web | Apache (XAMPP recommandé) |
| Navigateur | Chrome / Firefox (accès caméra requis pour le scanner) |
| HTTPS | Recommandé en production (requis pour l'accès caméra) |

> L'application ne nécessite **aucune base de données** (MySQL, SQLite, etc.).

---

## 🚀 Installation

### 1. Cloner / copier le projet

```bash
# Copier le dossier dans le répertoire web de XAMPP
cp -r fac/ C:/xampp/htdocs/fac
```

### 2. Vérifier les permissions d'écriture

Le dossier `data/` doit être accessible en écriture par le serveur web :

```bash
# Linux / macOS
chmod 755 data/
chmod 644 data/*.json
```

Sous Windows avec XAMPP, les permissions sont généralement correctes par défaut.

### 3. Démarrer XAMPP

Lancer **Apache** depuis le panneau de contrôle XAMPP.

### 4. Accéder à l'application

```
http://localhost/fac/login.php
```

### 5. Changer les mots de passe par défaut

Se connecter en tant qu'`admin` puis aller dans **Utilisateurs → Modifier** pour chaque compte.

---

## 👤 Comptes par défaut

| Username | Mot de passe | Rôle |
|---|---|---|
| `admin` | `password` | Super administrateur |
| `manager1` | `password` | Manager |
| `caissier1` | `password` | Caissier |

> ⚠️ **Changer ces mots de passe immédiatement** avant toute utilisation en production.

---

## 🔑 Rôles et permissions

| Fonctionnalité | Caissier | Manager | Admin |
|---|:---:|:---:|:---:|
| Tableau de bord | ✅ | ✅ | ✅ |
| Caisse (vente) | ✅ | ✅ | ✅ |
| Historique factures | ✅ | ✅ | ✅ |
| Gestion produits | ❌ | ✅ | ✅ |
| Rapports | ❌ | ✅ | ✅ |
| Gestion utilisateurs | ❌ | ❌ | ✅ |

---

## 📦 Modules

### 🏠 Tableau de bord (`index.php`)
- Statistiques du jour : nombre de factures, total TTC, produits en catalogue
- Alertes de stock bas (≤ 10 unités)
- Top 5 des produits vendus dans la journée

### 🧾 Caisse (`modules/caisse.php`)
- Activation de la caméra pour scanner les codes-barres
- Saisie manuelle du code-barres (compatible douchette USB)
- Gestion du panier : ajout, modification de quantité, suppression
- Affichage en temps réel : HT, TVA, TTC
- Validation de la vente → génération de la facture + mise à jour du stock
- Impression du reçu

### 📋 Factures (`modules/factures.php`)
- Liste de toutes les factures (ordre chronologique inverse)
- Détail complet d'une facture avec toutes les lignes
- Impression

### 📦 Produits (`modules/produits.php`) — Manager / Admin
- Liste du catalogue avec indicateur de stock bas
- Ajout, modification, suppression de produits
- Champs : code-barres, nom, catégorie, prix HT, stock, unité

### 📊 Rapports (`modules/rapports.php`) — Manager / Admin
- Rapport **journalier** : sélection par date
- Rapport **mensuel** : sélection par mois
- Indicateurs : nombre de factures, total HT, TVA collectée, total TTC
- Top 5 produits vendus sur la période
- Tableau détaillé de toutes les factures de la période

### 👥 Utilisateurs (`modules/utilisateurs.php`) — Admin uniquement
- Liste des comptes avec rôle et statut
- Création d'un nouvel utilisateur
- Modification (nom, rôle, mot de passe, activation/désactivation)
- Le hash du mot de passe n'est jamais exposé

---

## 📷 Scanner de code-barres

L'application utilise **[QuaggaJS](https://github.com/serratus/quaggaJS)** (chargé via CDN) pour lire les codes-barres depuis la caméra du navigateur.

### Formats supportés
`EAN-13`, `EAN-8`, `Code 128`, `Code 39`

### Fonctionnement
1. Cliquer sur **"Activer caméra"** dans la page Caisse
2. Pointer la caméra vers le code-barres
3. Après **3 lectures identiques** (anti-faux-positifs), le produit est recherché via AJAX
4. Si trouvé, il est ajouté automatiquement au panier

### Douchette USB
La saisie manuelle dans le champ texte est compatible avec les douchettes USB : la douchette envoie le code puis simule la touche `Entrée`, ce qui déclenche automatiquement la recherche.

### Flux AJAX
```
Caméra/Douchette → app.js → POST /fac/api/produit.php → produits.json → réponse JSON → panier
```

> ⚠️ L'accès à la caméra nécessite **HTTPS** en production ou `localhost` en développement.

---

## 🧮 Calcul de la TVA

| Élément | Formule |
|---|---|
| Sous-total HT | `prix_ht × quantité` |
| TVA ligne | `sous_total_ht × 0.18` |
| Sous-total TTC | `sous_total_ht + TVA` |
| **Total HT** | `Σ sous_total_ht` |
| **Total TVA** | `Σ TVA lignes` |
| **Total TTC** | `total_ht + total_TVA` |

Le taux de TVA (18%) est configurable dans `config/config.php` :
```php
define('TVA_RATE', 0.18);
```

---

## 🗂️ Structure des fichiers JSON

### `data/produits.json`
```json
[
  {
    "id": "P001",
    "code_barre": "6001234567890",
    "nom": "Riz Parfumé 5kg",
    "categorie": "Alimentation",
    "prix_ht": 8500,
    "stock": 120,
    "unite": "sac"
  }
]
```

### `data/utilisateurs.json`
```json
[
  {
    "id": "U001",
    "nom": "Admin Système",
    "username": "admin",
    "password": "$2y$10$...",
    "role": "admin",
    "actif": true,
    "created_at": "2024-01-01T00:00:00"
  }
]
```

### `data/factures.json`
```json
[
  {
    "id": "FAC00001",
    "date": "2024-06-15T10:30:00+02:00",
    "client": "Client comptoir",
    "caissier_id": "U003",
    "caissier": "Marie Caissière",
    "lignes": [
      {
        "produit_id": "P001",
        "code_barre": "6001234567890",
        "nom": "Riz Parfumé 5kg",
        "prix_ht": 8500,
        "quantite": 2,
        "sous_total_ht": 17000,
        "tva": 3060,
        "sous_total_ttc": 20060
      }
    ],
    "total_ht": 17000,
    "total_tva": 3060,
    "total_ttc": 20060,
    "tva_taux": 18
  }
]
```

---

## 🔒 Sécurité

| Mesure | Implémentation |
|---|---|
| Hachage des mots de passe | `password_hash()` avec `PASSWORD_BCRYPT` |
| Vérification | `password_verify()` |
| Protection XSS | `htmlspecialchars()` sur toutes les sorties |
| Régénération de session | `session_regenerate_id(true)` à la connexion |
| Expiration de session | 3600 secondes (configurable dans `config.php`) |
| Cookie HttpOnly | `httponly: true` sur le cookie de session |
| SameSite | `samesite: Strict` sur le cookie de session |
| Contrôle d'accès | `exiger_auth()` en tête de chaque page protégée |
| Validation serveur | Toutes les entrées sont validées côté PHP avant écriture |
| Endpoint AJAX | Vérifie la session avant toute réponse |

---

## 🔧 Configuration

Tous les paramètres globaux sont dans `config/config.php` :

```php
define('APP_NAME',    'SuperMarché Facturation');
define('TVA_RATE',    0.18);          // Taux de TVA
define('CURRENCY',    'CDF');         // Devise (Franc Congolais)
define('SESSION_LIFETIME', 3600);     // Durée de session en secondes
date_default_timezone_set('Africa/Kinshasa');
```

---

## 🚀 Évolutions possibles

- [ ] Export PDF des factures (avec [mPDF](https://mpdf.github.io/) ou [TCPDF](https://tcpdf.org/))
- [ ] Export Excel des rapports
- [ ] Gestion des remises et promotions
- [ ] Gestion multi-caisse / multi-utilisateurs simultanés avec verrouillage de fichier
- [ ] Sauvegarde automatique des fichiers JSON
- [ ] Migration vers SQLite pour de meilleures performances à volume élevé
- [ ] Mode hors-ligne avec synchronisation (PWA)
- [ ] Gestion des retours / avoirs

---

## 📄 Licence

Projet développé pour usage interne en République Démocratique du Congo.  
Libre d'utilisation et de modification dans un cadre non commercial.

---

*Développé avec PHP 8+ · QuaggaJS · HTML/CSS/JS vanilla · Fichiers JSON*
