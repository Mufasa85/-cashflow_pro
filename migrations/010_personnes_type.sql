-- Migration 010 : ajout du type de personne (client, fournisseur, autre)

ALTER TABLE personnes ADD COLUMN IF NOT EXISTS type_personne ENUM('client','fournisseur','autre') DEFAULT 'client';
