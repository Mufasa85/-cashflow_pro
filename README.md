# TrunCash / CashFlow Pro — Guide d'amélioration

> Gestion de caisse simple en PHP pur, MySQL, Chart.js et Tailwind-like CSS (`app/globals.css`).

---

## 1. État actuel du projet

Le projet gère déjà :

- Authentification (login/inscription/déconnexion) avec rôles `admin` / `user`.
- Tableau de bord avec cartes de statistiques (`Total entrées`, `Total sorties`, `Solde`).
- Graphiques : évolution sur 7 jours, mensuel, répartition type, top 10 personnes, transactions du jour.
- Gestion des **personnes** (nom, email, téléphone, rôle, photo).
- Gestion des **transactions** : entrées/sorties liées à une personne.
- Historique par personne (`hist.php`).
- Classement (`classement.php`) et rapports (`rapports.php`).
- Import/export de données (`data-manager.php`, `migrate_data.php`).

### Stack

- **Backend** : PHP 8.x, PDO, MySQL/MariaDB
- **Frontend** : HTML/CSS pur (`app/globals.css`), SVG inline, Chart.js via CDN
- **Session** : PHP `$_SESSION`

---

## 2. Bugs et erreurs déjà identifiés (à corriger d'urgence)

Voir `README-corrections.md` pour les détails, mais les points critiques sont :

| # | Fichier | Problème | Correction rapide |
|---|---------|----------|-------------------|
| 1 | `login.php:28` | Session `username` OK (`$user['username']`) | Déjà correct |
| 2 | `inscription.php:144` | Valeur `value="user"` comparée à `'Utilisateur'` | Comparer avec `'user'` / `'admin'` |
| 3 | `create_tables.sql:45` | Index `idx_transactions_personne_id` sur `id` | Indexer `personne_id` |
| 4 | `transactions.php:89` | Filtre minuscule vs majuscule | Valeurs `Entrée` / `Sortie` |
| 5 | `hist.php:11` | Double connexion PDO | Utiliser `getDBConnection()` |
| 6 | `data-manager.php:2` | Double `require_once 'config.php'` | Supprimer ou remplacer par `db.php` |
| 7 | `personnes.php:9` | Point-virgule orphelin | Supprimer |
| 8 | `process_update_person.php:46` | `$errors` utilisé avant déclaration | Initialiser `$errors = [];` en haut |
| 9 | `process_update_person.php:81` | Redirection `modifier.php` inexistant | `modif.php` |
| 10 | `classement.php:307` | `.text-right` aligne à gauche | `text-align: right;` |

**Autres manquements évidents :**

- [x] `transactions.php` filtre côté PHP sur un tableau limité à 11 lignes (`getTransactions()` fait `LIMIT 11`). Le filtre ne cherche donc pas dans toute la base. **Corrigé :** `LIMIT 11` supprimé ; filtre par groupe ajouté.
- Aucune pagination nulle part.
- Aucune validation CSRF.
- [x] Aucun mot de passe oublié. **Corrigé :** flux complet implémenté (`forgot_password.php` / `reset_password.php`).
- Pas de logs d'audit.
- Le mot de passe admin par défaut est visible dans `create_tables.sql`.

---

## 3. Ce qui manque vraiment

### 3.1 Sécurité & robustesse

- [x] Token CSRF sur les formulaires principaux (`login`, `inscription`, `transactions`, `personnes`, `groupes`, `dettes`, `profil`, `forgot_password`, `reset_password`, `settings`, `import.php` sans CSRF).
- [x] Hachage fort des mots de passe : `password_hash()` / `password_verify()`.
- [x] Requêtes préparées partout (déjà majoritairement fait, vérifier les rares exceptions).
- [x] Échappement systématique en sortie (`htmlspecialchars` est déjà utilisé, maintenir).
- [x] Gestion d'erreurs PDO en mode `ERRMODE_EXCEPTION`.
- [x] Protection brute-force : `login_attempts` + blocage 5 échecs / 15 min (`db.php` / `login.php`).
- [x] Logs de connexion et d'actions sensibles : table `logs` + `logAction()` + page `logs.php`.
- [x] Saisie du mot de passe actuel avant modification du profil (`profil.php` / `process_update_profile.php`).

### 3.2 Architecture & code

- [ ] Un routeur / contrôleur centralisé.
- [ ] Séparer la logique métier (`config.php` contient trop de responsabilités).
- [ ] Modèle de classes PHP (`User`, `Personne`, `Transaction`, `Groupe`, `Dette`).
- [ ] Ne pas déclencher `getStats()`/`getPersonnes()` à chaque inclusion de `config.php`.
- [x] Fichier `.env` pour les credentials base de données (`db.php` lit `.env`).
- [ ] Service d'envoi d'emails centralisé (pour mot de passe oublié, alertes).

### 3.3 UX / Interface

- [x] Pagination sur personnes, transactions et historique (`personnes.php`, `transactions.php`, `hist.php`).
- [x] Recherche côté base de données (le `LIMIT 11` de `getTransactions()` a été retiré ; le filtre est appliqué sur toutes les lignes).
- [x] Filtres par groupe sur les transactions (ajouté dans `transactions.php`).
- [x] Tri cliquable sur les colonnes de tableaux (script global dans `layout.php`).
- [x] Notifications d'alertes sur le tableau de bord (budget dépassé, solde négatif, dettes proches échéance).
- [x] Mode sombre / clair (toggle déjà présent).
- [ ] Responsive mobile fini (overlay mobile + menu toggle existants, améliorations continues).

---

## 4. Nouvelles fonctionnalités proposées

### 4.1 Système de rôles et caisse par groupe

#### Rôles globaux
Remplacer le simple ENUM `admin` / `user` par un système de rôles extensible et pouvant être combinés.

```sql
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) UNIQUE NOT NULL,  -- ex: admin, gerant, comptable, caissier
    description TEXT
);

CREATE TABLE IF NOT EXISTS user_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_role (user_id, role_id)
);
```

#### Groupe de caisse et hiérarchie
Chaque groupe de caisse possède son propre organigramme :
- **Chef de caisse** : valide les transactions, consulte les rapports, gère les accès.
- **Sous-chef de caisse** : supervise les caissiers, peut modifier les opérations courantes.
- **Caissier** : enregistre les entrées/sorties dans son groupe uniquement.

```sql
CREATE TABLE IF NOT EXISTS groupes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS groupes_membres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    groupe_id INT NOT NULL,
    user_id INT NOT NULL,
    role_groupe ENUM('chef','sous_chef','caissier') NOT NULL,
    date_affectation DATE NOT NULL,
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_membre_groupe (groupe_id, user_id)
);

ALTER TABLE transactions ADD COLUMN groupe_id INT DEFAULT NULL;
ALTER TABLE transactions ADD FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE SET NULL;
```

**Fonctionnalités :**

- [x] Chaque transaction peut être affectée à un groupe (champ `groupe_id` + formulaire dans `transactions.php`).
- [x] Tableau de bord filtrable par groupe (`index.php` + `data-manager.php`).
- [x] Rapports par groupe (`rapports.php` + filtre groupe).
- [x] Affectation des utilisateurs à un ou plusieurs groupes avec un rôle spécifique (`groupes.php`).
- [ ] Permissions différenciées : lecture, écriture, validation, suppression.

### 4.2 Informations et nom du projet / organisation [x]

Ajouter une table de configuration générale :

```sql
CREATE TABLE IF NOT EXISTS settings (
    cle VARCHAR(100) PRIMARY KEY,
    valeur TEXT
);
```

Exemples de clés :

- [x] Table `settings` créée avec `getSetting()` / `setSetting()` dans `config.php`.
- `app_name` : nom affiché (`TrunCash`)
- `organisation`
- `devise` (`fc`)
- `contact_email`
- `logo_path`

Ces infos doivent apparaître dans le header, les rapports PDF, les emails (utilisation à venir).

### 4.3 Système de dettes et remboursements [x]

Créer un module de **dettes personnelles** avec suivi des **remboursements** (versements partiels ou complets).

**Tables proposées :**

```sql
CREATE TABLE IF NOT EXISTS dettes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    personne_id INT NOT NULL,
    montant_initial DECIMAL(12,2) NOT NULL,
    montant_restant DECIMAL(12,2) NOT NULL,
    description TEXT,
    statut ENUM('en_cours','remboursee','annulee') DEFAULT 'en_cours',
    date_pret DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (personne_id) REFERENCES personnes(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS remboursements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dette_id INT NOT NULL,
    montant DECIMAL(12,2) NOT NULL,
    date_remboursement DATE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dette_id) REFERENCES dettes(id) ON DELETE CASCADE
);
```

**Comportement :**

- [x] Une dette est liée à une personne.
- [x] Lors d'un remboursement, le `montant_restant` diminue.
- [x] Si `montant_restant` <= 0, la dette passe à `remboursee`.
- [x] Affichage sur le profil de la personne : total des dettes, total remboursé, reste dû (`compte.php`).
- [x] Bouton "Rembourser" qui crée automatiquement une transaction d'entrée.

### 4.4 Compte personnel / portefeuille [x]

Chaque personne devient un **compte** avec un solde personnel calculé.

```text
Solde personnel = Σ(entrées liées à la personne) - Σ(sorties liées à la personne) - Σ(dettes non remboursées)
```

- [x] Page `compte.php?id=X` affichant :
  - [x] Solde actuel (transactions - dettes restantes)
  - [x] Historique des transactions
  - [x] Liste des dettes
  - [x] Liste des remboursements
- [ ] Possibilité d'export PDF ou Excel du compte.

### 4.4 Mot de passe oublié [x]

**Tables proposées :**

```sql
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token)
);
```

**Flux :**

1. [x] L'utilisateur saisit son email (`forgot_password.php`).
2. [x] Un token unique est généré et stocké (`process_forgot_password.php`).
3. [x] Lien : `reset_password.php?token=xxx` (envoyé par email ou affiché en mode dev).
4. [x] Vérification du token + date d'expiration.
5. [x] Mise à jour du mot de passe avec `password_hash()`.

> Nécessite un serveur d'envoi d'emails configuré (`mail()` ou PHPMailer).

### 4.5 Autres idées d'amélioration

- [x] **Budget / objectifs mensuels** : paramètre `budget_mensuel` dans `settings`, alerte sur `index.php` si les sorties du mois dépassent le seuil.
- [x] **Catégories** sur les transactions (table `categories`, filtre, champ dans `transactions.php`, ajustement dynamique selon le type).
- [x] **Export CSV** des transactions (`export_transactions_csv.php` + lien dans `transactions.php`).
- [ ] **Export PDF / Excel** des rapports.
- [x] **API JSON** simple (`api.php`, token via `.env`, endpoints transactions/personnes/groupes/dettes/categories).
- [x] **Notifications** : dettes proches de l'échéance, solde négatif, budget dépassé.
- [x] **Sauvegarde SQL** de la base de données (`backup.php` + lien sidebar, dump `mysqldump` ou fallback PHP).
- [ ] **Docker / Laragon** : configuration unifiée.

### 4.6 Idées avancées

- [ ] **Workflow de validation** : le caissier saisit, le chef/sous-chef valide avant comptabilisation.
- [ ] **Journal de clôture de caisse** : fond de caisse, décompte espèces/mobile money.
- [ ] **Rapprochement bancaire** : comparer transactions internes vs relevés bancaires.
- [ ] **Devis et factures** générés depuis l'application.
- [ ] **Multi-devises** avec taux de change.
- [ ] **Audit trail** : qui a créé/modifié/supprimé quoi et quand.
- [ ] **Notifications SMS / WhatsApp** pour alertes dettes.
- [ ] **Mode PWA** pour utilisation hors ligne sur mobile.
- [ ] **Authentification à deux facteurs (2FA)**.
- [ ] **Tableau de bord personnalisable** avec widgets.
- [x] **Calendrier des échéances** (`calendrier.php` pour les dettes, navigation mois, liens vers compte personne).
- [ ] **Sauvegarde cloud automatique** (claudinary).
- [x] **Gestion des fournisseurs et clients** distincte des personnes (colonne `type_personne` sur `personnes`, filtres, badges, formulaires et migrations).
- [x] **Notes / commentaires** sur chaque transaction (`notes` dans `transactions`, affiché dans `transactions.php` et `hist.php`).

---

## 5. Roadmap suggérée

### Phase 1 — Fondations (critique) [x en partie]

1. [x] Corriger les 10 bugs listés dans `README-corrections.md`.
2. [ ] Ajouter un fichier `.env` pour la config base de données.
3. [ ] Ajouter CSRF sur tous les formulaires.
4. [x] Réviser `getTransactions()` pour ne plus limiter à 11 lignes avant filtrage.

### Phase 2 — Rôles, groupes & paramètres [x en partie]

1. [x] Créer les tables `groupes` et `groupes_membres`.
2. [ ] Créer les tables `roles` et `user_roles` (rôles globaux avancés).
3. [x] Relier `transactions` à `groupes`.
4. [x] Implémenter les rôles de groupe (`chef`, `sous_chef`, `caissier`).
5. [x] Ajouter `settings` pour nom, logo, devise.
6. [ ] Filtrer le tableau de bord et les rapports par groupe selon les droits.

### Phase 3 — Dettes & remboursements [x]

1. [x] Tables `dettes` et `remboursements`.
2. [x] Page `dettes.php` et `compte.php` avec solde personnel.
3. [x] Lien transaction/dette (remboursement automatique en transaction d'entrée).

### Phase 4 — Sécurité & confort [x en partie]

1. [x] Mot de passe oublié avec email.
2. [ ] Pagination côté base de données.
3. [ ] Export PDF/Excel.

---

## 6. Notes pour les développeurs

- Garder le style actuel (`app/globals.css`) le temps de la migration.
- Ne pas supprimer `README-corrections.md` avant d'avoir corrigé tous les points.
- Tester sur Laragon avec PHP 8.1+ et MySQL 8.0+.
- Versionner avec Git à chaque phase.

---

## 7. Structure future proposée

```
caisse/
├── app/
│   └── globals.css
├── components/
├── config.php
├── db.php
├── includes/
│   ├── functions.php
│   ├── auth.php
│   └── csrf.php
├── pages/
│   ├── dashboard.php
│   ├── transactions.php
│   ├── personnes.php
│   ├── dettes.php
│   ├── groupes.php
│   └── compte.php
├── classes/
│   ├── Database.php
│   ├── User.php
│   ├── Personne.php
│   ├── Transaction.php
│   ├── Groupe.php
│   └── Dette.php
├── public/
│   ├── index.php
│   ├── login.php
│   └── assets/
├── uploads/
├── sql/
│   ├── create_tables.sql
│   └── migrations/
├── .env.example
└── README.md
```

---

*README rédigé pour TrunCash / CashFlow Pro — à maintenir à jour au fur et à mesure des évolutions.*
