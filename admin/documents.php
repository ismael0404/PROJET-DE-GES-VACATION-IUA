<?php
/**
 * Gestion Documentaire Admin
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Gestion Documentaire';
$currentPage = 'documents';

$uploadDir = __DIR__ . '/../uploads/documents/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

// Upload document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    $userId = !empty($_POST['user_id']) ? intval($_POST['user_id']) : null;
    $type = cleanInput($_POST['type'] ?? 'Autre');
    
    if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['document']['tmp_name'];
        $fileName = $_FILES['document']['name'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $allowedExts = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        if (in_array($fileExtension, $allowedExts)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $destPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $destPath)) {
                executeQuery("INSERT INTO documents (user_id, nom_fichier, type) VALUES (?, ?, ?)", [$userId, $newFileName, $type]);
                logActivity($currentUser['id'], 'upload_document', "Upload du document $newFileName (Type: $type)");
                setFlashMessage('success', 'Document uploadé avec succès.');
            } else {
                setFlashMessage('error', 'Erreur lors de l\'enregistrement du fichier.');
            }
        } else {
            setFlashMessage('error', 'Type de fichier non autorisé.');
        }
    } else {
        setFlashMessage('error', 'Erreur lors de l\'upload du fichier.');
    }
    header('Location: ' . BASE_URL . 'admin/documents.php');
    exit;
}

// Supprimer document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $docId = intval($_POST['doc_id']);
    $doc = executeQuery("SELECT * FROM documents WHERE id = ?", [$docId])->fetch();
    if ($doc) {
        $filePath = $uploadDir . $doc['nom_fichier'];
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
        executeQuery("DELETE FROM documents WHERE id = ?", [$docId]);
        logActivity($currentUser['id'], 'suppression_document', "Suppression du document " . $doc['nom_fichier']);
        setFlashMessage('success', 'Document supprimé avec succès.');
    }
    header('Location: ' . BASE_URL . 'admin/documents.php');
    exit;
}

// Récupération
$filterUser = intval($_GET['user_filter'] ?? 0);
$filterType = cleanInput($_GET['type_filter'] ?? '');

$where = "1=1";
$params = [];
if ($filterUser > 0) { $where .= " AND d.user_id = ?"; $params[] = $filterUser; }
if ($filterType) { $where .= " AND d.type = ?"; $params[] = $filterType; }

$documents = executeQuery("
    SELECT d.*, u.nom, u.prenom, u.role
    FROM documents d
    LEFT JOIN users u ON d.user_id = u.id
    WHERE $where
    ORDER BY d.created_at DESC
", $params)->fetchAll();

$users = executeQuery("SELECT id, nom, prenom, role FROM users ORDER BY nom")->fetchAll();
$types = ['Contrat', 'Justificatif', 'RIB', 'Autre'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-folder-open" style="color:var(--primary);margin-right:10px;"></i>Gestion Documentaire</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Documents</p>
    </div>
    <button class="btn btn-primary" data-modal="modalAddDoc"><i class="fas fa-upload"></i> Ajouter un document</button>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <div class="form-group" style="margin:0;flex:1;min-width:150px;">
                <label style="font-size:12px;">Type de document</label>
                <select name="type_filter" class="form-control" style="padding:8px 12px;">
                    <option value="">Tous les types</option>
                    <?php foreach ($types as $t): ?>
                    <option value="<?= $t ?>" <?= $filterType === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:150px;">
                <label style="font-size:12px;">Utilisateur lié</label>
                <select name="user_filter" class="form-control" style="padding:8px 12px;">
                    <option value="0">Tous</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $filterUser == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filtrer</button>
            <?php if ($filterType || $filterUser): ?>
            <a href="<?= BASE_URL ?>admin/documents.php" class="btn btn-outline btn-sm"><i class="fas fa-times"></i></a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Type</th><th>Document</th><th>Utilisateur Lié</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if(empty($documents)): ?>
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-file-alt"></i><h3>Aucun document</h3></div></td></tr>
                    <?php else: foreach($documents as $doc): ?>
                    <tr>
                        <td><strong><?= formatDate($doc['created_at'], 'd/m/Y') ?></strong><br><small style="color:var(--text-muted);"><?= date('H:i', strtotime($doc['created_at'])) ?></small></td>
                        <td><span class="badge secondary"><?= htmlspecialchars($doc['type']) ?></span></td>
                        <td>
                            <i class="fas fa-file-pdf" style="color:var(--danger);margin-right:8px;"></i>
                            <a href="<?= BASE_URL ?>uploads/documents/<?= htmlspecialchars($doc['nom_fichier']) ?>" target="_blank" style="text-decoration:none;font-weight:600;">
                                <?= htmlspecialchars(strlen($doc['nom_fichier']) > 25 ? substr($doc['nom_fichier'], 0, 25).'...' : $doc['nom_fichier']) ?>
                            </a>
                        </td>
                        <td>
                            <?php if ($doc['user_id']): ?>
                            <strong><?= htmlspecialchars($doc['prenom'] . ' ' . $doc['nom']) ?></strong> <span class="badge info" style="font-size:10px;"><?= $doc['role'] ?></span>
                            <?php else: ?>
                            <span style="color:var(--text-muted)">Général</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="<?= BASE_URL ?>uploads/documents/<?= htmlspecialchars($doc['nom_fichier']) ?>" target="_blank" class="btn-icon success" title="Voir"><i class="fas fa-eye"></i></a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Confirmez-vous la suppression de ce document ?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
                                    <button class="btn-icon delete" title="Supprimer"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajouter Doc -->
<div class="modal-overlay" id="modalAddDoc">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-upload" style="color:var(--primary);margin-right:8px;"></i> Upload de Document</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="upload">
            <div class="modal-body">
                <div class="form-group">
                    <label>Fichier (PDF, Image, Word) <span class="required">*</span></label>
                    <input type="file" name="document" class="form-control" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                </div>
                <div class="form-group">
                    <label>Type de document <span class="required">*</span></label>
                    <select name="type" class="form-control" required>
                        <?php foreach($types as $t): ?><option value="<?= $t ?>"><?= $t ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Associer à un utilisateur (Optionnel)</label>
                    <select name="user_id" class="form-control">
                        <option value="">— Aucun (Document général) —</option>
                        <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?> (<?= $u['role'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-cloud-upload-alt"></i> Uploader</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
