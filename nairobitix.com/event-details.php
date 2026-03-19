<?php
require_once 'includes/config.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) {
    header('Location: ' . BASE_URL . 'events');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM events WHERE slug = ? AND status = 'active'");
$stmt->execute([$slug]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: ' . BASE_URL . 'events');
    exit;
}

// Check if event is approved. If not, only admin or the organizer can view.
$can_view_pending = false;
if ($event['is_approved'] == 0) {
    $is_admin = isset($_SESSION['admin_logged_in']);
    $is_organizer = isset($_SESSION['organizer_logged_in']) && $_SESSION['organizer_id'] == $event['organizer_id'];
    
    if ($is_admin || $is_organizer) {
        $can_view_pending = true;
    } else {
        // User is not authorized to see pending event
        $page_title = 'Awaiting Approval';
        require_once 'includes/header.php';
        echo '<div class="container" style="padding: 100px 20px; text-align: center;">
                <div style="background: #fff; padding: 50px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 600px; margin: 0 auto;">
                    <i class="fa fa-clock" style="font-size: 4rem; color: #d97706; margin-bottom: 20px;"></i>
                    <h1 style="font-weight: 800; margin-bottom: 10px;">Awaiting Approval</h1>
                    <p style="color: #666; font-size: 1.1rem;">This event has been submitted and is currently waiting for administrator approval. Please check back later.</p>
                    <a href="'.BASE_URL.'" class="btn btn-primary" style="margin-top: 30px;">Back to Home</a>
                </div>
              </div>';
        require_once 'includes/footer.php';
        exit;
    }
}

// Fetch ticket types
$stmt = $pdo->prepare("SELECT * FROM ticket_types WHERE event_id = ? ORDER BY price ASC");
$stmt->execute([$event['id']]);
$ticket_types = $stmt->fetchAll();

$min_price = $event['price'];
if (!empty($ticket_types)) {
    $min_price = $ticket_types[0]['price'];
}

// Fetch additional images
$stmt = $pdo->prepare("SELECT image_path FROM event_images WHERE event_id = ?");
$stmt->execute([$event['id']]);
$gallery = $stmt->fetchAll();

$page_title = $event['title'];
$meta_description = substr(strip_tags($event['description']), 0, 160);
require_once 'includes/header.php';
?>

<div class="relative overflow-hidden">
    <div class="absolute inset-0 opacity-60 pointer-events-none" style="background: radial-gradient(circle at 858px 474px, rgba(124, 58, 237, 0.125) 0%, transparent 70%); mix-blend-mode: overlay; z-index: -1;"></div>

    <!-- Schema.org Event Markup -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Event",
  "name": "<?php echo addslashes($event['title']); ?>",
  "startDate": "<?php echo date('c', strtotime($event['event_date'])); ?>",
  "eventStatus": "https://schema.org/EventScheduled",
  "eventAttendanceMode": "https://schema.org/OfflineEventAttendanceMode",
  "location": {
    "@type": "Place",
    "name": "<?php echo addslashes($event['location']); ?>",
    "address": {
      "@type": "PostalAddress",
      "addressLocality": "Nairobi",
      "addressCountry": "KE"
    }
  },
  "image": [
    "<?php echo BASE_URL . 'uploads/events/' . $event['main_image']; ?>"
  ],
  "description": "<?php echo addslashes(strip_tags($event['description'])); ?>",
  "offers": {
    "@type": "Offer",
    "url": "<?php echo BASE_URL . 'events/' . $event['slug']; ?>",
    "price": "<?php echo $min_price; ?>",
    "priceCurrency": "KES",
    "availability": "https://schema.org/InStock",
    "validFrom": "<?php echo date('Y-m-d'); ?>"
  }
}
</script>

<style>
    .ticket-type-card {
        border: 2px solid #eee;
        border-radius: 15px;
        padding: 1rem 1.5rem;
        margin-bottom: 1rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #fff;
        box-shadow: 0 4px 6px rgba(0,0,0,0.02);
        transition: all 0.3s ease;
    }
    .ticket-type-card:hover { 
        border-color: #f0f0f0;
    }
    .ticket-type-info h4 { margin: 0 0 5px; font-weight: 800; color: var(--secondary-color); font-size: 1.1rem; }
    .ticket-type-info p { margin: 0; font-size: 0.85rem; color: #888; font-weight: 500; }
    .ticket-type-price { font-weight: 900; color: var(--primary-color); font-size: 1.1rem; margin-right: 1.5rem; flex-shrink: 0; }
    .qty-input-container { display: flex; align-items: center; gap: 10px; background: #f8f9fa; padding: 5px 10px; border-radius: 10px; border: 1px solid #eee; }
    .qty-btn { background: none; border: none; color: var(--primary-color); font-weight: 800; font-size: 1.2rem; cursor: pointer; padding: 0 5px; }
    .qty-number { width: 30px; text-align: center; border: none; background: none; font-weight: 700; font-size: 1rem; pointer-events: none; }
</style>

<div class="event-details-container">
    <?php if ($can_view_pending): ?>
        <div style="background: #fffbeb; border: 1px solid #fef3c7; color: #92400e; padding: 1rem 2rem; border-radius: 12px; margin-bottom: 2rem; display: flex; align-items: center; gap: 15px; font-weight: 700;">
            <i class="fa fa-triangle-exclamation" style="font-size: 1.5rem;"></i>
            <span>PREVIEW MODE: This event is currently PENDING ADMIN APPROVAL and is not yet visible to the public.</span>
        </div>
    <?php endif; ?>
    <div class="event-gallery">
        <div class="swiper">
            <div class="swiper-wrapper">
                <div class="swiper-slide">
                    <img src="<?php echo BASE_URL . 'uploads/events/' . $event['main_image']; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" style="width: 100%; height: 100%; object-fit: contain; background: #000;">
                </div>
                <?php foreach ($gallery as $img): ?>
                    <div class="swiper-slide">
                        <img src="<?php echo BASE_URL . 'uploads/events/' . $img['image_path']; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" style="width: 100%; height: 100%; object-fit: contain; background: #000;">
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($gallery) > 0): ?>
                <div class="swiper-pagination"></div>
                <div class="swiper-button-prev"></div>
                <div class="swiper-button-next"></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="event-details-grid">
        <div class="event-content">
            <div class="event-description">
                <h1 style="font-size: 2.5rem; font-weight: 800; line-height: 1.2; margin-bottom: 1.5rem;"><?php echo htmlspecialchars($event['title']); ?></h1>
                <div style="margin: 1rem 0; display: flex; flex-wrap: wrap; gap: 2rem; color: var(--text-muted); font-weight: 600;">
                    <span><i class="fa-regular fa-calendar" style="color: var(--primary-color);"></i> <?php echo date('D, M d, Y \a\t H:i', strtotime($event['event_date'])); ?></span>
                    <span><i class="fa-solid fa-location-dot" style="color: var(--primary-color);"></i> <?php echo htmlspecialchars($event['location']); ?></span>
                </div>
                <hr style="margin: 2rem 0; border: 0; border-top: 1px solid var(--gray-border);">
                <div class="content" style="font-size: 1.1rem; color: #444;">
                    <?php echo nl2br($event['description']); ?>
                </div>
            </div>
        </div>

        <div class="event-sidebar">
            <div class="booking-card">
                <h2 style="margin-bottom: 1.5rem; font-weight: 700;">Select Ticket Type</h2>
                
                <form action="<?php echo BASE_URL; ?>checkout" method="POST" id="booking-form">
                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                    <?php if (isset($_GET['ref'])): ?>
                        <input type="hidden" name="ref" value="<?php echo htmlspecialchars($_GET['ref']); ?>">
                    <?php endif; ?>
                    
                    <div id="ticket-types-selection" style="margin-bottom: 2rem;">
                        <?php if ($ticket_types): ?>
                            <?php foreach ($ticket_types as $index => $type): ?>
                                <div class="ticket-type-card">
                                    <div class="ticket-type-info" style="flex: 1;">
                                        <h4><?php echo htmlspecialchars($type['name']); ?></h4>
                                        <p>Admission for 1 person</p>
                                    </div>
                                    <div class="ticket-type-price">
                                        <?php echo CURRENCY . ' ' . number_format($type['price'], 0); ?>
                                    </div>
                                    <div class="qty-input-container">
                                        <button type="button" class="qty-btn" onclick="updateQty(this, -1, <?php echo $type['id']; ?>)">-</button>
                                        <input type="text" name="tickets[<?php echo $type['id']; ?>]" value="0" class="qty-number" data-price="<?php echo $type['price']; ?>" id="qty-<?php echo $type['id']; ?>">
                                        <button type="button" class="qty-btn" onclick="updateQty(this, 1, <?php echo $type['id']; ?>)">+</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="ticket-type-card">
                                <div class="ticket-type-info" style="flex: 1;">
                                    <h4>General Admission</h4>
                                    <p>Standard Entry</p>
                                </div>
                                <div class="ticket-type-price">
                                    <?php echo CURRENCY . ' ' . number_format($event['price'], 0); ?>
                                </div>
                                <div class="qty-input-container">
                                    <button type="button" class="qty-btn" onclick="updateQty(this, -1, 0)">-</button>
                                    <input type="text" name="tickets[0]" value="0" class="qty-number" data-price="<?php echo $event['price']; ?>" id="qty-0">
                                    <button type="button" class="qty-btn" onclick="updateQty(this, 1, 0)">+</button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" id="checkout-btn" class="btn btn-primary" style="width: 100%; padding: 18px; font-size: 1.1rem;" <?php echo $event['is_approved'] == 0 ? 'disabled' : ''; ?> disabled>
                        <?php echo $event['is_approved'] == 0 ? 'WAITING FOR APPROVAL' : 'Select tickets to proceed'; ?>
                    </button>
                </form>
                
                <div style="margin-top: 1.5rem; display: flex; align-items: center; justify-content: center; gap: 10px; color: #666; font-size: 0.9rem;">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Secure Payment via M-Pesa / Card</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateQty(btn, delta, id) {
    const input = document.getElementById('qty-' + id);
    let val = parseInt(input.value) + delta;
    if (val < 0) val = 0;
    if (val > 10) val = 10;
    input.value = val;
    updateTotal();
}

function updateTotal() {
    let total = 0;
    let totalQty = 0;
    document.querySelectorAll('.qty-number').forEach(input => {
        const qty = parseInt(input.value);
        const price = parseFloat(input.getAttribute('data-price'));
        total += qty * price;
        totalQty += qty;
    });

    const checkoutBtn = document.getElementById('checkout-btn');
    if (checkoutBtn) {
        if (totalQty > 0) {
            checkoutBtn.disabled = false;
            checkoutBtn.innerText = `Proceed - <?php echo CURRENCY; ?> ${total.toLocaleString()}`;
        } else {
            checkoutBtn.disabled = true;
            checkoutBtn.innerText = 'Select tickets to proceed';
        }
    }
}

// Initialize on load
document.addEventListener('DOMContentLoaded', updateTotal);
</script>
</div>

<?php require_once 'includes/footer.php'; ?>
