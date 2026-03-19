<?php
require_once 'includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    die("Unauthorized");
}

try {
    // Add discount_percentage to affiliates table (default percentage)
    $pdo->exec("ALTER TABLE affiliates ADD COLUMN IF NOT EXISTS discount_percentage DECIMAL(5,2) DEFAULT 0.00");
    
    // Create affiliate_events table for event-specific assignments and overrides
    $pdo->exec("CREATE TABLE IF NOT EXISTS affiliate_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        affiliate_id INT,
        event_id INT,
        commission_percentage DECIMAL(5,2) DEFAULT 10.00,
        discount_percentage DECIMAL(5,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY(affiliate_id, event_id),
        FOREIGN KEY (affiliate_id) REFERENCES affiliates(id) ON DELETE CASCADE,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
    )");
    
    echo "Database updated successfully!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
