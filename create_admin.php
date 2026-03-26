<?php
// ============================================================
// create_admin.php - Création d'un compte administrateur
// À SUPPRIMER APRÈS UTILISATION
// ============================================================

// Activer l'affichage des erreurs pour le débogage
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

// S'assurer que la session est démarrée pour CSRF (optionnel)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier la connexion à la base de données
try {
    $pdo = db();
    echo "✅ Connexion à la base de données réussie.<br><br>";
} catch (Exception $e) {
    die("❌ Erreur de connexion : " . $e->getMessage());
}

$username = '.admin1234';
$password = '.admin1234';
$email = 'admin@eglisecitederefuge.org';

echo "=== CRÉATION / MISE À JOUR DE L'ADMINISTRATEUR ===<br><br>";

// Vérifier si l'utilisateur existe
$stmt = db()->prepare('SELECT id, username, role FROM users WHERE username = ?');
$stmt->execute([$username]);
$existing = $stmt->fetch();

if ($existing) {
    // Mettre à jour l'utilisateur existant
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = db()->prepare('UPDATE users SET password = ?, email = ?, is_active = 1 WHERE username = ?');
    $stmt->execute([$hash, $email, $username]);
    
    echo "✅ Utilisateur mis à jour avec succès.<br>";
    echo "   ID: " . $existing['id'] . "<br>";
    echo "   Username: " . $existing['username'] . "<br>";
    echo "   Rôle: " . $existing['role'] . " → admin<br>";
} else {
    // Créer un nouvel utilisateur
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = db()->prepare('INSERT INTO users (username, email, password, role, is_active, created_at) VALUES (?, ?, ?, "admin", 1, NOW())');
    $stmt->execute([$username, $email, $hash]);
    
    $new_id = db()->lastInsertId();
    echo "✅ Utilisateur créé avec succès.<br>";
    echo "   ID: " . $new_id . "<br>";
    echo "   Username: " . $username . "<br>";
    echo "   Rôle: admin<br>";
}

echo "<br>=== INFORMATIONS DE CONNEXION ===<br>";
echo "📛 Nom d'utilisateur: <strong>{$username}</strong><br>";
echo "🔑 Mot de passe: <strong>{$password}</strong><br>";
echo "📧 Email: <strong>{$email}</strong><br>";

echo "<br>=== VÉRIFICATION DU HASH ===<br>";
echo "Hash généré: <code>{$hash}</code><br>";

// Vérifier que le hash fonctionne
if (password_verify($password, $hash)) {
    echo "✅ Le hash est valide.<br>";
} else {
    echo "❌ ERREUR: Le hash ne correspond pas au mot de passe!<br>";
}

// Afficher tous les utilisateurs
echo "<br>=== LISTE DES UTILISATEURS ===<br>";
$stmt = db()->query('SELECT id, username, email, role, is_active FROM users ORDER BY id');
$users = $stmt->fetchAll();

if ($users) {
    echo "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Rôle</th><th>Actif</th></tr>";
    foreach ($users as $u) {
        echo "<tr>";
        echo "<td>{$u['id']}</td>";
        echo "<td>{$u['username']}</td>";
        echo "<td>{$u['email']}</td>";
        echo "<td>{$u['role']}</td>";
        echo "<td>" . ($u['is_active'] ? '✅ Oui' : '❌ Non') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "Aucun utilisateur trouvé.<br>";
}

echo "<br><a href='/login.php' style='display:inline-block;padding:10px 20px;background:#1a56db;color:white;text-decoration:none;border-radius:8px;'>🔐 Aller à la page de connexion</a>";
echo "&nbsp;&nbsp;&nbsp;";
echo "<a href='/' style='display:inline-block;padding:10px 20px;background:#64748b;color:white;text-decoration:none;border-radius:8px;'>🏠 Retour à l'accueil</a>";
echo "<br><br><small style='color:red;'>⚠️ IMPORTANT: Supprimez ce fichier (create_admin.php) après utilisation pour des raisons de sécurité.</small>";
?>