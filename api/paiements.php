<?php
/**
 * API Paiements — Génération mensuelle automatique
 * IUA Vacations v3.0
 */
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'comptable'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

header('Content-Type: application/json');
$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'generate_monthly':
        $moisNum = intval($_POST['mois'] ?? 0);
        $annee = intval($_POST['annee'] ?? date('Y'));
        $moisNom = getMoisFrancais($moisNum);

        if ($moisNum < 1 || $moisNum > 12 || $annee < 2020) {
            echo json_encode(['success' => false, 'message' => 'Mois ou année invalide']);
            exit;
        }

        // Get all validated vacations for this month that aren't already paid
        $vacations = executeQuery("
            SELECT v.enseignant_id,
                   SUM(v.heures_normales) as total_normales,
                   SUM(v.heures_supplementaires) as total_sup,
                   SUM(v.duree_heures) as total_heures,
                   AVG(v.taux_horaire) as taux_moy,
                   AVG(v.taux_horaire_sup) as taux_sup_moy,
                   SUM(v.montant_total) as montant_total,
                   e.nom, e.prenom, e.taux_horaire as ens_taux
            FROM vacations v
            JOIN enseignants e ON v.enseignant_id = e.id
            WHERE v.validation_statut = 'validee'
              AND v.workflow_statut = 'valide_admin'
              AND MONTH(v.date_vacation) = ?
              AND YEAR(v.date_vacation) = ?
            GROUP BY v.enseignant_id
        ", [$moisNum, $annee])->fetchAll();

        if (empty($vacations)) {
            echo json_encode(['success' => false, 'message' => 'Aucune vacation validée pour ' . $moisNom . ' ' . $annee]);
            exit;
        }

        $generated = 0;
        $skipped = 0;
        $pdo = getConnection();

        foreach ($vacations as $v) {
            // Check if payment already exists
            $exists = countRows('paiements', "enseignant_id = ? AND mois = ? AND annee = ?", 
                [$v['enseignant_id'], $moisNom, $annee]);
            
            if ($exists > 0) {
                $skipped++;
                continue;
            }

            $tauxHoraire = $v['ens_taux'];
            $tauxSup = round($tauxHoraire * TAUX_SUP_MULTIPLICATEUR, 2);
            $totalNormales = floatval($v['total_normales'] ?? $v['total_heures']);
            $totalSup = floatval($v['total_sup'] ?? 0);
            $montantTotal = ($totalNormales * $tauxHoraire) + ($totalSup * $tauxSup);
            $reference = 'PAY-' . $annee . '-' . str_pad($moisNum, 2, '0', STR_PAD_LEFT) . '-' . str_pad($v['enseignant_id'], 3, '0', STR_PAD_LEFT);

            executeQuery(
                "INSERT INTO paiements (enseignant_id, mois, annee, total_heures, total_heures_sup, taux_horaire, taux_horaire_sup, montant_total, reference, statut) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente')",
                [$v['enseignant_id'], $moisNom, $annee, $totalNormales, $totalSup, $tauxHoraire, $tauxSup, $montantTotal, $reference]
            );

            // Notify teacher
            $ensUser = executeQuery("SELECT id FROM users WHERE enseignant_id = ? AND statut = 'actif'", [$v['enseignant_id']])->fetch();
            if ($ensUser) {
                createNotification($ensUser['id'], 'info', 'Paiement généré', 
                    "Un paiement de " . formatMontant($montantTotal) . " a été généré pour $moisNom $annee", 
                    'enseignant/paiements.php');
            }

            $generated++;
        }

        logActivityV3($userId, 'paiement', "$generated paiement(s) généré(s) pour $moisNom $annee", 'paiement', null);

        $msg = "$generated paiement(s) généré(s) pour $moisNom $annee.";
        if ($skipped > 0) $msg .= " $skipped déjà existant(s).";
        echo json_encode(['success' => true, 'message' => $msg, 'generated' => $generated, 'skipped' => $skipped]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action inconnue']);
}
