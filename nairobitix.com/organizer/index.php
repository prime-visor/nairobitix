<?php
require_once '../includes/config.php';

if (!isset($_SESSION['organizer_logged_in'])) {
    header('Location: login');
    exit;
}

$organizer_id = $_SESSION['organizer_id'];

// Fetch organizer's events
$stmt = $pdo->prepare("SELECT e.*, 
    (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id AND t.status = 'paid') as tickets_sold,
    (SELECT SUM(price) FROM tickets t WHERE t.event_id = e.id AND t.status = 'paid') as revenue
    FROM events e 
    WHERE e.organizer_id = ? 
    ORDER BY e.created_at DESC");
$stmt->execute([$organizer_id]);
$events = $stmt->fetchAll();

// Total stats for the dashboard
$total_revenue = 0;
$total_tickets = 0;
foreach ($events as $event) {
    $total_revenue += $event['revenue'];
    $total_tickets += $event['tickets_sold'];
}

$page_title = 'Organizer Dashboard';
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 1200px; margin: 4rem auto; padding: 0 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-weight: 800; font-size: 2rem; color: #1e293b; margin: 0;">Organizer Dashboard</h1>
            <p style="color: #64748b; margin-top: 5px;">Welcome back, <strong><?php echo htmlspecialchars($_SESSION['organizer_name']); ?></strong></p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="add-event" class="btn btn-primary" style="padding: 12px 25px; border-radius: 10px; font-weight: 700;">
                <i class="fa fa-plus"></i> Create New Event
            </a>
            <a href="logout" class="btn" style="background: #f3f4f6; color: #4b5563; padding: 12px 25px; border-radius: 10px; font-weight: 700;">
                Logout
            </a>
        </div>
    </div>

    <!-- Quick Stats -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 3rem;">
        <div style="background: #fff; padding: 2rem; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-left: 5px solid var(--primary-color);">
            <h3 style="color: #64748b; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.5rem;">Total Events</h3>
            <p style="font-size: 2.2rem; font-weight: 800; color: #1e293b; margin: 0;"><?php echo count($events); ?></p>
        </div>
        <div style="background: #fff; padding: 2rem; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-left: 5px solid #10b981;">
            <h3 style="color: #64748b; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.5rem;">Tickets Sold</h3>
            <p style="font-size: 2.2rem; font-weight: 800; color: #1e293b; margin: 0;"><?php echo $total_tickets; ?></p>
        </div>
        <div style="background: #fff; padding: 2rem; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-left: 5px solid #3b82f6;">
            <h3 style="color: #64748b; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.5rem;">Total Revenue</h3>
            <p style="font-size: 2.2rem; font-weight: 800; color: #1e293b; margin: 0;"><?php echo CURRENCY . ' ' . number_format($total_revenue, 0); ?></p>
        </div>
    </div>

    <!-- Events List -->
    <div style="background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #e2e8f0;">
        <div style="padding: 1.5rem 2rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <h2 style="font-weight: 800; font-size: 1.2rem; color: #1e293b; margin: 0;">Your Events</h2>
        </div>
        <div style="padding: 1rem; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; background: #f8fafc;">
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Event Details</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Date & Location</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Sales</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Revenue</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Status</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($events)): ?>
                        <tr>
                            <td colspan="6" style="padding: 50px; text-align: center; color: #94a3b8;">
                                <div style="margin-bottom: 15px;"><i class="fa fa-calendar-times" style="font-size: 3rem; opacity: 0.3;"></i></div>
                                <p>You haven't created any events yet.</p>
                                <a href="add-event" class="btn btn-primary" style="margin-top: 10px; font-size: 0.85rem;">Create Your First Event</a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($events as $event): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: 0.2s;">
                                <td style="padding: 20px;">
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <div style="width: 50px; height: 50px; border-radius: 8px; background: #f1f5f9; overflow: hidden; flex-shrink: 0;">
                                            <?php if ($event['main_image']): ?>
                                                <img src="<?php echo BASE_URL . 'uploads/events/' . $event['main_image']; ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                            <?php endif; ?>
                                        </div>
                                        <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($event['title']); ?></span>
                                    </div>
                                </td>
                                <td style="padding: 20px;">
                                    <div style="font-size: 0.9rem; color: #475569;">
                                        <div style="margin-bottom: 4px;"><i class="fa fa-calendar" style="width: 15px;"></i> <?php echo date('M d, Y', strtotime($event['event_date'])); ?></div>
                                        <div><i class="fa fa-map-marker-alt" style="width: 15px;"></i> <?php echo htmlspecialchars($event['location']); ?></div>
                                    </div>
                                </td>
                                <td style="padding: 20px;">
                                    <span style="font-weight: 700; color: #1e293b;"><?php echo $event['tickets_sold']; ?> tickets</span>
                                </td>
                                <td style="padding: 20px;">
                                    <span style="font-weight: 700; color: #10b981;"><?php echo CURRENCY . ' ' . number_format($event['revenue'] ?: 0, 0); ?></span>
                                </td>
                                <td style="padding: 20px;">
                                    <span style="padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; background: <?php echo $event['status'] === 'active' ? '#f0fdf4' : '#fef2f2'; ?>; color: <?php echo $event['status'] === 'active' ? '#16a34a' : '#dc2626'; ?>;">
                                        <?php echo strtoupper($event['status']); ?>
                                    </span>
                                </td>
                                <td style="padding: 20px;">
                                    <div style="display: flex; gap: 8px;">
                                        <a href="edit-event?id=<?php echo $event['id']; ?>" class="btn" style="background: #f8fafc; color: #475569; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.85rem;" title="Edit Event">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                        <a href="sales?event_id=<?php echo $event['id']; ?>" class="btn" style="background: #f8fafc; color: #475569; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.85rem;" title="View Sales">
                                            <i class="fa fa-chart-line"></i>
                                        </a>
                                    </div>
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
