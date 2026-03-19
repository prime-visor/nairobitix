<?php
require_once 'includes/db.php';
try {
    echo "Current Database: " . $dbname . "\n";
    echo "Tables in " . $dbname . ":\n";
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        echo "- " . $row[0] . "\n";
    }
    
    echo "\nTesting query on ticket_types... ";
    $stmt = $pdo->query("SELECT COUNT(*) FROM ticket_types");
    echo "Success: " . $stmt->fetchColumn() . " rows found.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
