<?php
/**
 * Gestion des fiches de paie (Comptable)
 * IUA Vacations v3.1
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['comptable', 'admin']);

$pageTitle = 'Fiches de paie';
$currentPage = 'fiche_paie';

// Filtres
$moisSelect = cleanInput($_GET['mois'] ?? '');
$anneeSelect = cleanInput($_GET['annee'] ?? date('Y'));

$where = "p.statut = 'paye'"; // On ne génère des fiches de paie que pour les paiements validés/payés
$params = [];

if ($moisSelect) {
    $where .= " AND p.mois = ?";
    $params[] = $moisSelect;
}
if ($anneeSelect) {
    $where .= " AND p.annee = ?";
    $params[] = $anneeSelect;
}

// Récupérer les paiements
$paiements = executeQuery("
    SELECT p.*, e.nom, e.prenom, e.email
    FROM paiements p
    JOIN enseignants e ON p.enseignant_id = e.id
    WHERE $where
    ORDER BY p.annee DESC, p.created_at DESC
", $params)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-file-invoice" style="color:var(--primary);margin-right:10px;"></i>Fiches de paie</h1>
        <p class="breadcrumb">Génération et impression des fiches de paie</p>
    </div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <div class="form-group" style="margin:0;flex:1;min-width:150px;">
                <label style="font-size:12px;">Mois</label>
                <select name="mois" class="form-control" style="padding:8px 12px;">
                    <option value="">Tous les mois</option>
                    <?php for ($m=1; $m<=12; $m++): ?>
                    <option value="<?= getMoisFrancais($m) ?>" <?= $moisSelect === getMoisFrancais($m) ? 'selected' : '' ?>><?= getMoisFrancais($m) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:150px;">
                <label style="font-size:12px;">Année</label>
                <select name="annee" class="form-control" style="padding:8px 12px;">
                    <?php for ($y=date('Y'); $y>=date('Y')-2; $y--): ?>
                    <option value="<?= $y ?>" <?= $anneeSelect == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filtrer</button>
            <?php if ($moisSelect || $anneeSelect != date('Y')): ?>
            <a href="<?= BASE_URL ?>comptable/fiche_paie.php" class="btn btn-outline btn-sm"><i class="fas fa-times"></i> Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Enseignant</th>
                        <th>Période</th>
                        <th>H. Normales</th>
                        <th>H. Sup</th>
                        <th>Montant Total</th>
                        <th>Encaissement</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paiements)): ?>
                    <tr><td colspan="7"><div class="empty-state"><i class="fas fa-file-invoice"></i><h3>Aucun paiement validé trouvé</h3><p>Les fiches de paie sont générées uniquement pour les paiements avec le statut "Payé".</p></div></td></tr>
                    <?php else: foreach ($paiements as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></strong></td>
                        <td><?= htmlspecialchars($p['mois'] . ' ' . $p['annee']) ?></td>
                        <td><?= number_format($p['total_heures'], 1) ?>h <br><small class="text-muted">(<?= number_format($p['taux_horaire'], 0, '', ' ') ?> F/h)</small></td>
                        <td>
                            <?php if ($p['total_heures_sup'] > 0): ?>
                            <span class="badge-sup"><?= number_format($p['total_heures_sup'], 1) ?>h</span><br>
                            <small class="text-muted">(<?= number_format($p['taux_horaire_sup'], 0, '', ' ') ?> F/h)</small>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><strong style="color:var(--success)"><?= formatMontant($p['montant_total']) ?></strong></td>
                        <td>
                            <?php 
                            $enc = ['non_encaisse'=>['secondary','Non encaissé'], 'en_attente'=>['warning','Dispo. Caisse/Banque'], 'encaisse'=>['success','Encaissé']];
                            $e = $enc[$p['statut_encaissement']] ?? ['info', $p['statut_encaissement']];
                            ?>
                            <span class="badge <?= $e[0] ?>"><?= $e[1] ?></span>
                        </td>
                        <td>
                            <a href="<?= BASE_URL ?>comptable/generer_pdf.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-primary" target="_blank" title="Ouvrir la fiche de paie">
                                <i class="fas fa-print"></i> Fiche de paie
                            </a>
                            <?php if ($p['statut_encaissement'] === 'encaisse'): ?>
                            <a href="<?= BASE_URL ?>comptable/recu.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline" target="_blank" style="margin-left:5px;">
                                <i class="fas fa-receipt"></i> Reçu
                            </a>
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
