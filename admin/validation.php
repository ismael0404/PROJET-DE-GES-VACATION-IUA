<?php
/**
 * Validation des vacations (Admin)
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Validation des vacations';
$currentPage = 'validation';

$filterStatut = cleanInput($_GET['statut'] ?? 'en_attente');
$filterEnseignant = intval($_GET['enseignant_id'] ?? 0);

$where = "WHERE 1=1";
$params = [];
if (!empty($filterStatut)) { $where .= " AND v.validation_statut = ?"; $params[] = $filterStatut; }
if ($filterEnseignant > 0) { $where .= " AND v.enseignant_id = ?"; $params[] = $filterEnseignant; }

$vacations = executeQuery("
    SELECT v.*, e.nom AS ens_nom, e.prenom AS ens_prenom, c.intitule AS cours_intitule, c.code_cours,
           u.prenom AS val_prenom, u.nom AS val_nom
    FROM vacations v
    JOIN enseignants e ON v.enseignant_id = e.id
    JOIN cours c ON v.cours_id = c.id
    LEFT JOIN users u ON v.validated_by = u.id
    $where
    ORDER BY v.date_vacation DESC
", $params)->fetchAll();

$enseignants = executeQuery("SELECT id, nom, prenom FROM enseignants WHERE statut = 'actif' ORDER BY nom")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-check-double" style="color:var(--primary);margin-right:10px;"></i>Validation des vacations</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Validation</p>
    </div>
</div>

<div class="filter-bar">
    <form method="GET" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <select name="statut" class="form-control" style="width:auto;">
            <option value="en_attente" <?= $filterStatut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
            <option value="validee" <?= $filterStatut === 'validee' ? 'selected' : '' ?>>Validées</option>
            <option value="refusee" <?= $filterStatut === 'refusee' ? 'selected' : '' ?>>Refusées</option>
            <option value="" <?= $filterStatut === '' ? 'selected' : '' ?>>Toutes</option>
        </select>
        <select name="enseignant_id" class="form-control" style="width:auto;">
            <option value="0">Tous les enseignants</option>
            <?php foreach ($enseignants as $e): ?>
            <option value="<?= $e['id'] ?>" <?= $filterEnseignant == $e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter"></i> Filtrer</button>
        <a href="<?= BASE_URL ?>admin/validation.php" class="btn btn-sm btn-outline"><i class="fas fa-undo"></i></a>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Vacations (<?= count($vacations) ?>)</h2>
        <?php if ($filterStatut === 'en_attente' && count($vacations) > 0): ?>
        <button class="btn btn-sm btn-success" onclick="if(confirm('Valider toutes les vacations en attente ?')){document.getElementById('formValiderTout').submit();}">
            <i class="fas fa-check-double"></i> Tout valider
        </button>
        <form id="formValiderTout" method="POST" action="<?= BASE_URL ?>api/validation.php" style="display:none;">
            <input type="hidden" name="action" value="validate_all">
        </form>
        <?php endif; ?>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll"></th>
                        <th>Enseignant</th>
                        <th>Cours</th>
                        <th>Date</th>
                        <th>Durée</th>
                        <th>H.Sup</th>
                        <th>Montant</th>
                        <th>Validation</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vacations)): ?>
                    <tr><td colspan="9"><div class="empty-state"><i class="fas fa-check-circle"></i><h3>Aucune vacation à afficher</h3></div></td></tr>
                    <?php else: foreach ($vacations as $v): ?>
                    <tr>
                        <td><input type="checkbox" class="vacation-check" value="<?= $v['id'] ?>"></td>
                        <td><strong><?= htmlspecialchars($v['ens_prenom'] . ' ' . $v['ens_nom']) ?></strong></td>
                        <td><span class="badge info"><?= htmlspecialchars($v['code_cours']) ?></span> <?= htmlspecialchars($v['cours_intitule']) ?></td>
                        <td><?= formatDate($v['date_vacation']) ?><br><small style="color:var(--text-muted)"><?= substr($v['heure_debut'], 0, 5) ?>-<?= substr($v['heure_fin'], 0, 5) ?></small></td>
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
                            <?php
                            $vs = ['en_attente'=>['warning','En attente'],'validee'=>['success','Validée'],'refusee'=>['danger','Refusée']];
                            $vb = $vs[$v['validation_statut']] ?? ['info', $v['validation_statut']];
                            ?>
                            <span class="badge <?= $vb[0] ?>"><?= $vb[1] ?></span>
                            <?php if ($v['validated_by']): ?>
                            <br><small style="color:var(--text-muted)">par <?= htmlspecialchars($v['val_prenom'] . ' ' . $v['val_nom']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($v['validation_statut'] === 'en_attente'): ?>
                            <div class="btn-group">
                                <button class="btn-icon success" title="Valider" onclick="validateVacation(<?= $v['id'] ?>, 'validee')">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn-icon delete" title="Refuser" onclick="let c=prompt('Raison du refus:');if(c!==null)validateVacation(<?= $v['id'] ?>,'refusee',c)">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <?php else: ?>
                            <span style="color:var(--text-muted)">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
