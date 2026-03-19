<?php
require_once 'includes/config.php';

// Allow from admin OR scanner portals
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['scanner_logged_in'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$ticket_id = $_GET['id'] ?? '';

if (!$ticket_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid Ticket ID']);
    exit;
}

try {
    // Fetch ticket details with ticket type
    $stmt = $pdo->prepare("SELECT t.*, e.title as event_title, e.status as event_status, tt.name as ticket_type 
                           FROM tickets t 
                           JOIN events e ON t.event_id = e.id 
                           LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id
                           WHERE t.ticket_id = ?");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        echo json_encode(['success' => false, 'message' => 'Ticket Not Found']);
        exit;
    }

    $response_data = [
        'ticket_id' => $ticket['ticket_id'],
        'event_title' => $ticket['event_title'],
        'ticket_type' => $ticket['ticket_type'] ?: 'Regular',
        'attendee' => $ticket['name'],
        'email' => $ticket['email']
    ];

    if ($ticket['status'] === 'used') {
        echo json_encode(array_merge($response_data, [
            'success' => false, 
            'message' => 'Ticket Already Used!', 
            'ticket_status' => 'USED at ' . date('M d, Y H:i', strtotime($ticket['used_at']))
        ]));
        exit;
    }

    if ($ticket['status'] !== 'paid') {
        echo json_encode(array_merge($response_data, [
            'success' => false, 
            'message' => 'Ticket Status: ' . strtoupper($ticket['status']),
            'ticket_status' => $ticket['status']
        ]));
        exit;
    }

    // Mark as used
    $stmt = $pdo->prepare("UPDATE tickets SET status = 'used', used_at = CURRENT_TIMESTAMP WHERE ticket_id = ?");
    $stmt->execute([$ticket_id]);

    // Record scan
    if (isset($_SESSION['admin_logged_in'])) {
        $stmt = $pdo->prepare("INSERT INTO ticket_scans (ticket_id, scanned_by) VALUES (?, ?)");
        $stmt->execute([$ticket_id, $_SESSION['admin_id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO ticket_scans (ticket_id, scanner_id) VALUES (?, ?)");
        $stmt->execute([$ticket_id, $_SESSION['scanner_id']]);
    }

    echo json_encode(array_merge($response_data, [
        'success' => true, 
        'message' => 'Ticket Validated Successfully!', 
        'ticket_status' => 'VALIDATED'
    ]));

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
