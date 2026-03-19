<?php
require_once 'includes/db.php';

try {
    echo "Starting repair migration...<br>";
    
    // 1. Re-create ticket_types table just in case
    $pdo->exec("CREATE TABLE IF NOT EXISTS ticket_types (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT,
        name VARCHAR(100) NOT NULL,
        price DECIMAL(10, 2) NOT NULL,
        capacity INT DEFAULT NULL,
        sold INT DEFAULT 0,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
    )");
    echo "Table ticket_types checked/created.<br>";

    // 2. Add ticket_type_id to tickets table if missing
    $column_exists = $pdo->query("SHOW COLUMNS FROM tickets LIKE 'ticket_type_id'")->fetch();
    if (!$column_exists) {
        $pdo->exec("ALTER TABLE tickets ADD COLUMN ticket_type_id INT");
        $pdo->exec("ALTER TABLE tickets ADD CONSTRAINT fk_ticket_type FOREIGN KEY (ticket_type_id) REFERENCES ticket_types(id) ON DELETE SET NULL");
        echo "Column ticket_type_id added to tickets table.<br>";
    } else {
        echo "Column ticket_type_id already exists.<br>";
    }

    echo "Repair successful!";
} catch (PDOException $e) {
    echo "Repair failed: " . $e->getMessage();
}
