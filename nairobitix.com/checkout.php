<?php
require_once 'includes/config.php';

$event_id = $_POST['event_id'] ?? ($_GET['id'] ?? '');
$tickets_input = $_POST['tickets'] ?? ($_GET['tickets'] ?? []);

// If tickets_input is a JSON string (from manual ref apply or redirect), decode it
if (is_string($tickets_input)) {
    $tickets_input = json_decode(stripslashes($tickets_input), true) ?: [];
}

$ref = $_POST['ref'] ?? ($_GET['ref'] ?? '');

if (!$event_id || empty($tickets_input)) {
    header('Location: ' . BASE_URL . 'events');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND status = 'active'");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: ' . BASE_URL . 'events');
    exit;
}

// Fetch affiliate discount if applicable
$discount_percentage = 0;
$affiliate_id = null;
$affiliate_name = '';
if ($ref) {
    // Check if affiliate is assigned to this specific event
    $stmt = $pdo->prepare("SELECT a.id, a.name, ae.discount_percentage as event_discount, a.discount_percentage as global_discount 
                          FROM affiliates a 
                          LEFT JOIN affiliate_events ae ON a.id = ae.affiliate_id AND ae.event_id = ?
                          WHERE a.affiliate_code = ? AND a.status = 'active'");
    $stmt->execute([$event_id, $ref]);
    $affiliate_data = $stmt->fetch();
    
    if ($affiliate_data) {
        $affiliate_id = $affiliate_data['id'];
        $affiliate_name = $affiliate_data['name'];
        // Event specific discount takes precedence over global affiliate discount
        $discount_percentage = ($affiliate_data['event_discount'] !== null) ? $affiliate_data['event_discount'] : $affiliate_data['global_discount'];
    } else {
        $ref = ''; // Invalid or unassigned affiliate for this event
    }
}

// Fetch selected ticket types and calculate total
$selected_tickets = [];
$subtotal = 0;
foreach ($tickets_input as $tt_id => $qty) {
    $qty = (int)$qty;
    if ($qty <= 0) continue;
    
    if ($tt_id == 0) {
        $name = "General Admission";
        $price = $event['price'];
    } else {
        $stmt = $pdo->prepare("SELECT * FROM ticket_types WHERE id = ? AND event_id = ?");
        $stmt->execute([$tt_id, $event_id]);
        $tt = $stmt->fetch();
        if (!$tt) continue;
        $name = $tt['name'];
        $price = $tt['price'];
    }
    
    $item_total = $price * $qty;
    $subtotal += $item_total;
    $selected_tickets[] = [
        'id' => $tt_id,
        'name' => $name,
        'price' => $price,
        'quantity' => $qty,
        'total' => $item_total
    ];
}

if (empty($selected_tickets)) {
    header('Location: ' . BASE_URL . 'events/' . $event['slug']);
    exit;
}

$discount_amount = ($subtotal * $discount_percentage) / 100;
$total_price = $subtotal - $discount_amount;

// DEBUG
file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] CHECKOUT CALCULATED: subtotal=$subtotal, discount=$discount_amount, total=$total_price\n", FILE_APPEND);

$page_title = 'Checkout - ' . $event['title'];
require_once 'includes/header.php';
?>

<div class="container" style="max-width: 1000px; margin: 4rem auto; padding: 0 1.5rem;">
    <h1 style="margin-bottom: 3rem; font-weight: 800; text-align: center;">Secure Checkout</h1>

    <?php if ($affiliate_id): ?>
        <div style="background: #e6fffa; border: 1px solid #38a169; color: #2d3748; padding: 1rem 1.5rem; border-radius: 12px; margin-bottom: 2rem; display: flex; align-items: center; gap: 15px;">
            <div style="background: #38a169; color: #fff; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i class="fa fa-percent"></i>
            </div>
            <div>
                <h4 style="margin: 0; color: #276749;">Affiliate Discount Applied!</h4>
                <p style="margin: 0; font-size: 0.9rem;">You're getting a <strong><?php echo (float)$discount_percentage; ?>% discount</strong> thanks to <strong><?php echo htmlspecialchars($affiliate_name); ?></strong>.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div style="background: #fff5f5; color: #e53e3e; padding: 1.2rem; border-radius: 12px; margin-bottom: 2rem; border-left: 5px solid #e53e3e; box-shadow: var(--shadow); font-weight: 600;">
            <i class="fa fa-circle-exclamation" style="margin-right: 10px;"></i>
            <?php 
            switch($_GET['error']) {
                case 'mpesa_auth_failed': 
                    echo "M-Pesa authentication failed. Please check your API credentials or try again.";
                    break;

                case 'mpesa_init_failed': 
                    // Log the M-Pesa API response if available
                    if (isset($_SESSION['mpesa_response'])) {
                        $log_dir = __DIR__.'/logs';
                        if (!is_dir($log_dir)) mkdir($log_dir, 0777, true);
                        file_put_contents($log_dir.'/mpesa_error.log', "[".date('Y-m-d H:i:s')."]\n".print_r($_SESSION['mpesa_response'], true)."\n\n", FILE_APPEND);
                        // Optional: show API reason
                        $mpesa_message = $_SESSION['mpesa_response']['errorMessage'] ?? 'Please check your phone and try again.';
                    } else {
                        $mpesa_message = 'Please check your phone and try again.';
                    }
                    echo "Payment failed: " . htmlspecialchars($mpesa_message);
                    break;

                default: 
                    echo "Something went wrong with the payment process. Please try again.";
            }
            ?>
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 2rem;">
        <div class="user-details">
            <div class="card" style="padding: 2rem;">
                <h3 style="margin-bottom: 2rem; font-weight: 700; border-bottom: 2px solid #f0f0f0; padding-bottom: 1rem;">
                    <i class="fa fa-user-circle" style="color: var(--primary-color);"></i> Customer Info
                </h3>
                <form action="<?php echo BASE_URL; ?>process-payment" method="POST" id="checkout-form">
                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                    <input type="hidden" name="tickets" value='<?php echo json_encode($tickets_input); ?>'>
                    <input type="hidden" name="ref" value="<?php echo $ref; ?>">
                    
                    <?php if (!$affiliate_id): ?>
                        <div style="margin-bottom: 2rem; background: #f8fafc; padding: 1.5rem; border-radius: 12px; border: 1px solid #e2e8f0;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 700; font-size: 0.9rem; color: #475569;">Have an Affiliate Code?</label>
                            <div style="display: flex; gap: 10px;">
                                <input type="text" id="manual_ref" placeholder="Enter code" style="flex: 1; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;">
                                <button type="button" onclick="applyCode()" class="btn" style="background: #475569; color: #fff; padding: 10px 20px; font-size: 0.9rem;">Apply</button>
                            </div>
                        </div>
                        <script>
                        function applyCode() {
                            const code = document.getElementById('manual_ref').value;
                            if (code) {
                                // For simplicity, let's add a hidden ref and resubmit the form to CURRENT page.
                                const form = document.createElement('form');
                                form.method = 'POST';
                                form.action = window.location.href.split('?')[0] + '?ref=' + code;
                                
                                const eventInput = document.createElement('input');
                                eventInput.type = 'hidden';
                                eventInput.name = 'event_id';
                                eventInput.value = '<?php echo $event_id; ?>';
                                form.appendChild(eventInput);
                                
                                const ticketsInput = document.createElement('input');
                                ticketsInput.type = 'hidden';
                                ticketsInput.name = 'tickets';
                                // We pass the JSON string here as well
                                ticketsInput.value = '<?php echo addslashes(json_encode($tickets_input)); ?>';
                                form.appendChild(ticketsInput);
                                
                                document.body.appendChild(form);
                                form.submit();
                            }
                        }
                        </script>
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" placeholder="Enter your full name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="you@nairobitix.com" required>
                    </div>
                    
                    <div class="form-group">
                        <label>M-Pesa Phone Number</label>
                        <input type="tel" name="phone" placeholder="254712345678" required pattern="^(2547|2541)[0-9]{8}$">
                        <small style="color: #888; display: block; margin-top: 5px;">Must start with 254 (e.g. 254712345678)</small>
                    </div>

                    <div class="form-group">
                        <label>Select Payment Method</label>
                        <div class="payment-methods">
                            <label class="payment-method-item active">
                                <input type="radio" name="payment_method" value="mpesa" checked onchange="updatePaymentUI(this)">
                                <i class="fa-solid fa-mobile-screen-button"></i> M-Pesa
                            </label>
                            <label class="payment-method-item">
                                <input type="radio" name="payment_method" value="card" disabled onchange="updatePaymentUI(this)">
                                <i class="fa-solid fa-credit-card"></i> Card <br><small style="font-size: 0.65rem; color: #888;">(Coming Soon)</small>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 20px; font-size: 1.2rem; margin-top: 1rem; border-radius: 12px; box-shadow: 0 10px 20px rgba(200, 16, 46, 0.2);">
                        Pay <?php echo CURRENCY . ' ' . number_format($total_price, 0); ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="order-summary">
            <div class="card" style="padding: 2rem; position: sticky; top: 100px;">
                <h3 style="margin-bottom: 2rem; font-weight: 700; border-bottom: 2px solid #f0f0f0; padding-bottom: 1rem;">
                    <i class="fa fa-shopping-basket" style="color: var(--primary-color);"></i> Order Summary
                </h3>
                <div style="display: flex; gap: 1.5rem; margin-bottom: 2rem; align-items: flex-start;">
                    <img src="<?php echo BASE_URL . 'uploads/events/' . $event['main_image']; ?>" style="width: 100px; height: 120px; object-fit: cover; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <div style="flex: 1;">
                        <h4 style="margin: 0 0 12px; font-size: 1.1rem;"><?php echo htmlspecialchars($event['title']); ?></h4>
                        
                        <?php foreach ($selected_tickets as $t): ?>
                            <div style="margin-bottom: 10px; font-size: 0.85rem; border-bottom: 1px solid #f9f9f9; padding-bottom: 5px;">
                                <div style="display: flex; justify-content: space-between; font-weight: 700;">
                                    <span><?php echo $t['quantity']; ?>x <?php echo htmlspecialchars($t['name']); ?></span>
                                    <span><?php echo CURRENCY . ' ' . number_format($t['total'], 0); ?></span>
                                </div>
                                <small style="color: #888;"><?php echo CURRENCY . ' ' . number_format($t['price'], 0); ?> each</small>
                            </div>
                        <?php endforeach; ?>
                        
                        <a href="events/<?php echo $event['slug']; ?>" style="display: block; font-size: 0.75rem; color: var(--primary-color); text-decoration: none; font-weight: 700; margin-top: 10px;"><i class="fa fa-edit"></i> Edit Tickets</a>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; color: #666; font-weight: 600;">
                    <span>Subtotal</span>
                    <span><?php echo CURRENCY . ' ' . number_format($subtotal, 0); ?></span>
                </div>

                <?php if ($discount_amount > 0): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; color: #28a745; font-weight: 600;">
                        <span>Discount (<?php echo (float)$discount_percentage; ?>% off)</span>
                        <span>- <?php echo CURRENCY . ' ' . number_format($discount_amount, 0); ?></span>
                    </div>
                <?php endif; ?>

                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; color: #666; font-weight: 600;">
                    <span>Service Fee</span>
                    <span style="color: #28a745;">FREE</span>
                </div>
                <hr style="margin: 1.5rem 0; border: 0; border-top: 2px dashed #eee;">
                <div style="display: flex; justify-content: space-between; font-weight: 900; font-size: 1.6rem; align-items: baseline;">
                    <span>Total</span>
                    <span style="color: var(--primary-color);"><?php echo CURRENCY . ' ' . number_format($total_price, 0); ?></span>
                </div>
                
                <div style="margin-top: 2rem; background: #fffbf2; padding: 1.2rem; border-radius: 12px; border: 1px solid #ffeeba; font-size: 0.85rem; color: #856404; display: flex; gap: 10px;">
                    <i class="fa fa-info-circle" style="margin-top: 3px;"></i>
                    <span>Tickets are non-refundable once payment is completed. They will be sent to your email immediately.</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updatePaymentUI(radio) {
    document.querySelectorAll('.payment-method-item').forEach(i => i.classList.remove('active'));
    radio.parentElement.classList.add('active');
}
</script>

<?php require_once 'includes/footer.php'; ?>