<?php
/**
 * Activation de compte enseignant
 * IUA Vacations - Institut Universitaire d'Abidjan
 */
session_start();
require_once 'config/database.php';

$error = '';
$success = '';
$validToken = false;
$token = $_GET['token'] ?? '';

// Vérifier le token
if (!empty($token)) {
    $stmt = executeQuery("SELECT * FROM users WHERE activation_token = ? AND token_expiry > NOW() AND statut = 'en_attente'", [$token]);
    $user = $stmt->fetch();
    if ($user) {
        $validToken = true;
    } else {
        $error = 'Lien d\'activation invalide ou expiré. Contactez l\'administration.';
    }
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['token'])) {
    $token = $_POST['token'];
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    $stmt = executeQuery("SELECT * FROM users WHERE activation_token = ? AND token_expiry > NOW() AND statut = 'en_attente'", [$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $error = 'Token invalide ou expiré.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
        $validToken = true;
    } elseif ($password !== $confirmPassword) {
        $error = 'Les mots de passe ne correspondent pas.';
        $validToken = true;
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        executeQuery("UPDATE users SET password = ?, statut = 'actif', activation_token = NULL, token_expiry = NULL WHERE id = ?", [$hashedPassword, $user['id']]);
        
        logActivity($user['id'], 'activation', 'Compte activé avec succès');
        
        // Notifier les admins
        $admins = executeQuery("SELECT id FROM users WHERE role = 'admin' AND statut = 'actif'")->fetchAll();
        foreach ($admins as $admin) {
            createNotification($admin['id'], 'success', 'Compte activé', $user['prenom'] . ' ' . $user['nom'] . ' a activé son compte', 'admin/comptes.php');
        }
        
        $success = 'Votre compte a été activé avec succès ! Vous pouvez maintenant vous connecter.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activation du compte — IUA Vacations</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0a1628 0%, #1a365d 40%, #2b6cb0 100%);
        }
        .container { width: 100%; max-width: 460px; padding: 20px; }
        .card {
            background: rgba(255,255,255,0.97);
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.3);
            animation: slideUp 0.5s ease;
        }
        @keyframes slideUp { from { opacity:0; transform:translateY(30px); } to { opacity:1; transform:translateY(0); } }
        .header { text-align: center; margin-bottom: 32px; }
        .logo {
            width: 72px; height: 72px;
            background: linear-gradient(135deg, #38a169, #48bb78);
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
            box-shadow: 0 8px 24px rgba(56,161,105,0.35);
        }
        .logo i { font-size: 30px; color: #fff; }
        .header h1 { font-size: 22px; font-weight: 700; color: #1a202c; margin-bottom: 6px; }
        .header p { color: #718096; font-size: 14px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 13px; font-weight: 600; color: #4a5568; text-transform: uppercase; letter-spacing: 0.5px; }
        .input-wrapper { position: relative; }
        .input-wrapper i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #a0aec0; font-size: 16px; }
        .input-wrapper input { width: 100%; padding: 14px 16px 14px 46px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 15px; font-family: inherit; color: #2d3748; background: #f7fafc; outline: none; transition: all 0.3s; }
        .input-wrapper input:focus { border-color: #38a169; background: #fff; box-shadow: 0 0 0 4px rgba(56,161,105,0.1); }
        .alert { padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        .alert.error { background: #fff5f5; border: 1px solid #fed7d7; color: #c53030; }
        .alert.success { background: #f0fff4; border: 1px solid #c6f6d5; color: #276749; }
        .btn {
            width: 100%; padding: 15px; border: none; border-radius: 14px; font-size: 16px; font-weight: 700; font-family: inherit; cursor: pointer; transition: all 0.3s;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .btn-success { background: linear-gradient(135deg, #38a169, #48bb78); color: #fff; box-shadow: 0 4px 14px rgba(56,161,105,0.35); }
        .btn-success:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(56,161,105,0.5); }
        .btn-primary { background: linear-gradient(135deg, #2b6cb0, #3182ce); color: #fff; box-shadow: 0 4px 14px rgba(43,108,176,0.35); text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-primary:hover { transform: translateY(-2px); }
        .password-strength { margin-top: 8px; height: 4px; border-radius: 2px; background: #e2e8f0; overflow: hidden; }
        .password-strength .bar { height: 100%; width: 0; border-radius: 2px; transition: all 0.3s; }
        .footer { text-align: center; margin-top: 24px; padding-top: 20px; border-top: 1px solid #e2e8f0; }
        .footer p { font-size: 12px; color: #a0aec0; }
        .footer a { color: #3182ce; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="header">
            <div class="logo"><i class="fas fa-user-check"></i></div>
            <h1>Activation du compte</h1>
            <p>Définissez votre mot de passe pour activer votre compte enseignant</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <a href="login.php" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Se connecter</a>
        <?php elseif ($validToken): ?>
            <form method="POST">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <div class="form-group">
                    <label>Nouveau mot de passe</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" placeholder="Min. 6 caractères" required minlength="6" oninput="checkStrength(this.value)">
                    </div>
                    <div class="password-strength"><div class="bar" id="strengthBar"></div></div>
                </div>
                <div class="form-group">
                    <label>Confirmer le mot de passe</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="confirm_password" placeholder="Retapez le mot de passe" required minlength="6">
                    </div>
                </div>
                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Activer mon compte</button>
            </form>
        <?php elseif (empty($token)): ?>
            <div class="alert error"><i class="fas fa-link"></i> Aucun token d'activation fourni. Utilisez le lien reçu par l'administration.</div>
            <a href="login.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Retour à la connexion</a>
        <?php endif; ?>

        <div class="footer">
            <p><a href="login.php">← Retour à la connexion</a></p>
        </div>
    </div>
</div>
<script>
function checkStrength(val) {
    const bar = document.getElementById('strengthBar');
    let s = 0;
    if (val.length >= 6) s++;
    if (val.length >= 8) s++;
    if (/[A-Z]/.test(val)) s++;
    if (/[0-9]/.test(val)) s++;
    if (/[^A-Za-z0-9]/.test(val)) s++;
    const w = (s / 5) * 100;
    bar.style.width = w + '%';
    bar.style.background = w < 40 ? '#e53e3e' : w < 70 ? '#dd6b20' : '#38a169';
}
</script>
</body>
</html>
