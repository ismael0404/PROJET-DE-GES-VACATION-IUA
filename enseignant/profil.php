<?php
/**
 * Profil Enseignant
 * IUA Vacations v2.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['enseignant']);

$pageTitle = 'Mon profil';
$currentPage = 'profil';
$ensId = $currentUser['enseignant_id'];

$enseignant = executeQuery("SELECT * FROM enseignants WHERE id = ?", [$ensId])->fetch();
$user = executeQuery("SELECT * FROM users WHERE id = ?", [$currentUser['id']])->fetch();

// Connexions récentes
$connexions = executeQuery("SELECT * FROM activity_logs WHERE user_id = ? AND action = 'connexion' ORDER BY created_at DESC LIMIT 5", [$currentUser['id']])->fetchAll();

// Changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (!password_verify($current, $user['password'])) {
        setFlashMessage('error', 'Mot de passe actuel incorrect.');
    } elseif (strlen($newPass) < 6) {
        setFlashMessage('error', 'Le nouveau mot de passe doit contenir au moins 6 caractères.');
    } elseif ($newPass !== $confirm) {
        setFlashMessage('error', 'Les mots de passe ne correspondent pas.');
    } else {
        executeQuery("UPDATE users SET password = ? WHERE id = ?", [password_hash($newPass, PASSWORD_DEFAULT), $currentUser['id']]);
        logActivity($currentUser['id'], 'modification_mdp', 'Mot de passe modifié');
        setFlashMessage('success', 'Mot de passe modifié avec succès !');
    }
    header('Location: ' . BASE_URL . 'enseignant/profil.php');
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-user-circle" style="color:var(--primary);margin-right:10px;"></i>Mon profil</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>enseignant/dashboard.php">Dashboard</a> / Profil</p>
    </div>
</div>

<div class="grid-2">
    <!-- Informations personnelles -->
    <div class="card">
        <div class="card-header"><h2><i class="fas fa-id-card"></i> Informations personnelles</h2></div>
        <div class="card-body">
            <div style="text-align:center;margin-bottom:24px;">
                <div style="width:80px;height:80px;border-radius:20px;background:<?= getRoleColor('enseignant') ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;font-weight:700;margin:0 auto 12px;">
                    <?= strtoupper(substr($currentUser['prenom'], 0, 1) . substr($currentUser['nom'], 0, 1)) ?>
                </div>
                <h3 style="font-size:20px;font-weight:700;color:var(--text);"><?= htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']) ?></h3>
                <span class="badge" style="background:<?= getRoleColor('enseignant') ?>15;color:<?= getRoleColor('enseignant') ?>"><?= getRoleLabel('enseignant') ?></span>
            </div>
            
            <div style="display:grid;gap:16px;">
                <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border-light);">
                    <span style="color:var(--text-secondary);font-weight:500;"><i class="fas fa-envelope" style="width:20px;"></i> Email</span>
                    <span style="font-weight:600;"><?= htmlspecialchars($enseignant['email'] ?? '') ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border-light);">
                    <span style="color:var(--text-secondary);font-weight:500;"><i class="fas fa-phone" style="width:20px;"></i> Téléphone</span>
                    <span style="font-weight:600;"><?= htmlspecialchars($enseignant['telephone'] ?? '—') ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border-light);">
                    <span style="color:var(--text-secondary);font-weight:500;"><i class="fas fa-book" style="width:20px;"></i> Spécialité</span>
                    <span class="badge primary"><?= htmlspecialchars($enseignant['specialite'] ?? '—') ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border-light);">
                    <span style="color:var(--text-secondary);font-weight:500;"><i class="fas fa-money-bill" style="width:20px;"></i> Taux horaire</span>
                    <span style="font-weight:700;color:var(--success);"><?= formatMontant($enseignant['taux_horaire'] ?? 0) ?>/h</span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border-light);">
                    <span style="color:var(--text-secondary);font-weight:500;"><i class="fas fa-calendar" style="width:20px;"></i> Date d'embauche</span>
                    <span style="font-weight:600;"><?= $enseignant['date_embauche'] ? formatDate($enseignant['date_embauche']) : '—' ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:12px 0;">
                    <span style="color:var(--text-secondary);font-weight:500;"><i class="fas fa-signal" style="width:20px;"></i> Statut</span>
                    <span class="badge <?= $enseignant['statut'] === 'actif' ? 'success' : 'danger' ?>"><?= ucfirst($enseignant['statut'] ?? 'actif') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Changer mot de passe -->
    <div class="card">
        <div class="card-header"><h2><i class="fas fa-lock"></i> Changer le mot de passe</h2></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                <div class="form-group">
                    <label>Mot de passe actuel <span class="required">*</span></label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Nouveau mot de passe <span class="required">*</span></label>
                    <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="Min. 6 caractères">
                </div>
                <div class="form-group">
                    <label>Confirmer le nouveau mot de passe <span class="required">*</span></label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-save"></i> Mettre à jour</button>
            </form>
        </div>
    </div>

    <!-- Historique des connexions -->
    <div class="card" style="grid-column: 1 / -1; margin-top: 20px;">
        <div class="card-header"><h2><i class="fas fa-history"></i> Historique des connexions</h2></div>
        <div class="card-body no-padding">
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Date & Heure</th><th>Adresse IP</th><th>Action</th><th>Statut</th></tr></thead>
                    <tbody>
                        <?php if (empty($connexions)): ?>
                        <tr><td colspan="4"><div class="empty-state">Aucune donnée disponible</div></td></tr>
                        <?php else: foreach ($connexions as $conn): ?>
                        <tr>
                            <td><strong><?= formatDate($conn['created_at'], 'd/m/Y à H:i:s') ?></strong></td>
                            <td><span class="badge secondary"><i class="fas fa-network-wired"></i> <?= htmlspecialchars($conn['ip_address'] ?? '127.0.0.1') ?></span></td>
                            <td style="color:var(--text-muted);font-size:13px;"><?= htmlspecialchars($conn['description'] ?? 'Connexion réussie') ?></td>
                            <td><span class="badge success">Succès</span></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
