<?php
require_once '../includes/config.php';

if (!isset($_SESSION['affiliate_logged_in'])) {
    header('Location: login');
    exit;
}

$aff_id = $_SESSION['affiliate_id'];
$aff_code = $_SESSION['affiliate_code'];

// Fetch stats - only count paid or used tickets for commission
$total_referrals = $pdo->prepare("SELECT COUNT(*) FROM referrals r JOIN tickets t ON r.ticket_id = t.ticket_id WHERE r.affiliate_id = ? AND t.status IN ('paid', 'used')");
$total_referrals->execute([$aff_id]);
$referral_count = $total_referrals->fetchColumn();

$total_commissions = $pdo->prepare("SELECT SUM(commission) FROM referrals r JOIN tickets t ON r.ticket_id = t.ticket_id WHERE r.affiliate_id = ? AND t.status IN ('paid', 'used')");
$total_commissions->execute([$aff_id]);
$commission_sum = $total_commissions->fetchColumn() ?: 0;

// Withdrawable Balance (unpaid commissions from ended events)
$stmt = $pdo->prepare("SELECT SUM(r.commission) 
                       FROM referrals r 
                       JOIN tickets t ON r.ticket_id = t.ticket_id 
                       JOIN events e ON r.event_id = e.id
                       WHERE r.affiliate_id = ? 
                       AND t.status IN ('paid', 'used') 
                       AND r.payout_status = 'unpaid'
                       AND e.event_date < NOW()");
$stmt->execute([$aff_id]);
$withdrawable_balance = $stmt->fetchColumn() ?: 0;

// Pending Earnings (unpaid commissions from upcoming events)
$stmt = $pdo->prepare("SELECT SUM(r.commission) 
                       FROM referrals r 
                       JOIN tickets t ON r.ticket_id = t.ticket_id 
                       JOIN events e ON r.event_id = e.id
                       WHERE r.affiliate_id = ? 
                       AND t.status IN ('paid', 'used') 
                       AND r.payout_status = 'unpaid'
                       AND e.event_date >= NOW()");
$stmt->execute([$aff_id]);
$pending_earnings = $stmt->fetchColumn() ?: 0;

// Handle Withdrawal Request
if (isset($_POST['withdraw']) && $withdrawable_balance > 0) {
    $payment_method = $_POST['payment_method'] ?? 'mpesa';
    $payment_details = '';

    if ($payment_method === 'mpesa') {
        $mpesa_number = $_POST['mpesa_number'] ?? '';
        if (!empty($mpesa_number)) {
            $payment_details = "M-Pesa Number: " . $mpesa_number;
        }
    } else {
        $paybill = $_POST['paybill_number'] ?? '';
        $account = $_POST['account_number'] ?? '';
        if (!empty($paybill) && !empty($account)) {
            $payment_details = "Paybill: " . $paybill . "\nAccount: " . $account;
        }
    }
    
    if (empty($payment_details)) {
        $_SESSION['error'] = "Please provide your payment details (M-Pesa Number or Paybill/Account).";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert withdrawal request
            $stmt = $pdo->prepare("INSERT INTO withdrawals (affiliate_id, amount, payment_details, status) VALUES (?, ?, ?, 'pending')");
            $stmt->execute([$aff_id, $withdrawable_balance, $payment_details]);
            
            // Update referrals to pending payout status (ONLY for ended events)
            $stmt = $pdo->prepare("UPDATE referrals r 
                                  JOIN tickets t ON r.ticket_id = t.ticket_id 
                                  JOIN events e ON r.event_id = e.id
                                  SET r.payout_status = 'pending' 
                                  WHERE r.affiliate_id = ? 
                                  AND t.status IN ('paid', 'used') 
                                  AND r.payout_status = 'unpaid'
                                  AND e.event_date < NOW()");
            $stmt->execute([$aff_id]);
            
            $pdo->commit();
            
            // Send Email Notification
            require_once '../includes/mail.php';
            $to = $_SESSION['affiliate_email'];
            $subject = "Withdrawal Request Received - " . SITE_NAME;
            $amount_formatted = CURRENCY . " " . number_format($withdrawable_balance, 2);
            $message = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; color: #333;'>
                    <div style='background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
                        <h1 style='color: var(--secondary-color); margin-top: 0;'>Withdrawal Pending</h1>
                        <p>Hello <strong>" . htmlspecialchars($_SESSION['affiliate_name']) . "</strong>,</p>
                        <p>We have received your withdrawal request for <strong>$amount_formatted</strong>. Your request is currently being processed by our team.</p>
                        
                        <div style='margin: 20px 0; border-top: 1px solid #eee; border-bottom: 1px solid #eee; padding: 20px 0;'>
                            <p style='margin: 5px 0;'><strong>Requested Amount:</strong> $amount_formatted</p>
                            <p style='margin: 5px 0;'><strong>Payment Details:</strong> " . nl2br(htmlspecialchars($payment_details)) . "</p>
                            <p style='margin: 5px 0;'><strong>Status:</strong> Pending Confirmation</p>
                            <p style='margin: 5px 0;'><strong>Date:</strong> " . date('M d, Y H:i') . "</p>
                        </div>

                        <p>You will receive another email once the payment has been confirmed and sent to your registered payment details.</p>
                        <p>Thank you for being a valued affiliate!</p>
                    </div>
                    <p style='text-align: center; color: #999; font-size: 0.8rem; margin-top: 20px;'>&copy; " . date('Y') . " NairobiTix. All rights reserved.</p>
                </div>
            ";
            sendEmail($to, $subject, $message);

            $_SESSION['success'] = "Withdrawal request of $amount_formatted submitted successfully!";
            header("Location: index.php");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['error'] = "Failed to submit withdrawal request: " . $e->getMessage();
        }
    }
}

// Fetch withdrawal history
$stmt = $pdo->prepare("SELECT * FROM withdrawals WHERE affiliate_id = ? ORDER BY request_date DESC");
$stmt->execute([$aff_id]);
$withdrawals = $stmt->fetchAll();

// Fetch recent referrals
$selected_event_id = $_GET['event_id'] ?? '';
$query = "SELECT r.*, e.title as event_title, t.name as customer_name, t.status as ticket_status 
          FROM referrals r 
          JOIN events e ON r.event_id = e.id 
          JOIN tickets t ON r.ticket_id = t.ticket_id 
          WHERE r.affiliate_id = ?";
$params = [$aff_id];

if (!empty($selected_event_id)) {
    $query .= " AND r.event_id = ?";
    $params[] = $selected_event_id;
}

$query .= " ORDER BY r.created_at DESC";
if (empty($selected_event_id)) {
    $query .= " LIMIT 10";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$recent_referrals = $stmt->fetchAll();

// Fetch assigned events performance - only count paid or used tickets
$stmt = $pdo->prepare("SELECT e.id, e.title, e.slug, ae.discount_percentage, ae.commission_percentage,
                       (SELECT COUNT(*) FROM referrals r JOIN tickets t ON r.ticket_id = t.ticket_id WHERE r.event_id = e.id AND r.affiliate_id = ae.affiliate_id AND t.status IN ('paid', 'used')) as sales_count,
                       (SELECT SUM(commission) FROM referrals r JOIN tickets t ON r.ticket_id = t.ticket_id WHERE r.event_id = e.id AND r.affiliate_id = ae.affiliate_id AND t.status IN ('paid', 'used')) as event_commissions
                       FROM affiliate_events ae
                       JOIN events e ON ae.event_id = e.id
                       WHERE ae.affiliate_id = ?");
$stmt->execute([$aff_id]);
$assigned_events = $stmt->fetchAll();

$page_title = 'Affiliate Dashboard';
require_once '../includes/header.php';
?>

<style>
    .affiliate-container { padding: 2rem 1rem; max-width: 1100px; margin: 0 auto; width: 100%; overflow-x: hidden; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 3rem; }
    .stat-card { background: #fff; padding: 2rem; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); text-align: center; border-left: 5px solid var(--primary-color); }
    .stat-card h3 { color: #888; font-size: 0.9rem; text-transform: uppercase; margin-bottom: 0.5rem; letter-spacing: 1px; }
    .stat-card p { font-size: 2.2rem; font-weight: bold; color: var(--secondary-color); }
    .referral-link-card { background: var(--secondary-color); color: #fff; padding: 2rem; border-radius: 15px; margin-bottom: 3rem; word-break: break-word; }
    .referral-link-card h2 { margin-bottom: 1rem; color: var(--accent-color); font-size: 1.5rem; }
    .referral-link-card code { background: rgba(255,255,255,0.1); padding: 10px 15px; border-radius: 5px; display: block; margin: 10px 0; font-size: 0.95rem; border: 1px dashed rgba(255,255,255,0.3); white-space: normal; line-height: 1.4; }
    .table-container { background: #fff; padding: 1.5rem; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .table-container h2 { margin-bottom: 1.5rem; }
    table { width: 100%; border-collapse: collapse; min-width: 600px; }
    th, td { padding: 1.2rem; text-align: left; border-bottom: 1px solid #eee; }
    .ticket-status { padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
    .status-paid { background: #e6fffa; color: #38a169; }

    @media (max-width: 768px) {
        .dashboard-header { flex-direction: column; gap: 1rem; text-align: center; align-items: center !important; margin-bottom: 1.5rem; }
        .affiliate-container { padding: 1rem 15px; }
        .stat-card { padding: 1.5rem; }
        .stat-card p { font-size: 1.8rem; }
        .referral-link-card { padding: 1.5rem; }
        .referral-link-card h2 { font-size: 1.2rem; }
        .table-container { padding: 1rem; }
    }
</style>

<div class="affiliate-container">
    <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1>Welcome, <?php echo $_SESSION['affiliate_name']; ?>!</h1>
        <a href="logout" class="btn" style="background: var(--gray-light); color: var(--secondary-color);">Logout</a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div style="background: #e6fffa; color: #2c7a7b; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid #b2f5ea;">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div style="background: #fff5f5; color: #c53030; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid #feb2b2;">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="referral-link-card">
        <h2>Your Default Referral Link</h2>
        <p>Share this link to earn commission on any ticket sold across the site:</p>
        <code><?php echo BASE_URL . 'events?ref=' . $aff_code; ?></code>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Referrals</h3>
            <p><?php echo $referral_count; ?></p>
        </div>
        <div class="stat-card">
            <h3>Lifetime Earnings</h3>
            <p><?php echo CURRENCY . ' ' . number_format($commission_sum, 2); ?></p>
        </div>
        <div class="stat-card" style="border-left-color: #d69e2e;">
            <h3>Pending Earnings</h3>
            <p><?php echo CURRENCY . ' ' . number_format($pending_earnings, 2); ?></p>
            <small style="color: #888; font-size: 0.75rem;">Withdrawals allowed after event ends</small>
        </div>
        <div class="stat-card" style="border-left-color: #38a169; height: auto;">
            <h3>Withdrawable Balance</h3>
            <p style="margin-bottom: 1rem;"><?php echo CURRENCY . ' ' . number_format($withdrawable_balance, 2); ?></p>
            <?php if ($withdrawable_balance > 0): ?>
                <form method="POST" id="withdrawalForm" onsubmit="return confirm('Are you sure you want to withdraw all your available earnings (<?php echo CURRENCY . ' ' . number_format($withdrawable_balance, 2); ?>)?');">
                    <div style="margin-bottom: 1.5rem; text-align: left;">
                        <label style="font-size: 0.75rem; font-weight: 700; color: #4a5568; display: block; margin-bottom: 10px;">Select Payment Method:</label>
                        <div style="display: flex; gap: 20px; margin-bottom: 15px;">
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer;">
                                <input type="radio" name="payment_method" value="mpesa" checked onclick="togglePaymentInputs('mpesa')"> M-Pesa Number
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer;">
                                <input type="radio" name="payment_method" value="paybill" onclick="togglePaymentInputs('paybill')"> Paybill & Account
                            </label>
                        </div>

                        <div id="mpesa_input_group">
                            <label style="font-size: 0.75rem; font-weight: 700; color: #4a5568; display: block; margin-bottom: 5px;">M-Pesa Number:</label>
                            <input type="text" name="mpesa_number" placeholder="e.g. 0712345678" style="width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.85rem;">
                        </div>

                        <div id="paybill_input_group" style="display: none;">
                            <div style="margin-bottom: 10px;">
                                <label style="font-size: 0.75rem; font-weight: 700; color: #4a5568; display: block; margin-bottom: 5px;">Paybill Number:</label>
                                <input type="text" name="paybill_number" placeholder="Enter Paybill Number" style="width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.85rem;">
                            </div>
                            <div>
                                <label style="font-size: 0.75rem; font-weight: 700; color: #4a5568; display: block; margin-bottom: 5px;">Account Number:</label>
                                <input type="text" name="account_number" placeholder="Enter Account Number" style="width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.85rem;">
                            </div>
                        </div>
                    </div>
                    <button type="submit" name="withdraw" class="btn" style="width: 100%; background: #38a169;">Withdraw All</button>
                </form>

                <script>
                function togglePaymentInputs(method) {
                    const mpesaGroup = document.getElementById('mpesa_input_group');
                    const paybillGroup = document.getElementById('paybill_input_group');
                    const mpesaInput = mpesaGroup.querySelector('input');
                    const paybillInputs = paybillGroup.querySelectorAll('input');

                    if (method === 'mpesa') {
                        mpesaGroup.style.display = 'block';
                        paybillGroup.style.display = 'none';
                        mpesaInput.required = true;
                        paybillInputs.forEach(input => input.required = false);
                    } else {
                        mpesaGroup.style.display = 'none';
                        paybillGroup.style.display = 'block';
                        mpesaInput.required = false;
                        paybillInputs.forEach(input => input.required = true);
                    }
                }
                // Initialize required fields
                window.onload = function() {
                    togglePaymentInputs('mpesa');
                };
                </script>
            <?php else: ?>
                <div style="padding: 10px; background: #f7fafc; border-radius: 8px; font-size: 0.8rem; color: #718096; margin-top: 1rem;">
                    No balance available for withdrawal yet.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="table-container" style="margin-bottom: 3rem;">
        <h2>Withdrawal History</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Details</th>
                    <th>Status</th>
                    <th>Paid Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($withdrawals): ?>
                    <?php foreach ($withdrawals as $w): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($w['request_date'])); ?></td>
                            <td style="font-weight: bold;"><?php echo CURRENCY . ' ' . number_format($w['amount'], 2); ?></td>
                            <td style="font-size: 0.8rem; color: #666;"><?php echo nl2br(htmlspecialchars($w['payment_details'])); ?></td>
                            <td>
                                <span class="ticket-status" style="background: <?php 
                                    echo $w['status'] == 'paid' ? '#e6fffa' : ($w['status'] == 'pending' ? '#fffaf0' : '#fff5f5'); ?>; 
                                    color: <?php echo $w['status'] == 'paid' ? '#38a169' : ($w['status'] == 'pending' ? '#d69e2e' : '#c53030'); ?>;">
                                    <?php echo ucfirst($w['status']); ?>
                                </span>
                            </td>
                            <td><?php echo $w['payment_date'] ? date('M d, Y', strtotime($w['payment_date'])) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center; color: #888;">No withdrawal requests yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 10px;">
            <h2 style="margin-bottom: 0;">Recent Sales Activity</h2>
            <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                <label style="font-size: 0.85rem; color: #4a5568;">Filter by Event:</label>
                <select name="event_id" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.85rem; background: #fff;">
                    <option value="">All Events</option>
                    <?php foreach ($assigned_events as $event): ?>
                        <option value="<?php echo $event['id']; ?>" <?php echo $selected_event_id == $event['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($event['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Commission</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recent_referrals): ?>
                    <?php foreach ($recent_referrals as $ref): ?>
                        <tr>
                            <td><?php echo $ref['event_title']; ?></td>
                            <td><?php echo $ref['customer_name']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($ref['created_at'])); ?></td>
                            <td style="font-weight: bold; color: #2d3748;"><?php echo CURRENCY . ' ' . number_format($ref['commission'], 2); ?></td>
                            <td><span class="ticket-status status-<?php echo $ref['ticket_status']; ?>"><?php echo ucfirst($ref['ticket_status']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center; color: #888;">No referrals recorded yet. Start sharing your link!</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
