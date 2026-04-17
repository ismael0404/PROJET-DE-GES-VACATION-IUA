<?php
/**
 * Action : Supprimer un enregistrement
 * IUA Vacations - Institut Universitaire d'Abidjan
 * 
 * Gère la suppression de tous les types d'entités via GET
 */
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$type = cleanInput($_GET['type'] ?? '');
$id   = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlashMessage('error', 'ID invalide.');
    header('Location: ' . BASE_URL . 'admin/dashboard.php');
    exit;
}

try {
    switch ($type) {
        case 'enseignant':
            executeQuery("DELETE FROM enseignants WHERE id = ?", [$id]);
            setFlashMessage('success', "L'enseignant a été supprimé.");
            header('Location: ' . BASE_URL . 'admin/enseignants.php');
            break;

        case 'cours':
            executeQuery("DELETE FROM cours WHERE id = ?", [$id]);
            setFlashMessage('success', "Le cours a été supprimé.");
            header('Location: ' . BASE_URL . 'admin/cours.php');
            break;

        case 'vacation':
            executeQuery("DELETE FROM vacations WHERE id = ?", [$id]);
            setFlashMessage('success', "La vacation a été supprimée.");
            header('Location: ' . BASE_URL . 'admin/vacations.php');
            break;

        case 'emploi_temps':
            executeQuery("DELETE FROM emplois_du_temps WHERE id = ?", [$id]);
            setFlashMessage('success', "Le créneau a été supprimé.");
            header('Location: ' . BASE_URL . 'admin/emplois_temps.php');
            break;

        case 'paiement':
            executeQuery("DELETE FROM paiements WHERE id = ?", [$id]);
            setFlashMessage('success', "Le paiement a été supprimé.");
            header('Location: ' . BASE_URL . 'admin/paiements.php');
            break;

        default:
            setFlashMessage('error', 'Type de suppression non reconnu.');
            header('Location: ' . BASE_URL . 'admin/dashboard.php');
            break;
    }
} catch (PDOException $e) {
    // Contraintes de clé étrangère
    if ($e->getCode() == '23000') {
        setFlashMessage('error', 'Impossible de supprimer : cet élément est lié à d\'autres données.');
    } else {
        setFlashMessage('error', 'Erreur lors de la suppression : ' . $e->getMessage());
    }
    header('Location: ' . $_SERVER['HTTP_REFERER'] ?? BASE_URL . 'admin/dashboard.php');
}
exit;
