<?php
/**
 * Gestion des Paiements (Comptable)
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['comptable']);

$pageTitle = 'Gestion des paiements';
$currentPage = 'paiements';

// Traitement POST : mise à jour statut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_statut') {
        $pId = intval($_POST['paiement_id']);
        $newStatut = cleanInput($_POST['statut']);
        $datePaiement = ($newStatut === 'paye') ? date('Y-m-d') : null;
        
        if ($newStatut === 'paye') {
            executeQuery("UPDATE paiements SET statut = ?, date_paiement = COALESCE(?, date_paiement), validated_by_comptable = ?, validated_at = NOW() WHERE id = ?", [$newStatut, $datePaiement, $currentUser['id'], $pId]);
        } else {
            executeQuery("UPDATE paiements SET statut = ?, date_paiement = COALESCE(?, date_paiement) WHERE id = ?", [$newStatut, $datePaiement, $pId]);
        }

        // Si payé, marquer les vacations du mois comme payées
        if ($newStatut === 'paye') {
            $paiement = executeQuery("SELECT * FROM paiements WHERE id = ?", [$pId])->fetch();
            if ($paiement) {
                // Try to find month number from French name
                $moisNames = ['Janvier'=>1,'Février'=>2,'Mars'=>3,'Avril'=>4,'Mai'=>5,'Juin'=>6,'Juillet'=>7,'Août'=>8,'Septembre'=>9,'Octobre'=>10,'Novembre'=>11,'Décembre'=>12];
                $moisNum = $moisNames[$paiement['mois']] ?? null;
                if ($moisNum) {
                    executeQuery(
                        "UPDATE vacations SET workflow_statut = 'paye' WHERE enseignant_id = ? AND validation_statut = 'validee' AND MONTH(date_vacation) = ? AND YEAR(date_vacation) = ?",
                        [$paiement['enseignant_id'], $moisNum, $paiement['annee']]
                    );
                }
                // Notifier l'enseignant
                $ensUser = executeQuery("SELECT id FROM users WHERE enseignant_id = ? AND statut = 'actif'", [$paiement['enseignant_id']])->fetch();
                if ($ensUser) {
                    createNotification($ensUser['id'], 'success', 'Paiement effectué',
                        "Votre paiement de " . formatMontant($paiement['montant_total']) . " pour " . $paiement['mois'] . " " . $paiement['annee'] . " a été effectué.",
                        'enseignant/paiements.php');
                }
            }
        }
        logActivityV3($currentUser['id'], 'paiement', "Paiement #$pId → $newStatut", 'paiement', $pId);
        setFlashMessage('success', 'Statut du paiement mis à jour.');
        header('Location: ' . BASE_URL . 'comptable/paiements.php');
        exit;
    } elseif ($_POST['action'] === 'update_encaissement') {
        $pId = intval($_POST['paiement_id']);
        $newStatut = cleanInput($_POST['statut_encaissement']);
        $mode = cleanInput($_POST['mode_paiement'] ?? 'caisse');
        
        $dateEnc = ($newStatut === 'encaisse') ? date('Y-m-d H:i:s') : null;
        
        executeQuery(
            "UPDATE paiements SET statut_encaissement = ?, date_encaissement = ?, mode_paiement = ? WHERE id = ?", 
            [$newStatut, $dateEnc, $mode, $pId]
        );

        // Notifier l'enseignant
        $paiement = executeQuery("SELECT * FROM paiements WHERE id = ?", [$pId])->fetch();
        if ($paiement) {
            $ensUser = executeQuery("SELECT id FROM users WHERE enseignant_id = ? AND statut = 'actif'", [$paiement['enseignant_id']])->fetch();
            if ($ensUser) {
                if ($newStatut === 'en_attente') {
                    createNotification($ensUser['id'], 'info', 'Paiement disponible',
                        "Votre paiement de " . formatMontant($paiement['montant_total']) . " est disponible pour encaissement ($mode).",
                        'enseignant/paiements.php');
                } elseif ($newStatut === 'encaisse') {
                    createNotification($ensUser['id'], 'success', 'Paiement encaissé',
                        "Le paiement de " . formatMontant($paiement['montant_total']) . " a bien été encaissé. Vous pouvez télécharger votre reçu.",
                        'enseignant/paiements.php');
                }
            }
        }

        logActivityV3($currentUser['id'], 'paiement', "Encaissement paiement #$pId → $newStatut", 'paiement', $pId);
        setFlashMessage('success', 'Statut d\'encaissement mis à jour.');
        header('Location: ' . BASE_URL . 'comptable/paiements.php');
        exit;
    }
}

// Filtres
$filter = cleanInput($_GET['statut'] ?? '');
$where = '';
$params = [];
if ($filter && in_array($filter, ['en_attente', 'paye', 'annule'])) {
    $where = 'WHERE p.statut = ?';
    $params[] = $filter;
}

// Paiements
$paiements = executeQuery("
    SELECT p.*, e.nom, e.prenom, e.email
    FROM paiements p
    JOIN enseignants e ON p.enseignant_id = e.id
    $where
    ORDER BY p.created_at DESC
", $params)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Paiements</h1>
        <p class="breadcrumb">Gestion des paiements enseignants</p>
    </div>
    <div class="btn-group">
        <button class="btn btn-primary" data-modal="modalGenerate">
            <i class="fas fa-magic"></i> Générer paiements mensuels
        </button>
        <button class="btn btn-outline" data-modal="modalAddPaiement">
            <i class="fas fa-plus"></i> Nouveau paiement
        </button>
    </div>
</div>

<!-- Filtres -->
<div class="filter-chips">
    <a href="<?= BASE_URL ?>comptable/paiements.php" class="filter-chip <?= empty($filter) ? 'active' : '' ?>">
        <i class="fas fa-list"></i> Tous
    </a>
    <a href="?statut=en_attente" class="filter-chip <?= $filter === 'en_attente' ? 'active' : '' ?>">
        <i class="fas fa-hourglass-half"></i> En attente
    </a>
    <a href="?statut=paye" class="filter-chip <?= $filter === 'paye' ? 'active' : '' ?>">
        <i class="fas fa-check-circle"></i> Payés
    </a>
    <a href="?statut=annule" class="filter-chip <?= $filter === 'annule' ? 'active' : '' ?>">
        <i class="fas fa-ban"></i> Annulés
    </a>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Enseignant</th><th>Période</th><th>H.Norm</th><th>H.Sup</th>
                        <th>Montant</th><th>Statut</th><th>Encaissement</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paiements)): ?>
                    <tr><td colspan="8"><div class="empty-state"><i class="fas fa-file-invoice-dollar"></i><h3>Aucun paiement</h3></div></td></tr>
                    <?php else: foreach ($paiements as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></strong></td>
                        <td><?= htmlspecialchars($p['mois'] . ' ' . $p['annee']) ?></td>
                        <td><?= number_format($p['total_heures'], 1) ?>h</td>
                        <td>
                            <?php if (($p['total_heures_sup'] ?? 0) > 0): ?>
                            <span class="badge-sup">🔥 <?= number_format($p['total_heures_sup'], 1) ?>h</span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><strong style="color:var(--success)"><?= formatMontant($p['montant_total']) ?></strong></td>
                        <td>
                            <?php $ps=['en_attente'=>['warning','En attente'],'paye'=>['success','Payé'],'annule'=>['danger','Annulé']]; $s=$ps[$p['statut']]??['info',$p['statut']]; ?>
                            <span class="badge <?= $s[0] ?>"><?= $s[1] ?></span>
                            <?php if ($p['statut'] === 'paye' && $p['validated_by_comptable']): ?>
                            <br><small style="color:var(--text-muted);"><i class="fas fa-check-double"></i> Validé Comptable</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            $enc = ['non_encaisse'=>['secondary','Non encaissé'], 'en_attente'=>['warning','Dispo'], 'encaisse'=>['success','Encaissé']];
                            $e = $enc[$p['statut_encaissement']] ?? ['info', $p['statut_encaissement']];
                            ?>
                            <span class="badge <?= $e[0] ?>"><?= $e[1] ?></span>
                            <?php if ($p['statut_encaissement'] === 'en_attente'): ?>
                                <br><small class="text-muted"><?= htmlspecialchars(ucfirst($p['mode_paiement'])) ?></small>
                            <?php elseif ($p['statut_encaissement'] === 'encaisse'): ?>
                                <br><small class="text-muted"><?= date('d/m/y H:i', strtotime($p['date_encaissement'])) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['statut'] === 'en_attente'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="update_statut">
                                <input type="hidden" name="paiement_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="statut" value="paye">
                                <button type="submit" class="btn-icon success" title="Valider paiement"><i class="fas fa-check"></i></button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="update_statut">
                                <input type="hidden" name="paiement_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="statut" value="annule">
                                <button type="submit" class="btn-icon delete" title="Annuler paiement"><i class="fas fa-ban"></i></button>
                            </form>
                            <?php elseif ($p['statut'] === 'paye' && $p['statut_encaissement'] === 'non_encaisse'): ?>
                            <button class="btn btn-sm btn-outline" data-modal="modalEncaissement_<?= $p['id'] ?>">
                                Rendre dispo.
                            </button>
                            
                            <!-- Modal Rendre Disponible -->
                            <div class="modal-overlay" id="modalEncaissement_<?= $p['id'] ?>">
                                <div class="modal">
                                    <div class="modal-header">
                                        <h3>Disponible pour encaissement</h3>
                                        <button class="modal-close"><i class="fas fa-times"></i></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="action" value="update_encaissement">
                                            <input type="hidden" name="paiement_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="statut_encaissement" value="en_attente">
                                            
                                            <div class="form-group">
                                                <label>Mode de paiement</label>
                                                <select name="mode_paiement" class="form-control" required>
                                                    <option value="caisse">Caisse de l'école (Espèces)</option>
                                                    <option value="banque">Banque (Virement/Chèque)</option>
                                                    <option value="mobile_money">Mobile Money</option>
                                                </select>
                                            </div>
                                            <p style="font-size:13px;color:var(--text-secondary);">
                                                L'enseignant sera notifié que son argent est disponible.
                                            </p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                                            <button type="submit" class="btn btn-primary">Valider</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            
                            <?php elseif ($p['statut'] === 'paye' && $p['statut_encaissement'] === 'en_attente'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="update_encaissement">
                                <input type="hidden" name="paiement_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="statut_encaissement" value="encaisse">
                                <input type="hidden" name="mode_paiement" value="<?= $p['mode_paiement'] ?>">
                                <button type="submit" class="btn btn-sm btn-success" title="Confirmer que l'enseignant a reçu son argent">
                                    Confirmer encaissement
                                </button>
                            </form>
                            <?php elseif ($p['statut_encaissement'] === 'encaisse'): ?>
                            <a href="<?= BASE_URL ?>comptable/recu.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-outline">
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

<!-- Modal Générer Paiements Mensuels -->
<div class="modal-overlay" id="modalGenerate">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-magic" style="color:var(--primary);margin-right:8px;"></i> Générer paiements mensuels</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <p style="color:var(--text-secondary);margin-bottom:16px;">
                Cette action va regrouper toutes les vacations <strong>validées</strong> du mois sélectionné et créer automatiquement un paiement par enseignant (heures normales + supplémentaires).
            </p>
            <div class="form-grid">
                <div class="form-group">
                    <label>Mois <span class="required">*</span></label>
                    <select id="gen_mois" class="form-control">
                        <option value="">-- Mois --</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == date('n') ? 'selected' : '' ?>><?= getMoisFrancais($m) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Année <span class="required">*</span></label>
                    <select id="gen_annee" class="form-control">
                        <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                        <option value="<?= $y ?>"><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" data-dismiss="modal">Annuler</button>
            <button class="btn btn-primary" onclick="generateMonthlyPayments()">
                <i class="fas fa-bolt"></i> Générer
            </button>
        </div>
    </div>
</div>

<!-- Modal Ajout paiement manuel (existant simplifié) -->
<div class="modal-overlay" id="modalAddPaiement">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--primary);margin-right:8px;"></i> Nouveau paiement</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form action="<?= BASE_URL ?>actions/add.php" method="POST">
            <input type="hidden" name="type" value="paiement">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Enseignant <span class="required">*</span></label>
                        <select name="enseignant_id" id="enseignant_id_paiement" class="form-control" required>
                            <option value="">-- Sélectionner --</option>
                            <?php $ens = executeQuery("SELECT * FROM enseignants WHERE statut = 'actif' ORDER BY nom")->fetchAll();
                            foreach ($ens as $e): ?>
                            <option value="<?= $e['id'] ?>" data-taux="<?= $e['taux_horaire'] ?>"><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Mois <span class="required">*</span></label>
                        <select name="mois" class="form-control" required>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= getMoisFrancais($m) ?>"><?= getMoisFrancais($m) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Année</label>
                        <input type="number" name="annee" class="form-control" value="<?= date('Y') ?>">
                    </div>
                    <div class="form-group">
                        <label>Total heures</label>
                        <input type="number" step="0.5" name="total_heures" id="total_heures" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Taux horaire</label>
                        <input type="number" name="taux_horaire" id="taux_horaire" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Montant total</label>
                        <input type="text" id="montant_total" class="form-control" readonly>
                        <input type="hidden" name="montant_total" id="montant_total_hidden">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
