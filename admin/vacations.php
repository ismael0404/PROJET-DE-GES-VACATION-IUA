<?php
/**
 * Gestion des Vacations
 * IUA Vacations - Institut Universitaire d'Abidjan
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Gestion des Vacations';
$currentPage = 'vacations';

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$search = cleanInput($_GET['search'] ?? '');
$filterMonth = cleanInput($_GET['mois'] ?? '');
$where = '';
$params = [];
$conditions = [];

if (!empty($search)) {
    $conditions[] = "(e.nom LIKE ? OR e.prenom LIKE ? OR c.intitule LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
}
if (!empty($filterMonth)) {
    $conditions[] = "DATE_FORMAT(v.date_vacation, '%Y-%m') = ?";
    $params[] = $filterMonth;
}
if (!empty($conditions)) {
    $where = "WHERE " . implode(" AND ", $conditions);
}

$total = executeQuery("SELECT COUNT(*) as total FROM vacations v JOIN enseignants e ON v.enseignant_id = e.id JOIN cours c ON v.cours_id = c.id $where", $params)->fetch()['total'];
$totalPages = ceil($total / $perPage);

$vacations = executeQuery("
    SELECT v.*, e.nom AS enseignant_nom, e.prenom AS enseignant_prenom,
           c.intitule AS cours_intitule, c.code_cours
    FROM vacations v
    JOIN enseignants e ON v.enseignant_id = e.id
    JOIN cours c ON v.cours_id = c.id
    $where
    ORDER BY v.date_vacation DESC
    LIMIT $perPage OFFSET $offset
", $params)->fetchAll();

$enseignants = executeQuery("SELECT id, nom, prenom FROM enseignants WHERE statut = 'actif' ORDER BY nom")->fetchAll();
$coursList = executeQuery("SELECT id, code_cours, intitule FROM cours ORDER BY code_cours")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-clock" style="color:var(--primary);margin-right:10px;"></i>Vacations</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Vacations</p>
    </div>
    <button class="btn btn-primary" data-modal="modalAddVacation">
        <i class="fas fa-plus"></i> Enregistrer une vacation
    </button>
</div>

<div class="filter-bar">
    <div class="search-input">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <form method="GET" style="display:flex;gap:10px;align-items:center;">
        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
        <input type="month" name="mois" class="form-control" style="width:auto;" value="<?= htmlspecialchars($filterMonth) ?>">
        <button type="submit" class="btn btn-sm btn-outline"><i class="fas fa-filter"></i> Filtrer</button>
        <?php if (!empty($filterMonth)): ?>
        <a href="<?= BASE_URL ?>admin/vacations.php" class="btn btn-sm btn-outline"><i class="fas fa-times"></i></a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Heures de vacation (<?= $total ?>)</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Enseignant</th>
                        <th>Cours</th>
                        <th>Date</th>
                        <th>Durée</th>
                        <th>H.Sup</th>
                        <th>Montant</th>
                        <th>Workflow</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vacations)): ?>
                    <tr><td colspan="9"><div class="empty-state"><i class="fas fa-hourglass-half"></i><h3>Aucune vacation</h3></div></td></tr>
                    <?php else: foreach ($vacations as $i => $v): ?>
                    <tr>
                        <td><?= $offset + $i + 1 ?></td>
                        <td><strong><?= htmlspecialchars($v['enseignant_prenom'] . ' ' . $v['enseignant_nom']) ?></strong></td>
                        <td><span class="badge info"><?= htmlspecialchars($v['code_cours']) ?></span> <?= htmlspecialchars($v['cours_intitule']) ?></td>
                        <td><?= date('d/m/Y', strtotime($v['date_vacation'])) ?><br><small style="color:var(--text-muted)"><?= substr($v['heure_debut'], 0, 5) ?>-<?= substr($v['heure_fin'], 0, 5) ?></small></td>
                        <td><strong><?= number_format($v['duree_heures'], 1) ?>h</strong></td>
                        <td>
                            <?php if (($v['heures_supplementaires'] ?? 0) > 0): ?>
                            <span class="badge-sup">🔥 <?= number_format($v['heures_supplementaires'], 1) ?>h</span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <?php if ($v['montant_total']): ?>
                            <strong style="color:var(--success)"><?= formatMontant($v['montant_total']) ?></strong>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <div class="workflow-steps" style="display:flex; align-items:center; gap:4px; font-size:12px;" title="<?= getWorkflowLabel($v['workflow_statut'] ?? 'termine') ?>">
                                <?php
                                $ws = $v['workflow_statut'] ?? 'termine';
                                $wColor1 = 'var(--success)'; // Toujours terminé quand il apparaît ici (sauf si statut=planifié, mais c'est admin)
                                $wColor2 = in_array($ws, ['valide', 'paye']) ? 'var(--success)' : 'var(--border-dark)';
                                $wColor3 = ($ws === 'paye') ? 'var(--success)' : 'var(--border-dark)';
                                ?>
                                <span title="Terminé (Enseignant)"><i class="fas fa-check-circle" style="color:<?= $wColor1 ?>"></i></span>
                                <span style="height:2px; width:12px; background:<?= $wColor2 ?>"></span>
                                <span title="Validé (Admin)"><i class="fas fa-check-circle" style="color:<?= $wColor2 ?>"></i></span>
                                <span style="height:2px; width:12px; background:<?= $wColor3 ?>"></span>
                                <span title="Payé (Comptable)"><i class="fas fa-check-circle" style="color:<?= $wColor3 ?>"></i></span>
                            </div>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn-icon edit" title="Modifier" data-modal="modalEditVacation"
                                    data-edit='<?= json_encode([
                                        "id" => $v["id"],
                                        "enseignant_id" => $v["enseignant_id"],
                                        "cours_id" => $v["cours_id"],
                                        "date_vacation" => $v["date_vacation"],
                                        "heure_debut" => substr($v["heure_debut"], 0, 5),
                                        "heure_fin" => substr($v["heure_fin"], 0, 5),
                                        "duree_heures" => $v["duree_heures"],
                                        "description" => $v["description"],
                                        "statut" => $v["statut"]
                                    ]) ?>'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <a href="<?= BASE_URL ?>actions/delete.php?type=vacation&id=<?= $v['id'] ?>"
                                   class="btn-icon delete btn-delete" title="Supprimer"
                                   data-confirm="Supprimer cette vacation ?">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&mois=<?= urlencode($filterMonth) ?>"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
        <?php if ($p == $page): ?><span class="active"><?= $p ?></span>
        <?php else: ?><a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&mois=<?= urlencode($filterMonth) ?>"><?= $p ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?><a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&mois=<?= urlencode($filterMonth) ?>"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
</div>
<?php endif; ?>

<!-- Modal Ajouter Vacation -->
<div class="modal-overlay" id="modalAddVacation">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-clock" style="color:var(--primary);margin-right:8px;"></i> Enregistrer une vacation</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/add.php">
            <input type="hidden" name="type" value="vacation">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Enseignant <span class="required">*</span></label>
                        <select name="enseignant_id" class="form-control" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($enseignants as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cours <span class="required">*</span></label>
                        <select name="cours_id" class="form-control" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($coursList as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['code_cours'] . ' - ' . $c['intitule']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date <span class="required">*</span></label>
                        <input type="date" name="date_vacation" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Heure début <span class="required">*</span></label>
                        <input type="time" name="heure_debut" class="form-control" value="08:00" required>
                    </div>
                    <div class="form-group">
                        <label>Heure fin <span class="required">*</span></label>
                        <input type="time" name="heure_fin" class="form-control" value="10:00" required>
                    </div>
                    <div class="form-group">
                        <label>Durée (heures) <span class="required">*</span></label>
                        <input type="number" name="duree_heures" class="form-control" step="0.5" value="2" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" placeholder="Contenu du cours..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier Vacation -->
<div class="modal-overlay" id="modalEditVacation">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-edit" style="color:var(--info);margin-right:8px;"></i> Modifier la vacation</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/edit.php">
            <input type="hidden" name="type" value="vacation">
            <input type="hidden" name="id" value="">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Enseignant <span class="required">*</span></label>
                        <select name="enseignant_id" class="form-control" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($enseignants as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cours <span class="required">*</span></label>
                        <select name="cours_id" class="form-control" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($coursList as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['code_cours'] . ' - ' . $c['intitule']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date <span class="required">*</span></label>
                        <input type="date" name="date_vacation" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Heure début <span class="required">*</span></label>
                        <input type="time" name="heure_debut" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Heure fin <span class="required">*</span></label>
                        <input type="time" name="heure_fin" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Durée (heures) <span class="required">*</span></label>
                        <input type="number" name="duree_heures" class="form-control" step="0.5" required>
                    </div>
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="statut" class="form-control">
                            <option value="effectuee">Effectuée</option>
                            <option value="annulee">Annulée</option>
                            <option value="reportee">Reportée</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
