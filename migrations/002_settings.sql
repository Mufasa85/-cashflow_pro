-- Migration 002 : table des paramètres / informations du projet
-- À exécuter sur la base cashflow_pro existante

CREATE TABLE IF NOT EXISTS settings (
    cle VARCHAR(100) PRIMARY KEY,
    valeur TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quelques valeurs par défaut (à personnaliser via l'application)
INSERT IGNORE INTO settings (cle, valeur) VALUES
('app_name', 'TrunCash'),
('organisation', ''),
('devise', 'fc'),
('contact_email', '');
