<?php
/**
 * Déconnexion
 * IUA Vacations v2.0
 */
session_start();

// Logger la déconnexion si connecté
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/config/database.php';
    logActivity($_SESSION['user_id'], 'deconnexion', 'Déconnexion');
}

session_destroy();
header('Location: login.php');
exit;
