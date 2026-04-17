<?php
/**
 * Logs d'activité enrichis
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Journal d\'activité';
$currentPage = 'logs';

// Filtres
$filterAction = cleanInput($_GET['action_filter'] ?? '');
$filterUser = intval($_GET['user_filter'] ?? 0);
$filterDateStart = cleanInput($_GET['date_start'] ?? '');
$filterDateEnd = cleanInput($_GET['date_end'] ?? '');

$where = '1=1';
$params = [];
if ($filterAction) { $where .= " AND l.action = ?"; $params[] = $filterAction; }
if ($filterUser > 0) { $where .= " AND l.user_id = ?"; $params[] = $filterUser; }
if ($filterDateStart) { $where .= " AND DATE(l.created_at) >= ?"; $params[] = $filterDateStart; }
if ($filterDateEnd) { $where .= " AND DATE(l.created_at) <= ?"; $params[] = $filterDateEnd; }

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$total = executeQuery("SELECT COUNT(*) as c FROM activity_logs l WHERE $where", $params)->fetch()['c'];
$totalPages = ceil($total / $perPage);

$logs = executeQuery("
    SELECT l.*, u.nom, u.prenom, u.role, u.email
    FROM activity_logs l
    LEFT JOIN users u ON l.user_id = u.id
    WHERE $where
    ORDER BY l.created_at DESC
    LIMIT $perPage OFFSET $offset
", $params)->fetchAll();

// Liste des actions pour le filtre
$actions = executeQuery("SELECT DISTINCT action FROM activity_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
$users = executeQuery("SELECT id, nom, prenom, role FROM users ORDER BY nom")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div><h1>Journal d'activité</h1><p class="breadcrumb"><?= $total ?> entrée(s)</p></div>
</div>

<!-- Filtres -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <div class="form-group" style="margin:0;flex:1;min-width:150px;">
                <label style="font-size:12px;">Action</label>
                <select name="action_filter" class="form-control" style="padding:8px 12px;">
                    <option value="">Toutes</option>
                    <?php foreach ($actions as $a): ?>
                    <option value="<?= $a ?>" <?= $filterAction === $a ? 'selected' : '' ?>><?= $a ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:150px;">
                <label style="font-size:12px;">Utilisateur</label>
                <select name="user_filter" class="form-control" style="padding:8px 12px;">
                    <option value="0">Tous</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $filterUser == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;min-width:120px;">
                <label style="font-size:12px;">Du (Date)</label>
                <input type="date" name="date_start" class="form-control" value="<?= $filterDateStart ?>" style="padding:8px 12px;">
            </div>
            <div class="form-group" style="margin:0;min-width:120px;">
                <label style="font-size:12px;">Au (Date)</label>
                <input type="date" name="date_end" class="form-control" value="<?= $filterDateEnd ?>" style="padding:8px 12px;">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filtrer</button>
            <?php if ($filterAction || $filterUser || $filterDateStart || $filterDateEnd): ?>
            <a href="<?= BASE_URL ?>admin/logs.php" class="btn btn-outline btn-sm"><i class="fas fa-times"></i> Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-history"></i><h3>Aucune activité</h3></div></td></tr>
                    <?php else: foreach ($logs as $log):
                        $icon = getLogActionIcon($log['action']);
                    ?>
                    <tr>
                        <td style="white-space:nowrap;">
                            <div style="font-size:13px;font-weight:600;"><?= date('d/m/Y', strtotime($log['created_at'])) ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= date('H:i:s', strtotime($log['created_at'])) ?></div>
                        </td>
                        <td>
                            <?php if ($log['nom']): ?>
                            <strong><?= htmlspecialchars($log['prenom'] . ' ' . $log['nom']) ?></strong>
                            <div style="font-size:11px;color:var(--text-muted);"><?= $log['role'] ?></div>
                            <?php else: ?>
                            <span style="color:var(--text-muted)">Système</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $icon[1] ?>" style="gap:5px;">
                                <i class="fas <?= $icon[0] ?>" style="font-size:11px;"></i>
                                <?= $log['action'] ?>
                            </span>
                        </td>
                        <td style="max-width:300px;">
                            <?= htmlspecialchars($log['description'] ?? '—') ?>
                            <?php if ($log['entite_type'] ?? null): ?>
                            <span class="badge secondary" style="font-size:10px;margin-left:4px;"><?= $log['entite_type'] ?> #<?= $log['entite_id'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td><small style="color:var(--text-muted);"><?= $log['ip_address'] ?? '' ?></small></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <?php $qp = http_build_query(array_merge($_GET, ['page' => $p])); ?>
        <?php if ($p == $page): ?>
        <span class="active"><?= $p ?></span>
        <?php else: ?>
        <a href="?<?= $qp ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
