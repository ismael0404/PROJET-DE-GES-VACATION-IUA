<?php
/**
 * API Validation des vacations
 * IUA Vacations v3.0
 */
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'validate_all') {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$userId = $_SESSION['user_id'];

// Bulk validate all
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'validate_all') {
    $vacations = executeQuery("SELECT v.id, v.enseignant_id, e.prenom, e.nom FROM vacations v JOIN enseignants e ON v.enseignant_id = e.id WHERE v.validation_statut = 'en_attente'")->fetchAll();
    
    executeQuery("UPDATE vacations SET validation_statut = 'validee', workflow_statut = 'valide_admin', validated_by = ?, validated_at = NOW() WHERE validation_statut = 'en_attente'", [$userId]);
    
    // Notifier les enseignants + recalculer scores
    $notified = [];
    foreach ($vacations as $v) {
        if (!in_array($v['enseignant_id'], $notified)) {
            $ensUser = executeQuery("SELECT id FROM users WHERE enseignant_id = ? AND statut = 'actif'", [$v['enseignant_id']])->fetch();
            if ($ensUser) {
                createNotification($ensUser['id'], 'success', 'Vacations validées', 'Vos vacations ont été validées par l\'administration', 'enseignant/vacations.php');
            }
            calculateEnseignantScore($v['enseignant_id']);
            $notified[] = $v['enseignant_id'];
        }
    }
    
    logActivityV3($userId, 'validation_masse', count($vacations) . ' vacations validées en masse', 'vacation', null);
    setFlashMessage('success', count($vacations) . ' vacation(s) validée(s) avec succès.');
    header('Location: ' . BASE_URL . 'admin/validation.php');
    exit;
}

// Single validation (AJAX)
header('Content-Type: application/json');

$vacationId = intval($_POST['id'] ?? 0);
$statut = cleanInput($_POST['statut'] ?? '');
$commentaire = trim($_POST['commentaire'] ?? '');

if ($vacationId <= 0 || !in_array($statut, ['validee', 'refusee'])) {
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
    exit;
}

try {
    $workflowStatut = $statut === 'validee' ? 'valide_admin' : 'brouillon';
    
    executeQuery(
        "UPDATE vacations SET validation_statut = ?, workflow_statut = ?, validated_by = ?, validated_at = NOW(), commentaire_validation = ? WHERE id = ?",
        [$statut, $workflowStatut, $userId, $commentaire ?: null, $vacationId]
    );
    
    // Notifier l'enseignant + recalculer score
    $vacation = executeQuery("SELECT v.enseignant_id, v.date_vacation, v.duree_heures FROM vacations v WHERE v.id = ?", [$vacationId])->fetch();
    if ($vacation) {
        $ensUser = executeQuery("SELECT id FROM users WHERE enseignant_id = ? AND statut = 'actif'", [$vacation['enseignant_id']])->fetch();
        if ($ensUser) {
            $type = $statut === 'validee' ? 'success' : 'warning';
            $titre = $statut === 'validee' ? 'Vacation validée' : 'Vacation refusée';
            $contenu = "Votre vacation du " . formatDate($vacation['date_vacation']) . " ({$vacation['duree_heures']}h) a été " . ($statut === 'validee' ? 'validée' : 'refusée');
            if ($commentaire) $contenu .= ". Commentaire: $commentaire";
            createNotification($ensUser['id'], $type, $titre, $contenu, 'enseignant/vacations.php');
        }
        calculateEnseignantScore($vacation['enseignant_id']);
    }
    
    $label = $statut === 'validee' ? 'validée' : 'refusée';
    logActivityV3($userId, 'validation', "Vacation #$vacationId $label", 'vacation', $vacationId);
    
    echo json_encode(['success' => true, 'message' => "Vacation $label avec succès"]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
