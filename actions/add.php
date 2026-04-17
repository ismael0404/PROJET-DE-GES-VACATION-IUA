<?php
/**
 * Action : Ajouter un enregistrement
 * IUA Vacations - Institut Universitaire d'Abidjan
 * 
 * Gère l'ajout de tous les types d'entités via POST
 */
session_start();
require_once __DIR__ . '/../config/database.php';

// Vérification d'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}
$userId = $_SESSION['user_id'];

// Vérification de la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'admin/dashboard.php');
    exit;
}

$type = cleanInput($_POST['type'] ?? '');

try {
    switch ($type) {
        // ==========================================
        // AJOUTER UN ENSEIGNANT
        // ==========================================
        case 'enseignant':
            $nom          = cleanInput($_POST['nom']);
            $prenom       = cleanInput($_POST['prenom']);
            $email        = cleanInput($_POST['email']);
            $telephone    = cleanInput($_POST['telephone'] ?? '');
            $specialite   = cleanInput($_POST['specialite'] ?? '');
            $taux_horaire = floatval($_POST['taux_horaire'] ?? 5000);

            executeQuery(
                "INSERT INTO enseignants (nom, prenom, email, telephone, specialite, taux_horaire) VALUES (?, ?, ?, ?, ?, ?)",
                [$nom, $prenom, $email, $telephone, $specialite, $taux_horaire]
            );

            logActivity($userId, 'ajout_enseignant', "Enseignant ajouté: $prenom $nom");
            setFlashMessage('success', "L'enseignant $prenom $nom a été ajouté avec succès.");
            header('Location: ' . BASE_URL . 'admin/enseignants.php');
            break;

        // ==========================================
        // AJOUTER UN COURS
        // ==========================================
        case 'cours':
            $code_cours     = cleanInput($_POST['code_cours']);
            $intitule       = cleanInput($_POST['intitule']);
            $description    = cleanInput($_POST['description'] ?? '');
            $volume_horaire = intval($_POST['volume_horaire'] ?? 0);
            $coefficient    = intval($_POST['coefficient'] ?? 1);
            $niveau         = cleanInput($_POST['niveau'] ?? '');
            $filiere        = cleanInput($_POST['filiere'] ?? '');
            $enseignant_id  = !empty($_POST['enseignant_id']) ? intval($_POST['enseignant_id']) : null;

            executeQuery(
                "INSERT INTO cours (code_cours, intitule, description, volume_horaire, coefficient, niveau, filiere, enseignant_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [$code_cours, $intitule, $description, $volume_horaire, $coefficient, $niveau, $filiere, $enseignant_id]
            );

            setFlashMessage('success', "Le cours $intitule a été ajouté avec succès.");
            header('Location: ' . BASE_URL . 'admin/cours.php');
            break;

        // ==========================================
        // AJOUTER UNE VACATION
        // ==========================================
        case 'vacation':
            $enseignant_id = intval($_POST['enseignant_id']);
            $cours_id      = intval($_POST['cours_id']);
            $date_vacation = cleanInput($_POST['date_vacation']);
            $heure_debut   = cleanInput($_POST['heure_debut']);
            $heure_fin     = cleanInput($_POST['heure_fin']);
            $duree_heures  = floatval($_POST['duree_heures']);
            $description   = cleanInput($_POST['description'] ?? '');

            // Vérification des conflits d'horaire (Planification Intelligente)
            $conflit = executeQuery("
                SELECT id, heure_debut, heure_fin FROM vacations 
                WHERE enseignant_id = ? AND date_vacation = ? 
                AND (heure_debut < ? AND heure_fin > ?)
            ", [$enseignant_id, $date_vacation, $heure_fin, $heure_debut])->fetch();

            if ($conflit) {
                setFlashMessage('error', "Conflit d'horaire : L'enseignant a déjà une vacation de " . substr($conflit['heure_debut'], 0, 5) . " à " . substr($conflit['heure_fin'], 0, 5) . " à cette date.");
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit;
            }

            // Récupérer le taux horaire de l'enseignant
            $ens = executeQuery("SELECT taux_horaire FROM enseignants WHERE id = ?", [$enseignant_id])->fetch();
            $calc = calculateVacationAmounts($duree_heures, $ens['taux_horaire'] ?? 5000);

            executeQuery(
                "INSERT INTO vacations (enseignant_id, cours_id, date_vacation, heure_debut, heure_fin, duree_heures, heures_normales, heures_supplementaires, taux_horaire, taux_horaire_sup, montant_total, description, workflow_statut) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'termine')",
                [$enseignant_id, $cours_id, $date_vacation, $heure_debut, $heure_fin, $duree_heures, $calc['heures_normales'], $calc['heures_supplementaires'], $calc['taux_horaire'], $calc['taux_horaire_sup'], $calc['montant_total'], $description]
            );

            logActivityV3($userId, 'vacation', "Vacation ajoutée: {$duree_heures}h le $date_vacation", 'vacation', lastInsertId());
            setFlashMessage('success', "La vacation a été enregistrée avec succès.");
            header('Location: ' . BASE_URL . 'admin/vacations.php');
            break;

        // ==========================================
        // AJOUTER UN CRÉNEAU D'EMPLOI DU TEMPS
        // ==========================================
        case 'emploi_temps':
            $enseignant_id    = intval($_POST['enseignant_id']);
            $cours_id         = intval($_POST['cours_id']);
            $jour             = cleanInput($_POST['jour']);
            $heure_debut      = cleanInput($_POST['heure_debut']);
            $heure_fin        = cleanInput($_POST['heure_fin']);
            $salle            = cleanInput($_POST['salle'] ?? '');
            $semestre         = cleanInput($_POST['semestre'] ?? '');
            $annee_academique = cleanInput($_POST['annee_academique'] ?? '');

            executeQuery(
                "INSERT INTO emplois_du_temps (enseignant_id, cours_id, jour, heure_debut, heure_fin, salle, semestre, annee_academique) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [$enseignant_id, $cours_id, $jour, $heure_debut, $heure_fin, $salle, $semestre, $annee_academique]
            );

            setFlashMessage('success', "Le créneau a été ajouté avec succès.");
            header('Location: ' . BASE_URL . 'admin/emplois_temps.php');
            break;

        // ==========================================
        // AJOUTER UN PAIEMENT
        // ==========================================
        case 'paiement':
            $enseignant_id = intval($_POST['enseignant_id']);
            $mois          = cleanInput($_POST['mois']);
            $annee         = intval($_POST['annee']);
            $total_heures  = floatval($_POST['total_heures']);
            $total_heures_sup = floatval($_POST['total_heures_sup'] ?? 0);
            $taux_horaire  = floatval($_POST['taux_horaire']);
            $taux_horaire_sup = round($taux_horaire * TAUX_SUP_MULTIPLICATEUR, 2);
            $montant_total = floatval($_POST['montant_total'] ?? 0);
            $statut        = cleanInput($_POST['statut'] ?? 'en_attente');
            $date_paiement = !empty($_POST['date_paiement']) ? cleanInput($_POST['date_paiement']) : null;
            $reference     = cleanInput($_POST['reference'] ?? '');
            $mode_paiement = cleanInput($_POST['mode_paiement'] ?? 'virement');

            if ($montant_total == 0) {
                $montant_total = ($total_heures * $taux_horaire) + ($total_heures_sup * $taux_horaire_sup);
            }

            executeQuery(
                "INSERT INTO paiements (enseignant_id, mois, annee, total_heures, total_heures_sup, taux_horaire, taux_horaire_sup, montant_total, statut, date_paiement, reference, mode_paiement) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$enseignant_id, $mois, $annee, $total_heures, $total_heures_sup, $taux_horaire, $taux_horaire_sup, $montant_total, $statut, $date_paiement, $reference, $mode_paiement]
            );

            logActivityV3($userId, 'ajout_paiement', "Paiement de " . formatMontant($montant_total) . " enregistré", 'paiement', lastInsertId());
            setFlashMessage('success', "Le paiement de " . number_format($montant_total, 0, ',', ' ') . " FCFA a été enregistré.");
            $redirect = $_SERVER['HTTP_REFERER'] ?? BASE_URL . 'admin/paiements.php';
            header('Location: ' . $redirect);
            break;

        default:
            setFlashMessage('error', 'Type d\'ajout non reconnu.');
            header('Location: ' . BASE_URL . 'admin/dashboard.php');
            break;
    }
} catch (PDOException $e) {
    // Gestion des erreurs de contrainte (email unique, etc.)
    if ($e->getCode() == '23000') {
        setFlashMessage('error', 'Erreur : un enregistrement avec ces données existe déjà (doublon détecté).');
    } else {
        setFlashMessage('error', 'Erreur lors de l\'ajout : ' . $e->getMessage());
    }
    header('Location: ' . $_SERVER['HTTP_REFERER'] ?? BASE_URL . 'admin/dashboard.php');
}
exit;
