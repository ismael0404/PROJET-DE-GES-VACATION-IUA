-- =============================================
-- MIGRATION v3.2 (Améliorations Enseignant)
-- IUA Vacations
-- =============================================

-- 1. Ajout de la colonne statut_realisation si elle n'existe pas
-- On utilise une procédure pour vérifier si la colonne existe afin d'éviter les erreurs

DELIMITER //

CREATE PROCEDURE AddStatutRealisation()
BEGIN
    IF NOT EXISTS (
        SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = 'iua_vacations' AND TABLE_NAME = 'vacations' AND COLUMN_NAME = 'statut_realisation'
    ) THEN
        ALTER TABLE vacations 
        ADD COLUMN statut_realisation ENUM('planifie', 'termine') DEFAULT 'planifie' AFTER statut;
        
        -- Mettre à jour les anciennes vacations terminées/validées
        UPDATE vacations SET statut_realisation = 'termine' WHERE validation_statut != 'en_attente';
    END IF;
END //

DELIMITER ;

CALL AddStatutRealisation();
DROP PROCEDURE AddStatutRealisation;

-- 2. Création de la table heures_supplementaires
CREATE TABLE IF NOT EXISTS heures_supplementaires (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enseignant_id INT NOT NULL,
    vacation_id INT DEFAULT NULL,
    date DATE,
    heures DECIMAL(5,2),
    motif TEXT,
    statut ENUM('en_attente', 'validee', 'refusee') DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE CASCADE,
    FOREIGN KEY (vacation_id) REFERENCES vacations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
