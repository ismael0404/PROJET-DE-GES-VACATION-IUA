<?php
/**
 * Dashboard Admin enrichi
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Tableau de bord';
$currentPage = 'dashboard';

// Statistiques générales
$totalEnseignants = countRows('enseignants', "statut = 'actif'");
$totalCours = countRows('cours');
$totalHeures = executeQuery("SELECT COALESCE(SUM(duree_heures), 0) as total FROM vacations WHERE statut = 'effectuee'")->fetch()['total'];
$totalPaiements = executeQuery("SELECT COALESCE(SUM(montant_total), 0) as total FROM paiements WHERE statut = 'paye'")->fetch()['total'];
$pendingValidation = countRows('vacations', "validation_statut = 'en_attente'");
$pendingAccounts = countRows('users', "statut = 'en_attente'");
$pendingPayments = countRows('paiements', "statut = 'en_attente'");

// Heures supplémentaires
$totalHeuresSup = executeQuery("SELECT COALESCE(SUM(heures_supplementaires), 0) as t FROM vacations WHERE statut = 'effectuee'")->fetch()['t'];
$vacationsValideesMois = countRows('vacations', "validation_statut = 'validee' AND MONTH(date_vacation) = ? AND YEAR(date_vacation) = ?", [date('n'), date('Y')]);

// Heures par mois (6 derniers mois) - normales vs sup
$heuresParMois = executeQuery("
    SELECT DATE_FORMAT(date_vacation, '%Y-%m') as mois,
           SUM(COALESCE(heures_normales, duree_heures)) as normales,
           SUM(COALESCE(heures_supplementaires, 0)) as sup,
           SUM(duree_heures) as total
    FROM vacations WHERE statut = 'effectuee'
    GROUP BY DATE_FORMAT(date_vacation, '%Y-%m')
    ORDER BY mois DESC LIMIT 6
")->fetchAll();
$heuresParMois = array_reverse($heuresParMois);

// Top 5 enseignants
$topEnseignants = executeQuery("
    SELECT e.nom, e.prenom, SUM(v.duree_heures) as total_h,
           COALESCE(s.score, 0) as score
    FROM vacations v
    JOIN enseignants e ON v.enseignant_id = e.id
    LEFT JOIN enseignant_scores s ON s.enseignant_id = e.id
    WHERE v.statut = 'effectuee'
    GROUP BY v.enseignant_id ORDER BY total_h DESC LIMIT 5
")->fetchAll();

// Dernières vacations
$dernieresVacations = executeQuery("
    SELECT v.*, e.nom AS enseignant_nom, e.prenom AS enseignant_prenom, c.intitule AS cours_intitule
    FROM vacations v
    JOIN enseignants e ON v.enseignant_id = e.id
    JOIN cours c ON v.cours_id = c.id
    ORDER BY v.date_vacation DESC LIMIT 5
")->fetchAll();

// Derniers paiements
$derniersPaiements = executeQuery("
    SELECT p.*, e.nom AS enseignant_nom, e.prenom AS enseignant_prenom
    FROM paiements p
    JOIN enseignants e ON p.enseignant_id = e.id
    ORDER BY p.created_at DESC LIMIT 5
")->fetchAll();

// Activité récente
$recentLogs = executeQuery("
    SELECT l.*, u.nom, u.prenom, u.role
    FROM activity_logs l
    LEFT JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC LIMIT 8
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Cartes statistiques -->
<div class="stats-grid">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="stat-info">
            <h3 class="stat-counter" data-target="<?= $totalEnseignants ?>"><?= $totalEnseignants ?></h3>
            <p>Enseignants actifs</p>
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <h3><?= number_format($totalHeures, 0, ',', ' ') ?>h</h3>
            <p>Heures effectuées</p>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-fire"></i></div>
        <div class="stat-info">
            <h3><?= number_format($totalHeuresSup, 1) ?>h</h3>
            <p>Heures supplémentaires</p>
        </div>
    </div>
    <div class="stat-card accent">
        <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-info">
            <h3><?= formatMontant($totalPaiements) ?></h3>
            <p>Paiements effectués</p>
        </div>
    </div>
</div>

<!-- Alertes en cours -->
<?php if ($pendingValidation > 0 || $pendingAccounts > 0 || $pendingPayments > 0): ?>
<div class="stats-grid" style="margin-bottom:24px;">
    <?php if ($pendingValidation > 0): ?>
    <a href="<?= BASE_URL ?>admin/validation.php" class="stat-card danger" style="cursor:pointer;">
        <div class="stat-icon"><i class="fas fa-check-double"></i></div>
        <div class="stat-info"><h3><?= $pendingValidation ?></h3><p>Vacations à valider</p></div>
    </a>
    <?php endif; ?>
    <?php if ($pendingAccounts > 0): ?>
    <a href="<?= BASE_URL ?>admin/comptes.php" class="stat-card info" style="cursor:pointer;">
        <div class="stat-icon"><i class="fas fa-user-clock"></i></div>
        <div class="stat-info"><h3><?= $pendingAccounts ?></h3><p>Comptes en attente</p></div>
    </a>
    <?php endif; ?>
    <?php if ($pendingPayments > 0): ?>
    <a href="<?= BASE_URL ?>admin/paiements.php" class="stat-card warning" style="cursor:pointer;">
        <div class="stat-icon"><i class="fas fa-wallet"></i></div>
        <div class="stat-info"><h3><?= $pendingPayments ?></h3><p>Paiements en attente</p></div>
    </a>
    <?php endif; ?>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-info"><h3><?= $vacationsValideesMois ?></h3><p>Validées ce mois</p></div>
    </div>
</div>
<?php endif; ?>

<!-- Graphique + Activité -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-chart-area"></i> Heures par mois (normales vs sup)</h2>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="chartHeures" height="250"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-trophy"></i> Top enseignants</h2>
        </div>
        <div class="card-body">
            <?php foreach ($topEnseignants as $i => $te): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px 0;<?= $i < count($topEnseignants)-1 ? 'border-bottom:1px solid var(--border-light);' : '' ?>">
                <div style="width:28px;height:28px;border-radius:50%;background:<?= $i < 3 ? 'var(--warning)' : 'var(--secondary)' ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex-shrink:0;">
                    <?= $i + 1 ?>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;font-size:14px;"><?= htmlspecialchars($te['prenom'] . ' ' . $te['nom']) ?></div>
                    <div style="font-size:12px;color:var(--text-muted);"><?= number_format($te['total_h'], 1) ?>h • Score: <?= $te['score'] ?>/100</div>
                </div>
                <div style="background:var(--primary-light);color:var(--primary);padding:4px 10px;border-radius:20px;font-size:12px;font-weight:700;">
                    <?= number_format($te['total_h'], 0) ?>h
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($topEnseignants)): ?>
            <p style="color:var(--text-muted);text-align:center;padding:20px;">Aucune donnée</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Dernières vacations & paiements -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-clock"></i> Dernières vacations</h2>
            <a href="<?= BASE_URL ?>admin/vacations.php" class="btn btn-sm btn-outline">Voir tout</a>
        </div>
        <div class="card-body no-padding">
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Enseignant</th><th>Cours</th><th>Date</th><th>Durée</th><th>Workflow</th></tr></thead>
                    <tbody>
                        <?php if (empty($dernieresVacations)): ?>
                        <tr><td colspan="5"><div class="empty-state"><p>Aucune vacation</p></div></td></tr>
                        <?php else: foreach ($dernieresVacations as $v): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($v['enseignant_prenom'] . ' ' . $v['enseignant_nom']) ?></strong></td>
                            <td><?= htmlspecialchars($v['cours_intitule']) ?></td>
                            <td><?= formatDate($v['date_vacation']) ?></td>
                            <td>
                                <strong><?= number_format($v['duree_heures'], 1) ?>h</strong>
                                <?php if (($v['heures_supplementaires'] ?? 0) > 0): ?>
                                <span class="badge-sup">🔥 +<?= number_format($v['heures_supplementaires'], 1) ?>h</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= getWorkflowColor($v['workflow_statut'] ?? 'termine') ?>">
                                    <i class="fas <?= getWorkflowIcon($v['workflow_statut'] ?? 'termine') ?>" style="margin-right:4px;font-size:10px;"></i>
                                    <?= getWorkflowLabel($v['workflow_statut'] ?? 'termine') ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-money-bill-wave"></i> Derniers paiements</h2>
            <a href="<?= BASE_URL ?>admin/paiements.php" class="btn btn-sm btn-outline">Voir tout</a>
        </div>
        <div class="card-body no-padding">
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Enseignant</th><th>Période</th><th>Montant</th><th>Statut</th></tr></thead>
                    <tbody>
                        <?php if (empty($derniersPaiements)): ?>
                        <tr><td colspan="4"><div class="empty-state"><p>Aucun paiement</p></div></td></tr>
                        <?php else: foreach ($derniersPaiements as $p): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['enseignant_prenom'] . ' ' . $p['enseignant_nom']) ?></strong></td>
                            <td><?= htmlspecialchars($p['mois'] . ' ' . $p['annee']) ?></td>
                            <td><strong style="color:var(--success)"><?= formatMontant($p['montant_total']) ?></strong></td>
                            <td>
                                <?php $ps = ['en_attente'=>['warning','En attente'],'paye'=>['success','Payé'],'annule'=>['danger','Annulé']]; $s = $ps[$p['statut']] ?? ['info',$p['statut']]; ?>
                                <span class="badge <?= $s[0] ?>"><?= $s[1] ?></span>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<?php
$chartLabels = array_map(fn($m) => $m['mois'], $heuresParMois);
$chartNormales = array_map(fn($m) => floatval($m['normales']), $heuresParMois);
$chartSup = array_map(fn($m) => floatval($m['sup']), $heuresParMois);
$extraJs = "
const ctx = document.getElementById('chartHeures');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: " . json_encode($chartLabels) . ",
            datasets: [{
                label: 'Heures normales',
                data: " . json_encode($chartNormales) . ",
                backgroundColor: 'rgba(49, 130, 206, 0.2)',
                borderColor: '#3182ce',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false
            },{
                label: 'Heures sup',
                data: " . json_encode($chartSup) . ",
                backgroundColor: 'rgba(221, 107, 32, 0.25)',
                borderColor: '#dd6b20',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top', labels: { usePointStyle: true, padding: 16 } } },
            scales: {
                y: { beginAtZero: true, stacked: true, grid: { color: getComputedStyle(document.documentElement).getPropertyValue('--border-light').trim() || '#edf2f7' } },
                x: { stacked: true, grid: { display: false } }
            }
        }
    });
}";
?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
