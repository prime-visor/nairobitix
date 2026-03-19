<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'admin/login');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $description = $_POST['description'];
    $base_price = $_POST['price']; // Keeping this as default/min price
    $location = $_POST['location'];
    $event_date = $_POST['event_date'];
    $status = $_POST['status'];

    // Ticket Types Data
    $ticket_names = $_POST['ticket_type_name'] ?? [];
    $ticket_prices = $_POST['ticket_type_price'] ?? [];
    $ticket_capacities = $_POST['ticket_type_capacity'] ?? [];

    // Handle Image Upload
    $main_image = '';
    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === 0) {
        $upload_dir = '../uploads/events/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $main_image = time() . '_' . $_FILES['main_image']['name'];
        move_uploaded_file($_FILES['main_image']['tmp_name'], $upload_dir . $main_image);
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO events (is_approved, title, category, slug, description, price, location, event_date, main_image, status) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $category, $slug, $description, $base_price, $location, $event_date, $main_image, $status]);
        $event_id = $pdo->lastInsertId();

        // Insert Ticket Types
        if (!empty($ticket_names)) {
            $stmt = $pdo->prepare("INSERT INTO ticket_types (event_id, name, price, capacity) VALUES (?, ?, ?, ?)");
            foreach ($ticket_names as $index => $name) {
                if (!empty($name)) {
                    $price = $ticket_prices[$index] ?? $base_price;
                    $capacity = !empty($ticket_capacities[$index]) ? $ticket_capacities[$index] : null;
                    $stmt->execute([$event_id, $name, $price, $capacity]);
                }
            }
        } else {
            // Add at least one default ticket type if none provided
            $stmt = $pdo->prepare("INSERT INTO ticket_types (event_id, name, price) VALUES (?, ?, ?)");
            $stmt->execute([$event_id, 'Regular', $base_price]);
        }

        // Handle Gallery Images
        if (isset($_FILES['gallery_images'])) {
            $total = count($_FILES['gallery_images']['name']);
            for ($i = 0; $i < $total; $i++) {
                if ($_FILES['gallery_images']['error'][$i] === 0) {
                    $img_name = time() . '_' . $_FILES['gallery_images']['name'][$i];
                    move_uploaded_file($_FILES['gallery_images']['tmp_name'][$i], '../uploads/events/' . $img_name);
                    $stmt = $pdo->prepare("INSERT INTO event_images (event_id, image_path) VALUES (?, ?)");
                    $stmt->execute([$event_id, $img_name]);
                }
            }
        }

        $pdo->commit();
        $success = 'Event added successfully!';
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Error adding event: ' . $e->getMessage();
    }
}

include_once 'includes/header.php';
?>

<div style="max-width: 900px; margin: 0 auto;">
    <div class="section-title">
        <h2 style="font-size: 1.8rem; font-weight: 800;">Add New Event</h2>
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
                <input type="text" name="title" placeholder="e.g. Nairobi Summer Festival 2024" required>
            </div>
            <div class="form-group">
                <label>Event Category</label>
                <select name="category" required>
                    <option value="">Select Category</option>
                    <option value="Movies & Cinema">Movies & Cinema</option>
                    <option value="Concerts">Concerts</option>
                    <option value="Nightlife">Nightlife</option>
                    <option value="Festivals">Festivals</option>
                    <option value="Travel & Tours">Travel & Tours</option>
                    <option value="Sports">Sports</option>
                    <option value="Workshops">Workshops</option>
                </select>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="6" placeholder="Describe your event..." required></textarea>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location" placeholder="e.g. Ngong Racecourse" required>
                </div>
                <div class="form-group">
                    <label>Event Date & Time</label>
                    <input type="datetime-local" name="event_date" required>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label>Base Price (KSh)</label>
                    <input type="number" step="0.01" name="price" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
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
            <p style="font-size: 0.85rem; color: #888; margin-bottom: 1rem;">Add different ticket categories like Regular, VIP, VVIP etc.</p>
            
            <div id="ticket-types-container">
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; margin-bottom: 1rem; align-items: end;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Type Name</label>
                        <input type="text" name="ticket_type_name[]" value="Regular" placeholder="Regular" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Price (KSh)</label>
                        <input type="number" name="ticket_type_price[]" placeholder="0" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Capacity (Optional)</label>
                        <input type="number" name="ticket_type_capacity[]" placeholder="Unlimited">
                    </div>
                    <div style="padding-bottom: 5px;">
                        <button type="button" class="btn" style="background: #fee; color: #c00; padding: 10px;" onclick="this.parentElement.parentElement.remove()" disabled><i class="fa fa-trash"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 2rem;">
            <h3 style="margin-bottom: 1.5rem; color: var(--secondary-color);"><i class="fa fa-images"></i> Media</h3>
            <div class="form-group">
                <label>Main Poster Image</label>
                <input type="file" name="main_image" required accept="image/*" style="padding: 8px;">
            </div>
            <div class="form-group">
                <label>Gallery Images (Optional)</label>
                <input type="file" name="gallery_images[]" multiple accept="image/*" style="padding: 8px;">
            </div>
        </div>

        <div style="margin-bottom: 4rem; display: flex; gap: 1rem;">
            <button type="submit" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem;">Create Event</button>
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
