<?php
require_once '../includes/config.php';

if (!isset($_SESSION['organizer_logged_in'])) {
    header('Location: login');
    exit;
}

$organizer_id = $_SESSION['organizer_id'];
$event_id = $_GET['event_id'] ?? null;

// Fetch organizer's events for filter
$stmt_events = $pdo->prepare("SELECT id, title FROM events WHERE organizer_id = ? ORDER BY title ASC");
$stmt_events->execute([$organizer_id]);
$organizer_events = $stmt_events->fetchAll();

// Fetch sales only for this organizer's events
$query = "SELECT t.*, e.title as event_title, tt.name as ticket_type, p.amount, p.transaction_id, p.status as payment_status 
          FROM tickets t 
          JOIN events e ON t.event_id = e.id 
          LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id
          LEFT JOIN payments p ON t.ticket_id = p.ticket_id 
          WHERE e.organizer_id = ?";

$params = [$organizer_id];

if ($event_id) {
    $query .= " AND e.id = ?";
    $params[] = $event_id;
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$sales = $stmt->fetchAll();

// Get specific event title if filtering
$filter_title = '';
if ($event_id) {
    $stmt_e = $pdo->prepare("SELECT title FROM events WHERE id = ? AND organizer_id = ?");
    $stmt_e->execute([$event_id, $organizer_id]);
    $filter_title = $stmt_e->fetchColumn();
}

$page_title = 'Ticket Sales';
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 1200px; margin: 4rem auto; padding: 0 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-weight: 800; font-size: 2rem; color: #1e293b; margin: 0;">Ticket Sales</h1>
            <div style="margin-top: 15px;">
                <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                    <label style="font-size: 0.9rem; font-weight: 600; color: #64748b;">Filter Event:</label>
                    <select name="event_id" onchange="this.form.submit()" style="padding: 10px 15px; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 0.9rem; background: #fff; min-width: 250px;">
                        <option value="">All My Events</option>
                        <?php foreach ($organizer_events as $event): ?>
                            <option value="<?php echo $event['id']; ?>" <?php echo $event_id == $event['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($event['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <?php if ($filter_title): ?>
                <p style="color: var(--primary-color); font-weight: 700; margin-top: 10px;">Filtering for: <?php echo htmlspecialchars($filter_title); ?></p>
            <?php endif; ?>
        </div>
        <div style="display: flex; gap: 10px;">
            <button class="btn" style="background: #f3f4f6; color: #4b5563; padding: 12px 25px; border-radius: 10px; font-weight: 700;" onclick="window.print()">
                <i class="fa fa-print"></i> Export
            </button>
            <a href="./" class="btn" style="background: #f3f4f6; color: #4b5563; padding: 12px 25px; border-radius: 10px; font-weight: 700;">
                Back to Dashboard
            </a>
        </div>
    </div>

    <div style="background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #e2e8f0;">
        <div style="padding: 1rem; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; background: #f8fafc;">
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Ticket ID</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Event & Type</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Customer</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Payment</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Status</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sales)): ?>
                        <tr>
                            <td colspan="6" style="padding: 50px; text-align: center; color: #94a3b8;">
                                <div style="margin-bottom: 15px;"><i class="fa fa-ticket-simple" style="font-size: 3rem; opacity: 0.3;"></i></div>
                                <p>No ticket sales recorded for your events yet.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sales as $sale): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: 0.2s;">
                                <td style="padding: 20px;">
                                    <strong style="color: #1e293b;">#<?php echo $sale['ticket_id']; ?></strong>
                                </td>
                                <td style="padding: 20px;">
                                    <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($sale['event_title']); ?></div>
                                    <div style="font-size: 0.8rem; color: var(--primary-color); font-weight: 800;"><?php echo strtoupper($sale['ticket_type'] ?: 'Regular'); ?></div>
                                </td>
                                <td style="padding: 20px;">
                                    <div style="font-weight: 600; color: #1e293b;"><?php echo htmlspecialchars($sale['name']); ?></div>
                                    <div style="font-size: 0.8rem; color: #64748b;"><?php echo htmlspecialchars($sale['email']); ?></div>
                                </td>
                                <td style="padding: 20px;">
                                    <div style="font-weight: 700; color: #1e293b;"><?php echo CURRENCY . ' ' . number_format($sale['amount'], 0); ?></div>
                                    <div style="font-size: 0.75rem; color: #64748b;"><?php echo strtoupper($sale['payment_method'] ?: 'N/A'); ?> - <?php echo $sale['transaction_id'] ?: 'N/A'; ?></div>
                                </td>
                                <td style="padding: 20px;">
                                    <span style="padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 800; background: <?php echo $sale['status'] === 'paid' ? '#f0fdf4' : '#fef2f2'; ?>; color: <?php echo $sale['status'] === 'paid' ? '#16a34a' : '#dc2626'; ?>;">
                                        <?php echo strtoupper($sale['status']); ?>
                                    </span>
                                </td>
                                <td style="padding: 20px; font-size: 0.85rem; color: #64748b;">
                                    <div style="font-weight: 600; color: #1e293b;"><?php echo date('M d, Y', strtotime($sale['created_at'])); ?></div>
                                    <div><?php echo date('H:i', strtotime($sale['created_at'])); ?></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
