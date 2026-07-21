<?php
require_once __DIR__ . '/../db.php';

$pdo = getDBConnection();

try {
    // 1. Table groupes
    $pdo->exec("CREATE TABLE IF NOT EXISTS groupes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 2. Table groupes_membres
    $pdo->exec("CREATE TABLE IF NOT EXISTS groupes_membres (
        id INT AUTO_INCREMENT PRIMARY KEY,
        groupe_id INT NOT NULL,
        user_id INT NOT NULL,
        role_groupe ENUM('chef','sous_chef','caissier') NOT NULL,
        date_affectation DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_membre_groupe (groupe_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 3. Ajouter la colonne groupe_id si elle n'existe pas
    $stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'groupe_id'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN groupe_id INT DEFAULT NULL");
    }

    // 4. Ajouter la clé étrangère si elle n'existe pas
    $stmt = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND CONSTRAINT_NAME = 'fk_transactions_groupe'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE transactions ADD CONSTRAINT fk_transactions_groupe FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE SET NULL");
    }

    // 5. Index sur groupe_id si inexistant
    $stmt = $pdo->query("SHOW INDEX FROM transactions WHERE Key_name = 'idx_transactions_groupe_id'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("CREATE INDEX idx_transactions_groupe_id ON transactions(groupe_id)");
    }

    // 6. Table settings
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        cle VARCHAR(100) PRIMARY KEY,
        valeur TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Valeurs par défaut settings
    $pdo->exec("INSERT IGNORE INTO settings (cle, valeur) VALUES
        ('app_name', 'TrunCash'),
        ('organisation', ''),
        ('devise', 'fc'),
        ('contact_email', '')
    ");

    // 7. Table dettes
    $pdo->exec("CREATE TABLE IF NOT EXISTS dettes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        personne_id INT NOT NULL,
        montant_initial DECIMAL(12,2) NOT NULL,
        montant_restant DECIMAL(12,2) NOT NULL,
        description TEXT,
        statut ENUM('en_cours','remboursee','annulee') DEFAULT 'en_cours',
        date_pret DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (personne_id) REFERENCES personnes(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 8. Table remboursements
    $pdo->exec("CREATE TABLE IF NOT EXISTS remboursements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        dette_id INT NOT NULL,
        montant DECIMAL(12,2) NOT NULL,
        date_remboursement DATE NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (dette_id) REFERENCES dettes(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 9. Table password_resets
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        used TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_token_hash (token_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 10. Table login_attempts (brute-force)
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        email VARCHAR(255),
        attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        success TINYINT(1) DEFAULT 0,
        INDEX idx_ip_time (ip_address, attempted_at),
        INDEX idx_email_time (email, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 11. Table logs (audit)
    $pdo->exec("CREATE TABLE IF NOT EXISTS logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT DEFAULT NULL,
        action VARCHAR(100) NOT NULL,
        details TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_created (user_id, created_at),
        INDEX idx_action (action)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 12. Table categories
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(50) NOT NULL,
        type ENUM('Entrée', 'Sortie', 'Les deux') DEFAULT 'Les deux',
        couleur VARCHAR(7) DEFAULT '#6c757d',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("INSERT IGNORE INTO categories (id, nom, type, couleur) VALUES
        (1, 'Alimentation', 'Sortie', '#e74c3c'),
        (2, 'Transport', 'Sortie', '#f39c12'),
        (3, 'Salaire', 'Entrée', '#27ae60'),
        (4, 'Vente', 'Entrée', '#2980b9'),
        (5, 'Fournitures', 'Sortie', '#8e44ad'),
        (6, 'Loyer', 'Sortie', '#c0392b'),
        (7, 'Services', 'Les deux', '#7f8c8d'),
        (8, 'Autre', 'Les deux', '#34495e')");

    // 13. Colonne categorie_id dans transactions
    $stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'categorie_id'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN categorie_id INT DEFAULT NULL");
    }

    // 14. Clé étrangère categorie_id
    $stmt = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND CONSTRAINT_NAME = 'fk_transactions_categorie'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE transactions ADD CONSTRAINT fk_transactions_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL");
    }

    // 15. Colonne notes dans transactions
    $stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'notes'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN notes TEXT");
    }

    // 16. Colonne date_echeance dans dettes
    $stmt = $pdo->query("SHOW COLUMNS FROM dettes LIKE 'date_echeance'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE dettes ADD COLUMN date_echeance DATE DEFAULT NULL");
    }

    // 17. Colonne type_personne dans personnes
    $stmt = $pdo->query("SHOW COLUMNS FROM personnes LIKE 'type_personne'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE personnes ADD COLUMN type_personne ENUM('client','fournisseur','autre') DEFAULT 'client'");
    }

    echo 'Migrations terminées avec succès.';
} catch (PDOException $e) {
    die('Erreur lors de la migration : ' . $e->getMessage());
}
