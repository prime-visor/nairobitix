<?php
require_once 'includes/config.php';

$order = $_SESSION['last_order'] ?? null;

if (!$order) {
    header('Location: ' . BASE_URL);
    exit;
}

$is_pending = ($order['status'] === 'pending');
$page_title = $is_pending ? 'Waiting for Payment' : 'Payment Successful';
require_once 'includes/header.php';
?>

<div class="container" style="max-width: 700px; margin: 5rem auto; text-align: center; padding: 0 1rem;">
    <!-- SUCCESS VIEW -->
    <div id="success-view" style="<?php echo !$is_pending ? 'display: block;' : 'display: none;'; ?> background: #fff; padding: 3rem; border-radius: 15px; box-shadow: 0 4px 30px rgba(0,0,0,0.1);">
        <div style="width: 80px; height: 80px; background: #4CAF50; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 2rem; font-size: 2.5rem;">
            <i class="fa fa-check"></i>
        </div>
        <h1 style="margin-bottom: 1rem;">Payment Successful!</h1>
        <p style="color: #666; margin-bottom: 2rem;">
            Thank you, <?php echo htmlspecialchars($order['full_name']); ?>! Your tickets for <strong><?php echo htmlspecialchars($order['event_title']); ?></strong> have been generated successfully.
        </p>

        <div style="background: #f9f9f9; padding: 2rem; border-radius: 10px; margin-bottom: 2rem; text-align: left;">
            <p style="margin-bottom: 0.5rem;"><strong>Transaction ID:</strong> <span id="success-tid"><?php echo $order['transaction_id']; ?></span></p>
            <p style="margin-bottom: 0.5rem;"><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
            <p style="margin-bottom: 0.5rem;"><strong>Tickets Purchased:</strong> <?php echo count($order['ticket_ids']); ?></p>
        </div>

        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
            <?php foreach ($order['ticket_ids'] as $ticket_id): ?>
                <a href="<?php echo BASE_URL; ?>download-ticket?id=<?php echo $ticket_id; ?>" class="btn btn-primary" style="display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-download"></i> Download Ticket <?php echo $ticket_id; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div style="margin-top: 2rem;">
            <p style="font-size: 0.9rem; color: #888;">
                A copy of your ticket(s) has been sent to your email address. If you don't receive it within 5 minutes, please check your spam folder.
            </p>
        </div>

        <div style="margin-top: 3rem;">
            <a href="<?php echo BASE_URL; ?>" style="color: var(--primary-color); text-decoration: none; font-weight: bold;">
                <i class="fa fa-arrow-left"></i> Return to Home
            </a>
        </div>
    </div>

    <!-- PENDING VIEW -->
    <div id="pending-view" style="<?php echo $is_pending ? 'display: block;' : 'display: none;'; ?> background: #fff; padding: 3rem; border-radius: 15px; box-shadow: 0 4px 30px rgba(0,0,0,0.1);">
        <div style="width: 80px; height: 80px; border: 5px solid #f3f3f3; border-top: 5px solid var(--primary-color); border-radius: 50%; margin: 0 auto 2rem; animation: spin 1s linear infinite;"></div>
        <style>@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }</style>
        
        <h1 style="margin-bottom: 1rem;">Waiting for Payment...</h1>
        <p style="color: #666; margin-bottom: 2rem; line-height: 1.6;">
            Please check your phone and enter your M-Pesa PIN to complete the payment of <strong><?php echo CURRENCY . ' ' . number_format($order['total_amount'], 0); ?></strong>.
        </p>

        <div style="background: #fff8e1; border: 1px solid #ffe082; padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem; text-align: left; display: flex; gap: 15px; align-items: center;">
            <i class="fa fa-info-circle" style="color: #f57c00; font-size: 1.5rem;"></i>
            <p style="margin: 0; font-size: 0.9rem; color: #5d4037;">
                Once you enter the PIN, this page will automatically update. <strong>Do not close or refresh this page.</strong>
            </p>
        </div>

        <p style="font-size: 0.85rem; color: #888;">Transaction ID: <?php echo $order['transaction_id']; ?></p>
    </div>

    <!-- FAILURE VIEW -->
    <div id="failure-view" style="display: none; background: #fff; padding: 3rem; border-radius: 15px; box-shadow: 0 4px 30px rgba(0,0,0,0.1);">
        <div style="width: 80px; height: 80px; background: #f44336; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 2rem; font-size: 2.5rem;">
            <i class="fa fa-times"></i>
        </div>
        <h1 style="margin-bottom: 1rem;">Payment Failed</h1>
        <p id="fail-reason" style="color: #666; margin-bottom: 2rem;">The payment was cancelled or failed. Please try again.</p>
        
        <div style="display: flex; gap: 15px; justify-content: center;">
            <a href="<?php echo BASE_URL; ?>checkout?id=<?php echo $_SESSION['last_order_event_id'] ?? ''; ?>" class="btn btn-primary">Try Again</a>
            <a href="<?php echo BASE_URL; ?>" class="btn" style="background: #eee;">Return Home</a>
        </div>
    </div>
</div>

<?php if ($is_pending): ?>
<script>
let checkCount = 0;
const maxChecks = 40; // ~2 minutes
const transactionId = '<?php echo $order['transaction_id']; ?>';

function checkStatus() {
    if (checkCount >= maxChecks) {
        document.getElementById('pending-view').style.display = 'none';
        document.getElementById('failure-view').style.display = 'block';
        document.getElementById('fail-reason').innerText = 'Payment timeout. If you paid and did not get a ticket, please contact support.';
        return;
    }

    checkCount++;
    fetch('<?php echo BASE_URL; ?>check-payment-status?id=' + transactionId)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'paid') {
                // Success!
                document.getElementById('pending-view').style.display = 'none';
                document.getElementById('success-view').style.display = 'block';
                // Reload to refresh the session and ticket links if needed, 
                // but we can also just let the user download from the currently generated links
                location.reload(); 
            } else if (data.status === 'failed') {
                document.getElementById('pending-view').style.display = 'none';
                document.getElementById('failure-view').style.display = 'block';
            } else {
                // Keep checking
                setTimeout(checkStatus, 3000);
            }
        })
        .catch(err => {
            console.error('Error checking status:', err);
            setTimeout(checkStatus, 5000);
        });
}

document.addEventListener('DOMContentLoaded', checkStatus);
</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
