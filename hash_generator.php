<?php
// hash_generator.php - À SUPPRIMER APRÈS UTILISATION
echo '<pre>';

// Mot de passe admin
$admin_password = '.admin1234';
$admin_hash = password_hash($admin_password, PASSWORD_BCRYPT, ['cost' => 12]);
echo "Admin password: " . $admin_password . "\n";
echo "Admin hash: " . $admin_hash . "\n\n";

// Mot de passe test
$test_password = '.test0000';
$test_hash = password_hash($test_password, PASSWORD_BCRYPT, ['cost' => 12]);
echo "Test password: " . $test_password . "\n";
echo "Test hash: " . $test_hash . "\n\n";

echo "Copiez ces hashs dans votre base de données.\n";
echo "Pour MySQL:\n";
echo "UPDATE users SET password = '" . $admin_hash . "' WHERE username = '.admin1234';\n";
echo "UPDATE users SET password = '" . $test_hash . "' WHERE username = '.test0000';\n";
?>