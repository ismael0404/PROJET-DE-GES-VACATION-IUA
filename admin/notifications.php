<?php
/**
 * Notifications (Admin)
 * IUA Vacations v2.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Notifications';
$currentPage = 'notifications';

// Marquer tout comme lu
if (isset($_GET['mark_all'])) {
    executeQuery("UPDATE notifications SET lu = 1 WHERE user_id = ?", [$currentUser['id']]);
    setFlashMessage('success', 'Toutes les notifications ont été marquées comme lues.');
    header('Location: ' . BASE_URL . 'admin/notifications.php');
    exit;
}

$notifications = executeQuery("
    SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50
", [$currentUser['id']])->fetchAll();

$unread = count(array_filter($notifications, fn($n) => !$n['lu']));

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-bell" style="color:var(--primary);margin-right:10px;"></i>Notifications</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Notifications</p>
    </div>
    <?php if ($unread > 0): ?>
    <a href="?mark_all=1" class="btn btn-outline"><i class="fas fa-check-double"></i> Tout marquer comme lu</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Toutes les notifications (<?= $unread ?> non lue<?= $unread > 1 ? 's' : '' ?>)</h2>
    </div>
    <div class="card-body no-padding">
        <?php if (empty($notifications)): ?>
        <div class="empty-state">
            <i class="fas fa-bell-slash"></i>
            <h3>Aucune notification</h3>
            <p>Vous n'avez aucune notification pour le moment.</p>
        </div>
        <?php else: ?>
        <?php foreach ($notifications as $n): ?>
        <a href="<?= !empty($n['lien']) ? BASE_URL . $n['lien'] : '#' ?>" 
           class="notif-item <?= $n['lu'] ? '' : 'unread' ?>" style="display:flex;padding:18px 24px;border-bottom:1px solid var(--border-light);text-decoration:none;" data-notif-id="<?= $n['id'] ?>">
            <div class="notif-icon <?= $n['type'] ?>" style="margin-right:14px;">
                <i class="fas fa-<?= $n['type'] === 'success' ? 'check' : ($n['type'] === 'warning' ? 'exclamation' : ($n['type'] === 'error' ? 'times' : 'info')) ?>"></i>
            </div>
            <div style="flex:1;">
                <p style="font-weight:<?= $n['lu'] ? '500' : '700' ?>;font-size:14px;color:var(--text);margin-bottom:4px;"><?= htmlspecialchars($n['titre']) ?></p>
                <?php if ($n['contenu']): ?>
                <p style="font-size:13px;color:var(--text-secondary);margin-bottom:4px;"><?= htmlspecialchars($n['contenu']) ?></p>
                <?php endif; ?>
                <span style="font-size:12px;color:var(--text-muted);"><?= timeAgo($n['created_at']) ?></span>
            </div>
            <?php if (!$n['lu']): ?>
            <div style="width:8px;height:8px;border-radius:50%;background:var(--primary);flex-shrink:0;margin-top:6px;"></div>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
