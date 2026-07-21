-- Migration 007 : catégories sur les transactions
-- À exécuter sur la base cashflow_pro existante

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    type ENUM('Entrée', 'Sortie', 'Les deux') DEFAULT 'Les deux',
    couleur VARCHAR(7) DEFAULT '#6c757d',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE transactions ADD COLUMN IF NOT EXISTS categorie_id INT DEFAULT NULL;
ALTER TABLE transactions ADD CONSTRAINT fk_transactions_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL;

-- Catégories par défaut
INSERT IGNORE INTO categories (id, nom, type, couleur) VALUES
(1, 'Alimentation', 'Sortie', '#e74c3c'),
(2, 'Transport', 'Sortie', '#f39c12'),
(3, 'Salaire', 'Entrée', '#27ae60'),
(4, 'Vente', 'Entrée', '#2980b9'),
(5, 'Fournitures', 'Sortie', '#8e44ad'),
(6, 'Loyer', 'Sortie', '#c0392b'),
(7, 'Services', 'Les deux', '#7f8c8d'),
(8, 'Autre', 'Les deux', '#34495e');
