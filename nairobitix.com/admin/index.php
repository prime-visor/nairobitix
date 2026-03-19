<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'admin/login');
    exit;
}

// Fetch stats
$total_events = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$total_tickets = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status IN ('paid', 'used')")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'Success'")->fetchColumn();
$total_affiliates = $pdo->query("SELECT COUNT(*) FROM affiliates")->fetchColumn();
$pending_payouts = $pdo->query("SELECT SUM(amount) FROM withdrawals WHERE status = 'pending'")->fetchColumn() ?: 0;

// Fetch recent sales
$recent_sales = $pdo->query("SELECT t.*, e.title as event_title FROM tickets t JOIN events e ON t.event_id = e.id ORDER BY t.created_at DESC LIMIT 5")->fetchAll();

// Fetch scan stats
$filter_hours = isset($_GET['scan_hours']) ? (int)$_GET['scan_hours'] : 24;
$scan_stats = $pdo->prepare("
    SELECT COUNT(*) as count 
    FROM ticket_scans 
    WHERE scanned_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
");
$scan_stats->execute([$filter_hours]);
$recent_scan_count = $scan_stats->fetchColumn();

$recent_scanned_tickets = $pdo->prepare("
    SELECT ts.*, t.name as attendee, t.ticket_id as t_id, e.title as event_title, 
           COALESCE(s.name, 'Admin') as scanner_name
    FROM ticket_scans ts 
    JOIN tickets t ON ts.ticket_id = t.ticket_id 
    JOIN events e ON t.event_id = e.id 
    LEFT JOIN scanners s ON ts.scanner_id = s.id
    WHERE ts.scanned_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
    ORDER BY ts.scanned_at DESC 
    LIMIT 15
");
$recent_scanned_tickets->execute([$filter_hours]);
$recent_scans = $recent_scanned_tickets->fetchAll();

include_once 'includes/header.php';
?>

<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    .stat-card {
        background: #fff;
        padding: 2rem;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        text-align: center;
        border-bottom: 5px solid var(--primary-color);
        transition: 0.3s;
    }
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .stat-card h3 {
        font-size: 0.85rem;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 0.5rem;
    }
    .stat-card p {
        font-size: 2rem;
        font-weight: 800;
        color: var(--secondary-color);
    }
    .section-title {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    .section-title h2 {
        font-size: 1.5rem;
        font-weight: 800;
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        .stat-card {
            padding: 1.5rem 1rem;
        }
        .stat-card p {
            font-size: 1.5rem;
        }
        .section-title h2 {
            font-size: 1.2rem;
        }
    }

    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        .responsive-table {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
    }
</style>

<div class="stats-grid">
    <div class="stat-card">
        <h3>Total Events</h3>
        <p><?php echo $total_events; ?></p>
    </div>
    <div class="stat-card">
        <h3>Tickets Sold</h3>
        <p><?php echo $total_tickets; ?></p>
    </div>
    <div class="stat-card">
        <h3>Total Revenue</h3>
        <p><?php echo CURRENCY . ' ' . number_format($total_revenue, 0); ?></p>
    </div>
    <div class="stat-card">
        <h3>Total Affiliates</h3>
        <p><?php echo $total_affiliates; ?></p>
    </div>
    <?php if ($pending_payouts > 0): ?>
    <div class="stat-card" style="border-bottom-color: #d69e2e;">
        <h3>Pending Payouts</h3>
        <p style="color: #d69e2e;"><?php echo CURRENCY . ' ' . number_format($pending_payouts, 0); ?></p>
    </div>
    <?php endif; ?>
</div>

<div class="section-title">
    <h2>Recent Sales</h2>
    <a href="sales" class="btn btn-primary" style="font-size: 0.8rem; padding: 8px 15px;">View All</a>
</div>

<div class="card">
    <div class="responsive-table">
        <table>
            <thead>
                <tr>
                    <th>Ticket ID</th>
                    <th>Event</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_sales as $sale): ?>
                    <tr>
                        <td><strong>#<?php echo $sale['ticket_id']; ?></strong></td>
                        <td><?php echo htmlspecialchars($sale['event_title']); ?></td>
                        <td><?php echo htmlspecialchars($sale['name']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($sale['created_at'])); ?></td>
                        <td><span class="status status-<?php echo $sale['status']; ?>"><?php echo ucfirst($sale['status']); ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_sales)): ?>
                    <tr><td colspan="5" style="text-align: center; padding: 2rem; color: #888;">No sales recorded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="section-title" style="margin-top: 3rem;">
    <h2>Scan Activity</h2>
    <form method="GET" class="filter-form">
        <select name="scan_hours" onchange="this.form.submit()" style="padding: 8px 15px; border-radius: 8px; border: 1px solid #ddd;">
            <option value="1" <?php echo $filter_hours == 1 ? 'selected' : ''; ?>>Past 1 Hour</option>
            <option value="2" <?php echo $filter_hours == 2 ? 'selected' : ''; ?>>Past 2 Hours</option>
            <option value="6" <?php echo $filter_hours == 6 ? 'selected' : ''; ?>>Past 6 Hours</option>
            <option value="12" <?php echo $filter_hours == 12 ? 'selected' : ''; ?>>Past 12 Hours</option>
            <option value="24" <?php echo $filter_hours == 24 ? 'selected' : ''; ?>>Past 24 Hours</option>
            <option value="168" <?php echo $filter_hours == 168 ? 'selected' : ''; ?>>Past 7 Days</option>
        </select>
    </form>
</div>

<div class="stats-grid" style="grid-template-columns: 1fr; margin-bottom: 1rem;">
    <div class="stat-card" style="padding: 1.5rem; text-align: left; display: flex; align-items: center; justify-content: space-between; border-bottom: 5px solid #48bb78;">
        <div>
            <h3 style="margin-bottom: 0;">Tickets Scanned (Past <?php echo $filter_hours; ?>h)</h3>
            <p style="font-size: 1.5rem; color: #48bb78; margin: 0;"><?php echo $recent_scan_count; ?></p>
        </div>
        <i class="fa fa-qrcode fa-2x" style="color: #48bb78; opacity: 0.3;"></i>
    </div>
</div>

<div class="card">
    <div class="responsive-table">
        <table>
            <thead>
                <tr>
                    <th>Ticket ID</th>
                    <th>Attendee</th>
                    <th>Event</th>
                    <th>Scanned By</th>
                    <th>Scanned At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_scans as $scan): ?>
                    <tr>
                        <td><strong>#<?php echo $scan['t_id']; ?></strong></td>
                        <td><?php echo htmlspecialchars($scan['attendee']); ?></td>
                        <td><?php echo htmlspecialchars($scan['event_title']); ?></td>
                        <td><span style="font-weight: 600; color: var(--primary-color);"><?php echo htmlspecialchars($scan['scanner_name']); ?></span></td>
                        <td><?php echo date('M d, H:i', strtotime($scan['scanned_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_scans)): ?>
                    <tr><td colspan="4" style="text-align: center; padding: 2rem; color: #888;">No scans in this period.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
