<?php
/**
 * Script temporaire pour corriger le mot de passe admin
 * Exécuter une seule fois puis supprimer ce fichier
 */
require_once 'config/database.php';

$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = getConnection()->prepare("UPDATE admins SET password = ? WHERE email = ?");
    $stmt->execute([$hash, 'admin@iua.ci']);
    $stmt->execute([$hash, 'fatou.diallo@iua.ci']);
    
    echo "<h2 style='color:green;font-family:sans-serif;'>✅ Mots de passe mis à jour avec succès !</h2>";
    echo "<p style='font-family:sans-serif;'>Email: <b>admin@iua.ci</b> | Mot de passe: <b>admin123</b></p>";
    echo "<p style='font-family:sans-serif;'>Hash généré: <code>$hash</code></p>";
    echo "<p style='font-family:sans-serif;'><a href='login.php'>👉 Aller à la page de connexion</a></p>";
    echo "<p style='color:red;font-family:sans-serif;'><b>⚠️ Supprimez ce fichier (fix_password.php) après utilisation !</b></p>";
} catch (Exception $e) {
    echo "<h2 style='color:red;font-family:sans-serif;'>❌ Erreur: " . $e->getMessage() . "</h2>";
}
