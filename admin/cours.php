<?php
/**
 * Gestion des Cours
 * IUA Vacations - Institut Universitaire d'Abidjan
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Gestion des Cours';
$currentPage = 'cours';

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$search = cleanInput($_GET['search'] ?? '');
$where = '';
$params = [];
if (!empty($search)) {
    $where = "WHERE c.intitule LIKE ? OR c.code_cours LIKE ? OR c.filiere LIKE ? OR c.niveau LIKE ?";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam, $searchParam];
}

$total = executeQuery("SELECT COUNT(*) as total FROM cours c $where", $params)->fetch()['total'];
$totalPages = ceil($total / $perPage);

$cours = executeQuery("
    SELECT c.*, e.nom AS enseignant_nom, e.prenom AS enseignant_prenom
    FROM cours c
    LEFT JOIN enseignants e ON c.enseignant_id = e.id
    $where
    ORDER BY c.code_cours ASC
    LIMIT $perPage OFFSET $offset
", $params)->fetchAll();

// Liste des enseignants pour le select
$enseignants = executeQuery("SELECT id, nom, prenom FROM enseignants WHERE statut = 'actif' ORDER BY nom")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- En-tête de page -->
<div class="page-header">
    <div>
        <h1><i class="fas fa-book" style="color:var(--primary);margin-right:10px;"></i>Cours</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Cours</p>
    </div>
    <button class="btn btn-primary" data-modal="modalAddCours">
        <i class="fas fa-plus"></i> Ajouter un cours
    </button>
</div>

<!-- Barre de recherche -->
<div class="filter-bar">
    <div class="search-input">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Rechercher un cours..." value="<?= htmlspecialchars($search) ?>">
    </div>
</div>

<!-- Tableau des cours -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Liste des cours (<?= $total ?>)</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Intitulé</th>
                        <th>Enseignant</th>
                        <th>Volume horaire</th>
                        <th>Coeff.</th>
                        <th>Niveau</th>
                        <th>Filière</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cours)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="fas fa-book-open"></i>
                                <h3>Aucun cours trouvé</h3>
                                <p>Ajoutez un cours pour commencer.</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: foreach ($cours as $c): ?>
                    <tr>
                        <td><span class="badge info"><?= htmlspecialchars($c['code_cours']) ?></span></td>
                        <td><strong><?= htmlspecialchars($c['intitule']) ?></strong></td>
                        <td><?= $c['enseignant_nom'] ? htmlspecialchars($c['enseignant_prenom'] . ' ' . $c['enseignant_nom']) : '<em style="color:var(--gray-500);">Non assigné</em>' ?></td>
                        <td><?= $c['volume_horaire'] ?>h</td>
                        <td><?= $c['coefficient'] ?></td>
                        <td><?= htmlspecialchars($c['niveau'] ?? '—') ?></td>
                        <td><span class="badge primary"><?= htmlspecialchars($c['filiere'] ?? '—') ?></span></td>
                        <td>
                            <div class="btn-group">
                                <button class="btn-icon edit" title="Modifier" data-modal="modalEditCours"
                                    data-edit='<?= json_encode([
                                        "id" => $c["id"],
                                        "code_cours" => $c["code_cours"],
                                        "intitule" => $c["intitule"],
                                        "description" => $c["description"],
                                        "volume_horaire" => $c["volume_horaire"],
                                        "coefficient" => $c["coefficient"],
                                        "niveau" => $c["niveau"],
                                        "filiere" => $c["filiere"],
                                        "enseignant_id" => $c["enseignant_id"]
                                    ]) ?>'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <a href="<?= BASE_URL ?>actions/delete.php?type=cours&id=<?= $c['id'] ?>"
                                   class="btn-icon delete btn-delete" title="Supprimer"
                                   data-confirm="Supprimer le cours <?= htmlspecialchars($c['intitule']) ?> ?">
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
    <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
        <?php if ($p == $page): ?><span class="active"><?= $p ?></span>
        <?php else: ?><a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>"><?= $p ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?><a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
</div>
<?php endif; ?>

<!-- Modal Ajouter Cours -->
<div class="modal-overlay" id="modalAddCours">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--primary);margin-right:8px;"></i> Ajouter un cours</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/add.php">
            <input type="hidden" name="type" value="cours">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Code cours <span class="required">*</span></label>
                        <input type="text" name="code_cours" class="form-control" placeholder="Ex: INF101" required>
                    </div>
                    <div class="form-group">
                        <label>Intitulé <span class="required">*</span></label>
                        <input type="text" name="intitule" class="form-control" placeholder="Ex: Algorithmique" required>
                    </div>
                    <div class="form-group">
                        <label>Enseignant</label>
                        <select name="enseignant_id" class="form-control">
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($enseignants as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Volume horaire</label>
                        <input type="number" name="volume_horaire" class="form-control" placeholder="Ex: 45" value="0">
                    </div>
                    <div class="form-group">
                        <label>Coefficient</label>
                        <input type="number" name="coefficient" class="form-control" value="1">
                    </div>
                    <div class="form-group">
                        <label>Niveau</label>
                        <input type="text" name="niveau" class="form-control" placeholder="Ex: Licence 1">
                    </div>
                    <div class="form-group">
                        <label>Filière</label>
                        <input type="text" name="filiere" class="form-control" placeholder="Ex: Informatique">
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" placeholder="Description du cours..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier Cours -->
<div class="modal-overlay" id="modalEditCours">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-edit" style="color:var(--info);margin-right:8px;"></i> Modifier le cours</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/edit.php">
            <input type="hidden" name="type" value="cours">
            <input type="hidden" name="id" value="">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Code cours <span class="required">*</span></label>
                        <input type="text" name="code_cours" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Intitulé <span class="required">*</span></label>
                        <input type="text" name="intitule" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Enseignant</label>
                        <select name="enseignant_id" class="form-control">
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($enseignants as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Volume horaire</label>
                        <input type="number" name="volume_horaire" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Coefficient</label>
                        <input type="number" name="coefficient" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Niveau</label>
                        <input type="text" name="niveau" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Filière</label>
                        <input type="text" name="filiere" class="form-control">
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
