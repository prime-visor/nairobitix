<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'admin/login');
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: organizers');
    exit;
}

// Fetch organizer data
$stmt = $pdo->prepare("SELECT * FROM organizers WHERE id = ?");
$stmt->execute([$id]);
$org = $stmt->fetch();

if (!$org) {
    header('Location: organizers');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $status = $_POST['status'];
    $password = $_POST['password'];

    if (empty($name) || empty($email)) {
        $error = 'Name and Email are required.';
    } else {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("UPDATE organizers SET name = ?, email = ?, phone = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $email, $phone, $status, $id]);

            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE organizers SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $id]);
            }

            $pdo->commit();
            $success = 'Organizer updated successfully!';
            
            // Refresh data
            $stmt = $pdo->prepare("SELECT * FROM organizers WHERE id = ?");
            $stmt->execute([$id]);
            $org = $stmt->fetch();

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Error updating organizer: ' . $e->getMessage();
        }
    }
}

include_once 'includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div class="section-title">
        <h2 style="font-size: 1.8rem; font-weight: 800;">Edit Organizer</h2>
        <a href="organizers" class="btn" style="background: var(--gray-light); color: var(--secondary-color);"><i class="fa fa-arrow-left"></i> Back</a>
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

    <div class="card">
        <form action="" method="POST">
            <div class="form-group">
                <label>Organizer/Company Name</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($org['name']); ?>" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($org['email']); ?>" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($org['phone']); ?>" placeholder="e.g. +254 700 000000">
            </div>
            <div class="form-group">
                <label>Change Password (leave blank to keep current)</label>
                <input type="password" name="password" placeholder="New password">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="active" <?php echo $org['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="pending" <?php echo $org['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="blocked" <?php echo $org['status'] == 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-weight: 800; font-size: 1rem; border-radius: 10px; margin-top: 1rem;">
                Update Organizer Details
            </button>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
