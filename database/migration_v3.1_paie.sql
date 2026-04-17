-- =============================================
-- MIGRATION v3.1 (Fiches de paie & Encaissements)
-- IUA Vacations
-- =============================================

ALTER TABLE paiements 
ADD COLUMN statut_encaissement ENUM('non_encaisse', 'en_attente', 'encaisse') DEFAULT 'non_encaisse' AFTER statut,
ADD COLUMN date_encaissement DATETIME DEFAULT NULL AFTER statut_encaissement;

-- Update existing records if necessary
UPDATE paiements SET statut_encaissement = 'encaisse', date_encaissement = date_paiement WHERE statut = 'paye';
