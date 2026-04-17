<?php
/**
 * Gestion des Demandes (Admin)
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Demandes Enseignants';
$currentPage = 'demandes';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $demandeId = intval($_POST['demande_id']);
    $action = $_POST['action']; // 'accepter' ou 'refuser'
    $commentaire = cleanInput($_POST['commentaire'] ?? '');
    
    $statut = ($action === 'accepter') ? 'validee' : 'refusee';
    
    executeQuery("UPDATE demandes SET statut = ?, commentaire_admin = ? WHERE id = ?", [$statut, $commentaire, $demandeId]);
    
    // Notification à l'enseignant
    $d = executeQuery("SELECT user_id, type FROM demandes WHERE id = ?", [$demandeId])->fetch();
    if ($d) {
        $titre = "Votre demande ($d[type]) a été " . ($statut === 'validee' ? 'acceptée' : 'refusée');
        createNotification($d['user_id'], $statut === 'validee' ? 'success' : 'danger', $titre, "L'administrateur a traité votre demande. Commentaire: $commentaire", 'enseignant/demandes.php');
    }
    
    logActivity($currentUser['id'], 'traitement_demande', "Demande #$demandeId $statut");
    setFlashMessage('success', "La demande a été $statut avec succès.");
    header('Location: ' . BASE_URL . 'admin/demandes.php');
    exit;
}

// Filtre
$filterStatut = cleanInput($_GET['statut'] ?? 'en_attente');
$where = "1=1";
$params = [];

if ($filterStatut !== 'toutes') {
    $where .= " AND d.statut = ?";
    $params[] = $filterStatut;
}

$demandes = executeQuery("
    SELECT d.*, u.nom, u.prenom
    FROM demandes d
    JOIN users u ON d.user_id = u.id
    WHERE $where
    ORDER BY d.created_at DESC
", $params)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-inbox" style="color:var(--primary);margin-right:10px;"></i>Demandes Enseignants</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Demandes</p>
    </div>
</div>

<div class="filter-bar" style="margin-bottom: 20px;">
    <form method="GET" style="display:flex;gap:10px;align-items:center;">
        <label style="font-weight:600;font-size:14px;">Statut :</label>
        <select name="statut" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="en_attente" <?= $filterStatut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
            <option value="validee" <?= $filterStatut === 'validee' ? 'selected' : '' ?>>Validées</option>
            <option value="refusee" <?= $filterStatut === 'refusee' ? 'selected' : '' ?>>Refusées</option>
            <option value="toutes" <?= $filterStatut === 'toutes' ? 'selected' : '' ?>>Toutes</option>
        </select>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Liste des demandes</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Enseignant</th>
                        <th>Type</th>
                        <th>Message</th>
                        <th>Statut & Commentaire</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($demandes)): ?>
                    <tr><td colspan="6"><div class="empty-state"><i class="fas fa-check-circle"></i><h3>Aucune demande</h3></div></td></tr>
                    <?php else: foreach ($demandes as $d): ?>
                    <tr>
                        <td><strong><?= formatDate($d['created_at'], 'd/m/Y') ?></strong><br><small style="color:var(--text-muted);"><?= date('H:i', strtotime($d['created_at'])) ?></small></td>
                        <td><strong><?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']) ?></strong></td>
                        <td><span class="badge secondary"><?= htmlspecialchars($d['type']) ?></span></td>
                        <td style="max-width:250px;"><?= nl2br(htmlspecialchars($d['message'])) ?></td>
                        <td>
                            <?php 
                            $st = ['en_attente'=>['warning','En attente'], 'validee'=>['success','Validée'], 'refusee'=>['danger','Refusée']];
                            $b = $st[$d['statut']] ?? ['info', $d['statut']];
                            ?>
                            <span class="badge <?= $b[0] ?>"><?= $b[1] ?></span>
                            <?php if ($d['commentaire_admin']): ?>
                            <div style="font-size:11px;color:var(--text-muted);margin-top:5px;font-style:italic;">
                                <strong>Admin :</strong> <?= htmlspecialchars($d['commentaire_admin']) ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($d['statut'] === 'en_attente'): ?>
                            <button class="btn btn-sm btn-primary" data-modal="modalTraitement" 
                                data-demande='<?= json_encode(["id" => $d["id"], "type" => $d["type"], "nom" => $d["prenom"]." ".$d["nom"]]) ?>'>
                                <i class="fas fa-edit"></i> Traiter
                            </button>
                            <?php else: ?>
                            —
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Traitement -->
<div class="modal-overlay" id="modalTraitement">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-clipboard-check" style="color:var(--primary);margin-right:8px;"></i> Traiter la demande</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="demande_id" value="">
            <div class="modal-body">
                <p>Demande (<span id="modalDemandeType" style="font-weight:bold;"></span>) de <span id="modalDemandeNom" style="font-weight:bold;"></span></p>
                <div class="form-group" style="margin-top:15px;">
                    <label>Action <span class="required">*</span></label>
                    <select name="action" class="form-control" required>
                        <option value="">— Sélectionner —</option>
                        <option value="accepter">Accepter</option>
                        <option value="refuser">Refuser</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Commentaire (Optionnel)</label>
                    <textarea name="commentaire" class="form-control" rows="3" placeholder="Raison du refus ou information complémentaire..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-modal="modalTraitement"]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const data = JSON.parse(e.currentTarget.getAttribute('data-demande'));
            const modal = document.getElementById('modalTraitement');
            modal.querySelector('input[name="demande_id"]').value = data.id;
            modal.querySelector('#modalDemandeType').textContent = data.type;
            modal.querySelector('#modalDemandeNom').textContent = data.nom;
        });
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
