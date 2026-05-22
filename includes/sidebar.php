<?php
/**
 * Sidebar dynamique multi-rôle
 * IUA Vacations v2.0
 * 
 * Le menu s'adapte automatiquement au rôle de l'utilisateur
 */
if (!isset($currentPage)) $currentPage = 'dashboard';
$role = $currentUser['role'] ?? 'admin';

// Compteurs pour badges
$pendingVacations = 0;
$pendingPayments = 0;
$pendingAccounts = 0;

try {
    if ($role === 'admin') {
        $pendingVacations = countRows('vacations', "validation_statut = 'en_attente'");
        $pendingAccounts = countRows('users', "statut = 'en_attente'");
        $pendingPayments = countRows('paiements', "statut = 'en_attente'");
        $pendingHeuresSup = countRows('heures_supplementaires', "statut = 'en_attente'");
    } elseif ($role === 'comptable') {
        $pendingPayments = countRows('paiements', "statut = 'en_attente'");
    } elseif ($role === 'enseignant' && $currentUser['enseignant_id']) {
        $pendingVacations = countRows('vacations', "enseignant_id = ? AND validation_statut = 'en_attente'", [$currentUser['enseignant_id']]);
    }
} catch (Exception $e) {}
?>
<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <img src="<?= BASE_URL ?>assets/image/logo.jfif" alt="IUA Logo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;">
        </div>
        <div class="brand-text">
            <h2>IUA Vacations</h2>
            <span><?= getRoleLabel($role) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
        <!-- ============ MENU ADMIN ============ -->
        <div class="nav-section">
            <div class="nav-section-title">Menu principal</div>
            
            <a href="<?= BASE_URL ?>admin/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-th-large"></i>
                <span>Tableau de bord</span>
            </a>
            
            <a href="<?= BASE_URL ?>admin/enseignants.php" class="nav-link <?= $currentPage === 'enseignants' ? 'active' : '' ?>">
                <i class="fas fa-chalkboard-teacher"></i>
                <span>Enseignants</span>
            </a>
            
            <a href="<?= BASE_URL ?>admin/cours.php" class="nav-link <?= $currentPage === 'cours' ? 'active' : '' ?>">
                <i class="fas fa-book"></i>
                <span>Cours</span>
            </a>
            
            <a href="<?= BASE_URL ?>admin/vacations.php" class="nav-link <?= $currentPage === 'vacations' ? 'active' : '' ?>">
                <i class="fas fa-clock"></i>
                <span>Vacations</span>
            </a>
            
            <a href="<?= BASE_URL ?>admin/validation.php" class="nav-link <?= $currentPage === 'validation' ? 'active' : '' ?>">
                <i class="fas fa-check-double"></i>
                <span>Validation</span>
                <?php if ($pendingVacations > 0): ?>
                <span class="nav-badge-count"><?= $pendingVacations ?></span>
                <?php endif; ?>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Planification</div>
            <a href="<?= BASE_URL ?>admin/emplois_temps.php" class="nav-link <?= $currentPage === 'emplois_temps' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Emplois du temps</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Finances & Rapports</div>
            <a href="<?= BASE_URL ?>admin/paiements.php" class="nav-link <?= $currentPage === 'paiements' ? 'active' : '' ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>Paiements</span>
                <?php if ($pendingPayments > 0): ?>
                <span class="nav-badge-count"><?= $pendingPayments ?></span>
                <?php endif; ?>
            </a>
            
            <a href="<?= BASE_URL ?>admin/heures_sup.php" class="nav-link <?= $currentPage === 'heures_sup' ? 'active' : '' ?>">
                <i class="fas fa-business-time"></i>
                <span>Heures Sup</span>
                <?php if ($pendingHeuresSup > 0): ?>
                <span class="nav-badge-count"><?= $pendingHeuresSup ?></span>
                <?php endif; ?>
            </a>
            
            <a href="<?= BASE_URL ?>admin/rapports.php" class="nav-link <?= $currentPage === 'rapports' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Rapports</span>
            </a>
            
            <a href="<?= BASE_URL ?>admin/rapports_avances.php" class="nav-link <?= $currentPage === 'rapports_avances' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i>
                <span>Rapports Avancés</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Administration</div>
            
            <a href="<?= BASE_URL ?>admin/comptes.php" class="nav-link <?= $currentPage === 'comptes' ? 'active' : '' ?>">
                <i class="fas fa-users-cog"></i>
                <span>Comptes utilisateurs</span>
                <?php if ($pendingAccounts > 0): ?>
                <span class="nav-badge-count"><?= $pendingAccounts ?></span>
                <?php endif; ?>
            </a>
            
            <a href="<?= BASE_URL ?>admin/messagerie.php" class="nav-link <?= $currentPage === 'messagerie' ? 'active' : '' ?>">
                <i class="fas fa-envelope"></i>
                <span>Messagerie</span>
            </a>
            
            <a href="<?= BASE_URL ?>admin/demandes.php" class="nav-link <?= $currentPage === 'demandes' ? 'active' : '' ?>">
                <i class="fas fa-inbox"></i>
                <span>Demandes Enseignants</span>
            </a>
            
            <a href="<?= BASE_URL ?>admin/documents.php" class="nav-link <?= $currentPage === 'documents' ? 'active' : '' ?>">
                <i class="fas fa-folder-open"></i>
                <span>Gestion Documentaire</span>
            </a>
            
            <a href="<?= BASE_URL ?>admin/notifications.php" class="nav-link <?= $currentPage === 'notifications' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i>
                <span>Notifications</span>
            </a>
            
            <a href="<?= BASE_URL ?>admin/logs.php" class="nav-link <?= $currentPage === 'logs' ? 'active' : '' ?>">
                <i class="fas fa-history"></i>
                <span>Journal d'activité</span>
            </a>
        </div>

        <?php elseif ($role === 'enseignant'): ?>
        <!-- ============ MENU ENSEIGNANT ============ -->
        <div class="nav-section">
            <div class="nav-section-title">Mon espace</div>
            
            <a href="<?= BASE_URL ?>enseignant/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-th-large"></i>
                <span>Mon tableau de bord</span>
            </a>
            
            <a href="<?= BASE_URL ?>enseignant/planning.php" class="nav-link <?= $currentPage === 'planning' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Mon planning</span>
            </a>

            <a href="<?= BASE_URL ?>enseignant/vacations.php" class="nav-link <?= $currentPage === 'vacations' ? 'active' : '' ?>">
                <i class="fas fa-clock"></i>
                <span>Mes vacations</span>
                <?php if ($pendingVacations > 0): ?>
                <span class="nav-badge-count warning"><?= $pendingVacations ?></span>
                <?php endif; ?>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Finances</div>
            <a href="<?= BASE_URL ?>enseignant/paiements.php" class="nav-link <?= $currentPage === 'paiements' ? 'active' : '' ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>Mes paiements</span>
            </a>
            <a href="<?= BASE_URL ?>enseignant/heures_sup.php" class="nav-link <?= $currentPage === 'heures_sup' ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i>
                <span>Heures Supplémentaires</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Communication</div>
            <a href="<?= BASE_URL ?>enseignant/messagerie.php" class="nav-link <?= $currentPage === 'messagerie' ? 'active' : '' ?>">
                <i class="fas fa-envelope"></i>
                <span>Messagerie</span>
            </a>
            <a href="<?= BASE_URL ?>enseignant/demandes.php" class="nav-link <?= $currentPage === 'demandes' ? 'active' : '' ?>">
                <i class="fas fa-file-signature"></i>
                <span>Mes demandes</span>
            </a>
            <a href="<?= BASE_URL ?>enseignant/profil.php" class="nav-link <?= $currentPage === 'profil' ? 'active' : '' ?>">
                <i class="fas fa-user-circle"></i>
                <span>Mon profil</span>
            </a>
        </div>

        <?php elseif ($role === 'comptable'): ?>
        <!-- ============ MENU COMPTABLE ============ -->
        <div class="nav-section">
            <div class="nav-section-title">Tableau de bord</div>
            
            <a href="<?= BASE_URL ?>comptable/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i>
                <span>Dashboard financier</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Gestion financière</div>
            
            <a href="<?= BASE_URL ?>comptable/paiements.php" class="nav-link <?= $currentPage === 'paiements' ? 'active' : '' ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>Paiements</span>
                <?php if ($pendingPayments > 0): ?>
                <span class="nav-badge-count"><?= $pendingPayments ?></span>
                <?php endif; ?>
            </a>
            
            <a href="<?= BASE_URL ?>comptable/calcul_salaires.php" class="nav-link <?= $currentPage === 'calcul_salaires' ? 'active' : '' ?>">
                <i class="fas fa-calculator"></i>
                <span>Calcul salaires</span>
            </a>
            
            <a href="<?= BASE_URL ?>comptable/fiche_paie.php" class="nav-link <?= $currentPage === 'fiche_paie' ? 'active' : '' ?>">
                <i class="fas fa-file-invoice"></i>
                <span>Fiches de paie</span>
            </a>
            
            <a href="<?= BASE_URL ?>comptable/historique.php" class="nav-link <?= $currentPage === 'historique' ? 'active' : '' ?>">
                <i class="fas fa-history"></i>
                <span>Historique</span>
            </a>
            
            <a href="<?= BASE_URL ?>comptable/rapports.php" class="nav-link <?= $currentPage === 'rapports' ? 'active' : '' ?>">
                <i class="fas fa-chart-area"></i>
                <span>Rapports</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Communication</div>
            <a href="<?= BASE_URL ?>comptable/messagerie.php" class="nav-link <?= $currentPage === 'messagerie' ? 'active' : '' ?>">
                <i class="fas fa-envelope"></i>
                <span>Messagerie</span>
            </a>
        </div>
        <?php endif; ?>
    </nav>

    <!-- Info utilisateur en bas -->
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar" style="background:<?= getRoleColor($role) ?>">
                <?= strtoupper(substr($currentUser['prenom'] ?? 'U', 0, 1) . substr($currentUser['nom'] ?? 'X', 0, 1)) ?>
            </div>
            <div class="admin-details">
                <div class="admin-name"><?= htmlspecialchars(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? '')) ?></div>
                <div class="admin-role"><?= getRoleLabel($role) ?></div>
            </div>
            <a href="<?= BASE_URL ?>logout.php" class="sidebar-logout" title="Déconnexion">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</aside>
