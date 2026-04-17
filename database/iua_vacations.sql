-- =============================================
-- BASE DE DONNÉES : IUA VACATIONS
-- Institut Universitaire d'Abidjan
-- Application Multi-Rôles de Gestion des Vacations
-- Version 2.0
-- =============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS `iua_vacations` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `iua_vacations`;

-- =============================================
-- TABLE : enseignants (profil métier)
-- =============================================
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `paiements`;
DROP TABLE IF EXISTS `vacations`;
DROP TABLE IF EXISTS `emplois_du_temps`;
DROP TABLE IF EXISTS `cours`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `enseignants`;

CREATE TABLE `enseignants` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `telephone` VARCHAR(20) DEFAULT NULL,
    `specialite` VARCHAR(150) DEFAULT NULL,
    `taux_horaire` DECIMAL(10,2) NOT NULL DEFAULT 5000.00,
    `statut` ENUM('actif', 'inactif') DEFAULT 'actif',
    `date_embauche` DATE DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : users (authentification multi-rôle)
-- =============================================
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) DEFAULT NULL,
    `role` ENUM('admin', 'enseignant', 'comptable') NOT NULL DEFAULT 'enseignant',
    `avatar` VARCHAR(255) DEFAULT NULL,
    `statut` ENUM('actif', 'inactif', 'en_attente') DEFAULT 'en_attente',
    `activation_token` VARCHAR(255) DEFAULT NULL,
    `token_expiry` DATETIME DEFAULT NULL,
    `derniere_connexion` DATETIME DEFAULT NULL,
    `enseignant_id` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : cours
-- =============================================
CREATE TABLE `cours` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code_cours` VARCHAR(20) NOT NULL UNIQUE,
    `intitule` VARCHAR(200) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `volume_horaire` INT NOT NULL DEFAULT 0,
    `coefficient` INT DEFAULT 1,
    `niveau` VARCHAR(50) DEFAULT NULL,
    `filiere` VARCHAR(100) DEFAULT NULL,
    `enseignant_id` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : vacations (avec validation)
-- =============================================
CREATE TABLE `vacations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `enseignant_id` INT NOT NULL,
    `cours_id` INT NOT NULL,
    `date_vacation` DATE NOT NULL,
    `heure_debut` TIME NOT NULL,
    `heure_fin` TIME NOT NULL,
    `duree_heures` DECIMAL(5,2) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `statut` ENUM('effectuee', 'annulee', 'reportee') DEFAULT 'effectuee',
    `validation_statut` ENUM('en_attente', 'validee', 'refusee') DEFAULT 'en_attente',
    `validated_by` INT DEFAULT NULL,
    `validated_at` DATETIME DEFAULT NULL,
    `commentaire_validation` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`cours_id`) REFERENCES `cours`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`validated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : emplois_du_temps
-- =============================================
CREATE TABLE `emplois_du_temps` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `enseignant_id` INT NOT NULL,
    `cours_id` INT NOT NULL,
    `jour` ENUM('Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi') NOT NULL,
    `heure_debut` TIME NOT NULL,
    `heure_fin` TIME NOT NULL,
    `salle` VARCHAR(50) DEFAULT NULL,
    `semestre` VARCHAR(20) DEFAULT NULL,
    `annee_academique` VARCHAR(20) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`cours_id`) REFERENCES `cours`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : paiements (enrichie)
-- =============================================
CREATE TABLE `paiements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `enseignant_id` INT NOT NULL,
    `mois` VARCHAR(20) NOT NULL,
    `annee` INT NOT NULL,
    `total_heures` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `taux_horaire` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `montant_total` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `statut` ENUM('en_attente', 'paye', 'annule') DEFAULT 'en_attente',
    `date_paiement` DATE DEFAULT NULL,
    `reference` VARCHAR(50) DEFAULT NULL,
    `mode_paiement` ENUM('virement', 'cheque', 'especes', 'mobile_money') DEFAULT 'virement',
    `validated_by` INT DEFAULT NULL,
    `commentaire` TEXT DEFAULT NULL,
    `fichier_pdf` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`validated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : messages (messagerie interne)
-- =============================================
CREATE TABLE `messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `expediteur_id` INT NOT NULL,
    `destinataire_id` INT NOT NULL,
    `sujet` VARCHAR(255) NOT NULL,
    `contenu` TEXT NOT NULL,
    `lu` TINYINT(1) DEFAULT 0,
    `lu_at` DATETIME DEFAULT NULL,
    `archived_by_sender` TINYINT(1) DEFAULT 0,
    `archived_by_receiver` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`expediteur_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`destinataire_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : notifications
-- =============================================
CREATE TABLE `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `type` VARCHAR(50) NOT NULL DEFAULT 'info',
    `titre` VARCHAR(255) NOT NULL,
    `contenu` TEXT DEFAULT NULL,
    `lien` VARCHAR(255) DEFAULT NULL,
    `lu` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : activity_logs (journal d'activité)
-- =============================================
CREATE TABLE `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- INDEX pour performance
-- =============================================
CREATE INDEX `idx_users_role` ON `users` (`role`);
CREATE INDEX `idx_users_statut` ON `users` (`statut`);
CREATE INDEX `idx_users_email` ON `users` (`email`);
CREATE INDEX `idx_messages_dest` ON `messages` (`destinataire_id`, `lu`);
CREATE INDEX `idx_messages_exp` ON `messages` (`expediteur_id`);
CREATE INDEX `idx_notifications_user` ON `notifications` (`user_id`, `lu`);
CREATE INDEX `idx_vacations_validation` ON `vacations` (`validation_statut`);
CREATE INDEX `idx_vacations_enseignant` ON `vacations` (`enseignant_id`, `date_vacation`);
CREATE INDEX `idx_paiements_enseignant` ON `paiements` (`enseignant_id`, `annee`, `mois`);
CREATE INDEX `idx_logs_user` ON `activity_logs` (`user_id`, `created_at`);

-- =============================================
-- DONNÉES DE TEST
-- =============================================

-- Enseignants vacataires
INSERT INTO `enseignants` (`id`, `nom`, `prenom`, `email`, `telephone`, `specialite`, `taux_horaire`, `statut`, `date_embauche`) VALUES
(1, 'KONE', 'Amadou', 'amadou.kone@email.com', '+225 07 12 34 56', 'Informatique', 7500.00, 'actif', '2024-09-01'),
(2, 'TRAORE', 'Mariam', 'mariam.traore@email.com', '+225 05 98 76 54', 'Mathématiques', 6000.00, 'actif', '2024-09-01'),
(3, 'COULIBALY', 'Ibrahim', 'ibrahim.coulibaly@email.com', '+225 01 23 45 67', 'Physique', 6500.00, 'actif', '2024-10-15'),
(4, 'N\'GUESSAN', 'Aya', 'aya.nguessan@email.com', '+225 07 65 43 21', 'Anglais', 5000.00, 'actif', '2025-01-10'),
(5, 'BAMBA', 'Seydou', 'seydou.bamba@email.com', '+225 05 11 22 33', 'Gestion', 7000.00, 'inactif', '2023-09-01');

-- Utilisateurs (mot de passe: admin123 pour admin, password123 pour les autres)
INSERT INTO `users` (`nom`, `prenom`, `email`, `password`, `role`, `statut`, `enseignant_id`) VALUES
('KOUASSI', 'Admin', 'admin@iua.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'actif', NULL),
('DIALLO', 'Fatou', 'fatou.diallo@iua.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'actif', NULL),
('KONAN', 'Marie', 'comptable@iua.ci', '$2y$10$YuG8Q3hFkOY0x5ftYwD7xeGZ1vE8f1e2c3d4e5f6g7h8i9j0k1l2m3', 'comptable', 'actif', NULL),
('KONE', 'Amadou', 'amadou.kone@email.com', '$2y$10$YuG8Q3hFkOY0x5ftYwD7xeGZ1vE8f1e2c3d4e5f6g7h8i9j0k1l2m3', 'enseignant', 'actif', 1),
('TRAORE', 'Mariam', 'mariam.traore@email.com', '$2y$10$YuG8Q3hFkOY0x5ftYwD7xeGZ1vE8f1e2c3d4e5f6g7h8i9j0k1l2m3', 'enseignant', 'actif', 2),
('COULIBALY', 'Ibrahim', 'ibrahim.coulibaly@email.com', '$2y$10$YuG8Q3hFkOY0x5ftYwD7xeGZ1vE8f1e2c3d4e5f6g7h8i9j0k1l2m3', 'enseignant', 'actif', 3),
('N\'GUESSAN', 'Aya', 'aya.nguessan@email.com', '$2y$10$YuG8Q3hFkOY0x5ftYwD7xeGZ1vE8f1e2c3d4e5f6g7h8i9j0k1l2m3', 'enseignant', 'en_attente', 4),
('BAMBA', 'Seydou', 'seydou.bamba@email.com', NULL, 'enseignant', 'en_attente', 5);

-- Cours
INSERT INTO `cours` (`code_cours`, `intitule`, `description`, `volume_horaire`, `coefficient`, `niveau`, `filiere`, `enseignant_id`) VALUES
('INF101', 'Algorithmique', 'Introduction aux algorithmes et structures de données', 45, 3, 'Licence 1', 'Informatique', 1),
('INF201', 'Base de données', 'Conception et administration des bases de données', 40, 3, 'Licence 2', 'Informatique', 1),
('MAT101', 'Analyse Mathématique', 'Calcul différentiel et intégral', 50, 4, 'Licence 1', 'Sciences', 2),
('PHY101', 'Mécanique Générale', 'Principes fondamentaux de la mécanique', 40, 3, 'Licence 1', 'Sciences', 3),
('ANG101', 'Anglais des Affaires', 'Communication professionnelle en anglais', 30, 2, 'Licence 1', 'Toutes filières', 4),
('GES101', 'Comptabilité Générale', 'Principes de comptabilité et gestion financière', 45, 3, 'Licence 1', 'Gestion', 5),
('INF301', 'Développement Web', 'HTML, CSS, JavaScript et PHP', 50, 4, 'Licence 3', 'Informatique', 1),
('MAT201', 'Probabilités et Statistiques', 'Théorie des probabilités et statistiques appliquées', 40, 3, 'Licence 2', 'Sciences', 2);

-- Vacations (heures effectuées) - avec validation
INSERT INTO `vacations` (`enseignant_id`, `cours_id`, `date_vacation`, `heure_debut`, `heure_fin`, `duree_heures`, `description`, `statut`, `validation_statut`, `validated_by`, `validated_at`) VALUES
(1, 1, '2026-01-06', '08:00:00', '10:00:00', 2.00, 'Chapitre 1 - Introduction aux algorithmes', 'effectuee', 'validee', 1, '2026-01-07 10:00:00'),
(1, 1, '2026-01-08', '08:00:00', '10:00:00', 2.00, 'Chapitre 2 - Structures de contrôle', 'effectuee', 'validee', 1, '2026-01-09 10:00:00'),
(1, 2, '2026-01-07', '10:00:00', '12:00:00', 2.00, 'Introduction aux SGBD', 'effectuee', 'validee', 1, '2026-01-08 10:00:00'),
(2, 3, '2026-01-06', '14:00:00', '17:00:00', 3.00, 'Limites et continuité', 'effectuee', 'validee', 1, '2026-01-07 10:00:00'),
(2, 3, '2026-01-09', '14:00:00', '16:00:00', 2.00, 'Dérivées', 'effectuee', 'validee', 1, '2026-01-10 10:00:00'),
(3, 4, '2026-01-07', '08:00:00', '11:00:00', 3.00, 'Cinématique du point', 'effectuee', 'validee', 1, '2026-01-08 10:00:00'),
(4, 5, '2026-01-06', '10:00:00', '12:00:00', 2.00, 'Business English - Unit 1', 'effectuee', 'en_attente', NULL, NULL),
(4, 5, '2026-01-08', '10:00:00', '12:00:00', 2.00, 'Business English - Unit 2', 'effectuee', 'en_attente', NULL, NULL),
(1, 7, '2026-01-09', '08:00:00', '11:00:00', 3.00, 'Introduction au HTML/CSS', 'effectuee', 'validee', 1, '2026-01-10 10:00:00'),
(2, 8, '2026-01-10', '14:00:00', '16:00:00', 2.00, 'Probabilités conditionnelles', 'effectuee', 'validee', 1, '2026-01-11 10:00:00'),
(1, 1, '2026-02-03', '08:00:00', '10:00:00', 2.00, 'Chapitre 3 - Tableaux', 'effectuee', 'validee', 1, '2026-02-04 10:00:00'),
(1, 2, '2026-02-04', '10:00:00', '12:00:00', 2.00, 'SQL avancé', 'effectuee', 'validee', 1, '2026-02-05 10:00:00'),
(2, 3, '2026-02-03', '14:00:00', '17:00:00', 3.00, 'Intégrales', 'effectuee', 'en_attente', NULL, NULL),
(3, 4, '2026-02-05', '08:00:00', '11:00:00', 3.00, 'Dynamique du point', 'effectuee', 'validee', 1, '2026-02-06 10:00:00'),
(1, 7, '2026-02-06', '08:00:00', '12:00:00', 4.00, 'JavaScript et DOM', 'effectuee', 'en_attente', NULL, NULL),
(4, 5, '2026-02-03', '10:00:00', '12:00:00', 2.00, 'Business English - Unit 3', 'effectuee', 'en_attente', NULL, NULL),
(1, 1, '2026-03-03', '08:00:00', '10:00:00', 2.00, 'Chapitre 4 - Récursivité', 'effectuee', 'en_attente', NULL, NULL),
(2, 3, '2026-03-04', '14:00:00', '17:00:00', 3.00, 'Séries numériques', 'effectuee', 'en_attente', NULL, NULL),
(3, 4, '2026-03-05', '08:00:00', '10:00:00', 2.00, 'Travail et énergie', 'effectuee', 'en_attente', NULL, NULL),
(1, 7, '2026-03-06', '08:00:00', '12:00:00', 4.00, 'PHP et MySQL', 'effectuee', 'en_attente', NULL, NULL);

-- Emplois du temps
INSERT INTO `emplois_du_temps` (`enseignant_id`, `cours_id`, `jour`, `heure_debut`, `heure_fin`, `salle`, `semestre`, `annee_academique`) VALUES
(1, 1, 'Lundi', '08:00:00', '10:00:00', 'Salle A101', 'Semestre 1', '2025-2026'),
(1, 2, 'Mardi', '10:00:00', '12:00:00', 'Labo Info 1', 'Semestre 1', '2025-2026'),
(2, 3, 'Lundi', '14:00:00', '17:00:00', 'Salle B201', 'Semestre 1', '2025-2026'),
(3, 4, 'Mardi', '08:00:00', '11:00:00', 'Salle C102', 'Semestre 1', '2025-2026'),
(4, 5, 'Lundi', '10:00:00', '12:00:00', 'Salle D301', 'Semestre 1', '2025-2026'),
(1, 7, 'Jeudi', '08:00:00', '12:00:00', 'Labo Info 2', 'Semestre 1', '2025-2026'),
(2, 8, 'Vendredi', '14:00:00', '16:00:00', 'Salle B202', 'Semestre 1', '2025-2026'),
(4, 5, 'Mercredi', '10:00:00', '12:00:00', 'Salle D301', 'Semestre 1', '2025-2026');

-- Paiements
INSERT INTO `paiements` (`enseignant_id`, `mois`, `annee`, `total_heures`, `taux_horaire`, `montant_total`, `statut`, `date_paiement`, `reference`, `mode_paiement`, `validated_by`) VALUES
(1, 'Janvier', 2026, 9.00, 7500.00, 67500.00, 'paye', '2026-02-05', 'PAY-2026-001', 'virement', 3),
(2, 'Janvier', 2026, 7.00, 6000.00, 42000.00, 'paye', '2026-02-05', 'PAY-2026-002', 'virement', 3),
(3, 'Janvier', 2026, 3.00, 6500.00, 19500.00, 'paye', '2026-02-05', 'PAY-2026-003', 'virement', 3),
(4, 'Janvier', 2026, 4.00, 5000.00, 20000.00, 'paye', '2026-02-05', 'PAY-2026-004', 'mobile_money', 3),
(1, 'Février', 2026, 8.00, 7500.00, 60000.00, 'paye', '2026-03-05', 'PAY-2026-005', 'virement', 3),
(2, 'Février', 2026, 3.00, 6000.00, 18000.00, 'en_attente', NULL, 'PAY-2026-006', 'virement', NULL),
(3, 'Février', 2026, 3.00, 6500.00, 19500.00, 'en_attente', NULL, 'PAY-2026-007', 'cheque', NULL),
(4, 'Février', 2026, 2.00, 5000.00, 10000.00, 'en_attente', NULL, 'PAY-2026-008', 'mobile_money', NULL),
(1, 'Mars', 2026, 6.00, 7500.00, 45000.00, 'en_attente', NULL, 'PAY-2026-009', 'virement', NULL),
(2, 'Mars', 2026, 3.00, 6000.00, 18000.00, 'en_attente', NULL, 'PAY-2026-010', 'virement', NULL);

-- Messages de test
INSERT INTO `messages` (`expediteur_id`, `destinataire_id`, `sujet`, `contenu`, `lu`, `created_at`) VALUES
(1, 4, 'Bienvenue sur la plateforme', 'Bonjour M. KONE,\n\nVotre compte enseignant a été activé avec succès. Vous pouvez désormais accéder à votre tableau de bord, consulter votre planning et suivre vos paiements.\n\nCordialement,\nL\'administration IUA', 1, '2026-01-05 09:00:00'),
(4, 1, 'RE: Bienvenue sur la plateforme', 'Merci beaucoup pour l\'activation de mon compte. Je suis disponible pour commencer les cours dès lundi.\n\nCordialement,\nAmadou KONE', 1, '2026-01-05 10:30:00'),
(1, 3, 'Paiements Janvier 2026', 'Bonjour,\n\nLes vacations de janvier ont été validées. Merci de procéder aux paiements des enseignants.\n\nCordialement', 1, '2026-02-01 08:00:00'),
(3, 1, 'RE: Paiements Janvier 2026', 'Bonjour,\n\nLes paiements de janvier ont été effectués par virement pour tous les enseignants sauf Mme N\'GUESSAN (Mobile Money).\n\nCordialement,\nMarie KONAN', 1, '2026-02-05 14:00:00'),
(1, 5, 'Validation des heures', 'Bonjour Mme TRAORE,\n\nVos heures de février sont en cours de validation. Vous serez notifiée dès que c\'est fait.\n\nCordialement', 0, '2026-03-01 09:00:00');

-- Notifications de test
INSERT INTO `notifications` (`user_id`, `type`, `titre`, `contenu`, `lien`, `lu`, `created_at`) VALUES
(1, 'info', 'Nouvelle vacation déclarée', 'M. KONE a déclaré 4h de vacation en Développement Web', 'admin/validation.php', 0, '2026-03-06 12:00:00'),
(1, 'warning', 'Vacations en attente', '8 vacations sont en attente de validation', 'admin/validation.php', 0, '2026-03-07 08:00:00'),
(3, 'info', 'Paiements en attente', '5 paiements sont en attente de traitement', 'comptable/paiements.php', 0, '2026-03-07 08:00:00'),
(4, 'success', 'Vacation validée', 'Votre vacation du 06/01 a été validée', 'enseignant/vacations.php', 1, '2026-01-07 10:00:00'),
(4, 'success', 'Paiement effectué', 'Votre paiement de Janvier 2026 (67 500 FCFA) a été effectué', 'enseignant/paiements.php', 1, '2026-02-05 15:00:00'),
(5, 'warning', 'Heures en attente', 'Vos 3h d\'Intégrales sont en attente de validation', 'enseignant/vacations.php', 0, '2026-02-04 09:00:00'),
(7, 'info', 'Activation requise', 'Veuillez activer votre compte en définissant un mot de passe', NULL, 0, '2026-01-10 08:00:00');

-- Logs d'activité
INSERT INTO `activity_logs` (`user_id`, `action`, `description`, `ip_address`, `created_at`) VALUES
(1, 'connexion', 'Connexion réussie', '127.0.0.1', '2026-03-07 08:00:00'),
(1, 'validation', 'Validation de 3 vacations pour KONE Amadou', '127.0.0.1', '2026-01-07 10:00:00'),
(3, 'paiement', 'Paiement de 67 500 FCFA effectué pour KONE Amadou', '127.0.0.1', '2026-02-05 14:00:00'),
(4, 'vacation', 'Déclaration de vacation: PHP et MySQL (4h)', '127.0.0.1', '2026-03-06 12:00:00');

COMMIT;
