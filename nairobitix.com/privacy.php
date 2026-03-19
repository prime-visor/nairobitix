<?php
$page_title = 'Privacy Policy';
require_once 'includes/header.php';
?>

<div class="container" style="padding: 4rem 1.5rem; max-width: 800px; line-height: 1.8;">
    <h1 style="font-weight: 800; margin-bottom: 2rem; border-bottom: 3px solid var(--primary-color); display: inline-block; padding-bottom: 10px;">Privacy Policy</h1>
    
    <p style="color: var(--text-muted); margin-bottom: 2rem;">Last Updated: <?php echo date('F d, Y'); ?></p>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">1. Information We Collect</h3>
        <p>We collect information you provide directly to us when you purchase a ticket, register as an organizer, or sign up for our affiliate program. This includes your name, email address, phone number, and payment details.</p>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">2. How We Use Your Information</h3>
        <p>We use the information we collect to:</p>
        <ul style="margin-left: 2rem; margin-top: 0.5rem;">
            <li>Process your ticket purchases and send confirmation emails.</li>
            <li>Enable organizer and affiliate dashboard features.</li>
            <li>Send you important service-related notifications (like OTPs).</li>
            <li>Improve our platform and customer service.</li>
        </ul>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">3. Data Security</h3>
        <p>We implement a variety of security measures to maintain the safety of your personal information. Your payment information is processed securely through M-Pesa or Card processing partners and is not stored on our servers.</p>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">4. Sharing of Information</h3>
        <p>We do not sell, trade, or otherwise transfer your personal information to outside parties, except to provide the services you requested (e.g., sharing attendee names with event organizers for check-in purposes).</p>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">5. Cookies</h3>
        <p>We use cookies to enhance your experience, such as keeping you logged into your dashboard and remembering your "Terms Acceptance" preferences.</p>
    </section>

    <section style="margin-bottom: 2.5rem;">
        <h3 style="font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">6. Contact Us</h3>
        <p>If you have any questions regarding this Privacy Policy, you may contact us using the information on our <a href="<?php echo BASE_URL; ?>contact">Contact Page</a>.</p>
    </section>
    
    <div style="margin-top: 3rem; text-align: center;">
        <a href="<?php echo BASE_URL; ?>" class="btn btn-primary">Back to Home</a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
