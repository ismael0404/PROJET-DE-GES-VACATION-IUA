<?php
/**
 * Rapports Avancés Admin
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Rapports Avancés';
$currentPage = 'rapports_avances';

// 1. Rapport de Performance des Enseignants
$performanceEnseignants = executeQuery("
    SELECT e.nom, e.prenom, e.specialite,
           COUNT(v.id) as total_vacations,
           SUM(v.duree_heures) as total_heures,
           SUM(v.heures_supplementaires) as total_heures_sup,
           SUM(v.montant_total) as cout_total,
           (SELECT COUNT(*) FROM vacations WHERE enseignant_id = e.id AND validation_statut = 'validee') as nb_validees
    FROM enseignants e
    LEFT JOIN vacations v ON v.enseignant_id = e.id AND v.statut = 'effectuee'
    GROUP BY e.id
    ORDER BY total_heures DESC
")->fetchAll();

// 2. Dépenses par Cours
$depensesCours = executeQuery("
    SELECT c.code_cours, c.intitule,
           COUNT(DISTINCT v.enseignant_id) as nb_enseignants,
           SUM(v.duree_heures) as total_heures,
           SUM(v.montant_total) as total_depense
    FROM cours c
    LEFT JOIN vacations v ON v.cours_id = c.id AND v.statut = 'effectuee'
    GROUP BY c.id
    ORDER BY total_depense DESC
")->fetchAll();

// 3. Rapport Global Mensuel (Bilan de l'année en cours)
$anneeEnCours = date('Y');
$rapportMensuel = executeQuery("
    SELECT MONTH(date_vacation) as mois,
           COUNT(id) as nb_vacations,
           SUM(duree_heures) as heures,
           SUM(montant_total) as depense
    FROM vacations
    WHERE YEAR(date_vacation) = ? AND statut = 'effectuee'
    GROUP BY MONTH(date_vacation)
    ORDER BY mois ASC
", [$anneeEnCours])->fetchAll();
$moisFR = [1=>'Janvier', 2=>'Février', 3=>'Mars', 4=>'Avril', 5=>'Mai', 6=>'Juin', 7=>'Juillet', 8=>'Août', 9=>'Septembre', 10=>'Octobre', 11=>'Novembre', 12=>'Décembre'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-chart-line" style="color:var(--primary);margin-right:10px;"></i>Rapports Avancés</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Rapports Avancés</p>
    </div>
    <button class="btn btn-primary" onclick="window.print()"><i class="fas fa-print"></i> Imprimer / PDF</button>
</div>

<!-- Sommaire -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card info" style="cursor:pointer" onclick="document.getElementById('sec_mensuel').scrollIntoView({behavior:'smooth'})">
        <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
        <div class="stat-info"><h3 style="font-size:20px;">Bilan <?= $anneeEnCours ?></h3><p>Mensuel</p></div>
    </div>
    <div class="stat-card success" style="cursor:pointer" onclick="document.getElementById('sec_enseignants').scrollIntoView({behavior:'smooth'})">
        <div class="stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="stat-info"><h3 style="font-size:20px;">Performance</h3><p>Enseignants</p></div>
    </div>
    <div class="stat-card warning" style="cursor:pointer" onclick="document.getElementById('sec_cours').scrollIntoView({behavior:'smooth'})">
        <div class="stat-icon"><i class="fas fa-book-open"></i></div>
        <div class="stat-info"><h3 style="font-size:20px;">Dépenses</h3><p>Par Cours</p></div>
    </div>
</div>

<style>
    @media print {
        .sidebar, .page-header button, .header { display: none !important; }
        .main-content { margin-left: 0 !important; padding: 0 !important; }
        .card { border: none !important; box-shadow: none !important; margin-bottom: 20px !important; }
        .data-table th { background: #eee !important; color: #000 !important; }
    }
</style>

<!-- 1. Bilan Mensuel -->
<div class="card" id="sec_mensuel">
    <div class="card-header" style="background:var(--bg);">
        <h2><i class="fas fa-calendar-alt"></i> Rapport Global Mensuel (<?= $anneeEnCours ?>)</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Mois</th><th>Vacations</th><th>Total Heures</th><th>Dépense Totale</th></tr></thead>
                <tbody>
                    <?php if(empty($rapportMensuel)): ?>
                    <tr><td colspan="4"><div class="empty-state">Aucune donnée pour <?= $anneeEnCours ?></div></td></tr>
                    <?php else: 
                        $t_vac=0; $t_h=0; $t_dep=0;
                        foreach($rapportMensuel as $rm): 
                            $t_vac += $rm['nb_vacations']; $t_h += $rm['heures']; $t_dep += $rm['depense'];
                    ?>
                    <tr>
                        <td><strong><?= $moisFR[$rm['mois']] ?></strong></td>
                        <td><?= $rm['nb_vacations'] ?></td>
                        <td><?= number_format($rm['heures'], 1) ?>h</td>
                        <td><strong style="color:var(--success)"><?= formatMontant($rm['depense']) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr style="background:var(--primary-light);font-weight:bold;font-size:16px;">
                        <td>TOTAL ANNUEL</td>
                        <td><?= $t_vac ?></td>
                        <td><?= number_format($t_h, 1) ?>h</td>
                        <td style="color:var(--primary)"><?= formatMontant($t_dep) ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 2. Performance Enseignants -->
<div class="card" id="sec_enseignants">
    <div class="card-header" style="background:var(--bg);">
        <h2><i class="fas fa-chalkboard-teacher"></i> Performance et Coût par Enseignant</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Enseignant</th><th>Spécialité</th><th>Total Heures</th><th>Dont Sup.</th><th>Taux Validation</th><th>Coût Total</th></tr></thead>
                <tbody>
                    <?php foreach($performanceEnseignants as $pe): 
                        if ($pe['total_heures'] == null) continue; // Ignorer ceux qui n'ont rien fait
                        $taux = $pe['total_vacations'] > 0 ? round(($pe['nb_validees'] / $pe['total_vacations'])*100) : 0;
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($pe['prenom'].' '.$pe['nom']) ?></strong></td>
                        <td><span class="badge secondary"><?= htmlspecialchars($pe['specialite'] ?: '—') ?></span></td>
                        <td><strong><?= number_format($pe['total_heures'], 1) ?>h</strong></td>
                        <td><?= $pe['total_heures_sup'] > 0 ? "<span class='badge-sup'>+{$pe['total_heures_sup']}h</span>" : '—' ?></td>
                        <td>
                            <div style="width:100%;background:var(--border);border-radius:4px;height:6px;margin-bottom:4px;overflow:hidden;">
                                <div style="width:<?= $taux ?>%;height:100%;background:<?= $taux>=80?'var(--success)':($taux>=50?'var(--warning)':'var(--danger)') ?>"></div>
                            </div>
                            <span style="font-size:11px;font-weight:600;"><?= $taux ?>% validé</span>
                        </td>
                        <td><strong style="color:var(--success)"><?= formatMontant($pe['cout_total']) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 3. Dépenses par cours -->
<div class="card" id="sec_cours">
    <div class="card-header" style="background:var(--bg);">
        <h2><i class="fas fa-book-open"></i> Bilan et Dépenses par Cours</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Code</th><th>Intitulé du Cours</th><th>Enseignants Impliqués</th><th>Volume Heures Réalisées</th><th>Coût Total Associé</th></tr></thead>
                <tbody>
                    <?php foreach($depensesCours as $dc): 
                        if ($dc['total_heures'] == null) continue;
                    ?>
                    <tr>
                        <td><span class="badge info"><?= htmlspecialchars($dc['code_cours']) ?></span></td>
                        <td><strong><?= htmlspecialchars($dc['intitule']) ?></strong></td>
                        <td><?= $dc['nb_enseignants'] ?> enseignant(s)</td>
                        <td><strong><?= number_format($dc['total_heures'], 1) ?>h</strong></td>
                        <td><strong style="color:var(--danger)"><?= formatMontant($dc['total_depense']) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
