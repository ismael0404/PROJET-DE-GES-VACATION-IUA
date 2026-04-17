<?php
/**
 * Demande d'heures supplémentaires (Enseignant)
 * IUA Vacations v3.2
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['enseignant']);

$pageTitle = 'Heures Supplémentaires';
$currentPage = 'heures_sup';
$ensId = $currentUser['enseignant_id'];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_demande'])) {
    $date = cleanInput($_POST['date']);
    $heures = floatval($_POST['heures']);
    $motif = cleanInput($_POST['motif']);
    $vacationId = intval($_POST['vacation_id']);
    if ($vacationId === 0) $vacationId = null;

    if ($heures > 0 && !empty($motif) && !empty($date)) {
        executeQuery(
            "INSERT INTO heures_supplementaires (enseignant_id, vacation_id, date, heures, motif, statut) VALUES (?, ?, ?, ?, ?, 'en_attente')",
            [$ensId, $vacationId, $date, $heures, $motif]
        );
        
        // Notifier les admins
        $admins = executeQuery("SELECT id FROM users WHERE role = 'admin' AND statut = 'actif'")->fetchAll();
        foreach ($admins as $admin) {
            createNotification($admin['id'], 'info', 'Nouvelle demande d\'heures sup',
                "L'enseignant " . $currentUser['prenom'] . " " . $currentUser['nom'] . " a demandé " . $heures . " heure(s) supplémentaire(s).",
                'admin/heures_sup.php');
        }
        
        logActivityV3($currentUser['id'], 'ajout_heures_sup', "Demande de $heures h. supplémentaires");
        setFlashMessage('success', 'Votre demande a été soumise avec succès. Elle est en attente de validation.');
        header('Location: ' . BASE_URL . 'enseignant/heures_sup.php');
        exit;
    } else {
        setFlashMessage('error', 'Veuillez remplir tous les champs obligatoires.');
    }
}

// Historique des demandes
$demandes = executeQuery("
    SELECT h.*, v.cours_id, c.intitule as cours_intitule
    FROM heures_supplementaires h
    LEFT JOIN vacations v ON h.vacation_id = v.id
    LEFT JOIN cours c ON v.cours_id = c.id
    WHERE h.enseignant_id = ?
    ORDER BY h.created_at DESC
", [$ensId])->fetchAll();

// Vacations terminées pour la liste déroulante (optionnel)
$vacationsTerminees = executeQuery("
    SELECT v.id, v.date_vacation, c.intitule 
    FROM vacations v 
    JOIN cours c ON v.cours_id = c.id 
    WHERE v.enseignant_id = ? AND v.statut_realisation = 'termine'
    ORDER BY v.date_vacation DESC LIMIT 20
", [$ensId])->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-plus-circle" style="color:var(--primary);margin-right:10px;"></i>Heures supplémentaires</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>enseignant/dashboard.php">Dashboard</a> / Heures Sup</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('formSection').style.display='block'; window.scrollTo(0, 0);">
        <i class="fas fa-plus"></i> Nouvelle demande
    </button>
</div>

<!-- Formulaire de demande -->
<div class="card" id="formSection" style="display:none; margin-bottom:30px; border-top: 4px solid var(--primary);">
    <div class="card-header">
        <h2><i class="fas fa-pen"></i> Formuler une demande</h2>
        <button class="btn-icon" onclick="document.getElementById('formSection').style.display='none';"><i class="fas fa-times"></i></button>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="submit_demande" value="1">
            <div class="form-grid">
                <div class="form-group">
                    <label>Date <span class="required">*</span></label>
                    <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Nombre d'heures <span class="required">*</span></label>
                    <input type="number" step="0.5" min="0.5" name="heures" class="form-control" placeholder="Ex: 2.5" required>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Lien avec une vacation (Optionnel)</label>
                    <select name="vacation_id" class="form-control">
                        <option value="">— Aucune vacation spécifique —</option>
                        <?php foreach ($vacationsTerminees as $vt): ?>
                        <option value="<?= $vt['id'] ?>"><?= formatDate($vt['date_vacation']) ?> - <?= htmlspecialchars($vt['intitule']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Motif de la demande <span class="required">*</span></label>
                    <textarea name="motif" class="form-control" rows="3" placeholder="Expliquez pourquoi ces heures supplémentaires ont été effectuées..." required></textarea>
                </div>
            </div>
            <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('formSection').style.display='none';">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Soumettre la demande</button>
            </div>
        </form>
    </div>
</div>

<!-- Historique -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Historique de mes demandes</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Heures</th>
                        <th>Motif / Lié à</th>
                        <th>Statut</th>
                        <th>Soumise le</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($demandes)): ?>
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-folder-open"></i><h3>Aucune demande</h3></div></td></tr>
                    <?php else: foreach ($demandes as $d): ?>
                    <tr>
                        <td><strong><?= formatDate($d['date']) ?></strong></td>
                        <td><span class="badge-sup" style="padding:4px 8px;font-size:12px;"><?= number_format($d['heures'], 1) ?>h</span></td>
                        <td>
                            <?= htmlspecialchars($d['motif']) ?>
                            <?php if ($d['cours_intitule']): ?>
                            <br><small style="color:var(--text-muted);"><i class="fas fa-link"></i> Vacation : <?= htmlspecialchars($d['cours_intitule']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            $sts = ['en_attente'=>['warning','En attente'], 'validee'=>['success','Validée'], 'refusee'=>['danger','Refusée']];
                            $s = $sts[$d['statut']] ?? ['info', $d['statut']];
                            ?>
                            <span class="badge <?= $s[0] ?>"><?= $s[1] ?></span>
                        </td>
                        <td style="color:var(--text-muted); font-size:13px;"><?= formatDate($d['created_at']) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
