<?php
/**
 * Génération de Reçu d'encaissement (HTML formaté pour impression PDF)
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

// Si enseignant, vérifier que c'est SON reçu
if ($currentUser['role'] === 'enseignant' && $p['enseignant_id'] !== $currentUser['enseignant_id']) {
    die("Non autorisé.");
}

// Le reçu n'est dispo que si l'argent a été encaissé
if ($p['statut_encaissement'] !== 'encaisse') {
    die("Le reçu n'est disponible qu'une fois le paiement encaissé.");
}

$pageTitle = 'Reçu - ' . $p['reference'];
include __DIR__ . '/../includes/header.php';
?>

<div class="document-container" style="max-width: 600px; border-top: 10px solid #38a169;">
    <div class="document-header" style="border-bottom: 2px solid #38a169;">
        <div class="logo">
            <div class="logo-icon" style="background: #38a169;"><img src="<?= BASE_URL ?>assets/image/logo.jfif" alt="IUA Logo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;"></div>
            <div class="logo-text">
                <h1 style="color: #38a169;">IUA Vacations</h1>
                <p>Reçu de Paiement</p>
            </div>
        </div>
        <div class="document-meta">
            <div class="doc-type" style="color: #38a169;">REÇU N°</div>
            <div class="doc-date" style="font-size: 18px; font-weight: bold; color: #2d3748;"><?= htmlspecialchars($p['reference'] ?? 'REC-'.$p['id']) ?></div>
        </div>
    </div>

    <div class="document-body">
        <div style="background: #f0fff4; border: 1px solid #c6f6d5; padding: 20px; border-radius: 8px; margin-bottom: 30px; text-align: center;">
            <p style="font-size: 16px; color: #2f855a; margin-bottom: 5px;">Montant Reçu</p>
            <h2 style="font-size: 36px; color: #276749; margin: 0;"><?= formatMontant($p['montant_total']) ?></h2>
        </div>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 15px;">
            <tr>
                <td style="padding: 12px 0; border-bottom: 1px solid #e2e8f0; color: #718096; width: 40%;">Date d'encaissement</td>
                <td style="padding: 12px 0; border-bottom: 1px solid #e2e8f0; font-weight: bold; color: #2d3748; text-align: right;">
                    <?= formatDate($p['date_encaissement'], 'd/m/Y à H:i') ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 12px 0; border-bottom: 1px solid #e2e8f0; color: #718096;">Bénéficiaire</td>
                <td style="padding: 12px 0; border-bottom: 1px solid #e2e8f0; font-weight: bold; color: #2d3748; text-align: right;">
                    <?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 12px 0; border-bottom: 1px solid #e2e8f0; color: #718096;">Période de vacation</td>
                <td style="padding: 12px 0; border-bottom: 1px solid #e2e8f0; font-weight: bold; color: #2d3748; text-align: right;">
                    <?= htmlspecialchars($p['mois'] . ' ' . $p['annee']) ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 12px 0; border-bottom: 1px solid #e2e8f0; color: #718096;">Mode de paiement</td>
                <td style="padding: 12px 0; border-bottom: 1px solid #e2e8f0; font-weight: bold; color: #2d3748; text-align: right; text-transform: capitalize;">
                    <?= htmlspecialchars(str_replace('_', ' ', $p['mode_paiement'])) ?>
                </td>
            </tr>
        </table>

        <div class="document-signatures" style="margin-top: 40px;">
            <div class="sign-box" style="width: 150px;">
                <p>Signature Bénéficiaire</p>
                <div class="sign-line"></div>
            </div>
            <div class="sign-box" style="width: 150px;">
                <p>Signature Caisse/Banque</p>
                <div class="sign-line"></div>
            </div>
        </div>
    </div>

    <!-- Print Button (Hidden on Print) -->
    <div style="text-align:center;margin-top:40px;padding-top:20px;border-top:1px dashed #e2e8f0;" class="btn-group">
        <button onclick="window.print()" class="btn btn-success" style="padding:12px 24px;font-size:16px;">
            <i class="fas fa-print"></i> Imprimer le Reçu
        </button>
        <button onclick="window.close()" class="btn btn-outline" style="padding:12px 24px;font-size:16px;">
            Fermer
        </button>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
