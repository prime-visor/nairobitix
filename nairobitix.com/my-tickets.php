it <?php
require_once 'includes/config.php';
require_once 'includes/mail.php';

$error = '';
$success = '';
$phase = 'enter_email'; // enter_email, enter_otp, show_tickets
$email = $_SESSION['ticket_email'] ?? '';
$is_verified = $_SESSION['ticket_verified'] ?? false;

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'request_otp') {
            $email = trim($_POST['email']);
            
            // Always generate OTP for any email entered to prevent enumeration and provide a better UX
            $otp = generateOTP($email, 'view_tickets');
            $subject = "Your NairobiTix Access Code: $otp";
            $message = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                    <h2 style='color: #C8102E; text-align: center;'>NairobiTix Verification</h2>
                    <p>Hello,</p>
                    <p>You requested to access your tickets. Please use the following One-Time Password (OTP) to verify your identity:</p>
                    <div style='background: #f9f9f9; padding: 20px; text-align: center; font-size: 2rem; font-weight: bold; letter-spacing: 5px; color: #333; margin: 20px 0; border-radius: 8px;'>
                        $otp
                    </div>
                    <p style='color: #666; font-size: 0.9rem;'>This code will expire in 10 minutes. If you did not request this, please ignore this email.</p>
                    <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                    <p style='text-align: center; color: #999; font-size: 0.8rem;'>&copy; " . date('Y') . " NairobiTix. All rights reserved.</p>
                </div>
            ";
            
            if (sendEmail($email, $subject, $message)) {
                $_SESSION['ticket_email'] = $email;
                $_SESSION['ticket_otp_sent'] = true;
                header('Location: my-tickets');
                exit;
            } else {
                $error = 'Failed to send verification email. Please try again.';
            }
        } elseif ($_POST['action'] === 'verify_otp') {
            $otp = trim($_POST['otp']);
            if (verifyOTP($email, $otp, 'view_tickets')) {
                $_SESSION['ticket_verified'] = true;
                header('Location: my-tickets');
                exit;
            } else {
                $error = 'Invalid or expired verification code.';
                $phase = 'enter_otp';
            }
        } elseif ($_POST['action'] === 'logout') {
            unset($_SESSION['ticket_email']);
            unset($_SESSION['ticket_verified']);
            header('Location: my-tickets');
            exit;
        }
    }
}

// Success message from session
if (isset($_SESSION['ticket_otp_sent'])) {
    $success = 'Verification code sent to your email.';
    unset($_SESSION['ticket_otp_sent']);
}

// Determine current phase
if ($is_verified && $email) {
    $phase = 'show_tickets';
} elseif ($email && !$is_verified) {
    $phase = 'enter_otp';
}

$tickets = [];
if ($phase === 'show_tickets') {
    $stmt = $pdo->prepare("SELECT t.*, e.title as event_title, e.event_date, e.location, e.main_image, tt.name as ticket_type 
                           FROM tickets t 
                           JOIN events e ON t.event_id = e.id 
                           LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id
                           WHERE t.email = ? AND t.status IN ('paid', 'used') 
                           ORDER BY t.created_at DESC");
    $stmt->execute([$email]);
    $tickets = $stmt->fetchAll();
}

$page_title = 'My Tickets';
require_once 'includes/header.php';
?>

<style>
    .my-tickets-container { max-width: 900px; margin: 4rem auto; padding: 0 1.5rem; }
    .search-box { background: #fff; padding: 2.5rem; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); margin-bottom: 3rem; border: 1px solid var(--gray-border); }
    .ticket-card { background: #fff; border-radius: 12px; box-shadow: var(--shadow); margin-bottom: 2rem; display: flex; overflow: hidden; border: 1px solid var(--gray-border); position: relative; }
    .ticket-img { width: 200px; min-width: 200px; background: #eee; }
    .ticket-img img { width: 100%; height: 100%; object-fit: cover; }
    .ticket-details { padding: 1.5rem; flex-grow: 1; display: flex; flex-direction: column; justify-content: center; }
    .ticket-actions { padding: 1.5rem; display: flex; align-items: center; border-left: 2px dashed var(--gray-border); }
    .ticket-type-badge {
        position: absolute;
        top: 15px;
        left: 15px;
        background: var(--primary-color);
        color: #fff;
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 800;
        z-index: 10;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    .otp-input {
        letter-spacing: 10px;
        font-size: 1.5rem;
        text-align: center;
        font-weight: 800;
    }
    .alert { padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem; font-weight: 600; text-align: center; }
    .alert-error { background: #fff5f5; color: #c53030; border: 1px solid #feb2b2; }
    .alert-success { background: #f0fff4; color: #2f855a; border: 1px solid #9ae6b4; }

    @media (max-width: 768px) {
        .my-tickets-container { margin: 2rem auto; padding: 0 1rem; }
        .search-box { padding: 1.5rem; }
        .ticket-card { flex-direction: column; }
        .ticket-img { width: 100%; height: 180px; min-width: 100%; }
        .ticket-actions { border-left: none; border-top: 2px dashed var(--gray-border); padding: 1rem; }
        .ticket-actions .btn { width: 100%; }
    }
</style>

<div class="my-tickets-container">
    <h1 style="text-align: center; margin-bottom: 2rem; font-weight: 800; font-size: 2.5rem;">My Tickets</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><i class="fa fa-circle-exclamation"></i> <?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><i class="fa fa-circle-check"></i> <?php echo $success; ?></div>
    <?php endif; ?>

    <?php if ($phase === 'enter_email'): ?>
        <div class="search-box">
            <div style="text-align: center; margin-bottom: 2rem;">
                <div style="background: rgba(200, 16, 46, 0.1); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                    <i class="fa fa-envelope-open-text" style="font-size: 2rem; color: var(--primary-color);"></i>
                </div>
                <h2 style="margin-bottom: 0.5rem; font-weight: 800;">Verify Your Email</h2>
                <p style="color: var(--text-muted);">Enter the email you used to purchase tickets to receive an access code.</p>
            </div>
            <form action="" method="POST" style="max-width: 500px; margin: 0 auto;">
                <input type="hidden" name="action" value="request_otp">
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <input type="email" name="email" required placeholder="your@nairobitix.co.ke" style="width: 100%; padding: 16px; border: 2px solid var(--gray-border); border-radius: 12px; font-size: 1rem;">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 16px; border-radius: 12px; font-size: 1.1rem; font-weight: 700;">
                    Send Access Code <i class="fa fa-arrow-right" style="margin-left: 10px;"></i>
                </button>
            </form>
        </div>

    <?php elseif ($phase === 'enter_otp'): ?>
        <div class="search-box">
            <div style="text-align: center; margin-bottom: 2rem;">
                <div style="background: rgba(200, 16, 46, 0.1); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                    <i class="fa fa-shield-halved" style="font-size: 2rem; color: var(--primary-color);"></i>
                </div>
                <h2 style="margin-bottom: 0.5rem; font-weight: 800;">Enter Access Code</h2>
                <p style="color: var(--text-muted);">We've sent a 6-digit code to <strong><?php echo htmlspecialchars($email); ?></strong></p>
            </div>
            <form action="" method="POST" style="max-width: 400px; margin: 0 auto; text-align: center;">
                <input type="hidden" name="action" value="verify_otp">
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <input type="text" name="otp" maxlength="6" required placeholder="000000" class="otp-input" style="width: 100%; padding: 16px; border: 2px solid var(--primary-color); border-radius: 12px;">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 16px; border-radius: 12px; font-size: 1.1rem; font-weight: 700; margin-bottom: 1.5rem;">
                    Verify & View Tickets
                </button>
            </form>
            
            <div style="display: flex; flex-direction: column; gap: 1rem; align-items: center;">
                <form action="" method="POST">
                    <input type="hidden" name="action" value="request_otp">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                    <button type="submit" style="background: none; border: none; color: var(--primary-color); font-weight: 700; cursor: pointer; text-decoration: underline;">
                        Resend Code
                    </button>
                </form>
                <form action="" method="POST">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" style="background: none; border: none; color: #666; font-size: 0.85rem; cursor: pointer;">
                        Use different email
                    </button>
                </form>
            </div>
        </div>

    <?php elseif ($phase === 'show_tickets'): ?>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3rem; background: #fff; padding: 1.5rem 2rem; border-radius: 15px; border: 1px solid var(--gray-border);">
            <div>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 2px;">Logged in as</p>
                <h3 style="font-weight: 700;"><?php echo htmlspecialchars($email); ?></h3>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn" style="background: #f3f4f6; color: #4b5563; padding: 10px 20px; font-size: 0.9rem; font-weight: 700;">
                    Switch Account
                </button>
            </form>
        </div>

        <div class="ticket-list">
            <?php if ($tickets): ?>
                <?php foreach ($tickets as $ticket): ?>
                    <div class="ticket-card">
                        <div class="ticket-type-badge">
                            <?php echo strtoupper($ticket['ticket_type'] ?: 'Regular'); ?>
                        </div>
                        <div class="ticket-img">
                            <img src="<?php echo BASE_URL . 'uploads/events/' . $ticket['main_image']; ?>" alt="Event">
                        </div>
                        <div class="ticket-details">
                            <h3 style="margin-bottom: 0.8rem; font-weight: 800; font-size: 1.3rem;"><?php echo htmlspecialchars($ticket['event_title']); ?></h3>
                            <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 1rem;">
                                <p style="font-size: 0.95rem; color: #4a5568; font-weight: 600;"><i class="fa-regular fa-calendar" style="color: var(--primary-color); margin-right: 5px;"></i> <?php echo date('M d, Y', strtotime($ticket['event_date'])); ?></p>
                                <p style="font-size: 0.95rem; color: #4a5568; font-weight: 600;"><i class="fa-solid fa-location-dot" style="color: var(--primary-color); margin-right: 5px;"></i> <?php echo htmlspecialchars($ticket['location']); ?></p>
                            </div>
                            <div style="background: #f9fafb; padding: 10px 15px; border-radius: 8px; border-left: 4px solid var(--secondary-color);">
                                <p style="font-size: 0.85rem; color: #6b7280; text-transform: uppercase; font-weight: 700; margin-bottom: 2px;">Ticket ID</p>
                                <p style="font-family: monospace; font-weight: bold; color: var(--secondary-color); font-size: 1.1rem;"><?php echo $ticket['ticket_id']; ?></p>
                            </div>
                        </div>
                        <div class="ticket-actions">
                            <a href="<?php echo BASE_URL; ?>download-ticket?id=<?php echo $ticket['ticket_id']; ?>" class="btn btn-primary" style="padding: 15px 25px; white-space: nowrap; border-radius: 10px; font-weight: 800; box-shadow: 0 4px 12px rgba(200, 16, 46, 0.2);">
                                <i class="fa fa-download"></i> View Ticket
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 5rem 2rem; background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid var(--gray-border);">
                    <div style="background: #f3f4f6; width: 100px; height: 100px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 2rem;">
                        <i class="fa fa-ticket" style="font-size: 3rem; color: #cbd5e1;"></i>
                    </div>
                    <h3 style="font-weight: 800; margin-bottom: 1rem;">No Active Tickets Found</h3>
                    <p style="color: #64748b; max-width: 400px; margin: 0 auto;">It looks like you don't have any paid tickets associated with this email. If you just made a payment, it might take a few minutes to process.</p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
