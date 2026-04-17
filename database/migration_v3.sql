-- =============================================
-- MIGRATION v2.0 → v3.0
-- IUA Vacations — Institut Universitaire d'Abidjan
-- =============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

-- =============================================
-- 1. TABLE vacations — workflow + heures sup
-- =============================================
ALTER TABLE `vacations`
  ADD COLUMN `workflow_statut` ENUM('brouillon','termine','valide_admin','paye') DEFAULT 'termine' AFTER `commentaire_validation`,
  ADD COLUMN `heures_normales` DECIMAL(5,2) DEFAULT NULL AFTER `duree_heures`,
  ADD COLUMN `heures_supplementaires` DECIMAL(5,2) DEFAULT 0.00 AFTER `heures_normales`,
  ADD COLUMN `taux_horaire` DECIMAL(10,2) DEFAULT NULL AFTER `heures_supplementaires`,
  ADD COLUMN `taux_horaire_sup` DECIMAL(10,2) DEFAULT NULL AFTER `taux_horaire`,
  ADD COLUMN `montant_total` DECIMAL(12,2) DEFAULT NULL AFTER `taux_horaire_sup`;

CREATE INDEX `idx_vacations_workflow` ON `vacations` (`workflow_statut`);

-- =============================================
-- 2. TABLE paiements — heures sup
-- =============================================
ALTER TABLE `paiements`
  ADD COLUMN `total_heures_sup` DECIMAL(10,2) DEFAULT 0.00 AFTER `total_heures`,
  ADD COLUMN `taux_horaire_sup` DECIMAL(10,2) DEFAULT 0.00 AFTER `taux_horaire`;

-- =============================================
-- 3. TABLE messages — threads
-- =============================================
ALTER TABLE `messages`
  ADD COLUMN `thread_id` INT DEFAULT NULL AFTER `id`,
  ADD COLUMN `parent_id` INT DEFAULT NULL AFTER `thread_id`;

CREATE INDEX `idx_messages_thread` ON `messages` (`thread_id`);

-- =============================================
-- 4. TABLE activity_logs — enrichissement
-- =============================================
ALTER TABLE `activity_logs`
  ADD COLUMN `entite_type` VARCHAR(50) DEFAULT NULL AFTER `action`,
  ADD COLUMN `entite_id` INT DEFAULT NULL AFTER `entite_type`;

CREATE INDEX `idx_logs_action` ON `activity_logs` (`action`);
CREATE INDEX `idx_logs_entite` ON `activity_logs` (`entite_type`, `entite_id`);

-- =============================================
-- 5. NOUVELLE TABLE : enseignant_scores
-- =============================================
CREATE TABLE IF NOT EXISTS `enseignant_scores` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `enseignant_id` INT NOT NULL UNIQUE,
  `total_heures` DECIMAL(10,2) DEFAULT 0,
  `total_validations` INT DEFAULT 0,
  `total_rejets` INT DEFAULT 0,
  `taux_validation` DECIMAL(5,2) DEFAULT 0,
  `score` INT DEFAULT 0,
  `badges` JSON DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 6. Mise à jour données existantes
-- =============================================

-- Calculer heures normales/sup (seuil 8h/jour)
UPDATE `vacations` SET
  heures_normales = LEAST(duree_heures, 8),
  heures_supplementaires = GREATEST(duree_heures - 8, 0)
WHERE heures_normales IS NULL;

-- Remplir taux horaire depuis enseignant
UPDATE `vacations` v
JOIN `enseignants` e ON v.enseignant_id = e.id
SET v.taux_horaire = e.taux_horaire,
    v.taux_horaire_sup = ROUND(e.taux_horaire * 1.5, 2)
WHERE v.taux_horaire IS NULL;

-- Calculer montant total
UPDATE `vacations` SET
  montant_total = (heures_normales * taux_horaire) + (heures_supplementaires * taux_horaire_sup)
WHERE montant_total IS NULL AND taux_horaire IS NOT NULL;

-- Synchroniser workflow_statut
UPDATE `vacations` SET workflow_statut = 'valide_admin' WHERE validation_statut = 'validee';
UPDATE `vacations` SET workflow_statut = 'termine' WHERE validation_statut = 'en_attente';
UPDATE `vacations` SET workflow_statut = 'brouillon' WHERE validation_statut = 'refusee';

-- Marquer comme payées les vacations dont le paiement est fait
UPDATE `vacations` v
JOIN `paiements` p ON v.enseignant_id = p.enseignant_id
  AND DATE_FORMAT(v.date_vacation, '%M') = p.mois
  AND YEAR(v.date_vacation) = p.annee
SET v.workflow_statut = 'paye'
WHERE p.statut = 'paye' AND v.validation_statut = 'validee';

-- Initialiser les threads de messages existants (chaque message est son propre thread)
UPDATE `messages` SET thread_id = id WHERE thread_id IS NULL;

-- Initialiser les scores enseignants
INSERT INTO `enseignant_scores` (enseignant_id, total_heures, total_validations, total_rejets, taux_validation, score, badges)
SELECT
  e.id,
  COALESCE((SELECT SUM(duree_heures) FROM vacations WHERE enseignant_id = e.id AND statut = 'effectuee'), 0),
  COALESCE((SELECT COUNT(*) FROM vacations WHERE enseignant_id = e.id AND validation_statut = 'validee'), 0),
  COALESCE((SELECT COUNT(*) FROM vacations WHERE enseignant_id = e.id AND validation_statut = 'refusee'), 0),
  CASE
    WHEN (SELECT COUNT(*) FROM vacations WHERE enseignant_id = e.id AND validation_statut IN ('validee','refusee')) > 0
    THEN ROUND(
      (SELECT COUNT(*) FROM vacations WHERE enseignant_id = e.id AND validation_statut = 'validee') * 100.0 /
      (SELECT COUNT(*) FROM vacations WHERE enseignant_id = e.id AND validation_statut IN ('validee','refusee')), 2
    )
    ELSE 0
  END,
  0,
  NULL
FROM `enseignants` e
ON DUPLICATE KEY UPDATE total_heures = VALUES(total_heures);
