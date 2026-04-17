-- --------------------------------------------------------
-- MISE À JOUR BASE DE DONNÉES : ESPACE ENSEIGNANT V2
-- --------------------------------------------------------

-- 1. Ajout du compte rendu pour les vacations
ALTER TABLE vacations 
ADD COLUMN compte_rendu TEXT DEFAULT NULL;

-- 2. Création de la table pour les demandes spéciales
CREATE TABLE IF NOT EXISTS demandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL COMMENT 'absence, report, indisponibilite',
    message TEXT NOT NULL,
    statut ENUM('en_attente', 'validee', 'refusee') DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
