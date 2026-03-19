<?php
require_once 'includes/db.php';
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables in database: " . implode(", ", $tables);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
