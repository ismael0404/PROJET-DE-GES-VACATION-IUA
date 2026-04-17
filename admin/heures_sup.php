<?php
/**
 * Validation des Heures Supplémentaires (Admin)
 * IUA Vacations v3.2
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Validation Heures Sup';
$currentPage = 'heures_sup';

// Traitement (Validation/Refus)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id = intval($_POST['demande_id']);
    $action = cleanInput($_POST['action']);
    $commentaire = cleanInput($_POST['commentaire'] ?? '');

    $demande = executeQuery("SELECT * FROM heures_supplementaires WHERE id = ?", [$id])->fetch();

    if ($demande && $demande['statut'] === 'en_attente') {
        if ($action === 'valider') {
            executeQuery("UPDATE heures_supplementaires SET statut = 'validee' WHERE id = ?", [$id]);
            
            // On peut optionnellement ajouter ces heures dans la table vacations pour la paie
            // Ou le système de paie devra en tenir compte. Actuellement, on va simplement les valider.
            // Option : créer une vacation "fantôme" pour ces heures sup.
            executeQuery(
                "INSERT INTO vacations (enseignant_id, cours_id, date_vacation, heure_debut, heure_fin, duree_heures, heures_supplementaires, description, statut, validation_statut, validated_by, commentaire_validation, workflow_statut) 
                 VALUES (?, ?, ?, '00:00', '00:00', 0, ?, ?, 'effectuee', 'validee', ?, ?, 'valide_admin')",
                 [$demande['enseignant_id'], $demande['vacation_id'] ?? 0, $demande['date'], $demande['heures'], "Heures sup validées: " . $demande['motif'], $currentUser['id'], $commentaire]
            );

            // Notifier
            $ensUser = executeQuery("SELECT id FROM users WHERE enseignant_id = ?", [$demande['enseignant_id']])->fetch();
            if ($ensUser) {
                createNotification($ensUser['id'], 'success', 'Heures supplémentaires validées', "Votre demande de " . $demande['heures'] . "h a été validée.", 'enseignant/heures_sup.php');
            }
            logActivityV3($currentUser['id'], 'validation', "Validation heure sup #$id");
            setFlashMessage('success', 'Demande validée.');
        } elseif ($action === 'refuser') {
            executeQuery("UPDATE heures_supplementaires SET statut = 'refusee' WHERE id = ?", [$id]);
            
            // Notifier
            $ensUser = executeQuery("SELECT id FROM users WHERE enseignant_id = ?", [$demande['enseignant_id']])->fetch();
            if ($ensUser) {
                createNotification($ensUser['id'], 'error', 'Heures supplémentaires refusées', "Votre demande de " . $demande['heures'] . "h a été refusée.", 'enseignant/heures_sup.php');
            }
            logActivityV3($currentUser['id'], 'refus', "Refus heure sup #$id");
            setFlashMessage('error', 'Demande refusée.');
        }
    }
    header('Location: ' . BASE_URL . 'admin/heures_sup.php');
    exit;
}

// Filtres
$filterStatut = cleanInput($_GET['statut'] ?? 'en_attente');
$where = "WHERE h.statut = ?";
$params = [$filterStatut];

// Liste
$demandes = executeQuery("
    SELECT h.*, e.nom, e.prenom, c.intitule as cours_intitule
    FROM heures_supplementaires h
    JOIN enseignants e ON h.enseignant_id = e.id
    LEFT JOIN vacations v ON h.vacation_id = v.id
    LEFT JOIN cours c ON v.cours_id = c.id
    $where
    ORDER BY h.created_at DESC
", $params)->fetchAll();

// Compteurs
$counts = executeQuery("
    SELECT 
        SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as attente,
        SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as validees,
        SUM(CASE WHEN statut = 'refusee' THEN 1 ELSE 0 END) as refusees
    FROM heures_supplementaires
")->fetch();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-business-time" style="color:var(--primary);margin-right:10px;"></i>Demandes Heures Sup</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Heures Sup</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info"><h3><?= intval($counts['attente']) ?></h3><p>En attente</p></div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info"><h3><?= intval($counts['validees']) ?></h3><p>Validées</p></div>
    </div>
    <div class="stat-card danger">
        <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
        <div class="stat-info"><h3><?= intval($counts['refusees']) ?></h3><p>Refusées</p></div>
    </div>
</div>

<div class="filter-bar">
    <form method="GET" style="display:flex;gap:10px;">
        <select name="statut" class="form-control" onchange="this.form.submit()">
            <option value="en_attente" <?= $filterStatut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
            <option value="validee" <?= $filterStatut === 'validee' ? 'selected' : '' ?>>Validées</option>
            <option value="refusee" <?= $filterStatut === 'refusee' ? 'selected' : '' ?>>Refusées</option>
        </select>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2><i class="fas fa-list"></i> Liste des demandes</h2></div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Enseignant</th>
                        <th>Date</th>
                        <th>Heures</th>
                        <th>Motif</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($demandes)): ?>
                    <tr><td colspan="6"><div class="empty-state"><i class="fas fa-check"></i><h3>Aucune demande</h3></div></td></tr>
                    <?php else: foreach ($demandes as $d): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']) ?></strong></td>
                        <td><?= formatDate($d['date']) ?></td>
                        <td><span class="badge-sup" style="padding:4px 8px;font-size:12px;">+<?= number_format($d['heures'], 1) ?>h</span></td>
                        <td>
                            <div style="font-size:13px;max-width:250px;">
                                <?= htmlspecialchars($d['motif']) ?>
                                <?php if ($d['cours_intitule']): ?>
                                <br><small style="color:var(--primary);"><i class="fas fa-link"></i> <?= htmlspecialchars($d['cours_intitule']) ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php 
                            $sts = ['en_attente'=>['warning','En attente'], 'validee'=>['success','Validée'], 'refusee'=>['danger','Refusée']];
                            $s = $sts[$d['statut']] ?? ['info', $d['statut']];
                            ?>
                            <span class="badge <?= $s[0] ?>"><?= $s[1] ?></span>
                        </td>
                        <td>
                            <?php if ($d['statut'] === 'en_attente'): ?>
                            <div class="btn-group">
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Valider cette demande ?');">
                                    <input type="hidden" name="action" value="valider">
                                    <input type="hidden" name="demande_id" value="<?= $d['id'] ?>">
                                    <button type="submit" class="btn-icon success" title="Valider"><i class="fas fa-check"></i></button>
                                </form>
                                <button type="button" class="btn-icon delete" title="Refuser" onclick="document.getElementById('modalRefus_<?= $d['id'] ?>').style.display='flex'">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            
                            <!-- Modal Refus -->
                            <div class="modal-overlay" id="modalRefus_<?= $d['id'] ?>" style="display:none;">
                                <div class="modal">
                                    <div class="modal-header">
                                        <h3>Motif du refus</h3>
                                        <button class="modal-close" onclick="document.getElementById('modalRefus_<?= $d['id'] ?>').style.display='none'"><i class="fas fa-times"></i></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="action" value="refuser">
                                            <input type="hidden" name="demande_id" value="<?= $d['id'] ?>">
                                            <textarea name="commentaire" class="form-control" rows="3" placeholder="Optionnel : expliquez pourquoi la demande est refusée..." required></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline" onclick="document.getElementById('modalRefus_<?= $d['id'] ?>').style.display='none'">Annuler</button>
                                            <button type="submit" class="btn btn-danger">Confirmer le refus</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php else: ?>
                            <span class="text-muted">—</span>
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
