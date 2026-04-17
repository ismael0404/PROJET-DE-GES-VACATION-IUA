-- Migration Espace Admin
-- IUA Vacations v3.0

-- Table pour la gestion documentaire
CREATE TABLE IF NOT EXISTS `documents` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `nom_fichier` VARCHAR(255) NOT NULL,
    `type` VARCHAR(50) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mettre à jour les paramètres de sécurité pour la gestion documentaire (Dossiers uploads requis manuellement ou gérés via PHP)

-- Ajout d'une colonne de commentaire admin à la table demandes
ALTER TABLE `demandes` ADD COLUMN `commentaire_admin` TEXT NULL AFTER `statut`;
