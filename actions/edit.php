<?php
/**
 * Action : Modifier un enregistrement
 * IUA Vacations - Institut Universitaire d'Abidjan
 * 
 * Gère la modification de tous les types d'entités via POST
 */
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'admin/dashboard.php');
    exit;
}

$type = cleanInput($_POST['type'] ?? '');
$id   = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlashMessage('error', 'ID invalide.');
    header('Location: ' . BASE_URL . 'admin/dashboard.php');
    exit;
}

try {
    switch ($type) {
        // ==========================================
        // MODIFIER UN ENSEIGNANT
        // ==========================================
        case 'enseignant':
            $nom          = cleanInput($_POST['nom']);
            $prenom       = cleanInput($_POST['prenom']);
            $email        = cleanInput($_POST['email']);
            $telephone    = cleanInput($_POST['telephone'] ?? '');
            $specialite   = cleanInput($_POST['specialite'] ?? '');
            $taux_horaire = floatval($_POST['taux_horaire'] ?? 5000);
            $statut       = cleanInput($_POST['statut'] ?? 'actif');

            executeQuery(
                "UPDATE enseignants SET nom = ?, prenom = ?, email = ?, telephone = ?, specialite = ?, taux_horaire = ?, statut = ? WHERE id = ?",
                [$nom, $prenom, $email, $telephone, $specialite, $taux_horaire, $statut, $id]
            );

            setFlashMessage('success', "L'enseignant a été mis à jour avec succès.");
            header('Location: ' . BASE_URL . 'admin/enseignants.php');
            break;

        // ==========================================
        // MODIFIER UN COURS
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
                "UPDATE cours SET code_cours = ?, intitule = ?, description = ?, volume_horaire = ?, coefficient = ?, niveau = ?, filiere = ?, enseignant_id = ? WHERE id = ?",
                [$code_cours, $intitule, $description, $volume_horaire, $coefficient, $niveau, $filiere, $enseignant_id, $id]
            );

            setFlashMessage('success', "Le cours a été mis à jour avec succès.");
            header('Location: ' . BASE_URL . 'admin/cours.php');
            break;

        // ==========================================
        // MODIFIER UNE VACATION
        // ==========================================
        case 'vacation':
            $enseignant_id = intval($_POST['enseignant_id']);
            $cours_id      = intval($_POST['cours_id']);
            $date_vacation = cleanInput($_POST['date_vacation']);
            $heure_debut   = cleanInput($_POST['heure_debut']);
            $heure_fin     = cleanInput($_POST['heure_fin']);
            $duree_heures  = floatval($_POST['duree_heures']);
            $description   = cleanInput($_POST['description'] ?? '');
            $statut        = cleanInput($_POST['statut'] ?? 'effectuee');

            // Vérification des conflits d'horaire (en excluant l'ID courant)
            $conflit = executeQuery("
                SELECT id, heure_debut, heure_fin FROM vacations 
                WHERE enseignant_id = ? AND date_vacation = ? 
                AND (heure_debut < ? AND heure_fin > ?) AND id != ?
            ", [$enseignant_id, $date_vacation, $heure_fin, $heure_debut, $id])->fetch();

            if ($conflit) {
                setFlashMessage('error', "Conflit d'horaire : L'enseignant a déjà une vacation de " . substr($conflit['heure_debut'], 0, 5) . " à " . substr($conflit['heure_fin'], 0, 5) . " à cette date.");
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit;
            }

            $ens = executeQuery("SELECT taux_horaire FROM enseignants WHERE id = ?", [$enseignant_id])->fetch();
            $calc = calculateVacationAmounts($duree_heures, $ens['taux_horaire'] ?? 5000);

            executeQuery(
                "UPDATE vacations SET enseignant_id = ?, cours_id = ?, date_vacation = ?, heure_debut = ?, heure_fin = ?, duree_heures = ?, heures_normales = ?, heures_supplementaires = ?, taux_horaire = ?, taux_horaire_sup = ?, montant_total = ?, description = ?, statut = ? WHERE id = ?",
                [$enseignant_id, $cours_id, $date_vacation, $heure_debut, $heure_fin, $duree_heures, $calc['heures_normales'], $calc['heures_supplementaires'], $calc['taux_horaire'], $calc['taux_horaire_sup'], $calc['montant_total'], $description, $statut, $id]
            );

            logActivityV3($_SESSION['user_id'], 'modification', "Vacation #$id mise à jour", 'vacation', $id);
            setFlashMessage('success', "La vacation a été mise à jour.");
            header('Location: ' . BASE_URL . 'admin/vacations.php');
            break;

        // ==========================================
        // MODIFIER UN CRÉNEAU D'EMPLOI DU TEMPS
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
                "UPDATE emplois_du_temps SET enseignant_id = ?, cours_id = ?, jour = ?, heure_debut = ?, heure_fin = ?, salle = ?, semestre = ?, annee_academique = ? WHERE id = ?",
                [$enseignant_id, $cours_id, $jour, $heure_debut, $heure_fin, $salle, $semestre, $annee_academique, $id]
            );

            setFlashMessage('success', "Le créneau a été mis à jour.");
            header('Location: ' . BASE_URL . 'admin/emplois_temps.php');
            break;

        // ==========================================
        // MODIFIER UN PAIEMENT
        // ==========================================
        case 'paiement':
            $enseignant_id = intval($_POST['enseignant_id']);
            $mois          = cleanInput($_POST['mois']);
            $annee         = intval($_POST['annee']);
            $total_heures  = floatval($_POST['total_heures']);
            $taux_horaire  = floatval($_POST['taux_horaire']);
            $montant_total = floatval($_POST['montant_total'] ?? ($total_heures * $taux_horaire));
            $statut        = cleanInput($_POST['statut'] ?? 'en_attente');
            $date_paiement = !empty($_POST['date_paiement']) ? cleanInput($_POST['date_paiement']) : null;
            $reference     = cleanInput($_POST['reference'] ?? '');
            $mode_paiement = cleanInput($_POST['mode_paiement'] ?? 'virement');

            executeQuery(
                "UPDATE paiements SET enseignant_id = ?, mois = ?, annee = ?, total_heures = ?, taux_horaire = ?, montant_total = ?, statut = ?, date_paiement = ?, reference = ?, mode_paiement = ? WHERE id = ?",
                [$enseignant_id, $mois, $annee, $total_heures, $taux_horaire, $montant_total, $statut, $date_paiement, $reference, $mode_paiement, $id]
            );

            setFlashMessage('success', "Le paiement a été mis à jour.");
            header('Location: ' . BASE_URL . 'admin/paiements.php');
            break;

        default:
            setFlashMessage('error', 'Type de modification non reconnu.');
            header('Location: ' . BASE_URL . 'admin/dashboard.php');
            break;
    }
} catch (PDOException $e) {
    if ($e->getCode() == '23000') {
        setFlashMessage('error', 'Erreur : un enregistrement avec ces données existe déjà.');
    } else {
        setFlashMessage('error', 'Erreur lors de la modification : ' . $e->getMessage());
    }
    header('Location: ' . $_SERVER['HTTP_REFERER'] ?? BASE_URL . 'admin/dashboard.php');
}
exit;
