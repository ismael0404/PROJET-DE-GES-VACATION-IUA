<?php
/**
 * Mes paiements (Enseignant)
 * IUA Vacations v2.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['enseignant']);

$pageTitle = 'Mes paiements';
$currentPage = 'paiements';
$ensId = $currentUser['enseignant_id'];

$paiements = executeQuery("
    SELECT p.* FROM paiements p WHERE p.enseignant_id = ? ORDER BY p.annee DESC, FIELD(p.mois, 'Décembre','Novembre','Octobre','Septembre','Août','Juillet','Juin','Mai','Avril','Mars','Février','Janvier')
", [$ensId])->fetchAll();

$totalPaye = executeQuery("SELECT COALESCE(SUM(montant_total), 0) as t FROM paiements WHERE enseignant_id = ? AND statut = 'paye'", [$ensId])->fetch()['t'];
$totalEnAttente = executeQuery("SELECT COALESCE(SUM(montant_total), 0) as t FROM paiements WHERE enseignant_id = ? AND statut = 'en_attente'", [$ensId])->fetch()['t'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-money-bill-wave" style="color:var(--primary);margin-right:10px;"></i>Mes paiements</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>enseignant/dashboard.php">Dashboard</a> / Paiements</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info"><h3><?= formatMontant($totalPaye) ?></h3><p>Total perçu</p></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info"><h3><?= formatMontant($totalEnAttente) ?></h3><p>En attente</p></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2><i class="fas fa-list"></i> Historique des paiements</h2></div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Réf.</th><th>Période</th><th>Heures</th><th>Montant</th><th>Statut</th><th>Encaissement</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (empty($paiements)): ?>
                    <tr><td colspan="7"><div class="empty-state"><i class="fas fa-wallet"></i><h3>Aucun paiement</h3></div></td></tr>
                    <?php else: foreach ($paiements as $p): ?>
                    <tr>
                        <td><span class="badge info"><?= htmlspecialchars($p['reference'] ?? '—') ?></span></td>
                        <td><strong><?= htmlspecialchars($p['mois'] . ' ' . $p['annee']) ?></strong></td>
                        <td>
                            <?= number_format($p['total_heures'], 1) ?>h
                            <?php if ($p['total_heures_sup'] > 0): ?>
                            <br><small style="color:var(--accent);">+ <?= number_format($p['total_heures_sup'], 1) ?>h sup</small>
                            <?php endif; ?>
                        </td>
                        <td><strong style="color:var(--success)"><?= formatMontant($p['montant_total']) ?></strong></td>
                        <td>
                            <?php $ps = ['en_attente'=>['warning','En attente'],'paye'=>['success','Payé'],'annule'=>['danger','Annulé']]; $s = $ps[$p['statut']] ?? ['info',$p['statut']]; ?>
                            <span class="badge <?= $s[0] ?>"><?= $s[1] ?></span>
                        </td>
                        <td>
                            <?php 
                            if ($p['statut'] === 'paye') {
                                $enc = ['non_encaisse'=>['secondary','Non encaissé'], 'en_attente'=>['warning','Rendez-vous à la caisse/banque'], 'encaisse'=>['success','Encaissé']];
                                $e = $enc[$p['statut_encaissement']] ?? ['info', $p['statut_encaissement']];
                                echo '<span class="badge ' . $e[0] . '">' . $e[1] . '</span>';
                                if ($p['statut_encaissement'] === 'encaisse' && $p['date_encaissement']) {
                                    echo '<br><small class="text-muted">' . formatDate($p['date_encaissement']) . '</small>';
                                }
                            } else {
                                echo '<span style="color:var(--text-muted)">—</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <?php if ($p['statut'] === 'paye'): ?>
                                <a href="<?= BASE_URL ?>comptable/generer_pdf.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-primary" target="_blank" title="Voir la fiche de paie">
                                    <i class="fas fa-file-invoice"></i> Fiche
                                </a>
                                <?php if ($p['statut_encaissement'] === 'encaisse'): ?>
                                <a href="<?= BASE_URL ?>comptable/recu.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline" target="_blank" title="Télécharger le reçu" style="margin-left:5px;">
                                    <i class="fas fa-receipt"></i> Reçu
                                </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color:var(--text-muted)">—</span>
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
