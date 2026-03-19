<?php
include_once '../includes/config.php';
require_once '../includes/mail.php';

$error = '';
$success = '';
$phase = 'login'; // login, verify_otp

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (empty($user['email'])) {
                $error = 'No email associated with this account. Please contact technical support.';
            } else {
                // Correct credentials, send OTP
                $otp = generateOTP($user['email'], 'admin_login');
                $subject = "Admin Login Verification Code: $otp";
                $message = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                        <h2 style='color: #111; text-align: center;'>Admin Login Security</h2>
                        <p>Hello <strong>$username</strong>,</p>
                        <p>A login attempt was made to the NairobiTix Admin Panel. Use the following code to complete your login:</p>
                        <div style='background: #f4f4f4; padding: 20px; text-align: center; font-size: 2.5rem; font-weight: 800; letter-spacing: 8px; color: #111; margin: 20px 0; border-radius: 8px; border: 2px solid #ddd;'>
                            $otp
                        </div>
                        <p style='color: #c53030; font-weight: bold; font-size: 0.9rem;'>Warning: Do not share this code with anyone. It will expire in 10 minutes.</p>
                        <p style='color: #666; font-size: 0.8rem; margin-top: 2rem;'>If you did not attempt to log in, please change your password immediately.</p>
                    </div>
                ";

                if (sendEmail($user['email'], $subject, $message)) {
                    $_SESSION['temp_admin_id'] = $user['id'];
                    $_SESSION['temp_admin_email'] = $user['email'];
                    $_SESSION['temp_admin_username'] = $user['username'];
                    $_SESSION['temp_admin_role'] = $user['role'];
                    $phase = 'verify_otp';
                    $success = 'Verification code sent to your registered email.';
                } else {
                    $error = 'Failed to send verification code. Please try again.';
                }
            }
        } else {
            $error = 'Invalid username or password';
        }
    } elseif ($action === 'verify_otp') {
        $otp = trim($_POST['otp']);
        $email = $_SESSION['temp_admin_email'] ?? '';
        
        if (empty($email)) {
            $error = 'Session expired. Please login again.';
            $phase = 'login';
        } elseif (verifyOTP($email, $otp, 'admin_login')) {
            // Success! Log them in fully
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $_SESSION['temp_admin_id'];
            $_SESSION['admin_username'] = $_SESSION['temp_admin_username'];
            $_SESSION['admin_role'] = $_SESSION['temp_admin_role'];
            
            // Clean up temp session
            unset($_SESSION['temp_admin_id'], $_SESSION['temp_admin_email'], $_SESSION['temp_admin_username'], $_SESSION['temp_admin_role']);
            
            header('Location: ' . BASE_URL . 'admin/');
            exit;
        } else {
            $error = 'Invalid or expired verification code.';
            $phase = 'verify_otp';
        }
    } elseif ($action === 'cancel') {
        unset($_SESSION['temp_admin_id'], $_SESSION['temp_admin_email'], $_SESSION['temp_admin_username'], $_SESSION['temp_admin_role']);
        $phase = 'login';
    }
}

// Keep phase if session temp data exists
if (isset($_SESSION['temp_admin_id']) && $phase !== 'login') {
    $phase = 'verify_otp';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #0f172a; height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; font-family: 'Inter', sans-serif; color: #fff; }
        .login-card { background: #fff; width: 100%; max-width: 420px; padding: 2.5rem; border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); color: #1e293b; }
        .logo { text-align: center; margin-bottom: 2rem; font-size: 2.2rem; font-weight: 900; color: #0f172a; text-decoration: none; display: block; }
        .logo span { color: var(--primary-color); }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 700; color: #475569; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input { width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; transition: 0.3s; font-size: 1rem; color: #1e293b; font-weight: 500; }
        .form-group input:focus { border-color: var(--primary-color); outline: none; box-shadow: 0 0 0 4px rgba(200, 16, 46, 0.1); }
        .error-box { background: #fef2f2; color: #991b1b; padding: 12px; border-radius: 12px; margin-bottom: 1.5rem; text-align: center; font-size: 0.9rem; border: 1px solid #fecaca; font-weight: 600; }
        .success-box { background: #f0fdf4; color: #166534; padding: 12px; border-radius: 12px; margin-bottom: 1.5rem; text-align: center; font-size: 0.9rem; border: 1px solid #bbf7d0; font-weight: 600; }
        .otp-input { letter-spacing: 12px; font-size: 1.8rem; text-align: center; font-weight: 800; border: 2px solid var(--primary-color) !important; }
    </style>
</head>
<body>
    <div class="login-card">
        <a href="<?php echo BASE_URL; ?>" class="logo">Nairobi<span>Tix</span></a>
        
        <?php if ($error): ?>
            <div class="error-box"><i class="fa fa-circle-exclamation"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success-box"><i class="fa fa-circle-check"></i> <?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($phase === 'login'): ?>
            <div style="text-align: center; margin-bottom: 2rem;">
                <h2 style="font-weight: 800; margin: 0; color: #0f172a;">Admin Login</h2>
                <p style="color: #64748b; margin-top: 5px;">Secure dashboard access</p>
            </div>
            
            <form action="" method="POST">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required placeholder="Enter username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter password">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 16px; font-size: 1.1rem; margin-top: 1rem; border-radius: 12px; font-weight: 800;">
                    Sign In
                </button>
            </form>

        <?php elseif ($phase === 'verify_otp'): ?>
            <div style="text-align: center; margin-bottom: 2rem;">
                <div style="background: rgba(200, 16, 46, 0.1); width: 70px; height: 70px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                    <i class="fa fa-shield-check" style="font-size: 2rem; color: var(--primary-color);"></i>
                </div>
                <h2 style="font-weight: 800; margin: 0; color: #0f172a;">Enter OTP</h2>
                <p style="color: #64748b; margin-top: 5px;">Code sent to your email</p>
            </div>

            <form action="" method="POST" style="text-align: center;">
                <input type="hidden" name="action" value="verify_otp">
                <div class="form-group">
                    <input type="text" name="otp" maxlength="6" required placeholder="000000" class="otp-input" autofocus autocomplete="off">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 16px; font-size: 1.1rem; border-radius: 12px; font-weight: 800; margin-bottom: 1.5rem;">
                    Verify & Login
                </button>
            </form>
            
            <div style="display: flex; justify-content: space-between;">
                <form action="" method="POST">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="username" value="<?php echo htmlspecialchars($_SESSION['temp_admin_username']); ?>">
                    <!-- Password is not kept in session for security, they'd have to re-enter if they hit resend without a way to keep it -->
                    <button type="submit" disabled title="Please re-login to resend" style="background: none; border: none; color: #94a3b8; font-size: 0.85rem; cursor: not-allowed;">
                        Resend Code
                    </button>
                </form>
                <form action="" method="POST">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" style="background: none; border: none; color: var(--primary-color); font-size: 0.85rem; font-weight: 700; cursor: pointer;">
                        Back to Login
                    </button>
                </form>
            </div>
        <?php endif; ?>
        
        <p style="text-align: center; margin-top: 3rem; font-size: 0.8rem; color: #94a3b8; font-weight: 500;">
            &copy; <?php echo date('Y'); ?> NairobiTix Security System
        </p>
    </div>
</body>
</html>