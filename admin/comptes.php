<?php
/**
 * Gestion des comptes utilisateurs (Admin)
 * IUA Vacations v2.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Gestion des comptes';
$currentPage = 'comptes';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = intval($_POST['user_id'] ?? 0);
    
    switch ($action) {
        case 'create_teacher_account':
            $enseignantId = intval($_POST['enseignant_id']);
            $ens = executeQuery("SELECT * FROM enseignants WHERE id = ?", [$enseignantId])->fetch();
            if ($ens) {
                // Vérifier si un compte existe déjà
                $existing = executeQuery("SELECT id FROM users WHERE enseignant_id = ?", [$enseignantId])->fetch();
                if ($existing) {
                    setFlashMessage('warning', 'Un compte existe déjà pour cet enseignant.');
                } else {
                    $token = generateToken();
                    $expiry = date('Y-m-d H:i:s', strtotime('+48 hours'));
                    executeQuery(
                        "INSERT INTO users (nom, prenom, email, role, statut, enseignant_id, activation_token, token_expiry) VALUES (?, ?, ?, 'enseignant', 'en_attente', ?, ?, ?)",
                        [$ens['nom'], $ens['prenom'], $ens['email'], $enseignantId, $token, $expiry]
                    );
                    logActivity($currentUser['id'], 'creation_compte', "Compte créé pour {$ens['prenom']} {$ens['nom']}");
                    $activationLink = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . BASE_URL . 'activate.php?token=' . $token;
                    setFlashMessage('success', "Compte créé ! Lien d'activation : <br><small style='word-break:break-all'>{$activationLink}</small>");
                }
            }
            break;
            
        case 'create_comptable':
            $nom = cleanInput($_POST['nom']);
            $prenom = cleanInput($_POST['prenom']);
            $email = cleanInput($_POST['email']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            executeQuery(
                "INSERT INTO users (nom, prenom, email, password, role, statut) VALUES (?, ?, ?, ?, 'comptable', 'actif')",
                [$nom, $prenom, $email, $password]
            );
            logActivity($currentUser['id'], 'creation_compte', "Compte comptable créé pour $prenom $nom");
            setFlashMessage('success', "Compte comptable créé avec succès.");
            break;
            
        case 'toggle_status':
            $newStatus = $_POST['new_status'];
            executeQuery("UPDATE users SET statut = ? WHERE id = ? AND id != ?", [$newStatus, $userId, $currentUser['id']]);
            logActivity($currentUser['id'], 'modification_compte', "Statut modifié en $newStatus pour l'utilisateur #$userId");
            setFlashMessage('success', 'Statut mis à jour.');
            break;
            
        case 'reset_password':
            $token = generateToken();
            $expiry = date('Y-m-d H:i:s', strtotime('+48 hours'));
            executeQuery("UPDATE users SET activation_token = ?, token_expiry = ? WHERE id = ?", [$token, $expiry, $userId]);
            $resetLink = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . BASE_URL . 'activate.php?token=' . $token;
            setFlashMessage('info', "Lien de réinitialisation : <br><small style='word-break:break-all'>{$resetLink}</small>");
            break;
            
        case 'delete_user':
            executeQuery("DELETE FROM users WHERE id = ? AND id != ?", [$userId, $currentUser['id']]);
            logActivity($currentUser['id'], 'suppression_compte', "Compte #$userId supprimé");
            setFlashMessage('success', 'Compte supprimé.');
            break;
    }
    header('Location: ' . BASE_URL . 'admin/comptes.php');
    exit;
}

// Liste des utilisateurs
$users = executeQuery("
    SELECT u.*, e.specialite, e.telephone
    FROM users u
    LEFT JOIN enseignants e ON u.enseignant_id = e.id
    ORDER BY u.role ASC, u.nom ASC
")->fetchAll();

// Enseignants sans compte
$enseignantsSansCompte = executeQuery("
    SELECT e.* FROM enseignants e
    LEFT JOIN users u ON u.enseignant_id = e.id
    WHERE u.id IS NULL
    ORDER BY e.nom
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-users-cog" style="color:var(--primary);margin-right:10px;"></i>Comptes utilisateurs</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Comptes</p>
    </div>
    <div class="btn-group">
        <?php if (!empty($enseignantsSansCompte)): ?>
        <button class="btn btn-primary" data-modal="modalCreateTeacher"><i class="fas fa-user-plus"></i> Créer compte enseignant</button>
        <?php endif; ?>
        <button class="btn btn-success" data-modal="modalCreateComptable"><i class="fas fa-calculator"></i> Créer compte comptable</button>
    </div>
</div>

<!-- Stats rapides -->
<div class="stats-grid">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info"><h3><?= count($users) ?></h3><p>Total comptes</p></div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-user-check"></i></div>
        <div class="stat-info"><h3><?= count(array_filter($users, fn($u) => $u['statut'] === 'actif')) ?></h3><p>Comptes actifs</p></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-user-clock"></i></div>
        <div class="stat-info"><h3><?= count(array_filter($users, fn($u) => $u['statut'] === 'en_attente')) ?></h3><p>En attente</p></div>
    </div>
    <div class="stat-card danger">
        <div class="stat-icon"><i class="fas fa-user-slash"></i></div>
        <div class="stat-info"><h3><?= count($enseignantsSansCompte) ?></h3><p>Enseignants sans compte</p></div>
    </div>
</div>

<!-- Tableau -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Tous les comptes</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Dernière connexion</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="user-avatar-sm" style="background:<?= getRoleColor($u['role']) ?>;width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;font-weight:700">
                                    <?= strtoupper(substr($u['prenom'], 0, 1) . substr($u['nom'], 0, 1)) ?>
                                </div>
                                <div>
                                    <strong><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></strong>
                                    <?php if ($u['specialite']): ?>
                                    <br><small style="color:var(--text-muted)"><?= htmlspecialchars($u['specialite']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><span class="badge" style="background:<?= getRoleColor($u['role']) ?>15;color:<?= getRoleColor($u['role']) ?>"><?= getRoleLabel($u['role']) ?></span></td>
                        <td>
                            <?php $ss = ['actif'=>['success','Actif'],'inactif'=>['danger','Inactif'],'en_attente'=>['warning','En attente']]; $sb = $ss[$u['statut']] ?? ['info',$u['statut']]; ?>
                            <span class="badge <?= $sb[0] ?>"><?= $sb[1] ?></span>
                        </td>
                        <td><?= $u['derniere_connexion'] ? timeAgo($u['derniere_connexion']) : '<span style="color:var(--text-muted)">Jamais</span>' ?></td>
                        <td>
                            <?php if ($u['id'] != $currentUser['id']): ?>
                            <div class="btn-group">
                                <?php if ($u['statut'] === 'actif'): ?>
                                <form method="POST" style="display:inline"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="hidden" name="new_status" value="inactif">
                                    <button class="btn-icon warning" title="Désactiver"><i class="fas fa-ban"></i></button></form>
                                <?php else: ?>
                                <form method="POST" style="display:inline"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="hidden" name="new_status" value="actif">
                                    <button class="btn-icon success" title="Activer"><i class="fas fa-check"></i></button></form>
                                <?php endif; ?>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Forcer la réinitialisation du mot de passe pour cet utilisateur ?')"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button class="btn-icon edit" title="Forcer réinitialisation mot de passe"><i class="fas fa-key"></i></button></form>
                                <a href="<?= BASE_URL ?>admin/logs.php?user_filter=<?= $u['id'] ?>" class="btn-icon info" title="Voir l'activité"><i class="fas fa-history"></i></a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce compte définitivement ?')"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button class="btn-icon delete" title="Supprimer le compte"><i class="fas fa-trash"></i></button></form>
                            </div>
                            <?php else: ?>
                            <span class="badge info">Vous</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Créer compte enseignant -->
<div class="modal-overlay" id="modalCreateTeacher">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus" style="color:var(--primary);margin-right:8px;"></i> Créer un compte enseignant</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create_teacher_account">
            <div class="modal-body">
                <p style="margin-bottom:16px;color:var(--text-secondary);font-size:14px;">
                    Sélectionnez un enseignant pour lui créer un compte. Un lien d'activation sera généré.
                </p>
                <div class="form-group">
                    <label>Enseignant <span class="required">*</span></label>
                    <select name="enseignant_id" class="form-control" required>
                        <option value="">— Sélectionner un enseignant —</option>
                        <?php foreach ($enseignantsSansCompte as $e): ?>
                        <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?> (<?= htmlspecialchars($e['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Créer & générer le lien</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Créer comptable -->
<div class="modal-overlay" id="modalCreateComptable">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-calculator" style="color:var(--success);margin-right:8px;"></i> Créer un compte comptable</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create_comptable">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group"><label>Nom <span class="required">*</span></label><input type="text" name="nom" class="form-control" required></div>
                    <div class="form-group"><label>Prénom <span class="required">*</span></label><input type="text" name="prenom" class="form-control" required></div>
                    <div class="form-group"><label>Email <span class="required">*</span></label><input type="email" name="email" class="form-control" required></div>
                    <div class="form-group"><label>Mot de passe <span class="required">*</span></label><input type="password" name="password" class="form-control" required minlength="6"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Créer le compte</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
