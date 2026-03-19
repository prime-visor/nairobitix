<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'admin/login');
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: events');
    exit;
}

// Fetch event data
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: events');
    exit;
}

// Fetch ticket types
$stmt = $pdo->prepare("SELECT * FROM ticket_types WHERE event_id = ?");
$stmt->execute([$id]);
$ticket_types = $stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $description = $_POST['description'];
    $base_price = $_POST['price'];
    $location = $_POST['location'];
    $event_date = $_POST['event_date'];
    $status = $_POST['status'];

    $ticket_ids = $_POST['ticket_type_id'] ?? [];
    $ticket_names = $_POST['ticket_type_name'] ?? [];
    $ticket_prices = $_POST['ticket_type_price'] ?? [];
    $ticket_capacities = $_POST['ticket_type_capacity'] ?? [];

    try {
        $pdo->beginTransaction();

        // Update Event
        $stmt = $pdo->prepare("UPDATE events SET title = ?, category = ?, description = ?, price = ?, location = ?, event_date = ?, status = ? WHERE id = ?");
        $stmt->execute([$title, $category, $description, $base_price, $location, $event_date, $status, $id]);

        // Handle Image Upload if new one provided
        if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === 0) {
            $upload_dir = '../uploads/events/';
            $main_image = time() . '_' . $_FILES['main_image']['name'];
            move_uploaded_file($_FILES['main_image']['tmp_name'], $upload_dir . $main_image);
            
            $stmt = $pdo->prepare("UPDATE events SET main_image = ? WHERE id = ?");
            $stmt->execute([$main_image, $id]);
        }

        // Update Ticket Types
        // Simple approach: Delete existing and re-insert (might affect existing tickets if we use IDs, but we just updated the schema)
        // Better: Update existing and insert new
        $stmt_del = $pdo->prepare("DELETE FROM ticket_types WHERE event_id = ?");
        $stmt_del->execute([$id]);

        $stmt_ins = $pdo->prepare("INSERT INTO ticket_types (event_id, name, price, capacity) VALUES (?, ?, ?, ?)");
        foreach ($ticket_names as $index => $name) {
            if (!empty($name)) {
                $price = $ticket_prices[$index] ?? $base_price;
                $capacity = !empty($ticket_capacities[$index]) ? $ticket_capacities[$index] : null;
                $stmt_ins->execute([$id, $name, $price, $capacity]);
            }
        }

        $pdo->commit();
        $success = 'Event updated successfully!';
        
        // Refresh data
        $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$id]);
        $event = $stmt->fetch();
        
        $stmt = $pdo->prepare("SELECT * FROM ticket_types WHERE event_id = ?");
        $stmt->execute([$id]);
        $ticket_types = $stmt->fetchAll();

    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Error updating event: ' . $e->getMessage();
    }
}

include_once 'includes/header.php';
?>

<div style="max-width: 900px; margin: 0 auto;">
    <div class="section-title">
        <h2 style="font-size: 1.8rem; font-weight: 800;">Edit Event</h2>
        <a href="events" class="btn" style="background: var(--gray-light); color: var(--secondary-color);"><i class="fa fa-arrow-left"></i> Back to Events</a>
    </div>

    <?php if ($error): ?>
        <div style="background: #fff5f5; color: #e53e3e; padding: 1rem; border-radius: 10px; margin-bottom: 2rem; border-left: 5px solid #e53e3e;">
            <i class="fa fa-circle-exclamation"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div style="background: #f0fff4; color: #38a169; padding: 1rem; border-radius: 10px; margin-bottom: 2rem; border-left: 5px solid #38a169;">
            <i class="fa fa-circle-check"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data">
        <div class="card" style="margin-bottom: 2rem;">
            <h3 style="margin-bottom: 1.5rem; color: var(--secondary-color);"><i class="fa fa-info-circle"></i> Basic Information</h3>
            <div class="form-group">
                <label>Event Title</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($event['title']); ?>" required>
            </div>
            <div class="form-group">
                <label>Event Category</label>
                <select name="category" required>
                    <option value="">Select Category</option>
                    <option value="Movies & Cinema" <?php echo $event['category'] == 'Movies & Cinema' ? 'selected' : ''; ?>>Movies & Cinema</option>
                    <option value="Concerts" <?php echo $event['category'] == 'Concerts' ? 'selected' : ''; ?>>Concerts</option>
                    <option value="Nightlife" <?php echo $event['category'] == 'Nightlife' ? 'selected' : ''; ?>>Nightlife</option>
                    <option value="Festivals" <?php echo $event['category'] == 'Festivals' ? 'selected' : ''; ?>>Festivals</option>
                    <option value="Travel & Tours" <?php echo $event['category'] == 'Travel & Tours' ? 'selected' : ''; ?>>Travel & Tours</option>
                    <option value="Sports" <?php echo $event['category'] == 'Sports' ? 'selected' : ''; ?>>Sports</option>
                    <option value="Workshops" <?php echo $event['category'] == 'Workshops' ? 'selected' : ''; ?>>Workshops</option>
                </select>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="6" required><?php echo htmlspecialchars($event['description']); ?></textarea>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location" value="<?php echo htmlspecialchars($event['location']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Event Date & Time</label>
                    <input type="datetime-local" name="event_date" value="<?php echo date('Y-m-d\TH:i', strtotime($event['event_date'])); ?>" required>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label>Base Price (KSh)</label>
                    <input type="number" step="0.01" name="price" value="<?php echo $event['price']; ?>" required>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" <?php echo $event['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $event['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="color: var(--secondary-color);"><i class="fa fa-tags"></i> Ticket Types</h3>
                <button type="button" class="btn" style="background: var(--gray-light); color: var(--secondary-color); font-size: 0.8rem; padding: 5px 12px;" onclick="addTicketType()">
                    <i class="fa fa-plus"></i> Add Type
                </button>
            </div>
            
            <div id="ticket-types-container">
                <?php foreach ($ticket_types as $type): ?>
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; margin-bottom: 1rem; align-items: end;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Type Name</label>
                        <input type="text" name="ticket_type_name[]" value="<?php echo htmlspecialchars($type['name']); ?>" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Price (KSh)</label>
                        <input type="number" name="ticket_type_price[]" value="<?php echo (int)$type['price']; ?>" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Capacity</label>
                        <input type="number" name="ticket_type_capacity[]" value="<?php echo $type['capacity']; ?>" placeholder="Unlimited">
                    </div>
                    <div style="padding-bottom: 5px;">
                        <button type="button" class="btn" style="background: #fee; color: #c00; padding: 10px;" onclick="this.parentElement.parentElement.remove()"><i class="fa fa-trash"></i></button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($ticket_types)): ?>
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; margin-bottom: 1rem; align-items: end;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Type Name</label>
                        <input type="text" name="ticket_type_name[]" value="Regular" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Price (KSh)</label>
                        <input type="number" name="ticket_type_price[]" value="<?php echo (int)$event['price']; ?>" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Capacity</label>
                        <input type="number" name="ticket_type_capacity[]" placeholder="Unlimited">
                    </div>
                    <div style="padding-bottom: 5px;">
                        <button type="button" class="btn" style="background: #fee; color: #c00; padding: 10px;" onclick="this.parentElement.parentElement.remove()" disabled><i class="fa fa-trash"></i></button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card" style="margin-bottom: 2rem;">
            <h3 style="margin-bottom: 1.5rem; color: var(--secondary-color);"><i class="fa fa-images"></i> Media</h3>
            <div style="display: flex; gap: 2rem; align-items: center; margin-bottom: 1.5rem;">
                <img src="<?php echo BASE_URL . 'uploads/events/' . $event['main_image']; ?>" width="100" style="border-radius: 10px;">
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                    <label>Change Poster Image</label>
                    <input type="file" name="main_image" accept="image/*">
                </div>
            </div>
        </div>

        <div style="margin-bottom: 4rem; display: flex; gap: 1rem;">
            <button type="submit" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem;">Update Event</button>
            <a href="events" class="btn" style="background: var(--gray-light); color: var(--secondary-color); padding: 15px 30px;">Cancel</a>
        </div>
    </form>
</div>

<script>
function addTicketType() {
    const container = document.getElementById('ticket-types-container');
    const div = document.createElement('div');
    div.style.display = 'grid';
    div.style.gridTemplateColumns = '2fr 1fr 1fr auto';
    div.style.gap = '1rem';
    div.style.marginBottom = '1rem';
    div.style.alignItems = 'end';
    
    div.innerHTML = `
        <div class="form-group" style="margin-bottom: 0;">
            <input type="text" name="ticket_type_name[]" placeholder="e.g. VIP" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <input type="number" name="ticket_type_price[]" placeholder="0" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <input type="number" name="ticket_type_capacity[]" placeholder="Unlimited">
        </div>
        <div style="padding-bottom: 5px;">
            <button type="button" class="btn" style="background: #fee; color: #c00; padding: 10px;" onclick="this.parentElement.parentElement.remove()"><i class="fa fa-trash"></i></button>
        </div>
    `;
    container.appendChild(div);
}
</script>

<?php include_once 'includes/footer.php'; ?>
