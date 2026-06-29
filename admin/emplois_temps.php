<?php
/**
 * Emplois du temps
 * IUA Vacations - Institut Universitaire d'Abidjan
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['admin']);

$pageTitle = 'Emplois du temps';
$currentPage = 'emplois_temps';

// Récupérer les créneaux
$emplois = executeQuery("
    SELECT edt.*, e.nom AS enseignant_nom, e.prenom AS enseignant_prenom,
           c.intitule AS cours_intitule, c.code_cours
    FROM emplois_du_temps edt
    JOIN enseignants e ON edt.enseignant_id = e.id
    JOIN cours c ON edt.cours_id = c.id
    ORDER BY FIELD(edt.jour, 'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'), edt.heure_debut
")->fetchAll();

$enseignants = executeQuery("SELECT id, nom, prenom FROM enseignants WHERE statut = 'actif' ORDER BY nom")->fetchAll();
$coursList = executeQuery("SELECT id, code_cours, intitule FROM cours ORDER BY code_cours")->fetchAll();

// Organiser par jour et heure pour la grille
$jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
$heures = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];

$grille = [];
foreach ($emplois as $edt) {
    $h = substr($edt['heure_debut'], 0, 5);
    $grille[$edt['jour']][$h] = $edt;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-calendar-alt" style="color:var(--primary);margin-right:10px;"></i>Emplois du temps</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a> / Emplois du temps</p>
    </div>
    <div style="display:flex;gap:10px;">
        <button class="btn btn-primary" data-modal="modalAddEdt">
            <i class="fas fa-plus"></i> Ajouter un créneau
        </button>
        <button class="btn btn-outline btn-print" onclick="window.print()">
            <i class="fas fa-print"></i> Imprimer
        </button>
    </div>
</div>

<!-- Grille emploi du temps -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-calendar-week"></i> Planning hebdomadaire — Année 2025-2026</h2>
    </div>
    <div class="card-body no-padding" style="overflow-x:auto;">
        <div class="schedule-grid">
            <!-- En-têtes -->
            <div class="time-slot" style="background:var(--gray-100);font-weight:700;">Heures</div>
            <?php foreach ($jours as $j): ?>
            <div class="day-header"><?= $j ?></div>
            <?php endforeach; ?>

            <!-- Lignes horaires -->
            <?php foreach ($heures as $h): ?>
            <div class="time-slot"><?= $h ?></div>
            <?php foreach ($jours as $j): ?>
            <div class="schedule-cell <?= isset($grille[$j][$h]) ? 'has-class' : '' ?>">
                <?php if (isset($grille[$j][$h])): 
                    $edt = $grille[$j][$h]; ?>
                    <div class="class-info"><?= htmlspecialchars($edt['code_cours']) ?></div>
                    <div class="class-info" style="font-weight:400;font-size:11px;"><?= htmlspecialchars($edt['cours_intitule']) ?></div>
                    <div class="class-room"><i class="fas fa-user" style="font-size:10px;"></i> <?= htmlspecialchars($edt['enseignant_prenom'][0] . '. ' . $edt['enseignant_nom']) ?></div>
                    <div class="class-room"><i class="fas fa-door-open" style="font-size:10px;"></i> <?= htmlspecialchars($edt['salle'] ?? '') ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Liste tableau classique -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Détail des créneaux (<?= count($emplois) ?>)</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Jour</th>
                        <th>Horaires</th>
                        <th>Cours</th>
                        <th>Enseignant</th>
                        <th>Salle</th>
                        <th>Semestre</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($emplois)): ?>
                    <tr><td colspan="7"><div class="empty-state"><i class="fas fa-calendar-times"></i><h3>Aucun créneau</h3></div></td></tr>
                    <?php else: foreach ($emplois as $edt): ?>
                    <tr>
                        <td><strong><?= $edt['jour'] ?></strong></td>
                        <td><?= substr($edt['heure_debut'], 0, 5) ?> - <?= substr($edt['heure_fin'], 0, 5) ?></td>
                        <td><span class="badge info"><?= htmlspecialchars($edt['code_cours']) ?></span> <?= htmlspecialchars($edt['cours_intitule']) ?></td>
                        <td><?= htmlspecialchars($edt['enseignant_prenom'] . ' ' . $edt['enseignant_nom']) ?></td>
                        <td><?= htmlspecialchars($edt['salle'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($edt['semestre'] ?? '—') ?></td>
                        <td>
                            <div class="btn-group">
                                <button class="btn-icon edit" title="Modifier" data-modal="modalEditEdt"
                                    data-edit='<?= json_encode([
                                        "id" => $edt["id"],
                                        "enseignant_id" => $edt["enseignant_id"],
                                        "cours_id" => $edt["cours_id"],
                                        "jour" => $edt["jour"],
                                        "heure_debut" => substr($edt["heure_debut"], 0, 5),
                                        "heure_fin" => substr($edt["heure_fin"], 0, 5),
                                        "salle" => $edt["salle"],
                                        "semestre" => $edt["semestre"],
                                        "annee_academique" => $edt["annee_academique"]
                                    ]) ?>'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <a href="<?= BASE_URL ?>actions/delete.php?type=emploi_temps&id=<?= $edt['id'] ?>"
                                   class="btn-icon delete btn-delete" title="Supprimer" data-confirm="Supprimer ce créneau ?">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajouter EDT -->
<div class="modal-overlay" id="modalAddEdt">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-calendar-plus" style="color:var(--primary);margin-right:8px;"></i> Ajouter un créneau</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/add.php">
            <input type="hidden" name="type" value="emploi_temps">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Enseignant <span class="required">*</span></label>
                        <select name="enseignant_id" class="form-control" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($enseignants as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cours <span class="required">*</span></label>
                        <select name="cours_id" class="form-control" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($coursList as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['code_cours'] . ' - ' . $c['intitule']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jour <span class="required">*</span></label>
                        <select name="jour" class="form-control" required>
                            <?php foreach ($jours as $j): ?>
                            <option value="<?= $j ?>"><?= $j ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Heure début <span class="required">*</span></label>
                        <input type="time" name="heure_debut" class="form-control" value="08:00" required>
                    </div>
                    <div class="form-group">
                        <label>Heure fin <span class="required">*</span></label>
                        <input type="time" name="heure_fin" class="form-control" value="10:00" required>
                    </div>
                    <div class="form-group">
                        <label>Salle</label>
                        <input type="text" name="salle" class="form-control" placeholder="Ex: Salle A101">
                    </div>
                    <div class="form-group">
                        <label>Semestre</label>
                        <input type="text" name="semestre" class="form-control" placeholder="Ex: Semestre 1" value="Semestre 1">
                    </div>
                    <div class="form-group">
                        <label>Année académique</label>
                        <input type="text" name="annee_academique" class="form-control" placeholder="Ex: 2025-2026" value="2025-2026">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier EDT -->
<div class="modal-overlay" id="modalEditEdt">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-edit" style="color:var(--info);margin-right:8px;"></i> Modifier le créneau</h3>
            <button class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>actions/edit.php">
            <input type="hidden" name="type" value="emploi_temps">
            <input type="hidden" name="id" value="">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Enseignant <span class="required">*</span></label>
                        <select name="enseignant_id" class="form-control" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($enseignants as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cours <span class="required">*</span></label>
                        <select name="cours_id" class="form-control" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($coursList as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['code_cours'] . ' - ' . $c['intitule']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jour <span class="required">*</span></label>
                        <select name="jour" class="form-control" required>
                            <?php foreach ($jours as $j): ?>
                            <option value="<?= $j ?>"><?= $j ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Heure début</label>
                        <input type="time" name="heure_debut" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Heure fin</label>
                        <input type="time" name="heure_fin" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Salle</label>
                        <input type="text" name="salle" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Semestre</label>
                        <input type="text" name="semestre" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Année académique</label>
                        <input type="text" name="annee_academique" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
