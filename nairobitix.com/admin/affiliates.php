<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'admin/login');
    exit;
}

// Auto-Repair Tables if they don't exist
try {
    $pdo->query("SELECT 1 FROM affiliate_events LIMIT 1");
} catch (PDOException $e) {
    if ($e->getCode() == '42S02') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS affiliate_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            affiliate_id INT,
            event_id INT,
            commission_percentage DECIMAL(5,2) DEFAULT 10.00,
            discount_percentage DECIMAL(5,2) DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY(affiliate_id, event_id),
            FOREIGN KEY (affiliate_id) REFERENCES affiliates(id) ON DELETE CASCADE,
            FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
        )");
        // Also ensure affiliates has discount_percentage
        try {
            $pdo->exec("ALTER TABLE affiliates ADD COLUMN discount_percentage DECIMAL(5,2) DEFAULT 0.00");
        } catch (PDOException $ex) {} // Ignore if column exists
    }
}

// Handle Status Change
if (isset($_GET['status']) && isset($_GET['id'])) {
    $status = $_GET['status'];
    $id = $_GET['id'];
    $stmt = $pdo->prepare("UPDATE affiliates SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    header('Location: ' . BASE_URL . 'admin/affiliates');
    exit;
}

// Handle Payment Confirmation
if (isset($_POST['confirm_payment'])) {
    $withdrawal_id = $_POST['withdrawal_id'];
    $aff_id = $_POST['affiliate_id'];
    
    try {
        $pdo->beginTransaction();
        
        // Update withdrawal status
        $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'paid', payment_date = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$withdrawal_id]);
        
        // Update referrals to paid
        $stmt = $pdo->prepare("UPDATE referrals SET payout_status = 'paid' WHERE affiliate_id = ? AND payout_status = 'pending'");
        $stmt->execute([$aff_id]);
        
        $pdo->commit();

        // Notify Affiliate
        require_once '../includes/mail.php';
        $stmt = $pdo->prepare("SELECT amount, request_date FROM withdrawals WHERE id = ?");
        $stmt->execute([$withdrawal_id]);
        $w_data = $stmt->fetch();
        
        $stmt = $pdo->prepare("SELECT email, name FROM affiliates WHERE id = ?");
        $stmt->execute([$aff_id]);
        $aff_data = $stmt->fetch();

        if ($w_data && $aff_data) {
            $to = $aff_data['email'];
            $subject = "Payment Confirmed - " . SITE_NAME;
            $amount_formatted = CURRENCY . " " . number_format($w_data['amount'], 2);
            $message = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; color: #333;'>
                    <div style='background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
                        <h1 style='color: #38a169; margin-top: 0;'>Payment Sent!</h1>
                        <p>Hello <strong>" . htmlspecialchars($aff_data['name']) . "</strong>,</p>
                        <p>We are pleased to inform you that your withdrawal request for <strong>$amount_formatted</strong> has been confirmed and paid.</p>
                        
                        <div style='margin: 20px 0; border-top: 1px solid #eee; border-bottom: 1px solid #eee; padding: 20px 0;'>
                            <p style='margin: 5px 0;'><strong>Paid Amount:</strong> $amount_formatted</p>
                            <p style='margin: 5px 0;'><strong>Status:</strong> Paid</p>
                            <p style='margin: 5px 0;'><strong>Payment Date:</strong> " . date('M d, Y') . "</p>
                        </div>

                        <p>The funds should reflect in your account according to your payment provider's processing times.</p>
                        <p>Keep up the great work!</p>
                    </div>
                    <p style='text-align: center; color: #999; font-size: 0.8rem; margin-top: 20px;'>&copy; " . date('Y') . " NairobiTix. All rights reserved.</p>
                </div>
            ";
            sendEmail($to, $subject, $message);
        }

        $_SESSION['success'] = "Payment confirmed and notification sent!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Failed to confirm payment: " . $e->getMessage();
    }
    header('Location: ' . BASE_URL . 'admin/affiliates');
    exit;
}

// Handle Global Discount Update
if (isset($_POST['update_global_discount'])) {
    $id = $_POST['affiliate_id'];
    $discount = $_POST['discount_percentage'];
    $stmt = $pdo->prepare("UPDATE affiliates SET discount_percentage = ? WHERE id = ?");
    $stmt->execute([$discount, $id]);
    header('Location: ' . BASE_URL . 'admin/affiliates');
    exit;
}

// Handle Event Assignment
if (isset($_POST['assign_event'])) {
    $aff_id = $_POST['affiliate_id'];
    $event_id = $_POST['event_id'];
    $commission = $_POST['commission_percentage'];
    $discount = $_POST['discount_percentage'];
    
    $stmt = $pdo->prepare("INSERT INTO affiliate_events (affiliate_id, event_id, commission_percentage, discount_percentage) 
                          VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE 
                          commission_percentage = VALUES(commission_percentage), 
                          discount_percentage = VALUES(discount_percentage)");
    $stmt->execute([$aff_id, $event_id, $commission, $discount]);
    header('Location: ' . BASE_URL . 'admin/affiliates');
    exit;
}

// Fetch all events for the assignment dropdown
$events = $pdo->query("SELECT id, title FROM events WHERE status = 'active' ORDER BY title ASC")->fetchAll();

// Fetch all affiliates with stats and assignments
$affiliates = $pdo->query("SELECT a.*, 
                          (SELECT COUNT(*) FROM referrals r JOIN tickets t ON r.ticket_id = t.ticket_id WHERE r.affiliate_id = a.id AND t.status IN ('paid', 'used')) as total_referrals,
                          (SELECT SUM(commission) FROM referrals r JOIN tickets t ON r.ticket_id = t.ticket_id WHERE r.affiliate_id = a.id AND t.status IN ('paid', 'used')) as total_commissions,
                          (SELECT SUM(r.commission) FROM referrals r JOIN tickets t ON r.ticket_id = t.ticket_id JOIN events e ON r.event_id = e.id WHERE r.affiliate_id = a.id AND t.status IN ('paid', 'used') AND r.payout_status = 'unpaid' AND e.event_date < NOW()) as withdrawable_balance,
                          (SELECT SUM(r.commission) FROM referrals r JOIN tickets t ON r.ticket_id = t.ticket_id JOIN events e ON r.event_id = e.id WHERE r.affiliate_id = a.id AND t.status IN ('paid', 'used') AND r.payout_status = 'unpaid' AND e.event_date >= NOW()) as pending_earnings,
                          (SELECT SUM(amount) FROM withdrawals w WHERE w.affiliate_id = a.id AND w.status = 'pending') as pending_withdrawal_sum
                          FROM affiliates a 
                          ORDER BY a.created_at DESC")->fetchAll();

// Fetch all pending withdrawals for the overview
$pending_withdrawals = $pdo->query("SELECT w.*, a.name, a.email FROM withdrawals w JOIN affiliates a ON w.affiliate_id = a.id WHERE w.status = 'pending' ORDER BY w.request_date ASC")->fetchAll();

include_once 'includes/header.php';
?>

<style>
    .performance-stat {
        font-size: 0.9rem;
    }
    .earned-stat {
        font-size: 0.8rem;
        color: #38a169;
        font-weight: 600;
    }
    .affiliate-meta {
        font-size: 0.8rem;
        color: #888;
    }
    .referral-code {
        background: #f0f0f0;
        padding: 5px 10px;
        border-radius: 4px;
        font-weight: bold;
        color: var(--secondary-color);
        font-family: monospace;
    }

    @media (max-width: 768px) {
        .responsive-table {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .section-title h2 {
            font-size: 1.5rem !important;
        }
    }
</style>

<div class="section-title">
    <h2 style="font-size: 1.8rem; font-weight: 800;">Manage Affiliates</h2>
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

<?php if ($pending_withdrawals): ?>
<div class="card" style="margin-bottom: 2rem; border: 2px solid #38a169;">
    <h3 style="margin-bottom: 1rem; color: #38a169;"><i class="fa fa-money-bill-wave"></i> Pending Withdrawal Requests</h3>
    <div class="responsive-table">
        <table>
            <thead>
                <tr>
                    <th>Affiliate</th>
                    <th>Amount</th>
                    <th>Payment Details</th>
                    <th>Requested On</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending_withdrawals as $pw): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($pw['name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($pw['email']); ?></small>
                        </td>
                        <td style="font-weight: 800; font-size: 1.1rem;"><?php echo CURRENCY . ' ' . number_format($pw['amount'], 2); ?></td>
                        <td>
                            <div style="background: #f8fafc; padding: 10px; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.85rem; max-width: 250px;">
                                <?php echo nl2br(htmlspecialchars($pw['payment_details'] ?: 'No details provided')); ?>
                            </div>
                        </td>
                        <td><?php echo date('M d, Y H:i', strtotime($pw['request_date'])); ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Confirm that you have paid this affiliate?')">
                                <input type="hidden" name="withdrawal_id" value="<?php echo $pw['id']; ?>">
                                <input type="hidden" name="affiliate_id" value="<?php echo $pw['affiliate_id']; ?>">
                                <button type="submit" name="confirm_payment" class="btn" style="background: #38a169; color: #fff;">Confirm Payment</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="responsive-table">
        <table>
            <thead>
                <tr>
                    <th>Affiliate Info</th>
                    <th>Referral Code</th>
                    <th>Discount</th>
                    <th>Assigned Events</th>
                    <th>Earnings</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($affiliates as $aff): 
                    $stmt = $pdo->prepare("SELECT ae.*, e.title FROM affiliate_events ae JOIN events e ON ae.event_id = e.id WHERE ae.affiliate_id = ?");
                    $stmt->execute([$aff['id']]);
                    $assignments = $stmt->fetchAll();
                ?>
                    <tr>
                        <td>
                            <div style="font-weight: 700;"><?php echo htmlspecialchars($aff['name']); ?></div>
                            <div class="affiliate-meta"><?php echo htmlspecialchars($aff['email']); ?></div>
                            <div class="affiliate-meta" style="margin-top: 5px;">Joined: <?php echo date('M d, Y', strtotime($aff['created_at'])); ?></div>
                        </td>
                        <td><code class="referral-code"><?php echo $aff['affiliate_code']; ?></code></td>
                        <td>
                            <form method="POST" style="display: flex; gap: 5px; align-items: center;">
                                <input type="hidden" name="affiliate_id" value="<?php echo $aff['id']; ?>">
                                <input type="number" name="discount_percentage" step="0.01" value="<?php echo $aff['discount_percentage']; ?>" style="width: 60px; padding: 4px; border-radius: 4px; border: 1px solid #ddd;">
                                <button type="submit" name="update_global_discount" class="btn" style="padding: 4px 8px; background: #eee; font-size: 0.7rem;">Set %</button>
                            </form>
                            <small style="color: #888;">Global default</small>
                        </td>
                        <td>
                            <div style="max-width: 250px;">
                                <?php if ($assignments): ?>
                                    <?php foreach ($assignments as $as): ?>
                                        <div style="font-size: 0.75rem; background: #f8fafc; padding: 4px 8px; border-radius: 4px; margin-bottom: 4px; border: 1px solid #e2e8f0;">
                                            <strong><?php echo htmlspecialchars($as['title']); ?></strong><br>
                                            Disc: <?php echo (float)$as['discount_percentage']; ?>% | Comm: <?php echo (float)$as['commission_percentage']; ?>%
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span style="color: #ccc; font-size: 0.8rem;">No events assigned</span>
                                <?php endif; ?>
                                <button onclick="openAssignModal(<?php echo $aff['id']; ?>, '<?php echo addslashes($aff['name']); ?>')" class="btn" style="padding: 4px 8px; background: var(--primary-color); color: #fff; font-size: 0.7rem; margin-top: 5px;">+ Assign Event</button>
                            </div>
                        </td>
                        <td>
                            <div class="performance-stat">
                                Sales: <strong><?php echo $aff['total_referrals']; ?></strong>
                            </div>
                            <div class="earned-stat">
                                Lifetime: <?php echo CURRENCY . ' ' . number_format($aff['total_commissions'] ?: 0, 2); ?>
                            </div>
                            <div style="font-size: 0.8rem; color: #666; margin-top: 5px;">
                                Withdrawable: <strong><?php echo CURRENCY . ' ' . number_format($aff['withdrawable_balance'] ?: 0, 2); ?></strong>
                            </div>
                            <div style="font-size: 0.8rem; color: #d69e2e; margin-top: 2px;">
                                Pending: <?php echo CURRENCY . ' ' . number_format($aff['pending_earnings'] ?: 0, 2); ?>
                            </div>
                            <?php if ($aff['pending_withdrawal_sum'] > 0): ?>
                                <div style="font-size: 0.75rem; background: #fffaf0; color: #b7791f; padding: 2px 5px; border-radius: 3px; margin-top: 5px; border: 1px solid #fbd38d;">
                                    Pending Payout: <strong><?php echo CURRENCY . ' ' . number_format($aff['pending_withdrawal_sum'], 2); ?></strong>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><span class="status status-<?php echo $aff['status'] === 'active' ? 'paid' : 'pending'; ?>"><?php echo ucfirst($aff['status']); ?></span></td>
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 5px;">
                                <?php if ($aff['status'] === 'active'): ?>
                                    <a href="?status=blocked&id=<?php echo $aff['id']; ?>" class="btn" style="padding: 5px 10px; background: #fee; color: #c00; font-size: 0.75rem; text-align: center;" onclick="return confirm('Block this affiliate?')">Block</a>
                                <?php else: ?>
                                    <a href="?status=active&id=<?php echo $aff['id']; ?>" class="btn" style="padding: 5px 10px; background: #e6fffa; color: #38a169; font-size: 0.75rem; text-align: center;">Activate</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($affiliates)): ?>
                    <tr><td colspan="6" style="text-align: center; padding: 3rem; color: #888;">No affiliates found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

<!-- Event Assignment Modal -->
<div id="assignModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#fff; padding:2rem; border-radius:12px; width:90%; max-width:400px; position:relative;">
        <h3 style="margin-bottom:1.5rem;">Assign Event to <span id="aff_name_display"></span></h3>
        <form method="POST">
            <input type="hidden" name="affiliate_id" id="modal_aff_id">
            <div class="form-group" style="margin-bottom:1rem;">
                <label>Select Event</label>
                <select name="event_id" required style="width:100%; padding:8px; border-radius:4px; border:1px solid #ddd;">
                    <?php foreach ($events as $ev): ?>
                        <option value="<?php echo $ev['id']; ?>"><?php echo htmlspecialchars($ev['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:1rem;">
                <label>Buyer Discount %</label>
                <input type="number" name="discount_percentage" step="0.01" value="0" required style="width:100%; padding:8px; border-radius:4px; border:1px solid #ddd;">
            </div>
            <div class="form-group" style="margin-bottom:1.5rem;">
                <label>Affiliate Commission %</label>
                <input type="number" name="commission_percentage" step="0.01" value="10" required style="width:100%; padding:8px; border-radius:4px; border:1px solid #ddd;">
            </div>
            <div style="display:flex; gap:10px;">
                <button type="submit" name="assign_event" class="btn" style="flex:1; background:var(--primary-color); color:#fff; padding:10px;">Save Assignment</button>
                <button type="button" onclick="closeAssignModal()" class="btn" style="flex:1; background:#eee; padding:10px;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAssignModal(id, name) {
    document.getElementById('modal_aff_id').value = id;
    document.getElementById('aff_name_display').innerText = name;
    document.getElementById('assignModal').style.display = 'flex';
}
function closeAssignModal() {
    document.getElementById('assignModal').style.display = 'none';
}
// Close on outside click
window.onclick = function(event) {
    let modal = document.getElementById('assignModal');
    if (event.target == modal) closeAssignModal();
}
</script>
