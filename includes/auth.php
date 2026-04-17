<?php
/**
 * Garde d'authentification multi-rôle
 * IUA Vacations - Institut Universitaire d'Abidjan
 * Version 2.0
 * 
 * Ce fichier doit être inclus en haut de chaque page protégée.
 * Il vérifie que l'utilisateur est connecté et construit $currentUser.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME']) . '/../login.php');
    exit;
}

// Construire les infos utilisateur courantes
$currentUser = [
    'id'             => $_SESSION['user_id'],
    'nom'            => $_SESSION['user_nom'] ?? '',
    'prenom'         => $_SESSION['user_prenom'] ?? 'Utilisateur',
    'email'          => $_SESSION['user_email'] ?? '',
    'role'           => $_SESSION['user_role'] ?? 'enseignant',
    'enseignant_id'  => $_SESSION['user_enseignant_id'] ?? null,
    'avatar'         => $_SESSION['user_avatar'] ?? null
];

// Compatibilité rétroactive pour les pages admin existantes
$currentAdmin = $currentUser;

/**
 * Vérifier qu'un utilisateur a le rôle requis
 * Utilisation : requireRole(['admin']) ou requireRole(['admin', 'comptable'])
 */
function requireRole($allowedRoles) {
    global $currentUser;
    if (!in_array($currentUser['role'], $allowedRoles)) {
        // Rediriger vers le dashboard approprié
        require_once __DIR__ . '/../config/database.php';
        setFlashMessage('error', 'Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        header('Location: ' . getDashboardUrl($currentUser['role']));
        exit;
    }
}
