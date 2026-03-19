<?php
require_once 'includes/config.php';
require_once 'includes/mail.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message_text = $_POST['message'];

    // Send confirmation email to sender
    $subject = "We received your message - " . SITE_NAME;
    $email_message = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; color: #333;'>
            <div style='background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
                <h1 style='color: var(--secondary-color); margin-top: 0;'>Message Received!</h1>
                <p>Hello <strong>" . htmlspecialchars($name) . "</strong>,</p>
                <p>Thank you for contacting NairobiTix. We have received your message and will get back to you as soon as possible.</p>
                
                <div style='margin: 20px 0; border-top: 1px solid #eee; border-bottom: 1px solid #eee; padding: 20px 0;'>
                    <p style='margin: 5px 0;'><strong>Your Message:</strong></p>
                    <p style='font-style: italic; color: #666;'>" . nl2br(htmlspecialchars($message_text)) . "</p>
                </div>

                <p>If you need immediate assistance, feel free to reach out to us via WhatsApp.</p>
                <p>Best regards,<br>The NairobiTix Team</p>
            </div>
            <p style='text-align: center; color: #999; font-size: 0.8rem; margin-top: 20px;'>&copy; " . date('Y') . " NairobiTix. All rights reserved.</p>
        </div>
    ";
    sendEmail($email, $subject, $email_message);

    // Redirect to WhatsApp
    $whatsapp_phone = "254701432460"; 
    $wa_message = urlencode("Hello NairobiTix, my name is $name. I am contacting you regarding: $message_text");
    header("Location: https://wa.me/$whatsapp_phone?text=$wa_message");
    exit;
}

$page_title = 'Contact Us';
require_once 'includes/header.php';
?>

<style>
    .contact-container { max-width: 1000px; margin: 4rem auto; padding: 0 1.5rem; }
    .contact-header { text-align: center; margin-bottom: 4rem; }
    .contact-header h1 { font-size: 3rem; font-weight: 800; color: var(--secondary-color); margin-bottom: 1rem; }
    .contact-header p { color: #666; font-size: 1.1rem; }
    
    .contact-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 4rem; }
    
    .contact-info-card { background: var(--secondary-color); color: #fff; padding: 3rem; border-radius: 20px; position: relative; overflow: hidden; }
    .contact-info-card::before { content: ''; position: absolute; top: -50px; right: -50px; width: 150px; height: 150px; background: rgba(255,255,255,0.05); border-radius: 50%; }
    .contact-info-card h2 { font-size: 2rem; margin-bottom: 2rem; position: relative; }
    
    .info-item { display: flex; align-items: flex-start; gap: 1.5rem; margin-bottom: 2.5rem; position: relative; }
    .info-icon { width: 45px; height: 45px; background: rgba(255,255,255,0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: var(--primary-color); flex-shrink: 0; }
    .info-content h3 { font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.6); margin-bottom: 0.3rem; }
    .info-content p { font-size: 1.1rem; font-weight: 500; }
    
    .social-links { display: flex; gap: 1.5rem; margin-top: 4rem; }
    .social-link { width: 45px; height: 45px; border: 1px solid rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; text-decoration: none; transition: 0.3s; }
    .social-link:hover { background: var(--primary-color); border-color: var(--primary-color); transform: translateY(-3px); }

    .contact-form-card { background: #fff; padding: 3.5rem; border-radius: 20px; box-shadow: 0 15px 50px rgba(0,0,0,0.08); }
    .form-group { margin-bottom: 2rem; }
    .form-group label { display: block; font-size: 0.9rem; font-weight: 700; color: var(--secondary-color); margin-bottom: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; }
    .form-group input, .form-group textarea { width: 100%; padding: 15px 20px; border: 2px solid #f0f0f0; border-radius: 12px; font-size: 1rem; transition: 0.3s; font-family: inherit; }
    .form-group input:focus, .form-group textarea:focus { border-color: var(--primary-color); outline: none; background: #fff; box-shadow: 0 0 0 4px rgba(200, 16, 46, 0.05); }
    
    .submit-btn { background: var(--primary-color); color: #fff; border: none; padding: 18px 30px; border-radius: 12px; font-size: 1.1rem; font-weight: 700; width: 100%; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; }
    .submit-btn:hover { background: var(--secondary-color); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }

    @media (max-width: 992px) {
        .contact-grid { grid-template-columns: 1fr; gap: 3rem; }
        .contact-header h1 { font-size: 2.5rem; }
    }
    @media (max-width: 768px) {
        .contact-container { margin: 2rem auto; }
        .contact-form-card { padding: 2rem; }
        .contact-info-card { padding: 2rem; }
    }
</style>

<div class="contact-container">
    <div class="contact-header">
        <h1>Get In Touch</h1>
        <p>Have questions about tickets or events? We're here to help!</p>
    </div>
    
    <div class="contact-grid">
        <div class="contact-info-card">
            <h2>Contact Information</h2>
            
            <div class="info-item">
                <div class="info-icon"><i class="fa-solid fa-location-dot"></i></div>
                <div class="info-content">
                    <h3>Location</h3>
                    <p>Nairobi, Kenya</p>
                </div>
            </div>
            
            <div class="info-item">
                <div class="info-icon"><i class="fa-solid fa-envelope"></i></div>
                <div class="info-content">
                    <h3>Email Us</h3>
                    <p>info@nairobitix.com</p>
                </div>
            </div>
            
            <div class="info-item">
                <div class="info-icon"><i class="fa-solid fa-phone"></i></div>
                <div class="info-content">
                    <h3>Call Us</h3>
                    <p>+254 700 000 000</p>
                </div>
            </div>

            <div class="social-links">
                <a href="#" class="social-link"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" class="social-link"><i class="fa-brands fa-x-twitter"></i></a>
                <a href="#" class="social-link"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" class="social-link"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>

        <div class="contact-form-card">
            <form action="" method="POST">
                <div class="form-group">
                    <label>Your Name</label>
                    <input type="text" name="name" required placeholder="Enter your full name">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="Enter your email address">
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea name="message" rows="5" required placeholder="Write your message here..."></textarea>
                </div>
                <button type="submit" class="submit-btn">
                    Send via WhatsApp <i class="fa-brands fa-whatsapp" style="font-size: 1.3rem;"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
