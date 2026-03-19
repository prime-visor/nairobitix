<?php
require_once '../includes/config.php';
require_once '../includes/mail.php';

$error = '';
$show_otp = false;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        $stmt = $pdo->prepare("SELECT * FROM scanners WHERE email = ?");
        $stmt->execute([$email]);
        $scanner = $stmt->fetch();

        if ($scanner && password_verify($password, $scanner['password'])) {
            if ($scanner['status'] === 'active') {
                // Generate OTP
                $otp = generateOTP($email, 'scanner_login');
                
                // Send OTP Email
                $subject = "Your Login OTP - NairobiTix";
                $message = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                        <h2 style='color: var(--primary-color); text-align: center;'>Security Verification</h2>
                        <p>Hello <strong>" . htmlspecialchars($scanner['name']) . "</strong>,</p>
                        <p>Your one-time password (OTP) for login is:</p>
                        <div style='text-align: center; margin: 30px 0;'>
                            <span style='font-size: 2.5rem; font-weight: 800; letter-spacing: 5px; color: var(--secondary-color); background: #f8fafc; padding: 10px 25px; border-radius: 10px; border: 1px dashed #cbd5e1;'>$otp</span>
                        </div>
                        <p style='color: #666; font-size: 0.9rem;'>This code will expire in 10 minutes. If you did not request this code, please ignore this email.</p>
                        <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                        <p style='text-align: center; color: #999; font-size: 0.8rem;'>&copy; " . date('Y') . " NairobiTix. All rights reserved.</p>
                    </div>
                ";
                sendEmail($email, $subject, $message);
                
                $show_otp = true;
                $_SESSION['temp_scanner_email'] = $email;
                $_SESSION['temp_scanner_id'] = $scanner['id'];
                $_SESSION['temp_scanner_name'] = $scanner['name'];
            } else {
                $error = 'Your account is blocked. Please contact support.';
            }
        } else {
            $error = 'Invalid email or password.';
        }
    } elseif (isset($_POST['verify_otp'])) {
        $otp = trim($_POST['otp']);
        $email = $_SESSION['temp_scanner_email'];

        if (verifyOTP($email, $otp, 'scanner_login')) {
            $_SESSION['scanner_logged_in'] = true;
            $_SESSION['scanner_id'] = $_SESSION['temp_scanner_id'];
            $_SESSION['scanner_name'] = $_SESSION['temp_scanner_name'];
            $_SESSION['scanner_email'] = $email;
            
            unset($_SESSION['temp_scanner_email']);
            unset($_SESSION['temp_scanner_id']);
            unset($_SESSION['temp_scanner_name']);
            
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid or expired OTP.';
            $show_otp = true;
        }
    }
}

$page_title = 'Scanner Login';
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 500px; margin: 5rem auto; padding: 0 1rem;">
    <div style="background: #fff; padding: 3rem; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
        <h2 style="text-align: center; margin-bottom: 2rem; color: var(--secondary-color);">Scanner Login</h2>
        
        <?php if ($error): ?>
            <div style="background: #fee; color: #c00; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; text-align: center;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (!$show_otp): ?>
        <form action="" method="POST">
            <div style="margin-bottom: 1.2rem;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Email Address</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
            </div>
            
            <div style="margin-bottom: 2rem;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Password</label>
                <input type="password" name="password" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
            </div>
            
            <button type="submit" name="login" class="btn btn-primary" style="width: 100%; padding: 14px; border-radius: 8px; font-weight: 700;">Login & Send OTP</button>
        </form>
        
        <p style="text-align: center; margin-top: 1.5rem; color: #666;">
            Don't have a scanner account? <a href="signup" style="color: var(--primary-color); font-weight: 600;">Register here</a>
        </p>
        <?php else: ?>
        <div style="text-align: center; margin-bottom: 2rem;">
            <p style="color: #666;">An OTP has been sent to <strong><?php echo htmlspecialchars($_SESSION['temp_scanner_email']); ?></strong></p>
        </div>
        <form action="" method="POST">
            <div style="margin-bottom: 2rem;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600; text-align: center;">Enter 6-Digit OTP</label>
                <input type="text" name="otp" required maxlength="6" pattern="\d{6}" style="width: 100%; padding: 15px; border: 2px solid var(--primary-color); border-radius: 8px; text-align: center; font-size: 1.5rem; letter-spacing: 5px;" placeholder="000000" autofocus>
            </div>
            
            <button type="submit" name="verify_otp" class="btn btn-primary" style="width: 100%; padding: 14px; border-radius: 8px; font-weight: 700;">Verify & Login</button>
            <div style="text-align: center; margin-top: 1rem;">
                <a href="login.php" style="color: #666; font-size: 0.9rem;">Back to Login</a>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
