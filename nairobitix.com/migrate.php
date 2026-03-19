<?php
require_once 'includes/db.php';

try {
    echo "Starting migration...\n";

    // Create ticket_types table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS ticket_types (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT,
        name VARCHAR(100) NOT NULL,
        price DECIMAL(10, 2) NOT NULL,
        capacity INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
    )");
    echo "ticket_types table ensured.\n";

    // Add ticket_type_id to tickets table if it doesn't exist
    $stmt = $pdo->query("SHOW COLUMNS FROM tickets LIKE 'ticket_type_id'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE tickets ADD COLUMN ticket_type_id INT AFTER event_id");
        $pdo->exec("ALTER TABLE tickets ADD FOREIGN KEY (ticket_type_id) REFERENCES ticket_types(id) ON DELETE SET NULL");
        echo "ticket_type_id column added to tickets table.\n";
    } else {
        echo "ticket_type_id column already exists in tickets table.\n";
    }

    echo "Migration completed successfully.\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
