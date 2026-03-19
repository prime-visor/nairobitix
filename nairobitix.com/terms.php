<?php
$page_title = 'Terms of Service';
require_once 'includes/header.php';
?>

<div class="container" style="padding: 4rem 1.5rem; max-width: 800px; line-height: 1.8;">
    <h1 style="font-weight: 800; margin-bottom: 2rem; border-bottom: 3px solid var(--primary-color); display: inline-block; padding-bottom: 10px;">Terms of Service</h1>
    
    <p style="color: var(--text-muted); margin-bottom: 2rem;">Last Updated: <?php echo date('F d, Y'); ?></p>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">1. Acceptance of Terms</h3>
        <p>By accessing or using the NairobiTix platform, you agree to be bound by these Terms of Service. If you do not agree to all of these terms, do not use our services.</p>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">2. Ticket Purchasing</h3>
        <p>All ticket sales are final. NairobiTix acts as a platform for event organizers and is not responsible for the actual event execution or cancellations. In case of cancellation, refunds are handled according to the specific organizer's policy.</p>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">3. User Responsibilities</h3>
        <p>You are responsible for providing accurate information during the ticket purchase process. Tickets are delivered electronically via the email provided. You must protect your ticket QR codes and IDs.</p>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">4. Organizer & Affiliate Conduct</h3>
        <p>Organizers must provide accurate event information. Affiliates must not engage in spam or deceptive marketing practices. NairobiTix reserves the right to suspend accounts that violate these guidelines.</p>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">5. Limitation of Liability</h3>
        <p>NairobiTix shall not be liable for any indirect, incidental, special, consequential, or punitive damages resulting from your access to or use of our services.</p>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">6. Changes to Terms</h3>
        <p>We reserve the right to modify these terms at any time. Your continued use of the platform after changes are posted constitutes your acceptance of the new terms.</p>
    </section>
    
    <div style="margin-top: 3rem; text-align: center;">
        <a href="<?php echo BASE_URL; ?>" class="btn btn-primary">Back to Home</a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
