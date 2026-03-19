<?php
require_once '../includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $code = 'AFF' . strtoupper(substr(md5(uniqid()), 0, 5));

    try {
        $stmt = $pdo->prepare("INSERT INTO affiliates (name, email, password, affiliate_code) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $password, $code]);
        $success = "Registration successful! Your affiliate code is <strong>$code</strong>. You can now login.";
        
        // Send Welcome Email
        require_once '../includes/mail.php';
        $subject = "Welcome to NairobiTix - Affiliate Program";
        $message = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                <h2 style='color: #C8102E; text-align: center;'>Welcome to NairobiTix!</h2>
                <p>Hello <strong>$name</strong>,</p>
                <p>Thank you for joining our Affiliate Program. Your account has been successfully created.</p>
                <div style='background: #f9f9f9; padding: 15px; border-radius: 8px; margin: 20px 0; text-align: center;'>
                    <p style='margin: 0; color: #666;'>Your Affiliate Code:</p>
                    <strong style='font-size: 1.5rem; color: #C8102E;'>$code</strong>
                </div>
                <p>You can use this code to refer customers and earn commissions on every ticket sold through your link.</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='".BASE_URL."affiliate/login' style='background: #C8102E; color: #fff; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold;'>Login to Your Dashboard</a>
                </div>
                <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                <p style='text-align: center; color: #999; font-size: 0.8rem;'>&copy; " . date('Y') . " NairobiTix. All rights reserved.</p>
            </div>
        ";
        sendEmail($email, $subject, $message);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $error = "Email address already registered.";
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}

$page_title = 'Affiliate Signup';
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 500px; margin: 4rem auto; padding: 0 1rem;">
    <div style="background: #fff; padding: 2.5rem; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
        <h1 style="text-align: center; margin-bottom: 2rem;">Join Our Affiliate Program</h1>
        
        <?php if ($error): ?>
            <div style="background: #fee; color: #c00; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; text-align: center;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: #efe; color: #080; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; text-align: center;">
                <?php echo $success; ?>
                <br><br>
                <a href="login" class="btn btn-primary">Login Now</a>
            </div>
        <?php else: ?>
            <form action="" method="POST">
                <div style="margin-bottom: 1.2rem;">
                    <label style="display: block; margin-bottom: 5px;">Full Name</label>
                    <input type="text" name="name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                </div>
                
                <div style="margin-bottom: 1.2rem;">
                    <label style="display: block; margin-bottom: 5px;">Email Address</label>
                    <input type="email" name="email" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; margin-bottom: 5px;">Create Password</label>
                    <input type="password" name="password" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">Create Account</button>
            </form>
            
            <p style="text-align: center; margin-top: 1.5rem; color: #666;">
                Already have an account? <a href="login" style="color: var(--primary-color);">Login here</a>
            </p>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
