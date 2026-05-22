<?php
/**
 * Dashboard Comptable Avancé (v4.0)
 * IUA Vacations
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['comptable']);

$pageTitle = 'Tableau de bord financier';
$currentPage = 'dashboard';
$moisActuel = getMoisFrancais(date('n'));
$anneeActuelle = date('Y');

// 1. GESTION DU BUDGET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'set_budget') {
    $montantPrevu = floatval($_POST['montant_prevu']);
    $checkBudget = executeQuery("SELECT id FROM budgets WHERE mois = ? AND annee = ?", [$moisActuel, $anneeActuelle])->fetch();
    if ($checkBudget) {
        executeQuery("UPDATE budgets SET montant_prevu = ? WHERE id = ?", [$montantPrevu, $checkBudget['id']]);
    } else {
        executeQuery("INSERT INTO budgets (mois, annee, montant_prevu) VALUES (?, ?, ?)", [$moisActuel, $anneeActuelle, $montantPrevu]);
    }
    logActivityV3($currentUser['id'], 'budget', "Budget de $moisActuel $anneeActuelle mis à jour à $montantPrevu");
    setFlashMessage('success', 'Le budget mensuel a été défini avec succès.');
    header('Location: ' . BASE_URL . 'comptable/dashboard.php');
    exit;
}

// Récupérer le budget du mois
$budget = executeQuery("SELECT * FROM budgets WHERE mois = ? AND annee = ?", [$moisActuel, $anneeActuelle])->fetch();
$budgetPrevu = $budget ? floatval($budget['montant_prevu']) : 0;

// Dépenses réelles du mois (Paiements payés)
$depensesReelles = executeQuery("
    SELECT COALESCE(SUM(montant_total), 0) as t 
    FROM paiements 
    WHERE statut = 'paye' AND mois = ? AND annee = ?
", [$moisActuel, $anneeActuelle])->fetch()['t'];

// Mettre à jour les dépenses dans le budget
if ($budget) {
    executeQuery("UPDATE budgets SET montant_depense = ? WHERE id = ?", [$depensesReelles, $budget['id']]);
}

$budgetRestant = $budgetPrevu - $depensesReelles;
$pourcentageBudget = $budgetPrevu > 0 ? min(100, round(($depensesReelles / $budgetPrevu) * 100)) : ($depensesReelles > 0 ? 100 : 0);
$budgetStatusClass = $pourcentageBudget > 90 ? 'danger' : ($pourcentageBudget > 75 ? 'warning' : 'success');

// Alerte dépassement
if ($budgetPrevu > 0 && $depensesReelles > $budgetPrevu) {
    // Si on n'a pas encore notifié, on pourrait le faire. Pour l'instant, on affiche une alerte UI.
    $alerteDepassement = true;
} else {
    $alerteDepassement = false;
}

// 2. STATS GLOBALES
$totalPayeGlobal = executeQuery("SELECT COALESCE(SUM(montant_total), 0) as t FROM paiements WHERE statut = 'paye'")->fetch()['t'];
$totalEnAttente = executeQuery("SELECT COALESCE(SUM(montant_total), 0) as t FROM paiements WHERE statut = 'en_attente'")->fetch()['t'];
$vacationsAGenerer = countRows('vacations', "validation_statut = 'validee' AND workflow_statut = 'valide_admin'");

// 3. PRÉVISION FINANCIÈRE (Moyenne des 3 derniers mois)
$prevision = executeQuery("
    SELECT COALESCE(AVG(mensuel), 0) as prev 
    FROM (
        SELECT SUM(montant_total) as mensuel FROM paiements WHERE statut = 'paye' GROUP BY mois, annee ORDER BY annee DESC, mois DESC LIMIT 3
    ) as t
")->fetch()['prev'];

// 4. CLASSEMENT ENSEIGNANTS (TOP 5)
$topEnseignants = executeQuery("
    SELECT e.nom, e.prenom, SUM(p.montant_total) as total_gagne, SUM(p.total_heures) as total_h
    FROM paiements p
    JOIN enseignants e ON p.enseignant_id = e.id
    WHERE p.statut = 'paye'
    GROUP BY e.id
    ORDER BY total_gagne DESC LIMIT 5
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header" style="margin-bottom: 20px;">
    <div>
        <h1><i class="fas fa-chart-pie" style="color:var(--primary);margin-right:10px;"></i>Dashboard Financier</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>comptable/dashboard.php">Dashboard</a> / Accueil</p>
    </div>
</div>

<?php if ($alerteDepassement): ?>
<div class="alert alert-danger" style="background:var(--danger-light);border-left:4px solid #e53e3e;padding:15px;margin-bottom:20px;border-radius:4px;display:flex;align-items:center;gap:15px;">
    <i class="fas fa-exclamation-triangle" style="color:#e53e3e;font-size:24px;"></i>
    <div>
        <h4 style="color:var(--danger);margin:0;font-size:16px;">Alerte Budget Dépassé !</h4>
        <p style="margin:5px 0 0 0;font-size:14px;color:var(--text-secondary);">Les dépenses de ce mois (<?= formatMontant($depensesReelles) ?>) dépassent le budget alloué (<?= formatMontant($budgetPrevu) ?>).</p>
    </div>
</div>
<?php endif; ?>

<!-- Section Budget -->
<div class="grid-2">
    <!-- Carte Budget -->
    <div class="card" style="border-top: 4px solid var(--<?= $budgetStatusClass ?>);">
        <div class="card-header" style="justify-content:space-between;border-bottom:none;">
            <h2 style="font-size:18px;"><i class="fas fa-wallet"></i> Budget : <?= $moisActuel ?> <?= $anneeActuelle ?></h2>
            <button class="btn btn-sm btn-outline" onclick="document.getElementById('budgetForm').style.display='block'"><i class="fas fa-edit"></i></button>
        </div>
        <div class="card-body">
            <!-- Formulaire de budget caché par défaut -->
            <form method="POST" id="budgetForm" style="display:none;background:#f8fafc;padding:15px;border-radius:8px;margin-bottom:20px;">
                <input type="hidden" name="action" value="set_budget">
                <div style="display:flex;gap:10px;align-items:center;">
                    <input type="number" name="montant_prevu" class="form-control" value="<?= $budgetPrevu ?>" placeholder="Montant prévu (FCFA)" required>
                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('budgetForm').style.display='none'">Annuler</button>
                </div>
            </form>

            <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                <div>
                    <span style="font-size:13px;color:var(--text-muted);">Budget Alloué</span>
                    <h3 style="font-size:24px;margin:0;"><?= formatMontant($budgetPrevu) ?></h3>
                </div>
                <div style="text-align:right;">
                    <span style="font-size:13px;color:var(--text-muted);">Dépenses</span>
                    <h3 style="font-size:24px;margin:0;color:var(--<?= $budgetStatusClass ?>);"><?= formatMontant($depensesReelles) ?></h3>
                </div>
            </div>
            
            <div style="background:var(--border);border-radius:8px;height:12px;overflow:hidden;margin:15px 0;">
                <div style="width:<?= $pourcentageBudget ?>%;height:100%;background:var(--<?= $budgetStatusClass ?>);transition:width 0.5s;"></div>
            </div>
            
            <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:600;">
                <span style="color:var(--text-secondary);">Reste: <?= formatMontant($budgetRestant > 0 ? $budgetRestant : 0) ?></span>
                <span style="color:var(--<?= $budgetStatusClass ?>);"><?= $pourcentageBudget ?>% Consommé</span>
            </div>
        </div>
    </div>

    <!-- Prévision & Stats -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="card" style="flex:1;">
            <div class="card-body" style="display:flex;align-items:center;gap:20px;">
                <div style="background:#e8f7fd;width:60px;height:60px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#42B4E6;font-size:24px;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div>
                    <p style="margin:0;font-size:14px;color:var(--text-muted);font-weight:600;text-transform:uppercase;">Prévision mois prochain</p>
                    <h3 style="margin:5px 0 0 0;font-size:28px;color:#2A9BD4;"><?= formatMontant($prevision) ?></h3>
                    <p style="margin:5px 0 0 0;font-size:12px;color:var(--text-secondary);">Basé sur la moyenne des 3 derniers mois</p>
                </div>
            </div>
        </div>
        
        <div style="display:flex;gap:20px;">
            <div class="stat-card success" style="flex:1;">
                <div class="stat-icon"><i class="fas fa-check-double"></i></div>
                <div class="stat-info"><h3 style="font-size:20px;"><?= formatMontant($totalPayeGlobal) ?></h3><p>Total Historique</p></div>
            </div>
            <div class="stat-card warning" style="flex:1;">
                <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
                <div class="stat-info"><h3 style="font-size:20px;"><?= formatMontant($totalEnAttente) ?></h3><p>Engagements</p></div>
            </div>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Action rapides -->
    <div class="card">
        <div class="card-header"><h2><i class="fas fa-bolt"></i> Actions requises</h2></div>
        <div class="card-body">
            <?php if ($vacationsAGenerer > 0): ?>
            <div style="background:var(--warning-light);border:1px solid var(--border);border-radius:8px;padding:15px;display:flex;align-items:center;justify-content:space-between;margin-bottom:15px;">
                <div style="display:flex;align-items:center;gap:15px;">
                    <div style="background:#dd6b20;color:#fff;width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;">
                        <?= $vacationsAGenerer ?>
                    </div>
                    <div>
                        <h4 style="margin:0;color:var(--warning);font-size:15px;">Vacations validées</h4>
                        <p style="margin:0;font-size:13px;color:var(--text-secondary);">En attente de génération de paie</p>
                    </div>
                </div>
                <a href="<?= BASE_URL ?>comptable/calcul_salaires.php" class="btn btn-sm" style="background:#dd6b20;color:#fff;">Traiter</a>
            </div>
            <?php else: ?>
            <div class="empty-state" style="padding:20px 0;"><i class="fas fa-check-circle" style="color:var(--success);"></i><p>Tout est à jour !</p></div>
            <?php endif; ?>
            
            <a href="<?= BASE_URL ?>comptable/paiements.php" class="btn btn-outline" style="width:100%;text-align:center;margin-top:10px;">
                <i class="fas fa-money-bill-wave"></i> Gérer les décaissements
            </a>
            <a href="<?= BASE_URL ?>comptable/rapports.php" class="btn btn-outline" style="width:100%;text-align:center;margin-top:10px;">
                <i class="fas fa-chart-pie"></i> Afficher les rapports détaillés
            </a>
        </div>
    </div>

    <!-- Classement Enseignants -->
    <div class="card">
        <div class="card-header"><h2><i class="fas fa-trophy"></i> Top 5 Enseignants (Coût)</h2></div>
        <div class="card-body no-padding">
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Enseignant</th><th>Volume Hor.</th><th>Coût Total</th></tr></thead>
                    <tbody>
                        <?php if (empty($topEnseignants)): ?>
                        <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:20px;">Aucune donnée</td></tr>
                        <?php else: foreach ($topEnseignants as $i => $te): ?>
                        <tr>
                            <td>
                                <?php if ($i === 0) echo '<i class="fas fa-medal" style="color:#ecc94b;margin-right:5px;"></i>'; ?>
                                <?php if ($i === 1) echo '<i class="fas fa-medal" style="color:#a0aec0;margin-right:5px;"></i>'; ?>
                                <?php if ($i === 2) echo '<i class="fas fa-medal" style="color:#ed8936;margin-right:5px;"></i>'; ?>
                                <strong><?= htmlspecialchars($te['prenom'] . ' ' . $te['nom']) ?></strong>
                            </td>
                            <td><?= number_format($te['total_h'], 1) ?>h</td>
                            <td><strong style="color:var(--success);"><?= formatMontant($te['total_gagne']) ?></strong></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
