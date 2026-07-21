-- Migration 003 : dettes et remboursements
-- À exécuter sur la base cashflow_pro existante

CREATE TABLE IF NOT EXISTS dettes (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS remboursements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dette_id INT NOT NULL,
    montant DECIMAL(12,2) NOT NULL,
    date_remboursement DATE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dette_id) REFERENCES dettes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
