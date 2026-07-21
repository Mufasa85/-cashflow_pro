-- Migration : groupes de caisse et hiérarchie des rôles
-- À exécuter sur la base cashflow_pro existante

CREATE TABLE IF NOT EXISTS groupes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS groupes_membres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    groupe_id INT NOT NULL,
    user_id INT NOT NULL,
    role_groupe ENUM('chef','sous_chef','caissier') NOT NULL,
    date_affectation DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_membre_groupe (groupe_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lien entre transactions et groupes
ALTER TABLE transactions ADD COLUMN IF NOT EXISTS groupe_id INT DEFAULT NULL;
ALTER TABLE transactions ADD CONSTRAINT IF NOT EXISTS fk_transactions_groupe
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE SET NULL;
