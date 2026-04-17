<?php
/**
 * API Notifications
 * IUA Vacations v2.0
 */
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'counts':
        $notifs = countUnreadNotifications($userId);
        $msgs = countUnreadMessages($userId);
        echo json_encode(['success' => true, 'notifications' => $notifs, 'messages' => $msgs]);
        break;
        
    case 'list':
        $notifications = executeQuery(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20",
            [$userId]
        )->fetchAll();
        echo json_encode(['success' => true, 'data' => $notifications]);
        break;
        
    case 'mark_read':
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            executeQuery("UPDATE notifications SET lu = 1 WHERE id = ? AND user_id = ?", [$id, $userId]);
        }
        echo json_encode(['success' => true]);
        break;
        
    case 'mark_all_read':
        executeQuery("UPDATE notifications SET lu = 1 WHERE user_id = ?", [$userId]);
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $role = $_SESSION['user_role'];
            header('Location: ' . BASE_URL . $role . '/notifications.php');
            exit;
        }
        echo json_encode(['success' => true]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Action inconnue']);
}
