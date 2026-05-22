<?php
/**
 * Génération de Fiche de Paie (HTML formaté pour impression PDF)
 * IUA Vacations v3.1
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['comptable', 'admin', 'enseignant']);

$paiementId = intval($_GET['id'] ?? 0);
if ($paiementId <= 0) {
    die("Paiement invalide.");
}

// Fetch paiement details
$p = executeQuery("
    SELECT p.*, e.nom, e.prenom, e.email, e.telephone
    FROM paiements p
    JOIN enseignants e ON p.enseignant_id = e.id
    WHERE p.id = ?
", [$paiementId])->fetch();

if (!$p) {
    die("Paiement introuvable.");
}

// Si enseignant, vérifier que c'est SA fiche de paie
if ($currentUser['role'] === 'enseignant' && $p['enseignant_id'] !== $currentUser['enseignant_id']) {
    die("Non autorisé.");
}

// Ensure the paiement is actually paid to generate a payslip
if ($p['statut'] !== 'paye') {
    die("La fiche de paie n'est disponible que pour les paiements validés.");
}

$pageTitle = 'Fiche de paie - ' . $p['mois'] . ' ' . $p['annee'];
include __DIR__ . '/../includes/header.php';
?>

<div class="document-container">
    <div class="document-header">
        <div class="logo">
            <div class="logo-icon"><img src="<?= BASE_URL ?>assets/image/logo.jfif" alt="IUA Logo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;"></div>
            <div class="logo-text">
                <h1>IUA Vacations</h1>
                <p>Institut Universitaire d'Abidjan</p>
            </div>
        </div>
        <div class="document-meta">
            <div class="doc-type">Fiche de Paie</div>
            <div class="doc-date">Générée le : <?= date('d/m/Y') ?></div>
            <div class="doc-date">Réf : <?= htmlspecialchars($p['reference'] ?? 'PAIE-'.$p['id']) ?></div>
        </div>
    </div>

    <div class="document-body">
        <div class="info-grid">
            <div class="info-box">
                <h3>Employeur</h3>
                <p>Institut Universitaire d'Abidjan (IUA)</p>
                <p style="font-size:14px;font-weight:normal;color:#718096;margin-top:5px;">Département des Ressources Humaines<br>Abidjan, Côte d'Ivoire</p>
            </div>
            <div class="info-box">
                <h3>Enseignant</h3>
                <p><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></p>
                <p style="font-size:14px;font-weight:normal;color:#718096;margin-top:5px;"><?= htmlspecialchars($p['email']) ?><br><?= htmlspecialchars($p['telephone'] ?? '') ?></p>
            </div>
        </div>

        <h3 style="color:#2b6cb0;margin-bottom:15px;border-bottom:1px solid #e2e8f0;padding-bottom:10px;">Période : <?= htmlspecialchars($p['mois'] . ' ' . $p['annee']) ?></h3>

        <table class="document-table">
            <thead>
                <tr>
                    <th>Désignation</th>
                    <th class="amount">Quantité (Heures)</th>
                    <th class="amount">Taux Horaire (FCFA)</th>
                    <th class="amount">Montant (FCFA)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Heures d'enseignement (Normales)</td>
                    <td class="amount"><?= number_format($p['total_heures'], 1) ?></td>
                    <td class="amount"><?= number_format($p['taux_horaire'], 0, '', ' ') ?></td>
                    <td class="amount"><?= formatMontant($p['total_heures'] * $p['taux_horaire']) ?></td>
                </tr>
                <?php if ($p['total_heures_sup'] > 0): ?>
                <tr>
                    <td>Heures supplémentaires (Majorées)</td>
                    <td class="amount"><?= number_format($p['total_heures_sup'], 1) ?></td>
                    <td class="amount"><?= number_format($p['taux_horaire_sup'], 0, '', ' ') ?></td>
                    <td class="amount"><?= formatMontant($p['total_heures_sup'] * $p['taux_horaire_sup']) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="document-total">
            <div class="document-total-box">
                <span>Net à Payer</span>
                <strong><?= formatMontant($p['montant_total']) ?></strong>
            </div>
        </div>

        <div style="margin-top:20px;font-size:13px;color:#718096;">
            <strong>Mode de règlement :</strong> <?= ucfirst($p['mode_paiement']) ?><br>
            <strong>Statut du paiement :</strong> Payé<br>
            <strong>Statut de l'encaissement :</strong> <?= getWorkflowLabel($p['statut_encaissement']) ?>
        </div>

        <div class="document-signatures">
            <div class="sign-box">
                <p>L'Enseignant</p>
                <div class="sign-line"></div>
            </div>
            <div class="sign-box">
                <p>La Direction / Comptabilité</p>
                <div class="sign-line"></div>
                <div style="font-size:12px;color:#718096;margin-top:5px;">Cachet et signature</div>
            </div>
        </div>
    </div>

    <!-- Print Button (Hidden on Print) -->
    <div style="text-align:center;margin-top:40px;padding-top:20px;border-top:1px dashed #e2e8f0;" class="btn-group">
        <button onclick="window.print()" class="btn btn-primary" style="padding:12px 24px;font-size:16px;">
            <i class="fas fa-print"></i> Imprimer / Télécharger PDF
        </button>
        <button onclick="window.close()" class="btn btn-outline" style="padding:12px 24px;font-size:16px;">
            Fermer
        </button>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
