<?php
/**
 * Calcul & Simulation Automatique des Salaires (Comptable)
 * IUA Vacations v4.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['comptable']);

$pageTitle = 'Calcul & Simulation des salaires';
$currentPage = 'calcul_salaires';

$filterMois = cleanInput($_GET['mois'] ?? getMoisFrancais(date('n')));
$filterAnnee = intval($_GET['annee'] ?? date('Y'));
$modeSimulation = isset($_GET['simuler']) && $_GET['simuler'] == 1;

// Mapper les mois français
$moisFr = ['January'=>'Janvier','February'=>'Février','March'=>'Mars','April'=>'Avril','May'=>'Mai','June'=>'Juin','July'=>'Juillet','August'=>'Août','September'=>'Septembre','October'=>'Octobre','November'=>'Novembre','December'=>'Décembre'];
if (isset($moisFr[$filterMois])) $filterMois = $moisFr[$filterMois];

$moisNum = array_search($filterMois, ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre']);
$moisNum = $moisNum !== false ? $moisNum + 1 : intval(date('m'));

// Calculer les heures validées par enseignant (Normales + Sup)
$calculs = executeQuery("
    SELECT e.id, e.nom, e.prenom, e.taux_horaire, e.specialite,
        COALESCE((
            SELECT SUM(duree_heures) 
            FROM vacations 
            WHERE enseignant_id = e.id AND validation_statut = 'validee' 
            AND MONTH(date_vacation) = ? AND YEAR(date_vacation) = ? AND statut = 'effectuee'
        ), 0) as heures_normales,
        COALESCE((
            SELECT SUM(heures) 
            FROM heures_supplementaires 
            WHERE enseignant_id = e.id AND statut = 'validee' 
            AND MONTH(date) = ? AND YEAR(date) = ?
        ), 0) as heures_sup,
        (SELECT COUNT(*) FROM paiements p WHERE p.enseignant_id = e.id AND p.mois = ? AND p.annee = ?) as paiement_existe
    FROM enseignants e
    WHERE e.statut = 'actif'
    ORDER BY e.nom
", [$moisNum, $filterAnnee, $moisNum, $filterAnnee, $filterMois, $filterAnnee])->fetchAll();

// On ne garde que ceux qui ont des heures
$calculs = array_filter($calculs, fn($c) => $c['heures_normales'] > 0 || $c['heures_sup'] > 0);

// Totaux
$totalMontant = 0;
$totalHeuresNorm = 0;
$totalHeuresSup = 0;

foreach ($calculs as &$c) {
    // Supposons que le taux des heures sup est majoré de 25% (ou on utilise taux_horaire si pas défini)
    $tauxSup = $c['taux_horaire'] * 1.25; 
    $c['taux_horaire_sup'] = $tauxSup;
    $c['montant'] = ($c['heures_normales'] * $c['taux_horaire']) + ($c['heures_sup'] * $tauxSup);
    
    $totalMontant += $c['montant'];
    $totalHeuresNorm += $c['heures_normales'];
    $totalHeuresSup += $c['heures_sup'];
}
unset($c);

// Générer les paiements réels
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generer_paiements'])) {
    $count = 0;
    foreach ($calculs as $c) {
        if (($c['heures_normales'] > 0 || $c['heures_sup'] > 0) && $c['paiement_existe'] == 0) {
            $ref = 'PAY-' . $filterAnnee . '-' . str_pad(countRows('paiements') + $count + 1, 3, '0', STR_PAD_LEFT);
            executeQuery(
                "INSERT INTO paiements (enseignant_id, mois, annee, total_heures, total_heures_sup, taux_horaire, taux_horaire_sup, montant_total, reference, statut) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente')",
                [$c['id'], $filterMois, $filterAnnee, $c['heures_normales'], $c['heures_sup'], $c['taux_horaire'], $c['taux_horaire_sup'], $c['montant'], $ref]
            );
            $count++;
            
            // Marquer les vacations / heures sup comme payées dans le workflow
            executeQuery("UPDATE vacations SET workflow_statut = 'paye' WHERE enseignant_id = ? AND validation_statut = 'validee' AND MONTH(date_vacation) = ? AND YEAR(date_vacation) = ?", [$c['id'], $moisNum, $filterAnnee]);
            
            // Notifier l'enseignant
            $ensUser = executeQuery("SELECT id FROM users WHERE enseignant_id = ? AND statut = 'actif'", [$c['id']])->fetch();
            if ($ensUser) {
                createNotification($ensUser['id'], 'info', 'Paiement généré', "Un paiement de " . formatMontant($c['montant']) . " pour $filterMois $filterAnnee a été généré.", 'enseignant/paiements.php');
            }
        }
    }
    
    // Vérification du budget
    $budget = executeQuery("SELECT * FROM budgets WHERE mois = ? AND annee = ?", [$filterMois, $filterAnnee])->fetch();
    if ($budget && ($budget['montant_depense'] + $totalMontant) > $budget['montant_prevu']) {
        // Alerte aux admins
        $admins = executeQuery("SELECT id FROM users WHERE role = 'admin' AND statut = 'actif'")->fetchAll();
        foreach ($admins as $admin) {
            createNotification($admin['id'], 'warning', 'Alerte Budget', "La génération des salaires de $filterMois fait dépasser le budget mensuel prévu.", 'admin/rapports.php');
        }
    }
    
    logActivityV3($currentUser['id'], 'generation_paiements', "$count paiement(s) généré(s) pour $filterMois $filterAnnee");
    setFlashMessage('success', "$count paiement(s) généré(s) avec succès. Prêts pour validation.");
    header('Location: ' . BASE_URL . 'comptable/calcul_salaires.php?mois=' . urlencode($filterMois) . '&annee=' . $filterAnnee);
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-calculator" style="color:var(--primary);margin-right:10px;"></i>Calcul & Simulation</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>comptable/dashboard.php">Dashboard</a> / Calcul salaires</p>
    </div>
</div>

<!-- Filtres -->
<div class="filter-bar">
    <form method="GET" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <select name="mois" class="form-control" style="width:auto;">
            <?php foreach (['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'] as $m): ?>
            <option value="<?= $m ?>" <?= $filterMois === $m ? 'selected' : '' ?>><?= $m ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="annee" class="form-control" style="width:100px;" value="<?= $filterAnnee ?>">
        
        <button type="submit" name="simuler" value="0" class="btn btn-outline"><i class="fas fa-search"></i> Afficher</button>
        <button type="submit" name="simuler" value="1" class="btn btn-primary" style="background:#805ad5;border-color:#805ad5;"><i class="fas fa-flask"></i> Simuler paiement</button>
    </form>
</div>

<?php if ($modeSimulation): ?>
<div class="alert alert-info" style="margin-bottom:20px;display:flex;align-items:center;gap:15px;background:var(--primary-light);border-left:4px solid #42B4E6;padding:15px;border-radius:4px;">
    <i class="fas fa-info-circle" style="color:#42B4E6;font-size:24px;"></i>
    <div>
        <h4 style="margin:0;color:var(--primary);">Mode Simulation Activé</h4>
        <p style="margin:5px 0 0 0;font-size:14px;color:var(--text-secondary);">Ce tableau montre les paiements calculés en incluant les heures normales et les heures supplémentaires validées, mais <strong>aucun paiement n'est enregistré en base de données</strong>.</p>
    </div>
</div>
<?php endif; ?>

<!-- Résumé -->
<div class="stats-grid">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info"><h3><?= number_format($totalHeuresNorm, 1) ?>h</h3><p>Heures Normales</p></div>
    </div>
    <div class="stat-card accent">
        <div class="stat-icon"><i class="fas fa-fire"></i></div>
        <div class="stat-info"><h3><?= number_format($totalHeuresSup, 1) ?>h</h3><p>Heures Sup (Majorées 25%)</p></div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-info"><h3><?= formatMontant($totalMontant) ?></h3><p>Enveloppe globale estimée</p></div>
    </div>
</div>

<!-- Tableau de calcul -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-table"></i> Récapitulatif — <?= $filterMois ?> <?= $filterAnnee ?></h2>
        <?php
        $canGenerate = count(array_filter($calculs, fn($c) => $c['paiement_existe'] == 0)) > 0;
        if ($canGenerate && !$modeSimulation): ?>
        <form method="POST" onsubmit="return confirm('Générer les paiements définitifs pour tous ces enseignants ?')">
            <input type="hidden" name="generer_paiements" value="1">
            <button type="submit" class="btn btn-success"><i class="fas fa-file-invoice-dollar"></i> Générer les fiches de paie</button>
        </form>
        <?php endif; ?>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Enseignant</th>
                        <th>H. Normales</th>
                        <th>H. Sup</th>
                        <th>Taux (Norm/Sup)</th>
                        <th>Montant à payer</th>
                        <th>Statut paiement</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($calculs)): ?>
                    <tr><td colspan="6"><div class="empty-state">Aucun salaire à générer ou simuler.</div></td></tr>
                    <?php else: foreach ($calculs as $c): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></strong></td>
                        <td><strong style="color:var(--success)"><?= number_format($c['heures_normales'], 1) ?>h</strong></td>
                        <td>
                            <?php if ($c['heures_sup'] > 0): ?>
                            <span class="badge-sup" style="padding:4px 8px;">🔥 <?= number_format($c['heures_sup'], 1) ?>h</span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <div style="font-size:13px;">
                                N: <?= formatMontant($c['taux_horaire']) ?>/h<br>
                                <span style="color:var(--accent);">S: <?= formatMontant($c['taux_horaire_sup']) ?>/h</span>
                            </div>
                        </td>
                        <td><strong style="color:var(--success)"><?= $c['montant'] > 0 ? formatMontant($c['montant']) : '—' ?></strong></td>
                        <td>
                            <?php if ($modeSimulation): ?>
                            <span class="badge info"><i class="fas fa-flask"></i> Simulé</span>
                            <?php elseif ($c['paiement_existe'] > 0): ?>
                            <span class="badge success"><i class="fas fa-check"></i> Déjà généré</span>
                            <?php else: ?>
                            <span class="badge warning">À générer</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
                <tfoot>
                    <?php if (!empty($calculs)): ?>
                    <tr style="background:var(--bg);font-weight:700;">
                        <td>TOTAL</td>
                        <td><?= number_format($totalHeuresNorm, 1) ?>h</td>
                        <td><span style="color:var(--accent)"><?= number_format($totalHeuresSup, 1) ?>h</span></td>
                        <td></td>
                        <td style="color:var(--success)"><?= formatMontant($totalMontant) ?></td>
                        <td></td>
                    </tr>
                    <?php endif; ?>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
