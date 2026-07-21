-- Migration 009 : ajout de la date d'échéance sur les dettes
-- À exécuter sur la base cashflow_pro existante

ALTER TABLE dettes ADD COLUMN IF NOT EXISTS date_echeance DATE DEFAULT NULL;
