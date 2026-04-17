<?php
/**
 * Gestion des Enseignants
 * IUA Vacations - Institut Universitaire d'Abidjan
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Gestion des Enseignants';
$currentPage = 'enseignants';

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Recherche
$search = cleanInput($_GET['search'] ?? '');
$where = '';
$params = [];
if (!empty($search)) {
    $where = "WHERE nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR specialite LIKE ?";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam, $searchParam];
}

$total = countRows('enseignants', !empty($search) ? "nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR specialite LIKE ?" : '', $params);
$totalPages = ceil($total / $perPage);

$enseignants = executeQuery("
    SELECT e.*,
           (SELECT COUNT(DISTINCT cours_id) FROM vacations WHERE enseignant_id = e.id) as nb_cours,
           (SELECT COALESCE(SUM(duree_heures), 0) FROM vacations WHERE enseignant_id = e.id AND statut = 'effectuee') as total_heures,
           (SELECT COUNT(*) FROM vacations WHERE enseignant_id = e.id AND statut = 'effectuee') as total_vacations,
           (SELECT COUNT(*) FROM vacations WHERE enseignant_id = e.id AND statut = 'effectuee' AND validation_statut = 'validee') as vacations_validees
    FROM enseignants e $where ORDER BY e.nom ASC LIMIT $perPage OFFSET $offset
", $params)->fetchAll();

foreach ($enseignants as &$e) {
    $e['taux_validation'] = $e['total_vacations'] > 0 ? round(($e['vacations_validees'] / $e['total_vacations']) * 100) : 0;
    if ($e['total_vacations'] == 0) {
        $e['badge_perf'] = ['info', 'Nouveau'];
    } elseif ($e['taux_validation'] >= 90) {
        $e['badge_perf'] = ['success', 'Excellent'];
    } elseif ($e['taux_validation'] >= 60) {
        $e['badge_perf'] = ['primary', 'Moyen'];
    } else {
        $e['badge_perf'] = ['danger', 'À surveiller'];
    }
}
include __DIR__ . '/../includes/header.php';
?>

<!-- En-tête de page -->
<div class="page-header">
    <div>
        <h1><i class="fas fa-chalkboard-teacher" style="color:var(--primary);margin-right:10px;"></i>Enseignants</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Enseignants</p>
    </div>
    <button class="btn btn-primary" data-modal="modalAddEnseignant">
        <i class="fas fa-plus"></i> Ajouter un enseignant
    </button>
</div>

<!-- Barre de recherche -->
<div class="filter-bar">
    <div class="search-input">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Rechercher un enseignant..." value="<?= htmlspecialchars($search) ?>">
    </div>
</div>

<!-- Tableau des enseignants -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Liste des enseignants (<?= $total ?>)</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom & Prénom</th>
                        <th>Contact</th>
                        <th>Spécialité</th>
                        <th>Stats</th>
                        <th>Taux Horaire</th>
                        <th>Performance</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($enseignants)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="fas fa-user-slash"></i>
                                <h3>Aucun enseignant trouvé</h3>
                                <p>Commencez par ajouter un enseignant vacataire.</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: foreach ($enseignants as $i => $e): ?>
                    <tr>
                        <td><?= $offset + $i + 1 ?></td>
                        <td>
                            <strong><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></strong>
                        </td>
                        <td>
                            <div style="font-size:13px;"><i class="fas fa-envelope" style="color:var(--text-muted);"></i> <?= htmlspecialchars($e['email']) ?></div>
                            <div style="font-size:13px;"><i class="fas fa-phone" style="color:var(--text-muted);"></i> <?= htmlspecialchars($e['telephone'] ?? '—') ?></div>
                        </td>
                        <td><span class="badge primary"><?= htmlspecialchars($e['specialite'] ?? '—') ?></span></td>
                        <td>
                            <div style="font-size:12px;color:var(--text-muted);"><i class="fas fa-book"></i> <?= $e['nb_cours'] ?> cours</div>
                            <div style="font-size:12px;color:var(--text-muted);"><i class="fas fa-clock"></i> <?= number_format($e['total_heures'], 1) ?>h eff.</div>
                            <div style="font-size:12px;color:var(--text-muted);"><i class="fas fa-check-double"></i> <?= $e['taux_validation'] ?>% validé</div>
                        </td>
                        <td><strong><?= number_format($e['taux_horaire'], 0, ',', ' ') ?> F</strong></td>
                        <td><span class="badge <?= $e['badge_perf'][0] ?>"><?= $e['badge_perf'][1] ?></span></td>
                        <td>
                            <span class="badge <?= $e['statut'] === 'actif' ? 'success' : 'danger' ?>">
                                <?= ucfirst($e['statut']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn-icon edit" title="Modifier" data-modal="modalEditEnseignant"
                                    data-edit='<?= json_encode([
                                        "id" => $e["id"],
                                        "nom" => $e["nom"],
                                        "prenom" => $e["prenom"],
                                        "email" => $e["email"],
                                        "telephone" => $e["telephone"],
                                        "specialite" => $e["specialite"],
                                        "taux_horaire" => $e["taux_horaire"],
                                        "statut" => $e["statut"]
                                    ]) ?>'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <a href="<?= BASE_URL ?>actions/delete.php?type=enseignant&id=<?= $e['id'] ?>" 
                                   class="btn-icon delete btn-delete" title="Supprimer"
                                   data-confirm="Supprimer l'enseignant <?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?> ?">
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

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-left"></i></a>
    <?php endif; ?>
    
    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
        <?php if ($p == $page): ?>
            <span class="active"><?= $p ?></span>
        <?php else: ?>
            <a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    
    <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-right"></i></a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Modal Ajouter Enseignant -->
<div class="modal-overlay" id="modalAddEnseignant">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus" style="color:var(--primary);margin-right:8px;"></i> Ajouter un enseignant</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/add.php">
            <input type="hidden" name="type" value="enseignant">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nom <span class="required">*</span></label>
                        <input type="text" name="nom" class="form-control" placeholder="Ex: KONE" required>
                    </div>
                    <div class="form-group">
                        <label>Prénom <span class="required">*</span></label>
                        <input type="text" name="prenom" class="form-control" placeholder="Ex: Amadou" required>
                    </div>
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="Ex: amadou@email.com" required>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="telephone" class="form-control" placeholder="Ex: +225 07 12 34 56">
                    </div>
                    <div class="form-group">
                        <label>Spécialité</label>
                        <input type="text" name="specialite" class="form-control" placeholder="Ex: Informatique">
                    </div>
                    <div class="form-group">
                        <label>Taux horaire (FCFA) <span class="required">*</span></label>
                        <input type="number" name="taux_horaire" class="form-control" placeholder="Ex: 5000" value="5000" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier Enseignant -->
<div class="modal-overlay" id="modalEditEnseignant">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit" style="color:var(--info);margin-right:8px;"></i> Modifier l'enseignant</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/edit.php">
            <input type="hidden" name="type" value="enseignant">
            <input type="hidden" name="id" value="">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nom <span class="required">*</span></label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Prénom <span class="required">*</span></label>
                        <input type="text" name="prenom" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="telephone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Spécialité</label>
                        <input type="text" name="specialite" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Taux horaire (FCFA) <span class="required">*</span></label>
                        <input type="number" name="taux_horaire" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="statut" class="form-control">
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </select>
                    </div>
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
