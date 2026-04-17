<?php
/**
 * Gestion des Paiements
 * IUA Vacations - Institut Universitaire d'Abidjan
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Gestion des Paiements';
$currentPage = 'paiements';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$search = cleanInput($_GET['search'] ?? '');
$filterStatut = cleanInput($_GET['statut'] ?? '');
$where = '';
$params = [];
$conditions = [];

if (!empty($search)) {
    $conditions[] = "(e.nom LIKE ? OR e.prenom LIKE ? OR p.reference LIKE ?)";
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s]);
}
if (!empty($filterStatut)) {
    $conditions[] = "p.statut = ?";
    $params[] = $filterStatut;
}
if (!empty($conditions)) $where = "WHERE " . implode(" AND ", $conditions);

$total = executeQuery("SELECT COUNT(*) as total FROM paiements p JOIN enseignants e ON p.enseignant_id = e.id $where", $params)->fetch()['total'];
$totalPages = ceil($total / $perPage);

$paiements = executeQuery("
    SELECT p.*, e.nom AS enseignant_nom, e.prenom AS enseignant_prenom, e.taux_horaire AS enseignant_taux
    FROM paiements p
    JOIN enseignants e ON p.enseignant_id = e.id
    $where
    ORDER BY p.created_at DESC
    LIMIT $perPage OFFSET $offset
", $params)->fetchAll();

$enseignants = executeQuery("SELECT id, nom, prenom, taux_horaire FROM enseignants WHERE statut = 'actif' ORDER BY nom")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-money-bill-wave" style="color:var(--primary);margin-right:10px;"></i>Paiements</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Paiements</p>
    </div>
    <button class="btn btn-primary" data-modal="modalAddPaiement">
        <i class="fas fa-plus"></i> Nouveau paiement
    </button>
</div>

<div class="filter-bar">
    <div class="search-input">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <form method="GET" style="display:flex;gap:10px;align-items:center;">
        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
        <select name="statut" class="form-control" style="width:auto;">
            <option value="">Tous les statuts</option>
            <option value="en_attente" <?= $filterStatut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
            <option value="paye" <?= $filterStatut === 'paye' ? 'selected' : '' ?>>Payé</option>
            <option value="annule" <?= $filterStatut === 'annule' ? 'selected' : '' ?>>Annulé</option>
        </select>
        <button type="submit" class="btn btn-sm btn-outline"><i class="fas fa-filter"></i> Filtrer</button>
        <?php if (!empty($filterStatut)): ?>
        <a href="<?= BASE_URL ?>admin/paiements.php" class="btn btn-sm btn-outline"><i class="fas fa-times"></i></a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Historique des paiements (<?= $total ?>)</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Réf.</th>
                        <th>Enseignant</th>
                        <th>Période</th>
                        <th>Heures</th>
                        <th>Taux</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paiements)): ?>
                    <tr><td colspan="9"><div class="empty-state"><i class="fas fa-wallet"></i><h3>Aucun paiement</h3></div></td></tr>
                    <?php else: foreach ($paiements as $p): ?>
                    <tr>
                        <td><span class="badge info"><?= htmlspecialchars($p['reference'] ?? '—') ?></span></td>
                        <td><strong><?= htmlspecialchars($p['enseignant_prenom'] . ' ' . $p['enseignant_nom']) ?></strong></td>
                        <td><?= htmlspecialchars($p['mois'] . ' ' . $p['annee']) ?></td>
                        <td><?= number_format($p['total_heures'], 1) ?>h</td>
                        <td><?= number_format($p['taux_horaire'], 0, ',', ' ') ?> FCFA</td>
                        <td><strong style="color:var(--success);"><?= number_format($p['montant_total'], 0, ',', ' ') ?> FCFA</strong></td>
                        <td>
                            <?php
                            $modeLabels = ['virement' => 'Virement', 'cheque' => 'Chèque', 'especes' => 'Espèces', 'mobile_money' => 'Mobile Money'];
                            ?>
                            <?= $modeLabels[$p['mode_paiement']] ?? $p['mode_paiement'] ?>
                        </td>
                        <td>
                            <?php
                            $ps = ['en_attente' => ['warning', 'En attente'], 'paye' => ['success', 'Payé'], 'annule' => ['danger', 'Annulé']];
                            $s = $ps[$p['statut']] ?? ['info', $p['statut']];
                            ?>
                            <span class="badge <?= $s[0] ?>"><?= $s[1] ?></span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn-icon edit" title="Modifier" data-modal="modalEditPaiement"
                                    data-edit='<?= json_encode([
                                        "id" => $p["id"],
                                        "enseignant_id" => $p["enseignant_id"],
                                        "mois" => $p["mois"],
                                        "annee" => $p["annee"],
                                        "total_heures" => $p["total_heures"],
                                        "taux_horaire" => $p["taux_horaire"],
                                        "montant_total" => $p["montant_total"],
                                        "statut" => $p["statut"],
                                        "date_paiement" => $p["date_paiement"],
                                        "reference" => $p["reference"],
                                        "mode_paiement" => $p["mode_paiement"]
                                    ]) ?>'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <a href="<?= BASE_URL ?>actions/delete.php?type=paiement&id=<?= $p['id'] ?>"
                                   class="btn-icon delete btn-delete" title="Supprimer" data-confirm="Supprimer ce paiement ?">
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
    <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&statut=<?= urlencode($filterStatut) ?>"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
        <?php if ($p == $page): ?><span class="active"><?= $p ?></span>
        <?php else: ?><a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&statut=<?= urlencode($filterStatut) ?>"><?= $p ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?><a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&statut=<?= urlencode($filterStatut) ?>"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
</div>
<?php endif; ?>

<!-- Modal Ajouter Paiement -->
<div class="modal-overlay" id="modalAddPaiement">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-money-check-alt" style="color:var(--primary);margin-right:8px;"></i> Nouveau paiement</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/add.php">
            <input type="hidden" name="type" value="paiement">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Enseignant <span class="required">*</span></label>
                        <select name="enseignant_id" id="enseignant_id_paiement" class="form-control" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($enseignants as $e): ?>
                            <option value="<?= $e['id'] ?>" data-taux="<?= $e['taux_horaire'] ?>">
                                <?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?> (<?= number_format($e['taux_horaire'], 0, ',', ' ') ?> FCFA/h)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Mois <span class="required">*</span></label>
                        <select name="mois" class="form-control" required>
                            <?php foreach (['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'] as $m): ?>
                            <option value="<?= $m ?>"><?= $m ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Année <span class="required">*</span></label>
                        <input type="number" name="annee" class="form-control" value="<?= date('Y') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Total heures <span class="required">*</span></label>
                        <input type="number" name="total_heures" id="total_heures" class="form-control" step="0.5" required>
                    </div>
                    <div class="form-group">
                        <label>Taux horaire (FCFA) <span class="required">*</span></label>
                        <input type="number" name="taux_horaire" id="taux_horaire" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Montant total (auto)</label>
                        <input type="text" id="montant_total" class="form-control" readonly placeholder="Calculé automatiquement">
                        <input type="hidden" name="montant_total" id="montant_total_hidden">
                    </div>
                    <div class="form-group">
                        <label>Référence</label>
                        <input type="text" name="reference" class="form-control" placeholder="Ex: PAY-2026-001" value="PAY-<?= date('Y') ?>-">
                    </div>
                    <div class="form-group">
                        <label>Mode de paiement</label>
                        <select name="mode_paiement" class="form-control">
                            <option value="virement">Virement</option>
                            <option value="cheque">Chèque</option>
                            <option value="especes">Espèces</option>
                            <option value="mobile_money">Mobile Money</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="statut" class="form-control">
                            <option value="en_attente">En attente</option>
                            <option value="paye">Payé</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date de paiement</label>
                        <input type="date" name="date_paiement" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier Paiement -->
<div class="modal-overlay" id="modalEditPaiement">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-edit" style="color:var(--info);margin-right:8px;"></i> Modifier le paiement</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/edit.php">
            <input type="hidden" name="type" value="paiement">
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
                        <label>Mois <span class="required">*</span></label>
                        <select name="mois" class="form-control" required>
                            <?php foreach (['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'] as $m): ?>
                            <option value="<?= $m ?>"><?= $m ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Année</label>
                        <input type="number" name="annee" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Total heures</label>
                        <input type="number" name="total_heures" class="form-control" step="0.5" required>
                    </div>
                    <div class="form-group">
                        <label>Taux horaire (FCFA)</label>
                        <input type="number" name="taux_horaire" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Montant total (FCFA)</label>
                        <input type="number" name="montant_total" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Référence</label>
                        <input type="text" name="reference" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Mode de paiement</label>
                        <select name="mode_paiement" class="form-control">
                            <option value="virement">Virement</option>
                            <option value="cheque">Chèque</option>
                            <option value="especes">Espèces</option>
                            <option value="mobile_money">Mobile Money</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="statut" class="form-control">
                            <option value="en_attente">En attente</option>
                            <option value="paye">Payé</option>
                            <option value="annule">Annulé</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date de paiement</label>
                        <input type="date" name="date_paiement" class="form-control">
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
