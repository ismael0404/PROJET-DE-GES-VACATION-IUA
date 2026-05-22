<?php
/**
 * Rapports Financiers Avancés (Comptable)
 * IUA Vacations v4.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['comptable']);

$pageTitle = 'Rapports Financiers';
$currentPage = 'rapports';

// 1. Total payé par mois (Evolution des dépenses)
$evolutionDepenses = executeQuery("
    SELECT mois, annee, SUM(montant_total) as total 
    FROM paiements 
    WHERE statut = 'paye' 
    GROUP BY annee, mois 
    ORDER BY annee ASC, FIELD(mois, 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre') ASC
")->fetchAll();

// 2. Total par enseignant (Top 10)
$topEnseignants = executeQuery("
    SELECT e.nom, e.prenom, SUM(p.montant_total) as total 
    FROM paiements p 
    JOIN enseignants e ON p.enseignant_id = e.id 
    WHERE p.statut = 'paye' 
    GROUP BY e.id 
    ORDER BY total DESC 
    LIMIT 10
")->fetchAll();

// 3. Coût par cours
$coutParCours = executeQuery("
    SELECT c.intitule, SUM(v.duree_heures * e.taux_horaire) as cout_estime
    FROM vacations v
    JOIN cours c ON v.cours_id = c.id
    JOIN enseignants e ON v.enseignant_id = e.id
    WHERE v.statut = 'effectuee' AND v.validation_statut = 'validee' AND v.workflow_statut = 'paye'
    GROUP BY c.id
    ORDER BY cout_estime DESC
    LIMIT 10
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-chart-pie" style="color:var(--primary);margin-right:10px;"></i>Rapports Avancés</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>comptable/dashboard.php">Dashboard</a> / Rapports</p>
    </div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><h2><i class="fas fa-chart-area"></i> Évolution des dépenses mensuelles</h2></div>
    <div class="card-body">
        <div class="chart-container" style="position: relative; height:300px; width:100%">
            <canvas id="chartEvolution"></canvas>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2><i class="fas fa-users"></i> Top 10 Enseignants les mieux rémunérés</h2></div>
        <div class="card-body">
            <div class="chart-container" style="position: relative; height:300px; width:100%">
                <canvas id="chartEnseignants"></canvas>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2><i class="fas fa-book"></i> Coût par Cours (Estimation)</h2></div>
        <div class="card-body">
            <div class="chart-container" style="position: relative; height:300px; width:100%">
                <canvas id="chartCours"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<?php
// Données Evolution
$labelsEvol = array_map(fn($r) => $r['mois'] . ' ' . $r['annee'], $evolutionDepenses);
$dataEvol = array_map(fn($r) => floatval($r['total']), $evolutionDepenses);

// Données Enseignants
$labelsEns = array_map(fn($r) => $r['prenom'] . ' ' . $r['nom'], $topEnseignants);
$dataEns = array_map(fn($r) => floatval($r['total']), $topEnseignants);

// Données Cours
$labelsCours = array_map(fn($r) => substr($r['intitule'], 0, 20) . '...', $coutParCours);
$dataCours = array_map(fn($r) => floatval($r['cout_estime']), $coutParCours);

$js = "
document.addEventListener('DOMContentLoaded', function() {
    Chart.defaults.font.family = 'Inter';
    Chart.defaults.color = '#718096';

    // Graphique Evolution (Ligne)
    new Chart(document.getElementById('chartEvolution'), {
        type: 'line',
        data: {
            labels: " . json_encode($labelsEvol) . ",
            datasets: [{
                label: 'Dépenses globales (FCFA)',
                data: " . json_encode($dataEvol) . ",
                borderColor: '#42B4E6',
                backgroundColor: 'rgba(66, 180, 230, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    // Graphique Enseignants (Barres horizontales)
    new Chart(document.getElementById('chartEnseignants'), {
        type: 'bar',
        data: {
            labels: " . json_encode($labelsEns) . ",
            datasets: [{
                label: 'Montant versé (FCFA)',
                data: " . json_encode($dataEns) . ",
                backgroundColor: '#38a169',
                borderRadius: 4
            }]
        },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false }
    });

    // Graphique Cours (Doughnut)
    new Chart(document.getElementById('chartCours'), {
        type: 'doughnut',
        data: {
            labels: " . json_encode($labelsCours) . ",
            datasets: [{
                data: " . json_encode($dataCours) . ",
                backgroundColor: ['#e53e3e','#dd6b20','#d69e2e','#38a169','#319795','#42B4E6','#553c9a','#d53f8c','#718096','#1a202c']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
";
echo "<script>$js</script>";
?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
