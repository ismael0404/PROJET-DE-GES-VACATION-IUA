<?php
/**
 * Planning dynamique et progression (Enseignant)
 * IUA Vacations v3.2
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['enseignant']);

$pageTitle = 'Mon planning';
$currentPage = 'planning';
$ensId = $currentUser['enseignant_id'];

// Filtre vue (semaine ou mois)
$view = cleanInput($_GET['view'] ?? 'semaine');
$today = date('Y-m-d');

// Construction de la condition de date
if ($view === 'mois') {
    $dateCondition = "AND MONTH(v.date_vacation) = MONTH(CURRENT_DATE()) AND YEAR(v.date_vacation) = YEAR(CURRENT_DATE())";
} else {
    // Par défaut : semaine en cours
    $dateCondition = "AND YEARWEEK(v.date_vacation, 1) = YEARWEEK(CURRENT_DATE(), 1)";
}

// 1. Planning (Vacations planifiées par admin)
$planning = executeQuery("
    SELECT v.*, c.intitule, c.code_cours 
    FROM vacations v
    JOIN cours c ON v.cours_id = c.id
    WHERE v.enseignant_id = ? AND v.statut_realisation = 'planifie' $dateCondition
    ORDER BY v.date_vacation ASC, v.heure_debut ASC
", [$ensId])->fetchAll();

// 2. Progression des cours
$cours = executeQuery("
    SELECT c.id, c.code_cours, c.intitule,
        (SELECT COUNT(*) FROM vacations WHERE cours_id = c.id AND enseignant_id = ?) as total_vacations,
        (SELECT COUNT(*) FROM vacations WHERE cours_id = c.id AND enseignant_id = ? AND statut_realisation = 'termine') as vacations_terminees
    FROM cours c 
    WHERE c.enseignant_id = ?
    ORDER BY c.intitule
", [$ensId, $ensId, $ensId])->fetchAll();

// 3. Export ICS
if (isset($_GET['export']) && $_GET['export'] === 'ics') {
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="mon_planning.ics"');
    echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//IUA Vacations//Planning Enseignant//FR\r\n";
    foreach ($planning as $p) {
        $start = date('Ymd\THis', strtotime($p['date_vacation'] . ' ' . $p['heure_debut']));
        $end = date('Ymd\THis', strtotime($p['date_vacation'] . ' ' . $p['heure_fin']));
        echo "BEGIN:VEVENT\r\nDTSTART:$start\r\nDTEND:$end\r\nSUMMARY:" . $p['code_cours'] . " - " . $p['intitule'] . "\r\nLOCATION:" . ($p['salle'] ?? '') . "\r\nEND:VEVENT\r\n";
    }
    echo "END:VCALENDAR\r\n";
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-calendar-alt" style="color:var(--primary);margin-right:10px;"></i>Mon planning</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>enseignant/dashboard.php">Dashboard</a> / Planning</p>
    </div>
</div>

<div class="filter-bar" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
    <form method="GET" style="display:flex;gap:10px;align-items:center;">
        <label style="font-weight:600;font-size:14px;">Vue :</label>
        <select name="view" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="semaine" <?= $view === 'semaine' ? 'selected' : '' ?>>Cette semaine</option>
            <option value="mois" <?= $view === 'mois' ? 'selected' : '' ?>>Ce mois-ci</option>
        </select>
    </form>
    <a href="?view=<?= $view ?>&export=ics" class="btn btn-primary"><i class="fas fa-file-export"></i> Exporter mon planning (.ics)</a>
</div>

<!-- Planning dynamique -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-calendar-day"></i> Vacations planifiées (<?= $view === 'mois' ? 'Mois' : 'Semaine' ?>)</h2>
    </div>
    <div class="card-body no-padding">
        <?php if (empty($planning)): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-times"></i>
            <h3>Aucune vacation planifiée</h3>
            <p>Rien de prévu pour cette période.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Horaire</th>
                        <th>Cours</th>
                        <th>Salle</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($planning as $p): ?>
                    <tr>
                        <td>
                            <strong><?= formatDate($p['date_vacation']) ?></strong>
                        </td>
                        <td>
                            <span class="badge info">
                                <?= substr($p['heure_debut'], 0, 5) ?> - <?= substr($p['heure_fin'], 0, 5) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge secondary" style="margin-right:5px;"><?= htmlspecialchars($p['code_cours']) ?></span>
                            <?= htmlspecialchars($p['intitule']) ?>
                        </td>
                        <td>—</td>
                        <td><span class="badge warning">Planifiée</span></td>
                        <td>
                            <form method="POST" action="<?= BASE_URL ?>enseignant/vacations.php" onsubmit="return confirm('Confirmez-vous avoir terminé cette vacation ?');">
                                <input type="hidden" name="action" value="mark_termine">
                                <input type="hidden" name="vacation_id" value="<?= $p['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-check"></i> Terminer</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Progression des cours -->
<div class="card" style="margin-top: 30px;">
    <div class="card-header"><h2><i class="fas fa-chart-line"></i> Progression des cours</h2></div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Cours</th>
                        <th>Total Vacations</th>
                        <th>Effectuées</th>
                        <th>Progression</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cours)): ?>
                    <tr><td colspan="5"><div class="empty-state">Aucun cours assigné.</div></td></tr>
                    <?php else: foreach ($cours as $c):
                        $total = intval($c['total_vacations']);
                        $faites = intval($c['vacations_terminees']);
                        $pct = $total > 0 ? min(100, round(($faites / $total) * 100)) : 0;
                        $barColor = $pct >= 100 ? 'var(--success)' : ($pct >= 50 ? 'var(--primary)' : 'var(--warning)');
                    ?>
                    <tr>
                        <td><span class="badge info"><?= htmlspecialchars($c['code_cours']) ?></span></td>
                        <td><strong><?= htmlspecialchars($c['intitule']) ?></strong></td>
                        <td><?= $total ?> séances</td>
                        <td><?= $faites ?> séances</td>
                        <td style="min-width:200px;">
                            <div style="display:flex;flex-direction:column;gap:5px;">
                                <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:700;color:<?= $barColor ?>">
                                    <span><?= $pct === 100 ? 'Terminé' : 'En cours' ?></span>
                                    <span><?= $pct ?>%</span>
                                </div>
                                <div style="width:100%;background:var(--border);border-radius:8px;height:12px;overflow:hidden;box-shadow:inset 0 1px 3px rgba(0,0,0,0.1);">
                                    <div style="width:<?= $pct ?>%;height:100%;background:<?= $barColor ?>;border-radius:8px;transition:width 0.8s ease-out;background-image:linear-gradient(45deg,rgba(255,255,255,.15) 25%,transparent 25%,transparent 50%,rgba(255,255,255,.15) 50%,rgba(255,255,255,.15) 75%,transparent 75%,transparent);background-size:1rem 1rem;"></div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
