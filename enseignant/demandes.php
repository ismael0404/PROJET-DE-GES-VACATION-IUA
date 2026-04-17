<?php
/**
 * Demandes Spéciales (Enseignant)
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['enseignant']);

$pageTitle = 'Mes demandes';
$currentPage = 'demandes';

// Traitement formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_demande'])) {
    $type = cleanInput($_POST['type'] ?? '');
    $message = cleanInput($_POST['message'] ?? '');
    
    if (!empty($type) && !empty($message)) {
        executeQuery("INSERT INTO demandes (user_id, type, message, statut) VALUES (?, ?, ?, 'en_attente')",
            [$currentUser['id'], $type, $message]);
        
        // Notifier les admins
        $admins = executeQuery("SELECT id FROM users WHERE role = 'admin' AND statut = 'actif'")->fetchAll();
        foreach ($admins as $admin) {
            createNotification($admin['id'], 'warning', 'Nouvelle demande spéciale',
                "L'enseignant " . $currentUser['prenom'] . " a soumis une demande : $type.",
                'admin/dashboard.php');
        }
        
        setFlashMessage('success', 'Votre demande a été envoyée avec succès.');
        header('Location: ' . BASE_URL . 'enseignant/demandes.php');
        exit;
    }
}

// Liste des demandes de l'utilisateur
$demandes = executeQuery("SELECT * FROM demandes WHERE user_id = ? ORDER BY created_at DESC", [$currentUser['id']])->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-file-signature" style="color:var(--primary);margin-right:10px;"></i>Mes demandes</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>enseignant/dashboard.php">Dashboard</a> / Demandes</p>
    </div>
    <button class="btn btn-primary" data-modal="modalNewDemande"><i class="fas fa-plus"></i> Nouvelle demande</button>
</div>

<div class="card">
    <div class="card-header"><h2><i class="fas fa-list"></i> Historique de mes demandes</h2></div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Message</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($demandes)): ?>
                    <tr><td colspan="4"><div class="empty-state"><i class="fas fa-folder-open"></i><h3>Aucune demande</h3></div></td></tr>
                    <?php else: foreach($demandes as $d): ?>
                    <tr>
                        <td><strong><?= formatDate($d['created_at'], 'd/m/Y à H:i') ?></strong></td>
                        <td>
                            <?php 
                            $types = ['absence'=>'Absence', 'report'=>'Report de cours', 'indisponibilite'=>'Indisponibilité'];
                            echo htmlspecialchars($types[$d['type']] ?? $d['type']);
                            ?>
                        </td>
                        <td style="max-width:300px;"><?= nl2br(htmlspecialchars($d['message'])) ?></td>
                        <td>
                            <?php 
                            $st = ['en_attente'=>['warning','En attente'], 'validee'=>['success','Validée'], 'refusee'=>['danger','Refusée']];
                            $b = $st[$d['statut']] ?? ['info', $d['statut']];
                            ?>
                            <span class="badge <?= $b[0] ?>"><?= $b[1] ?></span>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Nouvelle Demande -->
<div class="modal-overlay" id="modalNewDemande">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-file-signature" style="color:var(--primary);margin-right:8px;"></i> Soumettre une demande</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="submit_demande" value="1">
            <div class="modal-body">
                <div class="form-group">
                    <label>Type de demande <span class="required">*</span></label>
                    <select name="type" class="form-control" required>
                        <option value="">— Sélectionner —</option>
                        <option value="absence">Absence prévue</option>
                        <option value="report">Report de cours</option>
                        <option value="indisponibilite">Indisponibilité ponctuelle</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Message / Motif détaillé <span class="required">*</span></label>
                    <textarea name="message" class="form-control" rows="5" required placeholder="Veuillez détailler votre demande (dates, cours concernés, motifs...)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Envoyer la demande</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
