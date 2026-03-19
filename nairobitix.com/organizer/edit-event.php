<?php
require_once '../includes/config.php';

if (!isset($_SESSION['organizer_logged_in'])) {
    header('Location: login');
    exit;
}

$organizer_id = $_SESSION['organizer_id'];
$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: ./');
    exit;
}

// Fetch event data and verify ownership
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
$stmt->execute([$id, $organizer_id]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: ./');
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

    $ticket_names = $_POST['ticket_type_name'] ?? [];
    $ticket_prices = $_POST['ticket_type_price'] ?? [];
    $ticket_capacities = $_POST['ticket_type_capacity'] ?? [];

    try {
        $pdo->beginTransaction();

        // Update Event (Reset is_approved if critical details changed - optional, but let's keep it approved if it was)
        // Actually, user said "only the ones created by the admin are visible" and "admin is the one to approve events after being added by the organizer"
        // If they edit it, maybe it should go back to pending? Let's keep it simple for now and just update.
        $stmt = $pdo->prepare("UPDATE events SET title = ?, category = ?, description = ?, price = ?, location = ?, event_date = ?, status = ? WHERE id = ? AND organizer_id = ?");
        $stmt->execute([$title, $category, $description, $base_price, $location, $event_date, $status, $id, $organizer_id]);

        // Handle Image Upload if new one provided
        if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === 0) {
            $upload_dir = '../uploads/events/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $main_image = time() . '_' . $_FILES['main_image']['name'];
            move_uploaded_file($_FILES['main_image']['tmp_name'], $upload_dir . $main_image);
            
            $stmt = $pdo->prepare("UPDATE events SET main_image = ? WHERE id = ? AND organizer_id = ?");
            $stmt->execute([$main_image, $id, $organizer_id]);
        }

        // Update Ticket Types (Delete and re-insert)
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
        $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
        $stmt->execute([$id, $organizer_id]);
        $event = $stmt->fetch();
        
        $stmt = $pdo->prepare("SELECT * FROM ticket_types WHERE event_id = ?");
        $stmt->execute([$id]);
        $ticket_types = $stmt->fetchAll();

    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Error updating event: ' . $e->getMessage();
    }
}

$page_title = 'Edit Event';
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 900px; margin: 4rem auto; padding: 0 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h2 style="font-weight: 800; font-size: 1.8rem; margin: 0;">Edit Event</h2>
        <a href="./" class="btn" style="background: #f3f4f6; color: #4b5563; padding: 10px 20px; border-radius: 8px; font-weight: 600;">Back to Dashboard</a>
    </div>

    <?php if ($error): ?>
        <div style="background: #fef2f2; color: #991b1b; padding: 1rem; border-radius: 10px; margin-bottom: 2rem; border: 1px solid #fecaca; font-weight: 600;">
            <i class="fa fa-circle-exclamation"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div style="background: #f0fdf4; color: #166534; padding: 1rem; border-radius: 10px; margin-bottom: 2rem; border: 1px solid #bbf7d0; font-weight: 600;">
            <i class="fa fa-circle-check"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data">
        <!-- Basic Info -->
        <div style="background: #fff; padding: 2rem; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 2rem; border: 1px solid #e2e8f0;">
            <h3 style="margin-bottom: 1.5rem; font-weight: 800; color: #1e293b;"><i class="fa fa-info-circle" style="color: var(--primary-color);"></i> Basic Information</h3>
            
            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Event Title</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($event['title']); ?>" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Event Category</label>
                <select name="category" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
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

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Description</label>
                <textarea name="description" rows="6" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;"><?php echo htmlspecialchars($event['description']); ?></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Location</label>
                    <input type="text" name="location" value="<?php echo htmlspecialchars($event['location']); ?>" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Event Date & Time</label>
                    <input type="datetime-local" name="event_date" value="<?php echo date('Y-m-d\TH:i', strtotime($event['event_date'])); ?>" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Base Price (KSh)</label>
                    <input type="number" step="0.01" name="price" value="<?php echo $event['price']; ?>" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Status</label>
                    <select name="status" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                        <option value="active" <?php echo $event['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $event['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Ticket Types -->
        <div style="background: #fff; padding: 2rem; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 2rem; border: 1px solid #e2e8f0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="margin: 0; font-weight: 800; color: #1e293b;"><i class="fa fa-tags" style="color: var(--primary-color);"></i> Ticket Types</h3>
                <button type="button" class="btn" style="background: #f3f4f6; color: #1e293b; font-size: 0.85rem; padding: 8px 15px; font-weight: 700; border-radius: 8px;" onclick="addTicketType()">
                    <i class="fa fa-plus"></i> Add Another Type
                </button>
            </div>
            
            <div id="ticket-types-container">
                <?php foreach ($ticket_types as $type): ?>
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; margin-bottom: 1rem; align-items: end;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 0.8rem; font-weight: 600;">Type Name</label>
                        <input type="text" name="ticket_type_name[]" value="<?php echo htmlspecialchars($type['name']); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 0.8rem; font-weight: 600;">Price (KSh)</label>
                        <input type="number" name="ticket_type_price[]" value="<?php echo (int)$type['price']; ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 0.8rem; font-weight: 600;">Capacity</label>
                        <input type="number" name="ticket_type_capacity[]" value="<?php echo $type['capacity']; ?>" placeholder="Unlimited" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div>
                        <button type="button" class="btn" style="background: #fee; color: #c00; padding: 10px; border-radius: 6px;" onclick="this.parentElement.parentElement.remove()"><i class="fa fa-trash"></i></button>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (empty($ticket_types)): ?>
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; margin-bottom: 1rem; align-items: end;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 0.8rem; font-weight: 600;">Type Name</label>
                        <input type="text" name="ticket_type_name[]" value="Regular" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 0.8rem; font-weight: 600;">Price (KSh)</label>
                        <input type="number" name="ticket_type_price[]" value="<?php echo (int)$event['price']; ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 0.8rem; font-weight: 600;">Capacity</label>
                        <input type="number" name="ticket_type_capacity[]" placeholder="Unlimited" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div>
                        <button type="button" class="btn" style="background: #fee; color: #c00; padding: 10px; border-radius: 6px;" disabled><i class="fa fa-trash"></i></button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Media -->
        <div style="background: #fff; padding: 2rem; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 3rem; border: 1px solid #e2e8f0;">
            <h3 style="margin-bottom: 1.5rem; font-weight: 800; color: #1e293b;"><i class="fa fa-images" style="color: var(--primary-color);"></i> Media</h3>
            <div style="display: flex; gap: 2rem; align-items: center; margin-bottom: 1.5rem;">
                <img src="<?php echo BASE_URL . 'uploads/events/' . $event['main_image']; ?>" width="120" style="border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Change Poster Image</label>
                    <input type="file" name="main_image" accept="image/*" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
                </div>
            </div>
        </div>

        <div style="display: flex; gap: 1rem; margin-bottom: 5rem;">
            <button type="submit" class="btn btn-primary" style="padding: 16px 40px; border-radius: 12px; font-size: 1.1rem; font-weight: 800; flex-grow: 1;">Update Event</button>
            <a href="./" class="btn" style="background: #f3f4f6; color: #4b5563; padding: 16px 30px; border-radius: 12px; font-weight: 700;">Cancel</a>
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
        <div>
            <input type="text" name="ticket_type_name[]" placeholder="e.g. VIP" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
        </div>
        <div>
            <input type="number" name="ticket_type_price[]" placeholder="0" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
        </div>
        <div>
            <input type="number" name="ticket_type_capacity[]" placeholder="Unlimited" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
        </div>
        <div>
            <button type="button" class="btn" style="background: #fee; color: #c00; padding: 10px; border-radius: 6px;" onclick="this.parentElement.parentElement.remove()"><i class="fa fa-trash"></i></button>
        </div>
    `;
    container.appendChild(div);
}
</script>

<?php require_once '../includes/footer.php'; ?>
