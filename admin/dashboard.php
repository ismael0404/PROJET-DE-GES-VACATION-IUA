<?php
/**
 * Dashboard Admin Décisionnel
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Tableau de bord';
$currentPage = 'dashboard';

// 1. Statistiques Générales KPI
$totalEnseignants = countRows('enseignants', "statut = 'actif'");
$totalHeuresGlobal = executeQuery("SELECT COALESCE(SUM(duree_heures), 0) as total FROM vacations WHERE statut = 'effectuee'")->fetch()['total'];
$totalHeuresSupGlobal = executeQuery("SELECT COALESCE(SUM(heures_supplementaires), 0) as t FROM vacations WHERE statut = 'effectuee'")->fetch()['t'];
$totalDepenses = executeQuery("SELECT COALESCE(SUM(montant_total), 0) as total FROM paiements WHERE statut = 'paye'")->fetch()['total'];

$pendingValidation = countRows('vacations', "validation_statut = 'en_attente'");
$pendingAccounts = countRows('users', "statut = 'en_attente'");
$pendingPayments = countRows('paiements', "statut = 'en_attente'");

// 2. Alertes & Recommandations Intelligentes
$recommandations = [];

// Enseignants surchargés (> 40h dans le mois courant)
$enseignantsSurcharges = executeQuery("
    SELECT e.prenom, e.nom, SUM(v.duree_heures) as total_h 
    FROM vacations v JOIN enseignants e ON v.enseignant_id = e.id 
    WHERE MONTH(v.date_vacation) = MONTH(CURRENT_DATE()) AND YEAR(v.date_vacation) = YEAR(CURRENT_DATE()) AND v.statut = 'effectuee'
    GROUP BY e.id HAVING total_h > 40
")->fetchAll();
foreach($enseignantsSurcharges as $es) {
    $recommandations[] = ['type' => 'danger', 'icon' => 'fa-exclamation-triangle', 'msg' => "L'enseignant {$es['prenom']} {$es['nom']} est surchargé ce mois-ci ({$es['total_h']}h)."];
}

// Vacations non validées depuis plus de 7 jours
$vieillesVacations = countRows('vacations', "validation_statut = 'en_attente' AND date_vacation < DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)");
if ($vieillesVacations > 0) {
    $recommandations[] = ['type' => 'warning', 'icon' => 'fa-clock', 'msg' => "$vieillesVacations vacation(s) en attente de validation depuis plus de 7 jours."];
}

// Cours avec trop d'heures (Alerte budgétaire > 100h)
$coursTropHeures = executeQuery("
    SELECT c.intitule, SUM(v.duree_heures) as total_h 
    FROM vacations v JOIN cours c ON v.cours_id = c.id 
    GROUP BY c.id HAVING total_h > 100
")->fetchAll();
foreach($coursTropHeures as $cth) {
    $recommandations[] = ['type' => 'info', 'icon' => 'fa-book-open', 'msg' => "Le cours '{$cth['intitule']}' accumule beaucoup d'heures ({$cth['total_h']}h)."];
}

if ($pendingPayments > 0) {
    $recommandations[] = ['type' => 'warning', 'icon' => 'fa-wallet', 'msg' => "$pendingPayments paiement(s) en attente de validation."];
}

// 3. Données pour Graphiques (Chart.js)
$heuresParMois = executeQuery("
    SELECT DATE_FORMAT(date_vacation, '%Y-%m') as mois,
           SUM(COALESCE(heures_normales, duree_heures)) as normales,
           SUM(COALESCE(heures_supplementaires, 0)) as sup
    FROM vacations WHERE statut = 'effectuee'
    GROUP BY DATE_FORMAT(date_vacation, '%Y-%m')
    ORDER BY mois DESC LIMIT 6
")->fetchAll();
$heuresParMois = array_reverse($heuresParMois);

$depensesParMois = executeQuery("
    SELECT mois, annee, SUM(montant_total) as total
    FROM paiements WHERE statut = 'paye'
    GROUP BY annee, mois
    ORDER BY annee DESC, STR_TO_DATE(CONCAT('01-', mois, '-', annee), '%d-%M-%Y') DESC LIMIT 6
")->fetchAll();
$depensesParMois = array_reverse($depensesParMois); // Ordonner chronologiquement (approximation)

$repartitionCours = executeQuery("
    SELECT c.intitule, SUM(v.duree_heures) as total_h
    FROM vacations v JOIN cours c ON v.cours_id = c.id
    WHERE v.statut = 'effectuee'
    GROUP BY c.id ORDER BY total_h DESC LIMIT 5
")->fetchAll();

// 4. Statistiques Temps Réel (Activité)
$connexionsDuJour = executeQuery("SELECT COUNT(DISTINCT user_id) as total FROM activity_logs WHERE action = 'connexion' AND DATE(created_at) = CURRENT_DATE()")->fetch()['total'];

$recentLogs = executeQuery("
    SELECT l.*, u.nom, u.prenom, u.role
    FROM activity_logs l
    LEFT JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC LIMIT 6
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Cartes Statistiques Décisionnelles -->
<div class="stats-grid" style="margin-bottom: 25px;">
    <div class="stat-card primary" style="background: linear-gradient(135deg, #3182ce 0%, #2b6cb0 100%); color: white; border: none; box-shadow: 0 10px 15px -3px rgba(49, 130, 206, 0.4);">
        <div class="stat-icon" style="background: rgba(255,255,255,0.2); color: white;"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="stat-info">
            <h3 style="color: white; font-size: 28px;"><?= $totalEnseignants ?></h3>
            <p style="color: rgba(255,255,255,0.8); font-weight: 500;">Enseignants Actifs</p>
        </div>
    </div>
    
    <div class="stat-card success" style="background: linear-gradient(135deg, #38a169 0%, #2f855a 100%); color: white; border: none; box-shadow: 0 10px 15px -3px rgba(56, 161, 105, 0.4);">
        <div class="stat-icon" style="background: rgba(255,255,255,0.2); color: white;"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <h3 style="color: white; font-size: 28px;"><?= number_format($totalHeuresGlobal, 1) ?>h</h3>
            <p style="color: rgba(255,255,255,0.8); font-weight: 500;">Total Heures Effectuées</p>
        </div>
    </div>
    
    <div class="stat-card warning" style="background: linear-gradient(135deg, #dd6b20 0%, #c05621 100%); color: white; border: none; box-shadow: 0 10px 15px -3px rgba(221, 107, 32, 0.4);">
        <div class="stat-icon" style="background: rgba(255,255,255,0.2); color: white;"><i class="fas fa-fire"></i></div>
        <div class="stat-info">
            <h3 style="color: white; font-size: 28px;"><?= number_format($totalHeuresSupGlobal, 1) ?>h</h3>
            <p style="color: rgba(255,255,255,0.8); font-weight: 500;">Heures Supplémentaires</p>
        </div>
    </div>
    
    <div class="stat-card danger" style="background: linear-gradient(135deg, #805ad5 0%, #6b46c1 100%); color: white; border: none; box-shadow: 0 10px 15px -3px rgba(128, 90, 213, 0.4);">
        <div class="stat-icon" style="background: rgba(255,255,255,0.2); color: white;"><i class="fas fa-money-check-alt"></i></div>
        <div class="stat-info">
            <h3 style="color: white; font-size: 24px;"><?= formatMontant($totalDepenses) ?></h3>
            <p style="color: rgba(255,255,255,0.8); font-weight: 500;">Dépenses Totales</p>
        </div>
    </div>
</div>

<div class="grid-3" style="grid-template-columns: 2fr 1fr; margin-bottom: 25px;">
    
    <!-- Graphiques -->
    <div style="display:flex; flex-direction:column; gap:25px;">
        <div class="card" style="box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: none;">
            <div class="card-header" style="border-bottom: 1px solid var(--border-light); padding: 20px;">
                <h2 style="font-size: 16px; font-weight: 700; color: #2d3748;"><i class="fas fa-chart-line" style="color: var(--primary); margin-right: 8px;"></i> Évolution mensuelle (Heures)</h2>
            </div>
            <div class="card-body">
                <canvas id="chartHeures" height="250"></canvas>
            </div>
        </div>
        
        <div class="grid-2">
            <div class="card" style="box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: none;">
                <div class="card-header" style="border-bottom: 1px solid var(--border-light); padding: 20px;">
                    <h2 style="font-size: 16px; font-weight: 700; color: #2d3748;"><i class="fas fa-chart-pie" style="color: var(--warning); margin-right: 8px;"></i> Répartition par cours (Top 5)</h2>
                </div>
                <div class="card-body">
                    <canvas id="chartCours" height="200"></canvas>
                </div>
            </div>
            <div class="card" style="box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: none;">
                <div class="card-header" style="border-bottom: 1px solid var(--border-light); padding: 20px;">
                    <h2 style="font-size: 16px; font-weight: 700; color: #2d3748;"><i class="fas fa-chart-bar" style="color: #805ad5; margin-right: 8px;"></i> Évolution Dépenses</h2>
                </div>
                <div class="card-body">
                    <canvas id="chartDepenses" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Intelligence & Temps Réel -->
    <div style="display:flex; flex-direction:column; gap:25px;">
        
        <!-- Recommandations du système -->
        <div class="card" style="background: linear-gradient(to bottom right, #ffffff, #f7fafc); box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #e2e8f0;">
            <div class="card-header" style="border-bottom: 1px solid #edf2f7; padding: 15px 20px;">
                <h2 style="font-size: 16px; font-weight: 700; color: #2d3748;">
                    <i class="fas fa-brain" style="color: #ed8936; margin-right: 8px;"></i> Assistant Décisionnel
                </h2>
            </div>
            <div class="card-body" style="padding: 15px 20px;">
                <?php if(empty($recommandations)): ?>
                    <div style="text-align: center; padding: 20px 0; color: var(--success);">
                        <i class="fas fa-check-circle" style="font-size: 24px; margin-bottom: 10px;"></i>
                        <p style="font-weight: 600;">Le système est parfaitement sain.</p>
                        <p style="font-size: 12px; color: var(--text-muted);">Aucune alerte majeure détectée.</p>
                    </div>
                <?php else: foreach($recommandations as $rec): 
                    $colors = ['danger' => '#e53e3e', 'warning' => '#dd6b20', 'info' => '#3182ce'];
                    $bgColors = ['danger' => '#fff5f5', 'warning' => '#fffff0', 'info' => '#ebf8ff'];
                    $color = $colors[$rec['type']];
                    $bg = $bgColors[$rec['type']];
                ?>
                    <div style="display:flex; align-items:flex-start; gap: 12px; background: <?= $bg ?>; padding: 12px; border-radius: 8px; margin-bottom: 10px; border-left: 4px solid <?= $color ?>;">
                        <i class="fas <?= $rec['icon'] ?>" style="color: <?= $color ?>; margin-top: 3px;"></i>
                        <div style="font-size: 13px; font-weight: 500; color: #2d3748; line-height: 1.4;">
                            <?= $rec['msg'] ?>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
        
        <!-- Activité Temps Réel -->
        <div class="card" style="box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: none;">
            <div class="card-header" style="border-bottom: 1px solid var(--border-light); padding: 15px 20px; display:flex; justify-content:space-between; align-items:center;">
                <h2 style="font-size: 16px; font-weight: 700; color: #2d3748;"><i class="fas fa-satellite-dish" style="color: var(--success); margin-right: 8px;"></i> Activité Temps Réel</h2>
                <span class="badge success"><?= $connexionsDuJour ?> co. aujourd'hui</span>
            </div>
            <div class="card-body" style="padding: 15px 20px;">
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <?php if(empty($recentLogs)): ?>
                        <p style="text-align:center; color:var(--text-muted); font-size:13px;">Aucune activité</p>
                    <?php else: foreach($recentLogs as $log): 
                        $iconInfo = getLogActionIcon($log['action']);
                    ?>
                    <div style="display:flex; gap:12px; border-bottom: 1px solid var(--border-light); padding-bottom: 10px;">
                        <div style="width:30px; height:30px; border-radius:50%; background:var(--bg); display:flex; align-items:center; justify-content:center; color:var(--text-secondary); flex-shrink:0;">
                            <i class="fas <?= $iconInfo[0] ?>" style="font-size:12px;"></i>
                        </div>
                        <div>
                            <div style="font-size:13px; color:#2d3748;">
                                <strong><?= htmlspecialchars($log['prenom'] . ' ' . $log['nom'] ?: 'Système') ?></strong> 
                                a effectué l'action <span style="font-weight:600; color:var(--primary);"><?= $log['action'] ?></span>
                            </div>
                            <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                <i class="far fa-clock"></i> <?= timeAgo($log['created_at']) ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; endif; ?>
                    <a href="<?= BASE_URL ?>admin/logs.php" style="font-size: 13px; text-align: center; color: var(--primary); font-weight: 600; text-decoration: none; margin-top: 5px;">Voir tout l'historique &rarr;</a>
                </div>
            </div>
        </div>
        
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
// Graphique 1: Heures
const ctxHeures = document.getElementById('chartHeures');
if(ctxHeures) {
    new Chart(ctxHeures, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_map(fn($m) => $m['mois'], $heuresParMois)) ?>,
            datasets: [
                {
                    label: 'Heures normales',
                    data: <?= json_encode(array_map(fn($m) => floatval($m['normales']), $heuresParMois)) ?>,
                    backgroundColor: '#3182ce',
                    borderRadius: 4
                },
                {
                    label: 'Heures sup',
                    data: <?= json_encode(array_map(fn($m) => floatval($m['sup']), $heuresParMois)) ?>,
                    backgroundColor: '#dd6b20',
                    borderRadius: 4
                }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { x: { stacked: true }, y: { stacked: true } } }
    });
}

// Graphique 2: Cours (Doughnut)
const ctxCours = document.getElementById('chartCours');
if(ctxCours) {
    new Chart(ctxCours, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_map(fn($c) => htmlspecialchars($c['intitule']), $repartitionCours)) ?>,
            datasets: [{
                data: <?= json_encode(array_map(fn($c) => floatval($c['total_h']), $repartitionCours)) ?>,
                backgroundColor: ['#ed8936', '#48bb78', '#4299e1', '#9f7aea', '#f56565'],
                borderWidth: 0
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right', labels: { boxWidth: 10, font: {size: 11} } } }, cutout: '70%' }
    });
}

// Graphique 3: Dépenses (Line)
const ctxDepenses = document.getElementById('chartDepenses');
if(ctxDepenses) {
    new Chart(ctxDepenses, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_map(fn($d) => $d['mois'].' '.$d['annee'], $depensesParMois)) ?>,
            datasets: [{
                label: 'Dépenses (FCFA)',
                data: <?= json_encode(array_map(fn($d) => floatval($d['total']), $depensesParMois)) ?>,
                borderColor: '#805ad5',
                backgroundColor: 'rgba(128, 90, 213, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointBackgroundColor: '#805ad5'
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
