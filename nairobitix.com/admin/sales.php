<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'admin/login');
    exit;
}

// Fetch all events for filter
$all_events = $pdo->query("SELECT id, title FROM events ORDER BY title ASC")->fetchAll();
$selected_event_id = $_GET['event_id'] ?? '';

// Fetch all ticket sales
$query = "SELECT t.*, e.title as event_title, tt.name as ticket_type, p.amount, p.transaction_id, p.status as payment_status 
          FROM tickets t 
          JOIN events e ON t.event_id = e.id 
          LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id
          LEFT JOIN payments p ON t.ticket_id = p.ticket_id";
$params = [];

if (!empty($selected_event_id)) {
    $query .= " WHERE t.event_id = ?";
    $params[] = $selected_event_id;
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$sales = $stmt->fetchAll();

include_once 'includes/header.php';
?>

<div class="section-title">
    <h2 style="font-size: 1.8rem; font-weight: 800;">All Ticket Sales</h2>
    <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
        <form method="GET" style="display: flex; gap: 10px; align-items: center;">
            <label style="font-size: 0.85rem; font-weight: 600;">Filter by Event:</label>
            <select name="event_id" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.85rem; min-width: 200px;">
                <option value="">All Events</option>
                <?php foreach ($all_events as $event): ?>
                    <option value="<?php echo $event['id']; ?>" <?php echo $selected_event_id == $event['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($event['title']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <button class="btn" style="background: var(--gray-light); color: var(--secondary-color); font-size: 0.85rem;" onclick="window.print()"><i class="fa fa-print"></i> Export</button>
    </div>
</div>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>Ticket ID</th>
                <th>Event & Type</th>
                <th>Customer</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sales as $sale): ?>
                <tr>
                    <td><strong>#<?php echo $sale['ticket_id']; ?></strong></td>
                    <td>
                        <div style="font-weight: 700;"><?php echo htmlspecialchars($sale['event_title']); ?></div>
                        <div style="font-size: 0.8rem; color: var(--primary-color); font-weight: 800;"><?php echo strtoupper($sale['ticket_type'] ?: 'Regular'); ?></div>
                    </td>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($sale['name']); ?></div>
                        <div style="font-size: 0.8rem; color: #888;"><?php echo htmlspecialchars($sale['email']); ?></div>
                    </td>
                    <td>
                        <div style="font-weight: 700; color: var(--secondary-color);"><?php echo CURRENCY . ' ' . number_format($sale['amount'], 0); ?></div>
                        <div style="font-size: 0.75rem; color: #888;"><?php echo strtoupper($sale['payment_method']); ?> - <?php echo $sale['transaction_id'] ?: 'N/A'; ?></div>
                    </td>
                    <td><span class="status status-<?php echo $sale['status']; ?>"><?php echo ucfirst($sale['status']); ?></span></td>
                    <td style="font-size: 0.85rem; color: #666;"><?php echo date('M d, Y', strtotime($sale['created_at'])); ?><br><?php echo date('H:i', strtotime($sale['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($sales)): ?>
                <tr><td colspan="6" style="text-align: center; padding: 3rem; color: #888;">No ticket sales recorded yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include_once 'includes/footer.php'; ?>
