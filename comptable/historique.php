<?php
/**
 * Historique des paiements (Comptable) - v4.0
 * IUA Vacations
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['comptable']);

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=historique_paiements_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Reference', 'Enseignant', 'Periode', 'Heures Normales', 'Heures Sup', 'Montant Total', 'Mode', 'Statut', 'Encaissement']);
    
    $paiementsCSV = executeQuery("
        SELECT p.*, e.nom, e.prenom 
        FROM paiements p JOIN enseignants e ON p.enseignant_id = e.id 
        ORDER BY p.created_at DESC
    ")->fetchAll();
    
    foreach ($paiementsCSV as $p) {
        fputcsv($output, [
            $p['reference'],
            $p['prenom'] . ' ' . $p['nom'],
            $p['mois'] . ' ' . $p['annee'],
            $p['total_heures'],
            $p['total_heures_sup'] ?? 0,
            $p['montant_total'],
            $p['mode_paiement'],
            $p['statut'],
            $p['statut_encaissement']
        ]);
    }
    fclose($output);
    exit;
}

$pageTitle = 'Historique des paiements';
$currentPage = 'historique';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$search = cleanInput($_GET['search'] ?? '');
$where = '';
$params = [];
if (!empty($search)) {
    $where = "WHERE e.nom LIKE ? OR e.prenom LIKE ? OR p.reference LIKE ?";
    $s = "%$search%";
    $params = [$s, $s, $s];
}

$total = executeQuery("SELECT COUNT(*) as t FROM paiements p JOIN enseignants e ON p.enseignant_id = e.id $where", $params)->fetch()['t'];
$totalPages = ceil($total / $perPage);

$paiements = executeQuery("
    SELECT p.*, e.nom AS ens_nom, e.prenom AS ens_prenom
    FROM paiements p JOIN enseignants e ON p.enseignant_id = e.id
    $where ORDER BY p.annee DESC, p.created_at DESC
    LIMIT $perPage OFFSET $offset
", $params)->fetchAll();

$totalPaye = executeQuery("SELECT COALESCE(SUM(montant_total), 0) as t FROM paiements WHERE statut = 'paye'")->fetch()['t'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-history" style="color:var(--primary);margin-right:10px;"></i>Historique</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>comptable/dashboard.php">Dashboard</a> / Historique</p>
    </div>
    <div style="display:flex; gap:10px; align-items:center;">
        <div class="badge accent" style="font-size:14px;padding:8px 16px;">Total payé : <?= formatMontant($totalPaye) ?></div>
        <a href="?export=csv" class="btn btn-outline"><i class="fas fa-file-csv"></i> Exporter CSV</a>
        <button class="btn btn-outline" onclick="window.print()"><i class="fas fa-file-pdf"></i> Imprimer / PDF</button>
    </div>
</div>

<div class="filter-bar">
    <div class="search-input">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
    </div>
</div>

<div class="card">
    <div class="card-header"><h2><i class="fas fa-list"></i> Tous les paiements (<?= $total ?>)</h2></div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Réf. / Enseignant</th><th>Période</th><th>Montant</th><th>Mode</th><th>Suivi du Workflow (Timeline)</th></tr></thead>
                <tbody>
                    <?php if (empty($paiements)): ?>
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-history"></i><h3>Aucun paiement</h3></div></td></tr>
                    <?php else: foreach ($paiements as $p): ?>
                    <tr>
                        <td>
                            <span class="badge info" style="margin-bottom:5px;display:inline-block;"><?= htmlspecialchars($p['reference'] ?? '—') ?></span><br>
                            <strong><?= htmlspecialchars($p['ens_prenom'] . ' ' . $p['ens_nom']) ?></strong>
                        </td>
                        <td><?= htmlspecialchars($p['mois'] . ' ' . $p['annee']) ?></td>
                        <td>
                            <strong style="color:var(--success)"><?= formatMontant($p['montant_total']) ?></strong><br>
                            <small class="text-muted"><?= number_format($p['total_heures'], 1) ?>h N / <?= number_format($p['total_heures_sup'] ?? 0, 1) ?>h S</small>
                        </td>
                        <td><?php $ml = ['banque'=>'Banque','caisse'=>'Caisse','mobile_money'=>'Mobile Money', 'virement'=>'Banque', 'especes'=>'Caisse']; echo $ml[$p['mode_paiement']] ?? $p['mode_paiement']; ?></td>
                        <td>
                            <!-- Timeline visuelle -->
                            <div style="display:flex; align-items:center; gap:5px; font-size:12px;">
                                <!-- Etape 1: Calcul -->
                                <div title="Calcul effectué" style="color:var(--success);"><i class="fas fa-check-circle"></i> Calculé</div>
                                <div style="flex:1; height:2px; background:<?= $p['validated_by_comptable'] ? 'var(--success)' : 'var(--border)' ?>;"></div>
                                
                                <!-- Etape 2: Validation -->
                                <div title="Validation" style="color:<?= $p['validated_by_comptable'] ? 'var(--success)' : 'var(--text-muted)' ?>;">
                                    <i class="fas <?= $p['validated_by_comptable'] ? 'fa-check-circle' : 'fa-circle' ?>"></i> Validé
                                </div>
                                <div style="flex:1; height:2px; background:<?= ($p['statut'] === 'paye') ? 'var(--success)' : 'var(--border)' ?>;"></div>
                                
                                <!-- Etape 3: Prêt / Payé -->
                                <div title="Généré" style="color:<?= ($p['statut'] === 'paye') ? 'var(--success)' : 'var(--text-muted)' ?>;">
                                    <i class="fas <?= ($p['statut'] === 'paye') ? 'fa-check-circle' : 'fa-circle' ?>"></i> Dispo
                                </div>
                                <div style="flex:1; height:2px; background:<?= ($p['statut_encaissement'] === 'encaisse') ? 'var(--success)' : 'var(--border)' ?>;"></div>
                                
                                <!-- Etape 4: Encaissé -->
                                <div title="Encaissé" style="color:<?= ($p['statut_encaissement'] === 'encaisse') ? 'var(--success)' : 'var(--text-muted)' ?>;">
                                    <i class="fas <?= ($p['statut_encaissement'] === 'encaisse') ? 'fa-check-circle' : 'fa-circle' ?>"></i> Encaissé
                                </div>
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
    <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
        <?php if ($p == $page): ?><span class="active"><?= $p ?></span>
        <?php else: ?><a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>"><?= $p ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?><a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
</div>
<?php endif; ?>

<style>
@media print {
    body { background: #fff; }
    .sidebar, .page-header .btn-outline, .filter-bar, .pagination { display: none !important; }
    .main-content { margin-left: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #ddd; }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
