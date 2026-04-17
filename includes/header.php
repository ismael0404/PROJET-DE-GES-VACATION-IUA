<?php
/**
 * Header / Navbar Multi-rôle
 * IUA Vacations v3.0
 */
if (!isset($pageTitle)) $pageTitle = 'Dashboard';
$flash = getFlashMessage();

// Compteurs pour la navbar
$unreadNotifs = countUnreadNotifications($currentUser['id']);
$unreadMsgs = countUnreadMessages($currentUser['id']);

// Dernières notifications (5 max)
$recentNotifs = executeQuery(
    "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5",
    [$currentUser['id']]
)->fetchAll();

// Icônes par type de notification
$notifIcons = [
    'success' => 'fa-check-circle',
    'warning' => 'fa-exclamation-triangle',
    'error'   => 'fa-times-circle',
    'info'    => 'fa-info-circle',
    'validation' => 'fa-check-double',
    'paiement'   => 'fa-money-bill-wave',
    'message'    => 'fa-envelope'
];
?>
<!DOCTYPE html>
<html lang="fr" data-theme="">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="IUA Vacations - Système de gestion des vacations universitaires">
    <title><?= htmlspecialchars($pageTitle) ?> — IUA Vacations</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <script>
        // Restore theme before render to prevent flash
        (function(){var t=localStorage.getItem('iua_theme');if(t)document.documentElement.setAttribute('data-theme',t);})();
    </script>
    <?php if (isset($extraCss)): ?>
    <style><?= $extraCss ?></style>
    <?php endif; ?>
</head>
<body>
<div class="app-wrapper">

<?php include __DIR__ . '/sidebar.php'; ?>

<div class="main-content" id="mainContent">
    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-left">
            <button class="toggle-btn" id="toggleSidebar" title="Toggle menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-info">
                <span class="page-title"><?= htmlspecialchars($pageTitle) ?></span>
                <span class="role-indicator" style="background:<?= getRoleColor($currentUser['role']) ?>15; color:<?= getRoleColor($currentUser['role']) ?>">
                    <?= getRoleLabel($currentUser['role']) ?>
                </span>
            </div>
        </div>
        <div class="navbar-right">
            <!-- Theme Toggle -->
            <button class="theme-toggle" id="themeToggle" title="Mode sombre / clair">
                <i class="fas fa-moon"></i>
                <i class="fas fa-sun"></i>
            </button>

            <!-- Messages -->
            <a href="<?= BASE_URL . $currentUser['role'] ?>/messagerie.php" class="nav-btn" title="Messages" id="navMessages">
                <i class="fas fa-envelope"></i>
                <?php if ($unreadMsgs > 0): ?>
                <span class="nav-badge" id="msgBadge"><?= $unreadMsgs > 9 ? '9+' : $unreadMsgs ?></span>
                <?php endif; ?>
            </a>

            <!-- Notifications dropdown -->
            <div class="nav-dropdown" id="notifDropdown">
                <button class="nav-btn" title="Notifications" id="navNotifBtn">
                    <i class="fas fa-bell"></i>
                    <?php if ($unreadNotifs > 0): ?>
                    <span class="nav-badge" id="notifBadge"><?= $unreadNotifs > 9 ? '9+' : $unreadNotifs ?></span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu notif-dropdown" id="notifMenu">
                    <div class="dropdown-header">
                        <h4>Notifications</h4>
                        <?php if ($unreadNotifs > 0): ?>
                        <a href="<?= BASE_URL ?>api/notifications.php?action=mark_all_read" class="mark-all-read">Tout marquer lu</a>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-body" id="notifList">
                        <?php if (empty($recentNotifs)): ?>
                        <div class="dropdown-empty">
                            <i class="fas fa-bell-slash"></i>
                            <p>Aucune notification</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($recentNotifs as $notif): ?>
                        <?php
                            $nIcon = $notifIcons[$notif['type']] ?? 'fa-info-circle';
                            // Try to match specific notification types from title
                            if (stripos($notif['titre'], 'valid') !== false) $nIcon = 'fa-check-double';
                            elseif (stripos($notif['titre'], 'paiement') !== false || stripos($notif['titre'], 'payé') !== false) $nIcon = 'fa-money-bill-wave';
                            elseif (stripos($notif['titre'], 'message') !== false) $nIcon = 'fa-envelope';
                        ?>
                        <a href="<?= !empty($notif['lien']) ? BASE_URL . $notif['lien'] : '#' ?>" 
                           class="notif-item <?= $notif['lu'] ? '' : 'unread' ?>"
                           data-notif-id="<?= $notif['id'] ?>">
                            <div class="notif-icon <?= $notif['type'] ?>">
                                <i class="fas <?= $nIcon ?>"></i>
                            </div>
                            <div class="notif-content">
                                <p class="notif-title"><?= htmlspecialchars($notif['titre']) ?></p>
                                <span class="notif-time"><?= timeAgo($notif['created_at']) ?></span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-footer">
                        <a href="<?= BASE_URL . $currentUser['role'] ?>/notifications.php">Voir toutes les notifications</a>
                    </div>
                </div>
            </div>

            <!-- User dropdown -->
            <div class="nav-dropdown" id="userDropdown">
                <button class="nav-btn user-btn" id="navUserBtn">
                    <div class="user-avatar-sm" style="background:<?= getRoleColor($currentUser['role']) ?>">
                        <?= strtoupper(substr($currentUser['prenom'], 0, 1) . substr($currentUser['nom'], 0, 1)) ?>
                    </div>
                    <span class="user-name-nav"><?= htmlspecialchars($currentUser['prenom']) ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-menu user-dropdown" id="userMenu">
                    <div class="dropdown-user-info">
                        <div class="user-avatar-md" style="background:<?= getRoleColor($currentUser['role']) ?>">
                            <?= strtoupper(substr($currentUser['prenom'], 0, 1) . substr($currentUser['nom'], 0, 1)) ?>
                        </div>
                        <div>
                            <strong><?= htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']) ?></strong>
                            <span><?= getRoleLabel($currentUser['role']) ?></span>
                        </div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <?php if ($currentUser['role'] === 'enseignant'): ?>
                    <a href="<?= BASE_URL ?>enseignant/profil.php" class="dropdown-item">
                        <i class="fas fa-user"></i> Mon profil
                    </a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL . $currentUser['role'] ?>/messagerie.php" class="dropdown-item">
                        <i class="fas fa-envelope"></i> Messages
                        <?php if ($unreadMsgs > 0): ?><span class="badge-inline"><?= $unreadMsgs ?></span><?php endif; ?>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?= BASE_URL ?>logout.php" class="dropdown-item text-danger">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Contenu de la page -->
    <div class="page-content">

    <?php if ($flash): ?>
        <div id="flashMessage" data-type="<?= $flash['type'] ?>" data-message="<?= htmlspecialchars($flash['message']) ?>"></div>
    <?php endif; ?>
