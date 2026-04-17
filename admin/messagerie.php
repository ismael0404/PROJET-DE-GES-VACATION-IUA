<?php
/**
 * Messagerie interne (partagée par tous les rôles)
 * IUA Vacations v2.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Messagerie';
$currentPage = 'messagerie';

// Envoyer un message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $destId = intval($_POST['destinataire_id']);
    $sujet = cleanInput($_POST['sujet']);
    $contenu = trim($_POST['contenu'] ?? '');
    if ($destId > 0 && !empty($sujet) && !empty($contenu)) {
        executeQuery("INSERT INTO messages (expediteur_id, destinataire_id, sujet, contenu) VALUES (?, ?, ?, ?)",
            [$currentUser['id'], $destId, $sujet, $contenu]);
        createNotification($destId, 'info', 'Nouveau message', "Message de {$currentUser['prenom']} {$currentUser['nom']}: $sujet", $currentUser['role'] . '/messagerie.php');
        setFlashMessage('success', 'Message envoyé !');
        header('Location: ' . BASE_URL . 'admin/messagerie.php');
        exit;
    }
}

// Messages reçus
$inbox = executeQuery("
    SELECT m.*, u.nom AS exp_nom, u.prenom AS exp_prenom, u.role AS exp_role
    FROM messages m
    JOIN users u ON m.expediteur_id = u.id
    WHERE m.destinataire_id = ? AND m.archived_by_receiver = 0
    ORDER BY m.created_at DESC
", [$currentUser['id']])->fetchAll();

// Messages envoyés
$sent = executeQuery("
    SELECT m.*, u.nom AS dest_nom, u.prenom AS dest_prenom, u.role AS dest_role
    FROM messages m
    JOIN users u ON m.destinataire_id = u.id
    WHERE m.expediteur_id = ? AND m.archived_by_sender = 0
    ORDER BY m.created_at DESC
", [$currentUser['id']])->fetchAll();

// Message sélectionné
$selectedMsg = null;
if (isset($_GET['id'])) {
    $msgId = intval($_GET['id']);
    $selectedMsg = executeQuery("
        SELECT m.*, 
               exp.nom AS exp_nom, exp.prenom AS exp_prenom, exp.role AS exp_role,
               dest.nom AS dest_nom, dest.prenom AS dest_prenom, dest.role AS dest_role
        FROM messages m
        JOIN users exp ON m.expediteur_id = exp.id
        JOIN users dest ON m.destinataire_id = dest.id
        WHERE m.id = ? AND (m.expediteur_id = ? OR m.destinataire_id = ?)
    ", [$msgId, $currentUser['id'], $currentUser['id']])->fetch();
    
    if ($selectedMsg && $selectedMsg['destinataire_id'] == $currentUser['id'] && !$selectedMsg['lu']) {
        executeQuery("UPDATE messages SET lu = 1, lu_at = NOW() WHERE id = ?", [$msgId]);
        $selectedMsg['lu'] = 1;
    }
}

$allUsers = executeQuery("SELECT id, nom, prenom, role FROM users WHERE id != ? AND statut = 'actif' ORDER BY role, nom", [$currentUser['id']])->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-envelope" style="color:var(--primary);margin-right:10px;"></i>Messagerie</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Messagerie</p>
    </div>
    <button class="btn btn-primary" data-modal="modalNewMessage"><i class="fas fa-pen"></i> Nouveau message</button>
</div>

<div class="messaging-layout">
    <!-- Sidebar messages -->
    <div class="msg-sidebar">
        <div class="msg-sidebar-header">
            <h3>Boîte de réception</h3>
            <span class="badge primary"><?= count(array_filter($inbox, fn($m) => !$m['lu'])) ?> non lu(s)</span>
        </div>
        <div class="msg-list">
            <?php if (empty($inbox)): ?>
            <div style="text-align:center;padding:40px 20px;color:var(--text-muted);">
                <i class="fas fa-inbox" style="font-size:32px;margin-bottom:8px;display:block;opacity:0.3;"></i>
                <p>Aucun message</p>
            </div>
            <?php else: foreach ($inbox as $m): ?>
            <a href="?id=<?= $m['id'] ?>" class="msg-item <?= !$m['lu'] ? 'unread' : '' ?> <?= ($selectedMsg && $selectedMsg['id'] == $m['id']) ? 'active' : '' ?>">
                <div class="msg-item-avatar" style="background:<?= getRoleColor($m['exp_role']) ?>">
                    <?= strtoupper(substr($m['exp_prenom'], 0, 1) . substr($m['exp_nom'], 0, 1)) ?>
                </div>
                <div class="msg-item-content">
                    <div class="msg-item-header">
                        <span class="msg-item-name"><?= htmlspecialchars($m['exp_prenom'] . ' ' . $m['exp_nom']) ?></span>
                        <span class="msg-item-time"><?= timeAgo($m['created_at']) ?></span>
                    </div>
                    <div class="msg-item-subject"><?= htmlspecialchars($m['sujet']) ?></div>
                </div>
            </a>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- Contenu du message -->
    <div class="msg-content <?= $selectedMsg ? 'active' : '' ?>">
        <?php if ($selectedMsg): ?>
        <div class="msg-content-header">
            <div>
                <h3 style="font-size:16px;font-weight:700;"><?= htmlspecialchars($selectedMsg['sujet']) ?></h3>
                <span style="font-size:12px;color:var(--text-muted);"><?= formatDate($selectedMsg['created_at'], 'd/m/Y H:i') ?></span>
            </div>
        </div>
        <div class="msg-content-body">
            <div class="msg-bubble">
                <div class="msg-bubble-header">
                    <span class="msg-bubble-sender">
                        <?= htmlspecialchars($selectedMsg['exp_prenom'] . ' ' . $selectedMsg['exp_nom']) ?>
                        <span class="badge" style="margin-left:6px;background:<?= getRoleColor($selectedMsg['exp_role']) ?>15;color:<?= getRoleColor($selectedMsg['exp_role']) ?>;font-size:10px;"><?= getRoleLabel($selectedMsg['exp_role']) ?></span>
                    </span>
                    <span class="msg-bubble-date"><?= formatDate($selectedMsg['created_at'], 'd/m/Y à H:i') ?></span>
                </div>
                <div class="msg-bubble-body"><?= nl2br(htmlspecialchars($selectedMsg['contenu'])) ?></div>
            </div>
        </div>
        <?php else: ?>
        <div class="msg-empty">
            <i class="fas fa-envelope-open-text"></i>
            <p>Sélectionnez un message pour le lire</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal nouveau message -->
<div class="modal-overlay" id="modalNewMessage">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-pen" style="color:var(--primary);margin-right:8px;"></i> Nouveau message</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="send_message" value="1">
            <div class="modal-body">
                <div class="form-group">
                    <label>Destinataire <span class="required">*</span></label>
                    <select name="destinataire_id" class="form-control" required>
                        <option value="">— Sélectionner —</option>
                        <?php foreach ($allUsers as $u): ?>
                        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?> (<?= getRoleLabel($u['role']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Sujet <span class="required">*</span></label>
                    <input type="text" name="sujet" class="form-control" required placeholder="Objet du message">
                </div>
                <div class="form-group">
                    <label>Message <span class="required">*</span></label>
                    <textarea name="contenu" class="form-control" rows="6" required placeholder="Écrivez votre message..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Envoyer</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
