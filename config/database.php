<?php
/**
 * Configuration de la base de données & Fonctions utilitaires
 * IUA Vacations - Institut Universitaire d'Abidjan
 * Version 2.0 — Multi-rôles
 */

// Paramètres de connexion
define('DB_HOST', 'localhost');
define('DB_NAME', 'iua_vacations');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application
define('APP_NAME', 'IUA Vacations');
define('APP_VERSION', '2.0');
define('BASE_URL', '/iua-vacations/');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// Fuseau horaire
date_default_timezone_set('Africa/Abidjan');

/**
 * Connexion PDO (Singleton)
 */
function getConnection() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE  => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES    => false,
                PDO::MYSQL_ATTR_INIT_COMMAND  => "SET NAMES " . DB_CHARSET
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="padding:20px;background:#f8d7da;color:#721c24;border-radius:8px;margin:20px;font-family:sans-serif;">
                <h3>❌ Erreur de connexion à la base de données</h3>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p><strong>Vérifiez que :</strong></p>
                <ul>
                    <li>XAMPP est démarré (Apache + MySQL)</li>
                    <li>La base de données "iua_vacations" existe</li>
                    <li>Les identifiants sont corrects</li>
                </ul>
            </div>');
        }
    }
    return $pdo;
}

/**
 * Exécuter une requête préparée
 */
function executeQuery($sql, $params = []) {
    $pdo = getConnection();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Dernier ID inséré
 */
function lastInsertId() {
    return getConnection()->lastInsertId();
}

/**
 * Compter les résultats
 */
function countRows($table, $where = '', $params = []) {
    $sql = "SELECT COUNT(*) as total FROM `$table`";
    if (!empty($where)) {
        $sql .= " WHERE $where";
    }
    $stmt = executeQuery($sql, $params);
    $result = $stmt->fetch();
    return (int) $result['total'];
}

/**
 * Nettoyer les entrées utilisateur
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Message flash (session)
 */
function setFlashMessage($type, $message) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// =============================================
// FONCTIONS UTILITAIRES v2.0
// =============================================

/**
 * Créer une notification pour un utilisateur
 */
function createNotification($userId, $type, $titre, $contenu = null, $lien = null) {
    try {
        executeQuery(
            "INSERT INTO notifications (user_id, type, titre, contenu, lien) VALUES (?, ?, ?, ?, ?)",
            [$userId, $type, $titre, $contenu, $lien]
        );
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Logger une activité
 */
function logActivity($userId, $action, $description = null) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        executeQuery(
            "INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)",
            [$userId, $action, $description, $ip]
        );
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Générer un token sécurisé pour activation de compte
 */
function generateToken($length = 64) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Compter les notifications non lues
 */
function countUnreadNotifications($userId) {
    return countRows('notifications', 'user_id = ? AND lu = 0', [$userId]);
}

/**
 * Compter les messages non lus
 */
function countUnreadMessages($userId) {
    return countRows('messages', 'destinataire_id = ? AND lu = 0 AND archived_by_receiver = 0', [$userId]);
}

/**
 * Obtenir le libellé du rôle
 */
function getRoleLabel($role) {
    $labels = [
        'admin' => 'Administrateur',
        'enseignant' => 'Enseignant',
        'comptable' => 'Comptable'
    ];
    return $labels[$role] ?? ucfirst($role);
}

/**
 * Obtenir la couleur du rôle
 */
function getRoleColor($role) {
    $colors = [
        'admin' => '#e53e3e',
        'enseignant' => '#42B4E6',
        'comptable' => '#38a169'
    ];
    return $colors[$role] ?? '#718096';
}

/**
 * Obtenir le dashboard URL selon le rôle
 */
function getDashboardUrl($role) {
    $urls = [
        'admin' => BASE_URL . 'admin/dashboard.php',
        'enseignant' => BASE_URL . 'enseignant/dashboard.php',
        'comptable' => BASE_URL . 'comptable/dashboard.php'
    ];
    return $urls[$role] ?? BASE_URL . 'login.php';
}

/**
 * Formater un montant en FCFA
 */
function formatMontant($montant) {
    return number_format($montant, 0, ',', ' ') . ' FCFA';
}

/**
 * Formater une date en français
 */
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '—';
    return date($format, strtotime($date));
}

/**
 * Formater date relative (il y a X minutes/heures)
 */
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->y > 0) return "il y a " . $diff->y . " an" . ($diff->y > 1 ? "s" : "");
    if ($diff->m > 0) return "il y a " . $diff->m . " mois";
    if ($diff->d > 0) return "il y a " . $diff->d . " jour" . ($diff->d > 1 ? "s" : "");
    if ($diff->h > 0) return "il y a " . $diff->h . "h";
    if ($diff->i > 0) return "il y a " . $diff->i . " min";
    return "à l'instant";
}

// =============================================
// FONCTIONS UTILITAIRES v3.0
// =============================================

// Constantes métier
define('HEURES_NORMALES_SEUIL', 8);      // Seuil heures sup par vacation
define('TAUX_SUP_MULTIPLICATEUR', 1.5);   // Multiplicateur heures sup

/**
 * Obtenir le libellé du workflow
 */
function getWorkflowLabel($statut) {
    $labels = [
        'brouillon'    => 'Brouillon',
        'termine'      => 'Terminé',
        'valide_admin' => 'Validé',
        'paye'         => 'Payé'
    ];
    return $labels[$statut] ?? ucfirst($statut);
}

/**
 * Obtenir la couleur du workflow
 */
function getWorkflowColor($statut) {
    $colors = [
        'brouillon'    => 'secondary',
        'termine'      => 'warning',
        'valide_admin' => 'success',
        'paye'         => 'accent'
    ];
    return $colors[$statut] ?? 'info';
}

/**
 * Obtenir l'icône du workflow
 */
function getWorkflowIcon($statut) {
    $icons = [
        'brouillon'    => 'fa-pencil-alt',
        'termine'      => 'fa-hourglass-half',
        'valide_admin' => 'fa-check-circle',
        'paye'         => 'fa-coins'
    ];
    return $icons[$statut] ?? 'fa-info-circle';
}

/**
 * Calculer les montants d'une vacation (heures normales/sup)
 */
function calculateVacationAmounts($dureeHeures, $tauxHoraire) {
    $heuresNormales = min($dureeHeures, HEURES_NORMALES_SEUIL);
    $heuresSup = max($dureeHeures - HEURES_NORMALES_SEUIL, 0);
    $tauxSup = round($tauxHoraire * TAUX_SUP_MULTIPLICATEUR, 2);
    $montantNormal = $heuresNormales * $tauxHoraire;
    $montantSup = $heuresSup * $tauxSup;
    $montantTotal = $montantNormal + $montantSup;

    return [
        'heures_normales' => $heuresNormales,
        'heures_supplementaires' => $heuresSup,
        'taux_horaire' => $tauxHoraire,
        'taux_horaire_sup' => $tauxSup,
        'montant_total' => $montantTotal
    ];
}

/**
 * Calculer et mettre à jour le score d'un enseignant
 */
function calculateEnseignantScore($enseignantId) {
    try {
        $totalHeures = executeQuery(
            "SELECT COALESCE(SUM(duree_heures), 0) as t FROM vacations WHERE enseignant_id = ? AND statut = 'effectuee'",
            [$enseignantId]
        )->fetch()['t'];

        $totalValidations = countRows('vacations', "enseignant_id = ? AND validation_statut = 'validee'", [$enseignantId]);
        $totalRejets = countRows('vacations', "enseignant_id = ? AND validation_statut = 'refusee'", [$enseignantId]);
        $totalDecisions = $totalValidations + $totalRejets;
        $tauxValidation = $totalDecisions > 0 ? round(($totalValidations / $totalDecisions) * 100, 2) : 0;

        // Calcul du score (sur 100)
        $scoreHeures = min(40, ($totalHeures / 100) * 40);        // Max 40pts pour 100h+
        $scoreValidation = ($tauxValidation / 100) * 35;          // Max 35pts pour 100% validation
        $scoreActivite = min(25, ($totalValidations / 20) * 25);  // Max 25pts pour 20+ validations
        $score = round($scoreHeures + $scoreValidation + $scoreActivite);

        // Badges
        $badges = [];
        if ($totalHeures >= 20) $badges[] = ['id' => 'actif', 'label' => 'Actif', 'icon' => '🏆', 'color' => '#dd6b20'];
        if ($tauxValidation >= 90 && $totalDecisions >= 5) $badges[] = ['id' => 'ponctuel', 'label' => 'Ponctuel', 'icon' => '⭐', 'color' => '#42B4E6'];
        if ($totalHeures >= 100) $badges[] = ['id' => 'expert', 'label' => 'Expert', 'icon' => '🎓', 'color' => '#805ad5'];
        if ($totalValidations >= 50) $badges[] = ['id' => 'veteran', 'label' => 'Vétéran', 'icon' => '🛡️', 'color' => '#38a169'];

        $badgesJson = json_encode($badges);

        executeQuery(
            "INSERT INTO enseignant_scores (enseignant_id, total_heures, total_validations, total_rejets, taux_validation, score, badges)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE total_heures = VALUES(total_heures), total_validations = VALUES(total_validations),
             total_rejets = VALUES(total_rejets), taux_validation = VALUES(taux_validation), score = VALUES(score), badges = VALUES(badges)",
            [$enseignantId, $totalHeures, $totalValidations, $totalRejets, $tauxValidation, $score, $badgesJson]
        );

        return ['score' => $score, 'badges' => $badges, 'total_heures' => $totalHeures, 'taux_validation' => $tauxValidation];
    } catch (Exception $e) {
        return ['score' => 0, 'badges' => [], 'total_heures' => 0, 'taux_validation' => 0];
    }
}

/**
 * Logger une activité enrichie (v3)
 */
function logActivityV3($userId, $action, $description = null, $entiteType = null, $entiteId = null) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        executeQuery(
            "INSERT INTO activity_logs (user_id, action, entite_type, entite_id, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)",
            [$userId, $action, $entiteType, $entiteId, $description, $ip]
        );
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Obtenir l'icône d'une action de log
 */
function getLogActionIcon($action) {
    $icons = [
        'connexion'       => ['fa-sign-in-alt', 'primary'],
        'deconnexion'     => ['fa-sign-out-alt', 'secondary'],
        'validation'      => ['fa-check-circle', 'success'],
        'validation_masse'=> ['fa-check-double', 'success'],
        'refus'           => ['fa-times-circle', 'danger'],
        'paiement'        => ['fa-money-bill-wave', 'accent'],
        'vacation'        => ['fa-clock', 'warning'],
        'ajout_enseignant' => ['fa-user-plus', 'info'],
        'ajout_paiement'  => ['fa-plus-circle', 'success'],
        'modification'    => ['fa-edit', 'info'],
        'suppression'     => ['fa-trash', 'danger'],
        'message'         => ['fa-envelope', 'primary'],
        'score_update'    => ['fa-star', 'warning'],
    ];
    return $icons[$action] ?? ['fa-circle', 'secondary'];
}

/**
 * Nom du mois en français (index 1-12)
 */
function getMoisFrancais($moisNum) {
    $mois = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
    return $mois[intval($moisNum)] ?? '';
}
