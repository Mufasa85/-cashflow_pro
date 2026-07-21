# 🚨 Liste des Erreurs à Corriger - CashFlow Pro

## CRITIQUES (provoquent des bugs)

### 1. login.php - Ligne 28-29
**Problème:** Session mal initialisée
```php
// Erreur:
$_SESSION['username'] = $user['name'];  // 'name' n'existe pas dans la DB
```
**Correction:**
```php
$_SESSION['username'] = $user['username'];
```

### 2. inscription.php - Ligne 144-145
**Problème:** Valeurs des options mal formatées
```php
// Erreur:
<option value="user" <?php echo ($_POST['role'] ?? '') === 'Utilisateur' ? 'selected' : ''; ?>
```
**Correction:**
```php
<option value="user" <?php echo ($_POST['role'] ?? '') === 'user' ? 'selected' : ''; ?>>Utilisateur</option>
<option value="admin" <?php echo ($_POST['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrateur</option>
```

---

## MAJEURES (causent des dysfonctionnements)

### 3. create_tables.sql - Ligne 45
**Problème:** Index sur colonne incorrecte
```sql
-- Erreur:
CREATE INDEX idx_transactions_personne_id ON transactions(id);
```
**Correction:**
```sql
CREATE INDEX idx_transactions_personne_id ON transactions(personne_id);
```

### 4. transactions.php - Ligne 89-90
**Problème:** Filtrage compare minuscules vs majuscules
```php
// Erreur:
<option value="entrée" <?php echo $filterType === 'entrée' ? 'selected' : ''; ?>
```
**Correction:**
```php
<option value="Entrée" <?php echo $filterType === 'Entrée' ? 'selected' : ''; ?>>Entrées</option>
<option value="Sortie" <?php echo $filterType === 'Sortie' ? 'selected' : ''; ?>>Sorties</option>
```

### 5. hist.php - Ligne 11-20
**Problème:** Double connexion à la base de données
```php
// Erreur: Double connexion PDO
$pdo = getDBConnection(); // Déjà appelé dans config.php
// ...
$pdo = new PDO($dsn, DB_USER, DB_PASS, [...]); // Double connexion
```
**Correction:** Supprimer la double connexion et utiliser uniquement `getDBConnection()`

### 6. data-manager.php - Ligne 2
**Problème:** Double require de config.php
```php
// Erreur:
require_once 'config.php'; // config.php fait déjà require_once 'db.php'
```
**Correction:** Supprimer cette ligne ou remplacer par `require_once 'db.php'`

---

## MODÉRÉES

### 7. personnes.php - Ligne 9
**Problème:** Point-virgule orphelin
```php
// Erreur:
; 
```
**Correction:** Supprimer cette ligne

### 8. process_update_person.php - Ligne 46, 64
**Problème:** Variable $errors utilisée avant déclaration
```php
// Erreur ligne 46:
$errors[] = 'Type de fichier non autorisé...'; // $errors pas encore déclarée
// ...
// ligne 64:
$errors = []; // Déclaration ici
```
**Correction:** Déplacer `$errors = [];` avant l'utilisation

### 9. process_update_person.php - Ligne 81
**Problème:** Redirection vers fichier inexistant
```php
// Erreur:
header("Location: modifier.php?id=$personneId&error=");
```
**Correction:**
```php
header("Location: modif.php?id=$personneId&error=");
```

### 10. classement.php - Ligne 307
**Problème:** Propriété CSS inversée
```css
/* Erreur */
.text-right {
    text-align: left;
}
```
**Correction:**
```css
.text-right {
    text-align: right;
}
```

---

## Résumé

| # | Fichier | Gravité | Type |
|---|---------|---------|------|
| 1 | login.php | Critique | Session |
| 2 | inscription.php | Critique | Formulaire |
| 3 | create_tables.sql | Majeur | Base de données |
| 4 | transactions.php | Majeur | Filtrage |
| 5 | hist.php | Majeur | Connexion DB |
| 6 | data-manager.php | Majeur | Double-chargement |
| 7 | personnes.php | Modéré | Syntaxe |
| 8 | process_update_person.php | Modéré | Variable |
| 9 | process_update_person.php | Modéré | Redirection |
| 10 | classement.php | Modéré | CSS |
