<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'admin/login');
    exit;
}

// Handle Delete Event
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: ' . BASE_URL . 'admin/events');
    exit;
}

// Handle Approve Event
if (isset($_GET['approve'])) {
    $id = $_GET['approve'];
    $stmt = $pdo->prepare("UPDATE events SET is_approved = 1, status = 'active' WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: ' . BASE_URL . 'admin/events');
    exit;
}

// Fetch all events
$events = $pdo->query("SELECT e.*, o.name as organizer_name 
                      FROM events e 
                      LEFT JOIN organizers o ON e.organizer_id = o.id 
                      ORDER BY e.is_approved ASC, e.created_at DESC")->fetchAll();

include_once 'includes/header.php';
?>

<div class="section-title">
    <h2 style="font-size: 1.8rem; font-weight: 800;">Manage Events</h2>
    <a href="add-event" class="btn btn-primary"><i class="fa fa-plus"></i> Add New Event</a>
</div>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>Poster</th>
                <th>Event Details</th>
                <th>Date & Time</th>
                <th>Organizer</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($events as $event): ?>
                <tr>
                    <td>
                        <img src="<?php echo BASE_URL . 'uploads/events/' . $event['main_image']; ?>" 
                             width="60" height="60" 
                             style="object-fit: cover; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    </td>
                    <td>
                        <div style="font-weight: 700;"><?php echo htmlspecialchars($event['title']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--secondary-color); font-weight: 600;"><?php echo CURRENCY . ' ' . number_format($event['price'], 0); ?></div>
                    </td>
                    <td>
                        <div style="font-size: 0.9rem; color: #333;">
                            <i class="fa-regular fa-calendar" style="width: 15px; color: var(--primary-color);"></i> <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                        </div>
                        <div style="font-size: 0.85rem; color: #666;"><i class="fa-solid fa-location-dot" style="width: 15px; color: var(--primary-color);"></i> <?php echo htmlspecialchars($event['location']); ?></div>
                    </td>
                    <td>
                        <?php if ($event['organizer_id']): ?>
                            <span style="font-size: 0.9rem; font-weight: 600;"><?php echo htmlspecialchars($event['organizer_name']); ?></span>
                        <?php else: ?>
                            <span style="font-size: 0.8rem; color: #888; font-style: italic;">Admin</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($event['is_approved']): ?>
                            <span class="status status-active" style="background: #f0fdf4; color: #16a34a; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 800;">APPROVED</span>
                        <?php else: ?>
                            <span class="status status-pending" style="background: #fffbeb; color: #d97706; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 800;">WAITING APPROVAL</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <?php if (!$event['is_approved']): ?>
                                <a href="events?approve=<?php echo $event['id']; ?>" class="btn" style="padding: 8px 12px; background: #e6fffa; color: #38a169;" title="Approve"><i class="fa fa-check"></i></a>
                            <?php endif; ?>
                            <a href="edit-event?id=<?php echo $event['id']; ?>" class="btn" style="padding: 8px 12px; background: #f0f0f0; color: #333;" title="Edit"><i class="fa fa-edit"></i></a>
                            <a href="events?delete=<?php echo $event['id']; ?>" class="btn" style="padding: 8px 12px; background: #fee; color: #c00;" onclick="return confirm('Are you sure you want to delete this event?')" title="Delete"><i class="fa fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($events)): ?>
                <tr><td colspan="7" style="text-align: center; padding: 3rem; color: #888;">No events found. Click "Add New Event" to get started!</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include_once 'includes/footer.php'; ?>
