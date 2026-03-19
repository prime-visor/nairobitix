<?php
require_once '../includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);

    if ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM organizers WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Email already registered.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO organizers (name, email, password, phone, status) VALUES (?, ?, ?, ?, 'active')");
            if ($stmt->execute([$name, $email, $hashed_password, $phone])) {
                $success = 'Account created successfully! You can now login.';
                
                // Send Welcome Email
                require_once '../includes/mail.php';
                $subject = "Welcome to NairobiTix - Organizer Portal";
                $message = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                        <h2 style='color: #C8102E; text-align: center;'>Welcome to NairobiTix!</h2>
                        <p>Hello <strong>$name</strong>,</p>
                        <p>Your organizer account has been successfully created. You can now start adding events and managing your ticket sales through our platform.</p>
                        <p>Please note that events created by organizers are subject to administrator approval before they become visible to the public.</p>
                        <div style='text-align: center; margin: 30px 0;'>
                            <a href='".BASE_URL."organizer/login' style='background: #C8102E; color: #fff; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold;'>Login to Your Dashboard</a>
                        </div>
                        <p style='color: #666; font-size: 0.9rem;'>If you have any questions, feel free to reply to this email.</p>
                        <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                        <p style='text-align: center; color: #999; font-size: 0.8rem;'>&copy; " . date('Y') . " NairobiTix. All rights reserved.</p>
                    </div>
                ";
                sendEmail($email, $subject, $message);
            } else {
                $error = 'Failed to create account. Please try again.';
            }
        }
    }
}

$page_title = 'Organizer Signup';
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 600px; margin: 5rem auto; padding: 0 1rem;">
    <div style="background: #fff; padding: 3rem; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
        <h2 style="text-align: center; margin-bottom: 2rem; color: var(--secondary-color);">Organizer Registration</h2>
        
        <?php if ($error): ?>
            <div style="background: #fee; color: #c00; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; text-align: center;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: #f0fdf4; color: #166534; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; text-align: center;">
                <?php echo $success; ?>
                <div style="margin-top: 10px;">
                    <a href="login" class="btn btn-primary">Go to Login</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form action="" method="POST">
            <div style="margin-bottom: 1.2rem;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Organization/Full Name</label>
                <input type="text" name="name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
            </div>

            <div style="margin-bottom: 1.2rem;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Email Address</label>
                <input type="email" name="email" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
            </div>

            <div style="margin-bottom: 1.2rem;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Phone Number</label>
                <input type="text" name="phone" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;" placeholder="e.g. +254 700 000000">
            </div>
            
            <div style="margin-bottom: 1.2rem;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Password</label>
                <input type="password" name="password" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
            </div>

            <div style="margin-bottom: 2rem;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Confirm Password</label>
                <input type="password" name="confirm_password" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; border-radius: 8px; font-weight: 700;">Create Account</button>
        </form>
        
        <p style="text-align: center; margin-top: 1.5rem; color: #666;">
            Already have an account? <a href="login" style="color: var(--primary-color); font-weight: 600;">Login here</a>
        </p>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
