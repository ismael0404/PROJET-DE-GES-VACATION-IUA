-- =============================================
-- MIGRATION v4 (Améliorations Comptable)
-- IUA Vacations
-- =============================================

-- 1. Table des budgets
CREATE TABLE IF NOT EXISTS budgets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mois VARCHAR(20),
    annee INT,
    montant_prevu DECIMAL(12,2),
    montant_depense DECIMAL(12,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Double validation des paiements
-- Utilisation d'une procédure pour éviter les erreurs si la colonne existe déjà
DELIMITER //

CREATE PROCEDURE AddDoubleValidation()
BEGIN
    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = 'iua_vacations' AND TABLE_NAME = 'paiements' AND COLUMN_NAME = 'validated_by_comptable'
    ) THEN
        ALTER TABLE paiements 
        ADD COLUMN validated_by_comptable INT DEFAULT NULL,
        ADD COLUMN validated_at DATETIME DEFAULT NULL;
    END IF;
END //

DELIMITER ;

CALL AddDoubleValidation();
DROP PROCEDURE AddDoubleValidation;

-- 3. Mise à jour des modes de paiement
UPDATE paiements SET mode_paiement = 'caisse' WHERE mode_paiement = 'especes';
UPDATE paiements SET mode_paiement = 'banque' WHERE mode_paiement IN ('virement', 'cheque');

ALTER TABLE paiements 
MODIFY COLUMN mode_paiement ENUM('caisse','banque','mobile_money') DEFAULT 'caisse';
