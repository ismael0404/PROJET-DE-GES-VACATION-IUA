<?php
/**
 * Dashboard Enseignant
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['enseignant']);

$pageTitle = 'Mon tableau de bord';
$currentPage = 'dashboard';

$ensId = $currentUser['enseignant_id'];
$enseignant = executeQuery("SELECT * FROM enseignants WHERE id = ?", [$ensId])->fetch();
$tauxHoraire = $enseignant['taux_horaire'] ?? 0;

// Stats
$totalHeures = executeQuery("SELECT COALESCE(SUM(duree_heures), 0) as t FROM vacations WHERE enseignant_id = ? AND statut = 'effectuee'", [$ensId])->fetch()['t'];
$heuresValidees = executeQuery("SELECT COALESCE(SUM(duree_heures), 0) as t FROM vacations WHERE enseignant_id = ? AND validation_statut = 'validee'", [$ensId])->fetch()['t'];
$gainsTotaux = executeQuery("SELECT COALESCE(SUM(montant_total), 0) as t FROM paiements WHERE enseignant_id = ? AND statut = 'paye'", [$ensId])->fetch()['t'];
$gainsEnAttente = executeQuery("SELECT COALESCE(SUM(montant_total), 0) as t FROM paiements WHERE enseignant_id = ? AND statut = 'en_attente'", [$ensId])->fetch()['t'];

// Heures ce mois
$heuresCeMois = executeQuery("SELECT COALESCE(SUM(duree_heures), 0) as t FROM vacations WHERE enseignant_id = ? AND MONTH(date_vacation) = ? AND YEAR(date_vacation) = ?", [$ensId, date('n'), date('Y')])->fetch()['t'];
$heuresSupCeMois = executeQuery("SELECT COALESCE(SUM(heures_supplementaires), 0) as t FROM vacations WHERE enseignant_id = ? AND MONTH(date_vacation) = ? AND YEAR(date_vacation) = ?", [$ensId, date('n'), date('Y')])->fetch()['t'];

// Gains estimés ce mois
$gainsEstimes = ($heuresCeMois * $tauxHoraire) + ($heuresSupCeMois * $tauxHoraire * TAUX_SUP_MULTIPLICATEUR);

// Prochains cours (aujourd'hui)
$joursFrancais = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
$jourActuel = $joursFrancais[date('w')];
$coursAujourdhui = executeQuery("
    SELECT edt.*, c.intitule, c.code_cours
    FROM emplois_du_temps edt JOIN cours c ON edt.cours_id = c.id
    WHERE edt.enseignant_id = ? AND edt.jour = ?
    ORDER BY edt.heure_debut
", [$ensId, $jourActuel])->fetchAll();
$nbCoursAujourdhui = count($coursAujourdhui);

// Générer rappels automatiques pour les cours d'aujourd'hui
foreach ($coursAujourdhui as $c) {
    $heureCours = $c['heure_debut'];
    $titreNotif = "🔔 Rappel : Cours " . $c['intitule'] . " à " . substr($heureCours, 0, 5);
    // Vérifier si la notification n'existe pas déjà pour aujourd'hui
    $exists = executeQuery("SELECT id FROM notifications WHERE user_id = ? AND titre = ? AND DATE(created_at) = CURDATE()", [$currentUser['id'], $titreNotif])->fetch();
    if (!$exists) {
        createNotification($currentUser['id'], 'info', $titreNotif, "N'oubliez pas votre cours de " . $c['intitule'] . " prévu aujourd'hui de " . substr($heureCours, 0, 5) . " à " . substr($c['heure_fin'], 0, 5) . " en salle " . ($c['salle'] ?? '—'), 'enseignant/planning.php');
    }
}

// Suivi de performance
$totalTermines = executeQuery("SELECT COUNT(*) as t FROM vacations WHERE enseignant_id = ? AND statut_realisation = 'termine'", [$ensId])->fetch()['t'];
$totalPlanifies = executeQuery("SELECT COUNT(*) as t FROM vacations WHERE enseignant_id = ?", [$ensId])->fetch()['t'];
$tauxRealisation = $totalPlanifies > 0 ? round(($totalTermines / $totalPlanifies) * 100) : 0;

// Suggestions intelligentes
$suggestions = [];
if ($nbCoursAujourdhui > 0) {
    $suggestions[] = ["icon" => "fa-bell", "color" => "var(--warning)", "text" => "Vous avez <strong>$nbCoursAujourdhui cours</strong> prévus aujourd'hui."];
} else {
    $suggestions[] = ["icon" => "fa-check-circle", "color" => "var(--success)", "text" => "Aucun cours prévu aujourd'hui. Profitez de votre journée !"];
}
if ($heuresCeMois > 40) {
    $suggestions[] = ["icon" => "fa-fire", "color" => "var(--accent)", "text" => "Vous avez accumulé beaucoup d'heures cette semaine. Pensez à vous reposer."];
} elseif ($heuresCeMois < 10 && date('j') > 15) {
    $suggestions[] = ["icon" => "fa-info-circle", "color" => "var(--primary)", "text" => "Votre volume d'activité est faible ce mois-ci."];
}

// Score & badges
$scoreData = calculateEnseignantScore($ensId);
$score = $scoreData['score'];
$badges = $scoreData['badges'];

// Cours
$mesCours = executeQuery("SELECT * FROM cours WHERE enseignant_id = ?", [$ensId])->fetchAll();

// Planning
$planning = executeQuery("
    SELECT edt.*, c.intitule, c.code_cours
    FROM emplois_du_temps edt JOIN cours c ON edt.cours_id = c.id
    WHERE edt.enseignant_id = ?
    ORDER BY FIELD(edt.jour, 'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'), edt.heure_debut
", [$ensId])->fetchAll();

// Dernières vacations
$dernieresVacations = executeQuery("
    SELECT v.*, c.intitule, c.code_cours
    FROM vacations v JOIN cours c ON v.cours_id = c.id
    WHERE v.enseignant_id = ? ORDER BY v.date_vacation DESC LIMIT 5
", [$ensId])->fetchAll();

// Heures par mois
$heuresParMois = executeQuery("
    SELECT DATE_FORMAT(date_vacation, '%Y-%m') as mois,
           SUM(COALESCE(heures_normales, duree_heures)) as normales,
           SUM(COALESCE(heures_supplementaires, 0)) as sup
    FROM vacations WHERE enseignant_id = ? AND statut = 'effectuee'
    GROUP BY DATE_FORMAT(date_vacation, '%Y-%m') ORDER BY mois DESC LIMIT 6
", [$ensId])->fetchAll();
$heuresParMois = array_reverse($heuresParMois);

include __DIR__ . '/../includes/header.php';
?>

<!-- Bienvenue -->
<div style="margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
    <div>
        <h1 style="font-size:24px;font-weight:800;color:var(--text);margin-bottom:4px;">
            Bonjour, <?= htmlspecialchars($currentUser['prenom']) ?> 👋
        </h1>
        <p style="color:var(--text-secondary);margin-bottom:10px;">Bienvenue dans votre espace enseignant.</p>
        <?php if ($nbCoursAujourdhui > 0): ?>
        <div style="display:inline-block;background:var(--warning-light);color:var(--warning);padding:6px 12px;border-radius:20px;font-size:14px;font-weight:700;">
            <i class="fas fa-calendar-day"></i> Vous avez <?= $nbCoursAujourdhui ?> cours aujourd'hui
        </div>
        <?php endif; ?>
    </div>
    <!-- Score gauge -->
    <div style="display:flex;align-items:center;gap:16px;background:var(--surface);padding:14px 20px;border-radius:var(--radius);border:1px solid var(--border-light);">
        <div class="score-gauge">
            <svg width="70" height="70" viewBox="0 0 70 70">
                <circle cx="35" cy="35" r="30" fill="none" stroke="var(--border)" stroke-width="6"/>
                <circle cx="35" cy="35" r="30" fill="none" stroke="var(--primary)" stroke-width="6"
                        stroke-dasharray="<?= round($score * 188.5 / 100) ?> 188.5"
                        stroke-linecap="round"/>
            </svg>
            <div class="score-gauge-value"><?= $score ?></div>
        </div>
        <div>
            <div style="font-size:13px;font-weight:700;color:var(--text);">Mon score</div>
            <div style="display:flex;gap:6px;margin-top:4px;flex-wrap:wrap;">
                <?php foreach ($badges as $b): ?>
                <span class="badge-score" style="background:<?= $b['color'] ?>20;color:<?= $b['color'] ?>"><?= $b['icon'] ?> <?= $b['label'] ?></span>
                <?php endforeach; ?>
                <?php if (empty($badges)): ?>
                <span style="font-size:12px;color:var(--text-muted);">Continuez pour débloquer des badges</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Stats & Suggestions -->
<div class="grid-2" style="margin-bottom:24px;">
    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr);">
        <div class="stat-card primary">
            <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-info"><h3><?= number_format($heuresCeMois, 1) ?>h</h3><p>Heures ce mois</p></div>
        </div>
        <div class="stat-card accent">
            <div class="stat-icon"><i class="fas fa-calculator"></i></div>
            <div class="stat-info"><h3><?= formatMontant($gainsEstimes) ?></h3><p>Estimation actuelle</p></div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-check-double"></i></div>
            <div class="stat-info"><h3><?= $tauxRealisation ?>%</h3><p>Taux de réalisation</p></div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon"><i class="fas fa-fire"></i></div>
            <div class="stat-info"><h3><?= number_format($heuresSupCeMois, 1) ?>h</h3><p>Heures sup ce mois</p></div>
        </div>
    </div>
    
    <!-- Suggestions intelligentes -->
    <div class="card" style="margin-bottom:0;display:flex;flex-direction:column;">
        <div class="card-header"><h2><i class="fas fa-lightbulb" style="color:var(--warning);"></i> Assistant Intelligent</h2></div>
        <div class="card-body" style="flex:1;display:flex;flex-direction:column;gap:12px;justify-content:center;">
            <?php foreach ($suggestions as $sug): ?>
            <div style="display:flex;align-items:flex-start;gap:12px;background:var(--surface);padding:14px;border-radius:var(--radius);border-left:4px solid <?= $sug['color'] ?>;">
                <i class="fas <?= $sug['icon'] ?>" style="color:<?= $sug['color'] ?>;font-size:18px;margin-top:2px;"></i>
                <div style="font-size:14px;line-height:1.4;"><?= $sug['text'] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Graphique heures -->
    <div class="card">
        <div class="card-header"><h2><i class="fas fa-chart-bar"></i> Mes heures par mois</h2></div>
        <div class="card-body"><div class="chart-container"><canvas id="chartMesHeures" height="220"></canvas></div></div>
    </div>

    <!-- Planning semaine -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-calendar-alt"></i> Mon planning</h2>
            <a href="<?= BASE_URL ?>enseignant/planning.php" class="btn btn-sm btn-outline">Voir tout</a>
        </div>
        <div class="card-body no-padding">
            <?php if (empty($planning)): ?>
            <div class="empty-state" style="padding:30px;"><p>Aucun créneau</p></div>
            <?php else: ?>
            <?php $currentDay = ''; foreach ($planning as $p):
                if ($p['jour'] !== $currentDay): $currentDay = $p['jour']; ?>
                <div style="background:var(--bg);padding:8px 20px;font-size:12px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:0.5px;">
                    <?= $currentDay ?>
                </div>
            <?php endif; ?>
                <div style="display:flex;align-items:center;gap:14px;padding:12px 20px;border-bottom:1px solid var(--border-light);">
                    <div style="background:var(--primary-light);color:var(--primary);border-radius:8px;padding:8px 12px;font-size:13px;font-weight:700;min-width:100px;text-align:center;">
                        <?= substr($p['heure_debut'], 0, 5) ?> - <?= substr($p['heure_fin'], 0, 5) ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-weight:600;font-size:14px;"><?= htmlspecialchars($p['intitule']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted);">
                            <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($p['salle'] ?? '—') ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<!-- Dernières vacations -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-clock"></i> Dernières vacations</h2>
        <a href="<?= BASE_URL ?>enseignant/vacations.php" class="btn btn-sm btn-outline">Voir tout</a>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Cours</th><th>Date</th><th>Durée</th><th>H.Sup</th><th>Montant</th><th>Workflow</th></tr></thead>
                <tbody>
                    <?php foreach ($dernieresVacations as $v): ?>
                    <tr>
                        <td><span class="badge info"><?= htmlspecialchars($v['code_cours']) ?></span> <?= htmlspecialchars($v['intitule']) ?></td>
                        <td><?= formatDate($v['date_vacation']) ?></td>
                        <td><strong><?= number_format($v['duree_heures'], 1) ?>h</strong></td>
                        <td>
                            <?php if (($v['heures_supplementaires'] ?? 0) > 0): ?>
                            <span class="badge-sup">🔥 <?= number_format($v['heures_supplementaires'], 1) ?>h</span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><?= $v['montant_total'] ? formatMontant($v['montant_total']) : '—' ?></td>
                        <td>
                            <span class="badge <?= getWorkflowColor($v['workflow_statut'] ?? 'termine') ?>">
                                <?= getWorkflowLabel($v['workflow_statut'] ?? 'termine') ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($dernieresVacations)): ?>
                    <tr><td colspan="6"><div class="empty-state"><p>Aucune vacation</p></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<?php
$chartLabels = array_map(fn($m) => $m['mois'], $heuresParMois);
$chartNormales = array_map(fn($m) => floatval($m['normales']), $heuresParMois);
$chartSup = array_map(fn($m) => floatval($m['sup']), $heuresParMois);
$extraJs = "
const ctx = document.getElementById('chartMesHeures');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: " . json_encode($chartLabels) . ",
            datasets: [{
                label: 'Normales',
                data: " . json_encode($chartNormales) . ",
                backgroundColor: 'rgba(49, 130, 206, 0.2)',
                borderColor: '#3182ce',
                borderWidth: 2, borderRadius: 8, borderSkipped: false
            },{
                label: 'Supplémentaires',
                data: " . json_encode($chartSup) . ",
                backgroundColor: 'rgba(221, 107, 32, 0.25)',
                borderColor: '#dd6b20',
                borderWidth: 2, borderRadius: 8, borderSkipped: false
            }]
        },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position:'top', labels:{usePointStyle:true,padding:12} } },
            scales: { y: { beginAtZero: true, stacked: true }, x: { stacked: true, grid: { display: false } } }
        }
    });
}";
?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
