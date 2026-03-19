<?php
include_once 'includes/db.php';

$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, role) VALUES (?, ?, 'admin')");
    $stmt->execute([$username, $password]);
    echo "Admin user created successfully (username: admin, password: admin123)";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
