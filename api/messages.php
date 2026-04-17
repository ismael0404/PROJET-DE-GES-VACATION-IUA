<?php
/**
 * API Messages — Threads & Replies
 * IUA Vacations v3.0
 */
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'reply':
        $threadId = intval($_POST['thread_id'] ?? 0);
        $contenu = trim($_POST['contenu'] ?? '');

        if ($threadId <= 0 || empty($contenu)) {
            echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
            exit;
        }

        // Get original message to find the other participant
        $original = executeQuery("SELECT * FROM messages WHERE thread_id = ? ORDER BY created_at ASC LIMIT 1", [$threadId])->fetch();
        if (!$original) {
            echo json_encode(['success' => false, 'message' => 'Thread introuvable']);
            exit;
        }

        // Determine recipient
        $destId = ($original['expediteur_id'] == $userId) ? $original['destinataire_id'] : $original['expediteur_id'];

        executeQuery(
            "INSERT INTO messages (thread_id, parent_id, expediteur_id, destinataire_id, sujet, contenu) VALUES (?, ?, ?, ?, ?, ?)",
            [$threadId, $threadId, $userId, $destId, $original['sujet'], $contenu]
        );

        // Notify
        $sender = executeQuery("SELECT prenom, nom FROM users WHERE id = ?", [$userId])->fetch();
        createNotification($destId, 'info', 'Nouveau message',
            "Réponse de {$sender['prenom']} {$sender['nom']}: " . mb_substr($original['sujet'], 0, 50),
            $_SESSION['user_role'] . '/messagerie.php?id=' . $threadId);

        echo json_encode(['success' => true, 'message' => 'Réponse envoyée']);
        break;

    case 'thread':
        $threadId = intval($_GET['thread_id'] ?? 0);
        if ($threadId <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID invalide']);
            exit;
        }

        $messages = executeQuery("
            SELECT m.*, u.nom, u.prenom, u.role
            FROM messages m
            JOIN users u ON m.expediteur_id = u.id
            WHERE m.thread_id = ?
            ORDER BY m.created_at ASC
        ", [$threadId])->fetchAll();

        // Mark as read
        executeQuery("UPDATE messages SET lu = 1, lu_at = NOW() WHERE thread_id = ? AND destinataire_id = ? AND lu = 0",
            [$threadId, $userId]);

        echo json_encode(['success' => true, 'data' => $messages]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action inconnue']);
}
