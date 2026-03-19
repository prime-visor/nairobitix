<?php
require_once 'includes/config.php';

$transaction_id = $_GET['id'] ?? '';

if (!$transaction_id) {
    echo json_encode(['status' => 'error', 'message' => 'No ID provided']);
    exit;
}

// Check if any ticket with this transaction_id is 'paid'
$stmt = $pdo->prepare("SELECT status FROM payments WHERE transaction_id = ? LIMIT 1");
$stmt->execute([$transaction_id]);
$payment = $stmt->fetch();

if ($payment) {
    echo json_encode(['status' => $payment['status']]);
} else {
    echo json_encode(['status' => 'not_found']);
}
