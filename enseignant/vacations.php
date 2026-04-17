<?php
/**
 * Mes vacations (Enseignant)
 * IUA Vacations v2.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['enseignant']);

$pageTitle = 'Mes vacations';
$currentPage = 'vacations';
$ensId = $currentUser['enseignant_id'];

$filterStatut = cleanInput($_GET['statut'] ?? '');
$filterMois = cleanInput($_GET['mois'] ?? '');
$searchCours = cleanInput($_GET['q'] ?? '');

$where = "WHERE v.enseignant_id = ?";
$params = [$ensId];

if (!empty($filterStatut)) { $where .= " AND v.validation_statut = ?"; $params[] = $filterStatut; }
if (!empty($filterMois)) { $where .= " AND DATE_FORMAT(v.date_vacation, '%Y-%m') = ?"; $params[] = $filterMois; }
if (!empty($searchCours)) { $where .= " AND (c.intitule LIKE ? OR c.code_cours LIKE ?)"; $params[] = "%$searchCours%"; $params[] = "%$searchCours%"; }

// Traitement : Marquer comme terminée
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_termine') {
    $vacId = intval($_POST['vacation_id']);
    $compteRendu = cleanInput($_POST['compte_rendu'] ?? '');
    
    // Vérifier que la vacation appartient bien à l'enseignant et est planifiée
    $check = executeQuery("SELECT * FROM vacations WHERE id = ? AND enseignant_id = ? AND statut_realisation = 'planifie'", [$vacId, $ensId])->fetch();
    if ($check) {
        executeQuery("UPDATE vacations SET statut_realisation = 'termine', workflow_statut = 'termine', compte_rendu = ? WHERE id = ?", [$compteRendu, $vacId]);
        
        // Notifier les admins
        $admins = executeQuery("SELECT id FROM users WHERE role = 'admin' AND statut = 'actif'")->fetchAll();
        foreach ($admins as $admin) {
            createNotification($admin['id'], 'info', 'Vacation terminée',
                "L'enseignant " . $currentUser['prenom'] . " " . $currentUser['nom'] . " a terminé sa vacation et est en attente de validation.",
                'admin/validation.php');
        }
        
        logActivityV3($currentUser['id'], 'modification', "Vacation #$vacId marquée comme terminée", 'vacation', $vacId);
        setFlashMessage('success', 'La vacation a été marquée comme terminée. En attente de validation.');
    } else {
        setFlashMessage('error', 'Action non autorisée ou vacation déjà terminée.');
    }
    header('Location: ' . BASE_URL . 'enseignant/vacations.php');
    exit;
}

$vacations = executeQuery("
    SELECT v.*, c.intitule, c.code_cours, u.prenom AS val_prenom, u.nom AS val_nom
    FROM vacations v
    JOIN cours c ON v.cours_id = c.id
    LEFT JOIN users u ON v.validated_by = u.id
    $where ORDER BY v.date_vacation DESC
", $params)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-clock" style="color:var(--primary);margin-right:10px;"></i>Mes vacations</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>enseignant/dashboard.php">Dashboard</a> / Vacations</p>
    </div>
</div>

<div class="filter-bar">
    <form method="GET" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <input type="text" name="q" class="form-control" placeholder="Rechercher un cours..." value="<?= htmlspecialchars($searchCours) ?>" style="min-width:200px;">
        <input type="month" name="mois" class="form-control" value="<?= htmlspecialchars($filterMois) ?>" onchange="this.form.submit()">
        <select name="statut" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="">Tous les statuts</option>
            <option value="en_attente" <?= $filterStatut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
            <option value="validee" <?= $filterStatut === 'validee' ? 'selected' : '' ?>>Validées</option>
            <option value="refusee" <?= $filterStatut === 'refusee' ? 'selected' : '' ?>>Refusées</option>
        </select>
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filtrer</button>
        <?php if(!empty($searchCours) || !empty($filterMois) || !empty($filterStatut)): ?>
            <a href="vacations.php" class="btn btn-outline">Réinitialiser</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2><i class="fas fa-list"></i> Historique (<?= count($vacations) ?>)</h2></div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Cours</th><th>Date</th><th>Horaire</th><th>Durée</th><th>Réalisation</th><th>Validation</th><th>Commentaire</th></tr></thead>
                <tbody>
                    <?php if (empty($vacations)): ?>
                    <tr><td colspan="7"><div class="empty-state"><i class="fas fa-clock"></i><h3>Aucune vacation</h3></div></td></tr>
                    <?php else: foreach ($vacations as $v): ?>
                    <tr>
                        <td><span class="badge info"><?= htmlspecialchars($v['code_cours']) ?></span> <?= htmlspecialchars($v['intitule']) ?></td>
                        <td><?= formatDate($v['date_vacation']) ?></td>
                        <td><?= substr($v['heure_debut'], 0, 5) ?> - <?= substr($v['heure_fin'], 0, 5) ?></td>
                        <td><strong><?= number_format($v['duree_heures'], 1) ?>h</strong></td>
                        <td>
                            <?php if (($v['statut_realisation'] ?? 'planifie') === 'planifie'): ?>
                                <span class="badge warning" style="margin-bottom:5px;display:inline-block;">Planifiée</span>
                                <button type="button" class="btn btn-sm btn-primary" onclick="openCompteRenduModal(<?= $v['id'] ?>, '<?= htmlspecialchars(addslashes($v['intitule'])) ?>')"><i class="fas fa-check"></i> Marquer terminée</button>
                            <?php else: ?>
                                <span class="badge success">Terminée</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php $vs = ['en_attente'=>['warning','En attente'],'validee'=>['success','Validée'],'refusee'=>['danger','Refusée']]; $vb = $vs[$v['validation_statut']] ?? ['info','?']; ?>
                            <span class="badge <?= $vb[0] ?>"><?= $vb[1] ?></span>
                            <?php if ($v['validated_by']): ?>
                            <br><small style="color:var(--text-muted)">par <?= htmlspecialchars($v['val_prenom'] . ' ' . $v['val_nom']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td style="max-width:200px;font-size:12px;">
                            <?php if (!empty($v['compte_rendu'])): ?>
                                <div style="margin-bottom:4px;"><strong>CR:</strong> <?= htmlspecialchars(substr($v['compte_rendu'], 0, 50)) ?>...</div>
                            <?php endif; ?>
                            <?php if (!empty($v['commentaire_validation'])): ?>
                                <div><strong style="color:var(--danger)">Admin:</strong> <?= htmlspecialchars($v['commentaire_validation']) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Compte Rendu -->
<div class="modal-overlay" id="modalCompteRendu">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-clipboard-check" style="color:var(--primary);margin-right:8px;"></i> Compte rendu de cours</h3>
            <button class="modal-close" onclick="closeModal('modalCompteRendu')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="mark_termine">
            <input type="hidden" name="vacation_id" id="cr_vacation_id" value="">
            <div class="modal-body">
                <p><strong>Cours :</strong> <span id="cr_cours_nom"></span></p>
                <div class="form-group" style="margin-top:15px;">
                    <label>Résumé du cours, difficultés et observations <span class="required">*</span></label>
                    <textarea name="compte_rendu" class="form-control" rows="5" required placeholder="Décrivez ce qui a été fait, les difficultés rencontrées par les étudiants, etc."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalCompteRendu')">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Valider et terminer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCompteRenduModal(id, cours) {
    document.getElementById('cr_vacation_id').value = id;
    document.getElementById('cr_cours_nom').textContent = cours;
    document.getElementById('modalCompteRendu').classList.add('active');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
