-- Migration 008 : ajout de la colonne notes aux transactions
-- À exécuter sur la base cashflow_pro existante

ALTER TABLE transactions ADD COLUMN IF NOT EXISTS notes TEXT;
