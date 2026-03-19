<?php
require_once 'includes/config.php';

try {
    // 1. Create organizers table
    $sql = "CREATE TABLE IF NOT EXISTS organizers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        status ENUM('pending', 'active', 'blocked') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Table 'organizers' created successfully.\n";

    // 2. Add organizer_id to events table
    $sql = "ALTER TABLE events ADD COLUMN organizer_id INT NULL AFTER id";
    $pdo->exec($sql);
    $sql = "ALTER TABLE events ADD CONSTRAINT fk_event_organizer FOREIGN KEY (organizer_id) REFERENCES organizers(id) ON DELETE SET NULL";
    $pdo->exec($sql);
    echo "Column 'organizer_id' added to 'events' table.\n";

} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column 'organizer_id' already exists.\n";
    } else {
        die("Error: " . $e->getMessage());
    }
}
?>
