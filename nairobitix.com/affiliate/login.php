<?php
require_once '../includes/config.php';
require_once '../includes/mail.php';

$error = '';
$success = '';
$phase = 'login'; // login, verify_otp

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        $stmt = $pdo->prepare("SELECT * FROM affiliates WHERE email = ?");
        $stmt->execute([$email]);
        $affiliate = $stmt->fetch();

        if ($affiliate && password_verify($password, $affiliate['password'])) {
            if ($affiliate['status'] === 'active') {
                // Correct credentials, send OTP
                $otp = generateOTP($affiliate['email'], 'affiliate_login');
                $subject = "Affiliate Login Verification Code: $otp";
                $message = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                        <h2 style='color: #C8102E; text-align: center;'>Affiliate Login Security</h2>
                        <p>Hello <strong>" . htmlspecialchars($affiliate['name']) . "</strong>,</p>
                        <p>Use the following code to complete your affiliate login:</p>
                        <div style='background: #f4f4f4; padding: 20px; text-align: center; font-size: 2.5rem; font-weight: 800; letter-spacing: 8px; color: #111; margin: 20px 0; border-radius: 8px; border: 2px solid #ddd;'>
                            $otp
                        </div>
                        <p style='color: #c53030; font-weight: bold; font-size: 0.9rem;'>This code will expire in 10 minutes.</p>
                    </div>
                ";

                if (sendEmail($affiliate['email'], $subject, $message)) {
                    $_SESSION['temp_affiliate_id'] = $affiliate['id'];
                    $_SESSION['temp_affiliate_email'] = $affiliate['email'];
                    $_SESSION['temp_affiliate_name'] = $affiliate['name'];
                    $_SESSION['temp_affiliate_code'] = $affiliate['affiliate_code'];
                    $phase = 'verify_otp';
                    $success = 'Verification code sent to your email.';
                } else {
                    $error = 'Failed to send verification code. Please try again.';
                }
            } else {
                $error = 'Your account is ' . $affiliate['status'] . '. Please contact support.';
            }
        } else {
            $error = 'Invalid email or password.';
        }
    } elseif ($action === 'verify_otp') {
        $otp = trim($_POST['otp']);
        $email = $_SESSION['temp_affiliate_email'] ?? '';
        
        if (empty($email)) {
            $error = 'Session expired. Please login again.';
            $phase = 'login';
        } elseif (verifyOTP($email, $otp, 'affiliate_login')) {
            // Success! Log them in fully
            $_SESSION['affiliate_logged_in'] = true;
            $_SESSION['affiliate_id'] = $_SESSION['temp_affiliate_id'];
            $_SESSION['affiliate_name'] = $_SESSION['temp_affiliate_name'];
            $_SESSION['affiliate_code'] = $_SESSION['temp_affiliate_code'];
            
            // Clean up temp session
            unset($_SESSION['temp_affiliate_id'], $_SESSION['temp_affiliate_email'], $_SESSION['temp_affiliate_name'], $_SESSION['temp_affiliate_code']);
            
            header('Location: ./');
            exit;
        } else {
            $error = 'Invalid or expired verification code.';
            $phase = 'verify_otp';
        }
    } elseif ($action === 'cancel') {
        unset($_SESSION['temp_affiliate_id'], $_SESSION['temp_affiliate_email'], $_SESSION['temp_affiliate_name'], $_SESSION['temp_affiliate_code']);
        $phase = 'login';
    }
}

// Keep phase if session temp data exists
if (isset($_SESSION['temp_affiliate_id']) && $phase !== 'login') {
    $phase = 'verify_otp';
}

$page_title = 'Affiliate Login';
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 500px; margin: 5rem auto; padding: 0 1rem;">
    <div style="background: #fff; padding: 3rem; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
        <h2 style="text-align: center; margin-bottom: 2rem; color: var(--secondary-color);">
            <?php echo $phase === 'login' ? 'Affiliate Login' : 'Enter Verification Code'; ?>
        </h2>
        
        <?php if ($error): ?>
            <div style="background: #fee; color: #c00; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; text-align: center; font-weight: 600;">
                <i class="fa fa-circle-exclamation"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: #f0fdf4; color: #166534; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; text-align: center; font-weight: 600;">
                <i class="fa fa-circle-check"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($phase === 'login'): ?>
            <form action="" method="POST">
                <input type="hidden" name="action" value="login">
                <div style="margin-bottom: 1.2rem;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Email Address</label>
                    <input type="email" name="email" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;" placeholder="Enter your email">
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Password</label>
                    <input type="password" name="password" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;" placeholder="Enter your password">
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; border-radius: 8px; font-weight: 700;">Login</button>
            </form>
            
            <p style="text-align: center; margin-top: 1.5rem; color: #666;">
                Don't have an account? <a href="signup" style="color: var(--primary-color); font-weight: 600;">Sign up here</a>
            </p>

        <?php elseif ($phase === 'verify_otp'): ?>
            <p style="text-align: center; color: #666; margin-bottom: 1.5rem;">
                We've sent a 6-digit verification code to <strong><?php echo htmlspecialchars($_SESSION['temp_affiliate_email']); ?></strong>
            </p>

            <form action="" method="POST" style="text-align: center;">
                <input type="hidden" name="action" value="verify_otp">
                <div style="margin-bottom: 1.5rem;">
                    <input type="text" name="otp" maxlength="6" required placeholder="000000" style="width: 100%; padding: 16px; border: 2px solid var(--primary-color); border-radius: 8px; text-align: center; font-size: 1.8rem; letter-spacing: 10px; font-weight: 800;" autofocus autocomplete="off">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; border-radius: 8px; font-weight: 700; margin-bottom: 1rem;">Verify & Login</button>
            </form>
            
            <form action="" method="POST" style="text-align: center;">
                <input type="hidden" name="action" value="cancel">
                <button type="submit" style="background: none; border: none; color: #666; cursor: pointer; text-decoration: underline; font-size: 0.9rem;">Back to Login</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
