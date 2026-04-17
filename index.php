<?php
/**
 * Index — Point d'entrée
 * IUA Vacations v2.0
 * Redirige l'utilisateur selon son rôle ou vers le login
 */
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . getDashboardUrl($_SESSION['user_role']));
} else {
    header('Location: login.php');
}
exit;
