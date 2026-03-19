<?php
require_once '../includes/config.php';

if (!isset($_SESSION['organizer_logged_in'])) {
    header('Location: login');
    exit;
}

$organizer_id = $_SESSION['organizer_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $description = $_POST['description'];
    $base_price = $_POST['price'];
    $location = $_POST['location'];
    $event_date = $_POST['event_date'];
    $status = $_POST['status'];

    $ticket_names = $_POST['ticket_type_name'] ?? [];
    $ticket_prices = $_POST['ticket_type_price'] ?? [];
    $ticket_capacities = $_POST['ticket_type_capacity'] ?? [];

    $main_image = '';
    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === 0) {
        $upload_dir = '../uploads/events/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $main_image = time() . '_' . $_FILES['main_image']['name'];
        move_uploaded_file($_FILES['main_image']['tmp_name'], $upload_dir . $main_image);
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO events (organizer_id, is_approved, title, category, slug, description, price, location, event_date, main_image, status) VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$organizer_id, $title, $category, $slug, $description, $base_price, $location, $event_date, $main_image, $status]);
        $event_id = $pdo->lastInsertId();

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
            $stmt = $pdo->prepare("INSERT INTO ticket_types (event_id, name, price) VALUES (?, ?, ?)");
            $stmt->execute([$event_id, 'Regular', $base_price]);
        }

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

$page_title = 'Add New Event';
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 900px; margin: 4rem auto; padding: 0 1.5rem;">
    <div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center;">
        <h2 style="font-weight: 800; font-size: 1.8rem; margin: 0;">Add New Event</h2>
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
                <input type="text" name="title" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;" placeholder="e.g. Nairobi Summer Festival 2024">
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Event Category</label>
                <select name="category" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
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

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Description</label>
                <textarea name="description" rows="6" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;" placeholder="Describe your event..."></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Location</label>
                    <input type="text" name="location" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;" placeholder="e.g. Ngong Racecourse">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Event Date & Time</label>
                    <input type="datetime-local" name="event_date" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Base Price (KSh)</label>
                    <input type="number" step="0.01" name="price" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;" placeholder="0.00">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Status</label>
                    <select name="status" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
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
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; margin-bottom: 1rem; align-items: end;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 0.8rem; font-weight: 600;">Type Name</label>
                        <input type="text" name="ticket_type_name[]" value="Regular" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 0.8rem; font-weight: 600;">Price (KSh)</label>
                        <input type="number" name="ticket_type_price[]" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 0.8rem; font-weight: 600;">Capacity</label>
                        <input type="number" name="ticket_type_capacity[]" placeholder="Unlimited" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>
                    <div>
                        <button type="button" class="btn" style="background: #fee; color: #c00; padding: 10px; border-radius: 6px;" disabled><i class="fa fa-trash"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Media -->
        <div style="background: #fff; padding: 2rem; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 3rem; border: 1px solid #e2e8f0;">
            <h3 style="margin-bottom: 1.5rem; font-weight: 800; color: #1e293b;"><i class="fa fa-images" style="color: var(--primary-color);"></i> Media</h3>
            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Main Poster Image</label>
                <input type="file" name="main_image" required accept="image/*" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
            </div>
            <div>
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Gallery Images (Optional)</label>
                <input type="file" name="gallery_images[]" multiple accept="image/*" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
            </div>
        </div>

        <div style="display: flex; gap: 1rem; margin-bottom: 5rem;">
            <button type="submit" class="btn btn-primary" style="padding: 16px 40px; border-radius: 12px; font-size: 1.1rem; font-weight: 800; flex-grow: 1;">Create Event</button>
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
