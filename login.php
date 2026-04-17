<?php
/**
 * Page de connexion unifiée multi-rôle
 * IUA Vacations - Institut Universitaire d'Abidjan
 * Version 2.0
 */
session_start();

require_once 'config/database.php';

// Rediriger si déjà connecté
if (isset($_SESSION['user_id'])) {
    header('Location: ' . getDashboardUrl($_SESSION['user_role']));
    exit;
}

$error = '';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        try {
            $stmt = executeQuery("SELECT * FROM users WHERE email = ?", [$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && $user['password'] && password_verify($password, $user['password'])) {
                // Vérifier le statut du compte
                if ($user['statut'] === 'inactif') {
                    $error = 'Votre compte a été désactivé. Contactez l\'administration.';
                } elseif ($user['statut'] === 'en_attente') {
                    $error = 'Votre compte n\'est pas encore activé. Vérifiez votre email ou contactez l\'administration.';
                } else {
                    // Connexion réussie
                    session_regenerate_id(true);
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_nom'] = $user['nom'];
                    $_SESSION['user_prenom'] = $user['prenom'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_enseignant_id'] = $user['enseignant_id'];
                    $_SESSION['user_avatar'] = $user['avatar'];
                    
                    // Mettre à jour la dernière connexion
                    try {
                        executeQuery("UPDATE users SET derniere_connexion = NOW() WHERE id = ?", [$user['id']]);
                    } catch (Exception $e) {}
                    
                    // Logger l'activité
                    logActivity($user['id'], 'connexion', 'Connexion réussie (' . getRoleLabel($user['role']) . ')');
                    
                    // Message flash
                    setFlashMessage('success', 'Bienvenue ' . htmlspecialchars($user['prenom']) . ' !');
                    
                    // Redirection vers le dashboard du rôle
                    $redirectUrl = $_SESSION['redirect_url'] ?? getDashboardUrl($user['role']);
                    unset($_SESSION['redirect_url']);
                    header('Location: ' . $redirectUrl);
                    exit;
                }
            } else {
                $error = 'Email ou mot de passe incorrect.';
            }
        } catch (Exception $e) {
            $error = 'Erreur de connexion. Veuillez réessayer.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — IUA Vacations</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0a1628 0%, #1a365d 40%, #2b6cb0 100%);
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(ellipse at 30% 20%, rgba(66, 153, 225, 0.15) 0%, transparent 50%),
                        radial-gradient(ellipse at 70% 80%, rgba(49, 130, 206, 0.1) 0%, transparent 50%);
            animation: float 15s ease-in-out infinite;
        }

        /* Floating particles */
        .particles {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            pointer-events: none;
            z-index: 0;
        }
        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(255,255,255,0.15);
            border-radius: 50%;
            animation: particleFloat linear infinite;
        }
        .particle:nth-child(1) { left: 10%; animation-duration: 12s; animation-delay: 0s; }
        .particle:nth-child(2) { left: 25%; animation-duration: 15s; animation-delay: 2s; width: 6px; height: 6px; }
        .particle:nth-child(3) { left: 40%; animation-duration: 10s; animation-delay: 4s; }
        .particle:nth-child(4) { left: 55%; animation-duration: 18s; animation-delay: 1s; width: 3px; height: 3px; }
        .particle:nth-child(5) { left: 70%; animation-duration: 14s; animation-delay: 3s; width: 5px; height: 5px; }
        .particle:nth-child(6) { left: 85%; animation-duration: 11s; animation-delay: 5s; }
        .particle:nth-child(7) { left: 50%; animation-duration: 16s; animation-delay: 2.5s; width: 7px; height: 7px; background: rgba(99,179,237,0.1); }
        .particle:nth-child(8) { left: 15%; animation-duration: 13s; animation-delay: 4.5s; width: 5px; height: 5px; }

        @keyframes particleFloat {
            0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(2%, -2%) rotate(1deg); }
            66% { transform: translate(-1%, 1%) rotate(-1deg); }
        }

        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 460px;
            padding: 20px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.97);
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.3),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            animation: cardSlide 0.6s ease-out;
        }

        @keyframes cardSlide {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-header {
            text-align: center;
            margin-bottom: 36px;
        }

        .login-logo {
            width: 76px;
            height: 76px;
            background: linear-gradient(135deg, #2b6cb0, #4299e1);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 8px 24px rgba(43, 108, 176, 0.35);
            animation: logoPulse 2s ease-in-out infinite;
        }

        @keyframes logoPulse {
            0%, 100% { box-shadow: 0 8px 24px rgba(43, 108, 176, 0.35); }
            50% { box-shadow: 0 8px 36px rgba(43, 108, 176, 0.5); }
        }

        .login-logo i { font-size: 34px; color: #fff; }

        .login-header h1 {
            font-size: 26px;
            font-weight: 800;
            color: #1a202c;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }

        .login-header p {
            color: #718096;
            font-size: 14px;
            font-weight: 400;
        }

        /* Role badges */
        .role-badges {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 16px;
        }
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .role-badge.admin { background: #fff5f5; color: #e53e3e; }
        .role-badge.enseignant { background: #ebf8ff; color: #3182ce; }
        .role-badge.comptable { background: #f0fff4; color: #38a169; }
        .role-badge i { font-size: 10px; }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #4a5568;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i.field-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: 16px;
            transition: color 0.3s;
            z-index: 1;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 46px 14px 46px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            font-family: inherit;
            color: #2d3748;
            background: #f7fafc;
            transition: all 0.3s ease;
            outline: none;
        }

        .input-wrapper input:focus {
            border-color: #3182ce;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(49, 130, 206, 0.1);
        }

        .input-wrapper input:focus ~ i.field-icon {
            color: #3182ce;
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #a0aec0;
            cursor: pointer;
            font-size: 16px;
            padding: 4px;
            transition: color 0.2s;
        }
        .toggle-password:hover { color: #4a5568; }

        .error-message {
            background: linear-gradient(135deg, #fff5f5, #fed7d7);
            border: 1px solid #feb2b2;
            color: #c53030;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shake 0.4s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #2b6cb0, #3182ce);
            color: #fff;
            border: none;
            border-radius: 14px;
            font-size: 16px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px rgba(43, 108, 176, 0.35);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(43, 108, 176, 0.5);
            background: linear-gradient(135deg, #2c5282, #2b6cb0);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-login .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        .btn-login.loading .spinner { display: block; }
        .btn-login.loading .btn-text { display: none; }

        @keyframes spin { to { transform: rotate(360deg); } }

        .login-footer {
            text-align: center;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .login-footer p {
            font-size: 12px;
            color: #a0aec0;
        }

        .login-footer .brand {
            color: #3182ce;
            font-weight: 600;
        }

        .login-footer .version {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            color: #cbd5e0;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 32px 24px;
                border-radius: 20px;
            }
            .role-badges { flex-wrap: wrap; }
        }
    </style>
</head>
<body>
    <!-- Floating Particles -->
    <div class="particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>

    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h1>IUA Vacations</h1>
                <p>Institut Universitaire d'Abidjan — Gestion des Vacations</p>
                <div class="role-badges">
                    <span class="role-badge admin"><i class="fas fa-shield-alt"></i> Admin</span>
                    <span class="role-badge enseignant"><i class="fas fa-chalkboard-teacher"></i> Enseignant</span>
                    <span class="role-badge comptable"><i class="fas fa-calculator"></i> Comptable</span>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label for="email">Adresse email</label>
                    <div class="input-wrapper">
                        <input type="email" id="email" name="email" placeholder="votre.email@iua.ci" 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email">
                        <i class="fas fa-envelope field-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                        <i class="fas fa-lock field-icon"></i>
                        <button type="button" class="toggle-password" onclick="togglePassword()">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="btnLogin">
                    <span class="btn-text"><i class="fas fa-sign-in-alt"></i>&nbsp; Se connecter</span>
                    <div class="spinner"></div>
                </button>
            </form>

            <div class="login-footer">
                <p>&copy; <?= date('Y') ?> <span class="brand">IUA Vacations</span> — Tous droits réservés</p>
                <span class="version">v<?= APP_VERSION ?> • Système Multi-Rôles</span>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('btnLogin');
            btn.classList.add('loading');
            btn.disabled = true;
        });
    </script>
</body>
</html>
