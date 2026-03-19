<?php
/**
 * Simple SMTP Client Implementation to handle emails without PHPMailer
 */
class SimpleSMTP {
    private $host;
    private $port;
    private $user;
    private $pass;
    private $secure;
    private $socket;
    private $error;

    public function __construct($host, $port, $user, $pass, $secure = 'tls') {
        $this->host = $host;
        $this->port = $port;
        $this->user = $user;
        $this->pass = $pass;
        $this->secure = strtolower($secure);
    }

    private function command($cmd, $expected) {
        if ($cmd !== null) {
            fputs($this->socket, $cmd . "\r\n");
        }
        
        $response = "";
        while ($line = fgets($this->socket, 512)) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === " ") {
                break;
            }
        }
        
        if (empty($response) || substr($response, 0, 3) != $expected) {
            $this->error = "SMTP Error: Expected $expected, got " . ($response ?: "nothing");
            return false;
        }
        return true;
    }

    public function send($to, $subject, $message, $from, $fromName, $isHtml = true) {
        $host = ($this->secure === 'ssl') ? "ssl://{$this->host}" : $this->host;
        $this->socket = @fsockopen($host, $this->port, $errno, $errstr, 10);
        
        if (!$this->socket) {
            $this->error = "Connection failed: $errstr ($errno)";
            return false;
        }

        if (!$this->command(null, 220)) return false;

        $hello = "localhost";
        if (!$this->command("EHLO " . $hello, 250)) return false;

        if ($this->secure === 'tls') {
            if (!$this->command("STARTTLS", 220)) return false;
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                $this->error = "TLS encryption failed";
                return false;
            }
            if (!$this->command("EHLO " . $hello, 250)) return false;
        }

        if (!$this->command("AUTH LOGIN", 334)) return false;
        if (!$this->command(base64_encode($this->user), 334)) return false;
        if (!$this->command(base64_encode($this->pass), 235)) return false;

        if (!$this->command("MAIL FROM: <$from>", 250)) return false;
        if (!$this->command("RCPT TO: <$to>", 250)) return false;
        if (!$this->command("DATA", 354)) return false;

        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: $fromName <$from>\r\n";
        $headers .= "To: <$to>\r\n";
        $headers .= "Subject: $subject\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "Message-ID: <" . time() . rand(1, 1000) . "@" . $hello . ">\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

        fputs($this->socket, $headers . "\r\n" . $message . "\r\n.\r\n");
        if (!$this->command(null, 250)) return false;

        $this->command("QUIT", 221);
        fclose($this->socket);
        return true;
    }

    public function getError() { return $this->error; }
}

/**
 * Global Email Sending Function
 */
function sendEmail($to, $subject, $message, $isHtml = true) {
    $smtp = new SimpleSMTP(SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_SECURE);
    $result = $smtp->send($to, $subject, $message, SMTP_FROM, SMTP_FROM_NAME, $isHtml);
    
    if (!$result) {
        error_log("NairobiTix SMTP Error: " . $smtp->getError());
        return false;
    }
    
    return true;
}

function generateOTP($email, $type) {
    global $pdo;
    $otp = sprintf("%06d", mt_rand(1, 999999));
    $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    // Clear old OTPs for this email and type
    $stmt = $pdo->prepare("DELETE FROM otps WHERE LOWER(email) = LOWER(?) AND type = ?");
    $stmt->execute([$email, $type]);
    
    // Insert new OTP
    $stmt = $pdo->prepare("INSERT INTO otps (email, otp, type, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$email, $otp, $type, $expires]);
    
    return $otp;
}

function verifyOTP($email, $otp, $type) {
    global $pdo;
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("SELECT * FROM otps WHERE LOWER(email) = LOWER(?) AND otp = ? AND type = ? AND expires_at > ?");
    $stmt->execute([$email, $otp, $type, $now]);
    $result = $stmt->fetch();
    
    if ($result) {
        // Delete OTP after successful verification
        $stmt = $pdo->prepare("DELETE FROM otps WHERE id = ?");
        $stmt->execute([$result['id']]);
        return true;
    }
    return false;
}

function sendTicketEmail($ticket_ids) {
    global $pdo;
    if (empty($ticket_ids)) return false;

    // Fetch details for the first ticket (they share event/email info)
    $stmt = $pdo->prepare("SELECT t.*, e.title as event_title, e.event_date, e.location, e.main_image 
                           FROM tickets t 
                           JOIN events e ON t.event_id = e.id 
                           WHERE t.ticket_id = ?");
    $stmt->execute([$ticket_ids[0]]);
    $order = $stmt->fetch();

    if (!$order) return false;

    $to = $order['email'];
    $subject = "Your Tickets for " . $order['event_title'];
    
    $ticket_list_html = "";
    foreach ($ticket_ids as $id) {
        $ticket_list_html .= "
            <div style='background: #fff; border: 2px solid #eee; border-radius: 10px; padding: 15px; margin-bottom: 10px;'>
                <span style='color: #888; font-size: 0.8rem;'>TICKET ID</span><br>
                <strong style='font-family: monospace; font-size: 1.2rem; color: #C8102E;'>$id</strong>
            </div>
        ";
    }

    $message = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; color: #333;'>
            <div style='background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
                <h1 style='color: #C8102E; margin-top: 0;'>Booking Confirmed!</h1>
                <p>Hello <strong>" . htmlspecialchars($order['name']) . "</strong>,</p>
                <p>Thank you for choosing NairobiTix. Your booking for <strong>" . htmlspecialchars($order['event_title']) . "</strong> has been confirmed.</p>
                
                <div style='margin: 20px 0; border-top: 1px solid #eee; border-bottom: 1px solid #eee; padding: 20px 0;'>
                    <p style='margin: 5px 0;'><strong>Event:</strong> " . htmlspecialchars($order['event_title']) . "</p>
                    <p style='margin: 5px 0;'><strong>Date:</strong> " . date('M d, Y', strtotime($order['event_date'])) . "</p>
                    <p style='margin: 5px 0;'><strong>Location:</strong> " . htmlspecialchars($order['location']) . "</p>
                </div>

                <h3>Your Tickets (" . count($ticket_ids) . ")</h3>
                $ticket_list_html

                <div style='margin-top: 30px; text-align: center;'>
                    <a href='" . BASE_URL . "my-tickets.php?email=" . urlencode($to) . "' style='background: #C8102E; color: #fff; padding: 15px 30px; text-decoration: none; border-radius: 10px; font-weight: bold; display: inline-block;'>Download E-Tickets</a>
                </div>

                <p style='margin-top: 30px; font-size: 0.9rem; color: #666;'>To enter the event, please show your QR code (available on the download page) at the gate.</p>
            </div>
            <p style='text-align: center; color: #999; font-size: 0.8rem; margin-top: 20px;'>&copy; " . date('Y') . " NairobiTix. All rights reserved.</p>
        </div>
    ";

    return sendEmail($to, $subject, $message);
}
?>