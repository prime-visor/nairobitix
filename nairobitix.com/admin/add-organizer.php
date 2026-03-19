<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'admin/login');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $status = $_POST['status'];

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM organizers WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Email already exists.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO organizers (name, email, phone, password, status) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $phone, $hashed_password, $status])) {
                $success = 'Organizer added successfully!';
            } else {
                $error = 'Failed to add organizer.';
            }
        }
    }
}

include_once 'includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div class="section-title">
        <h2 style="font-size: 1.8rem; font-weight: 800;">Add New Organizer</h2>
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
                <input type="text" name="name" required placeholder="Enter name">
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="Enter email">
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" placeholder="e.g. +254 700 000000">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Set password">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="active">Active</option>
                    <option value="pending">Pending</option>
                    <option value="blocked">Blocked</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-weight: 800; font-size: 1rem; border-radius: 10px; margin-top: 1rem;">
                Create Organizer Account
            </button>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
