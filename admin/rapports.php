<?php
/**
 * Rapports
 * IUA Vacations - Institut Universitaire d'Abidjan
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Rapports';
$currentPage = 'rapports';

// Filtres
$filterType = cleanInput($_GET['type_rapport'] ?? 'mensuel');
$filterMois = cleanInput($_GET['mois'] ?? date('Y-m'));
$filterEnseignant = intval($_GET['enseignant_id'] ?? 0);

$enseignants = executeQuery("SELECT id, nom, prenom FROM enseignants ORDER BY nom")->fetchAll();

// Rapport mensuel
$rapportMensuel = [];
if ($filterType === 'mensuel' && !empty($filterMois)) {
    $rapportMensuel = executeQuery("
        SELECT e.id, e.nom, e.prenom, e.taux_horaire, e.specialite,
               COALESCE(SUM(v.duree_heures), 0) AS total_heures,
               COALESCE(SUM(v.duree_heures), 0) * e.taux_horaire AS montant_calcule,
               COUNT(v.id) AS nb_vacations
        FROM enseignants e
        LEFT JOIN vacations v ON e.id = v.enseignant_id 
            AND v.statut = 'effectuee'
            AND DATE_FORMAT(v.date_vacation, '%Y-%m') = ?
        WHERE e.statut = 'actif'
        GROUP BY e.id
        ORDER BY total_heures DESC
    ", [$filterMois])->fetchAll();
}

// Rapport par enseignant
$rapportEnseignant = [];
$enseignantInfo = null;
if ($filterType === 'enseignant' && $filterEnseignant > 0) {
    $enseignantInfo = executeQuery("SELECT * FROM enseignants WHERE id = ?", [$filterEnseignant])->fetch();
    
    if ($enseignantInfo) {
        $rapportEnseignant = executeQuery("
            SELECT v.*, c.code_cours, c.intitule AS cours_intitule
            FROM vacations v
            JOIN cours c ON v.cours_id = c.id
            WHERE v.enseignant_id = ? AND v.statut = 'effectuee'
            ORDER BY v.date_vacation DESC
        ", [$filterEnseignant])->fetchAll();
    }
}

// Totaux
$totalHeuresRapport = 0;
$totalMontantRapport = 0;

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-chart-bar" style="color:var(--primary);margin-right:10px;"></i>Rapports</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Rapports</p>
    </div>
    <button class="btn btn-outline btn-print" onclick="window.print()">
        <i class="fas fa-print"></i> Imprimer
    </button>
</div>

<!-- Filtres -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-body">
        <form method="GET" id="filterForm">
            <div class="form-grid" style="align-items:end;">
                <div class="form-group" style="margin-bottom:0;">
                    <label>Type de rapport</label>
                    <select name="type_rapport" class="form-control" onchange="this.form.submit()">
                        <option value="mensuel" <?= $filterType === 'mensuel' ? 'selected' : '' ?>>📅 Rapport mensuel</option>
                        <option value="enseignant" <?= $filterType === 'enseignant' ? 'selected' : '' ?>>👤 Rapport par enseignant</option>
                    </select>
                </div>

                <?php if ($filterType === 'mensuel'): ?>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Mois</label>
                    <input type="month" name="mois" class="form-control" value="<?= htmlspecialchars($filterMois) ?>">
                </div>
                <?php else: ?>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Enseignant</label>
                    <select name="enseignant_id" class="form-control">
                        <option value="">— Sélectionner un enseignant —</option>
                        <?php foreach ($enseignants as $e): ?>
                        <option value="<?= $e['id'] ?>" <?= $filterEnseignant == $e['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="form-group" style="margin-bottom:0;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Générer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($filterType === 'mensuel'): ?>
<!-- ========== RAPPORT MENSUEL ========== -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-calendar-check"></i> Rapport mensuel — <?php
            $parts = explode('-', $filterMois);
            $moisNoms = ['01'=>'Janvier','02'=>'Février','03'=>'Mars','04'=>'Avril','05'=>'Mai','06'=>'Juin',
                         '07'=>'Juillet','08'=>'Août','09'=>'Septembre','10'=>'Octobre','11'=>'Novembre','12'=>'Décembre'];
            echo ($moisNoms[$parts[1] ?? '01'] ?? '') . ' ' . ($parts[0] ?? '');
        ?></h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Enseignant</th>
                        <th>Spécialité</th>
                        <th>Nb vacations</th>
                        <th>Total heures</th>
                        <th>Taux horaire</th>
                        <th>Montant dû</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (empty($rapportMensuel)):
                    ?>
                    <tr><td colspan="6"><div class="empty-state"><i class="fas fa-chart-line"></i><h3>Aucune donnée</h3><p>Sélectionnez un mois avec des vacations.</p></div></td></tr>
                    <?php else:
                        foreach ($rapportMensuel as $r):
                            $totalHeuresRapport += $r['total_heures'];
                            $totalMontantRapport += $r['montant_calcule'];
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></strong></td>
                        <td><span class="badge primary"><?= htmlspecialchars($r['specialite'] ?? '—') ?></span></td>
                        <td><?= $r['nb_vacations'] ?></td>
                        <td><strong><?= number_format($r['total_heures'], 1) ?>h</strong></td>
                        <td><?= number_format($r['taux_horaire'], 0, ',', ' ') ?> FCFA</td>
                        <td><strong style="color:var(--success);"><?= number_format($r['montant_calcule'], 0, ',', ' ') ?> FCFA</strong></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr style="background:var(--gray-100);font-weight:700;">
                        <td colspan="3" style="text-align:right;">TOTAL</td>
                        <td><?= number_format($totalHeuresRapport, 1) ?>h</td>
                        <td>—</td>
                        <td style="color:var(--primary);font-size:16px;"><?= number_format($totalMontantRapport, 0, ',', ' ') ?> FCFA</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ========== RAPPORT PAR ENSEIGNANT ========== -->
<?php if ($enseignantInfo): ?>
<!-- Fiche enseignant -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-body">
        <div style="display:flex;gap:24px;align-items:center;flex-wrap:wrap;">
            <div style="width:64px;height:64px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:24px;color:#fff;font-weight:700;">
                <?= strtoupper(substr($enseignantInfo['prenom'], 0, 1) . substr($enseignantInfo['nom'], 0, 1)) ?>
            </div>
            <div>
                <h2 style="font-size:22px;margin-bottom:4px;"><?= htmlspecialchars($enseignantInfo['prenom'] . ' ' . $enseignantInfo['nom']) ?></h2>
                <p style="color:var(--gray-600);">
                    <span class="badge primary"><?= htmlspecialchars($enseignantInfo['specialite'] ?? '—') ?></span>
                    &nbsp;·&nbsp; <?= htmlspecialchars($enseignantInfo['email']) ?>
                    &nbsp;·&nbsp; Taux : <?= number_format($enseignantInfo['taux_horaire'], 0, ',', ' ') ?> FCFA/h
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Détail des vacations -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list-check"></i> Détail des vacations</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Cours</th>
                        <th>Horaires</th>
                        <th>Durée</th>
                        <th>Description</th>
                        <th>Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rapportEnseignant)): ?>
                    <tr><td colspan="6"><div class="empty-state"><i class="fas fa-hourglass-half"></i><h3>Aucune vacation</h3></div></td></tr>
                    <?php else:
                        foreach ($rapportEnseignant as $v):
                            $montant = $v['duree_heures'] * $enseignantInfo['taux_horaire'];
                            $totalHeuresRapport += $v['duree_heures'];
                            $totalMontantRapport += $montant;
                    ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($v['date_vacation'])) ?></td>
                        <td><span class="badge info"><?= htmlspecialchars($v['code_cours']) ?></span> <?= htmlspecialchars($v['cours_intitule']) ?></td>
                        <td><?= substr($v['heure_debut'], 0, 5) ?> - <?= substr($v['heure_fin'], 0, 5) ?></td>
                        <td><strong><?= number_format($v['duree_heures'], 1) ?>h</strong></td>
                        <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($v['description'] ?? '—') ?></td>
                        <td><strong style="color:var(--success);"><?= number_format($montant, 0, ',', ' ') ?> FCFA</strong></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr style="background:var(--gray-100);font-weight:700;">
                        <td colspan="3" style="text-align:right;">TOTAL</td>
                        <td><?= number_format($totalHeuresRapport, 1) ?>h</td>
                        <td>—</td>
                        <td style="color:var(--primary);font-size:16px;"><?= number_format($totalMontantRapport, 0, ',', ' ') ?> FCFA</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php elseif ($filterEnseignant > 0): ?>
<div class="card"><div class="card-body"><div class="empty-state"><i class="fas fa-user-slash"></i><h3>Enseignant non trouvé</h3></div></div></div>
<?php else: ?>
<div class="card"><div class="card-body"><div class="empty-state"><i class="fas fa-user"></i><h3>Sélectionnez un enseignant</h3><p>Choisissez un enseignant dans le filtre ci-dessus pour voir son rapport.</p></div></div></div>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
