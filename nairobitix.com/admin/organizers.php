<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'admin/login');
    exit;
}

// Handle Status Change
if (isset($_GET['status']) && isset($_GET['id'])) {
    $status = $_GET['status'];
    $id = $_GET['id'];
    $stmt = $pdo->prepare("UPDATE organizers SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    header('Location: ' . BASE_URL . 'admin/organizers');
    exit;
}

// Fetch all organizers with stats
$organizers = $pdo->query("SELECT o.*, 
                          (SELECT COUNT(*) FROM events e WHERE e.organizer_id = o.id) as total_events
                          FROM organizers o 
                          ORDER BY o.created_at DESC")->fetchAll();

include_once 'includes/header.php';
?>

<div class="section-title" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h2 style="font-size: 1.8rem; font-weight: 800;">Manage Organizers</h2>
    <a href="add-organizer" class="btn btn-primary"><i class="fa fa-plus"></i> Add New Organizer</a>
</div>

<div class="card">
    <div class="responsive-table">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; background: #f8fafc; border-bottom: 2px solid #eee;">
                    <th style="padding: 15px;">Organizer Info</th>
                    <th style="padding: 15px;">Contact</th>
                    <th style="padding: 15px;">Events</th>
                    <th style="padding: 15px;">Joined</th>
                    <th style="padding: 15px;">Status</th>
                    <th style="padding: 15px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($organizers as $org): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 15px;">
                            <div style="font-weight: 700;"><?php echo htmlspecialchars($org['name']); ?></div>
                            <div style="font-size: 0.8rem; color: #888;">ID: #<?php echo $org['id']; ?></div>
                        </td>
                        <td style="padding: 15px;">
                            <div style="font-size: 0.9rem;"><?php echo htmlspecialchars($org['email']); ?></div>
                            <div style="font-size: 0.8rem; color: #666;"><?php echo htmlspecialchars($org['phone'] ?: 'No Phone'); ?></div>
                        </td>
                        <td style="padding: 15px;">
                            <div style="font-weight: 600;"><?php echo $org['total_events']; ?> Events</div>
                        </td>
                        <td style="padding: 15px; font-size: 0.9rem; color: #666;">
                            <?php echo date('M d, Y', strtotime($org['created_at'])); ?>
                        </td>
                        <td style="padding: 15px;">
                            <span style="padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; 
                                background: <?php echo $org['status'] === 'active' ? '#f0fdf4' : ($org['status'] === 'pending' ? '#fffbeb' : '#fef2f2'); ?>; 
                                color: <?php echo $org['status'] === 'active' ? '#16a34a' : ($org['status'] === 'pending' ? '#d97706' : '#dc2626'); ?>;">
                                <?php echo strtoupper($org['status']); ?>
                            </span>
                        </td>
                        <td style="padding: 15px;">
                            <div style="display: flex; gap: 8px;">
                                <a href="edit-organizer?id=<?php echo $org['id']; ?>" class="btn" style="padding: 6px 12px; background: #f1f5f9; color: #475569; font-size: 0.75rem; font-weight: 700;"><i class="fa fa-edit"></i> Edit</a>
                                <?php if ($org['status'] !== 'active'): ?>
                                    <a href="?status=active&id=<?php echo $org['id']; ?>" class="btn" style="padding: 6px 12px; background: #e6fffa; color: #38a169; font-size: 0.75rem; font-weight: 700;">Activate</a>
                                <?php endif; ?>
                                
                                <?php if ($org['status'] === 'active'): ?>
                                    <a href="?status=blocked&id=<?php echo $org['id']; ?>" class="btn" style="padding: 6px 12px; background: #fee; color: #c00; font-size: 0.75rem; font-weight: 700;" onclick="return confirm('Block this organizer?')">Block</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($organizers)): ?>
                    <tr><td colspan="6" style="text-align: center; padding: 3rem; color: #888;">No organizers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
