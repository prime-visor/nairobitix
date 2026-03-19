<?php
require_once 'includes/config.php';

$ticket_id = $_GET['id'] ?? '';
if (!$ticket_id) {
    header('Location: ' . BASE_URL);
    exit;
}

$stmt = $pdo->prepare("SELECT t.*, e.title as event_title, e.location, e.event_date, e.main_image, tt.name as ticket_type 
                       FROM tickets t 
                       JOIN events e ON t.event_id = e.id 
                       LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id
                       WHERE t.ticket_id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header('Location: ' . BASE_URL);
    exit;
}

// Generate QR Code URL using API
$qr_data = urlencode(BASE_URL . 'scan.php?id=' . $ticket_id);
$qr_code_url = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . $qr_data;

$page_title = 'Download Ticket - ' . $ticket_id;
require_once 'includes/header.php';
?>

<div class="container" style="max-width: 700px; margin: 5rem auto; text-align: center; padding: 0 1rem;">
    <div style="background: #fff; border-radius: 20px; box-shadow: 0 10px 50px rgba(0,0,0,0.1); overflow: hidden; border: 1px solid var(--gray-border);">
        <div style="height: 250px; background: #000; overflow: hidden; position: relative;">
            <img src="<?php echo BASE_URL . 'uploads/events/' . $ticket['main_image']; ?>" style="width: 100%; height: 100%; object-fit: cover; opacity: 0.7;">
            <div style="position: absolute; bottom: 0; left: 0; right: 0; padding: 2rem; background: linear-gradient(transparent, rgba(0,0,0,0.8)); text-align: left;">
                <h1 style="color: #fff; font-size: 1.8rem; margin: 0;"><?php echo htmlspecialchars($ticket['event_title']); ?></h1>
            </div>
        </div>
        
        <div style="padding: 3rem;">
            <div style="background: #fdfdfd; padding: 2.5rem; border: 2px dashed #ddd; border-radius: 15px; margin-bottom: 2.5rem; text-align: left; position: relative;">
                
                <!-- Ticket Type Badge -->
                <div style="position: absolute; top: -15px; right: 30px; background: var(--primary-color); color: #fff; padding: 8px 20px; border-radius: 30px; font-weight: 800; font-size: 0.9rem; box-shadow: 0 4px 10px rgba(200,16,46,0.3);">
                    <?php echo strtoupper($ticket['ticket_type'] ?: 'Regular'); ?>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
                    <div>
                        <p style="font-size: 0.75rem; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Date & Time</p>
                        <p style="font-weight: bold; font-size: 1rem; color: var(--secondary-color);"><?php echo date('D, M d, Y \a\t H:i', strtotime($ticket['event_date'])); ?></p>
                    </div>
                    <div>
                        <p style="font-size: 0.75rem; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Location</p>
                        <p style="font-weight: bold; font-size: 1rem; color: var(--secondary-color);"><?php echo htmlspecialchars($ticket['location']); ?></p>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
                    <div>
                        <p style="font-size: 0.75rem; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Ticket ID</p>
                        <p style="font-weight: bold; font-size: 1rem; font-family: monospace; color: var(--secondary-color);"><?php echo htmlspecialchars($ticket['ticket_id']); ?></p>
                    </div>
                    <div>
                        <p style="font-size: 0.75rem; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Attendee</p>
                        <p style="font-weight: bold; font-size: 1rem; color: var(--secondary-color);"><?php echo htmlspecialchars($ticket['name']); ?></p>
                    </div>
                </div>

                <div style="text-align: center; margin-top: 1rem; padding-top: 2rem; border-top: 1px solid #eee;">
                    <img src="<?php echo $qr_code_url; ?>" alt="QR Code" style="max-width: 180px; border: 10px solid white; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                    <p style="font-size: 0.8rem; color: #888; margin-top: 1rem; font-weight: 600;">Scan at entrance</p>
                </div>
            </div>

            <button onclick="window.print()" class="btn btn-primary no-print" style="display: flex; align-items: center; gap: 10px; margin: 0 auto; padding: 15px 30px; font-size: 1.1rem;">
                <i class="fa fa-print"></i> Print / Save PDF
            </button>
        </div>
    </div>
    
    <div style="margin-top: 2.5rem;" class="no-print">
        <p style="font-size: 0.8rem; color: #888; line-height: 1.5;">
            This ticket is valid for one-time entry only. Please have your QR code ready for scanning at the venue. 
            Do not share this ticket with anyone.
        </p>
    </div>
</div>

<style>
@media print {
    header, footer, .no-print {
        display: none !important;
    }
    body {
        background: white;
    }
    .container {
        margin: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
    }
    .container > div {
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
