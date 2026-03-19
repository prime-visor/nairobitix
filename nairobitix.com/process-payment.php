<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'includes/config.php';
require_once 'includes/mail.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL);
    exit;
}

$event_id       = $_POST['event_id'] ?? null;
$tickets_raw    = $_POST['tickets'] ?? null;

// DEBUG
file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] PROCESS START: event_id=$event_id, tickets_raw=" . print_r($tickets_raw, true) . "\n", FILE_APPEND);

if (is_string($tickets_raw)) {
    $tickets_input = json_decode($tickets_raw, true) ?: [];
} else {
    $tickets_input = $tickets_raw ?: [];
}

if (!$event_id || empty($tickets_input)) {
    file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] PROCESS ERROR: Missing event_id or tickets_input. Redirecting to events.\n", FILE_APPEND);
    header('Location: ' . BASE_URL . 'events');
    exit;
}

$full_name      = $_POST['full_name'] ?? '';
$email          = $_POST['email'];
$phone          = $_POST['phone'];
$payment_method = $_POST['payment_method'];
$ref_code       = $_POST['ref'] ?? null;

// Fetch event
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();
if (!$event) {
    header('Location: ' . BASE_URL . 'events');
    exit;
}

// Fetch affiliate discount and commission info
$discount_percentage = 0;
$commission_percentage = 10; // Default commission
$affiliate_id = null;
if ($ref_code) {
    $stmt = $pdo->prepare("SELECT a.id, ae.discount_percentage as event_discount, a.discount_percentage as global_discount,
                          ae.commission_percentage as event_commission
                          FROM affiliates a 
                          LEFT JOIN affiliate_events ae ON a.id = ae.affiliate_id AND ae.event_id = ?
                          WHERE a.affiliate_code = ? AND a.status = 'active'");
    $stmt->execute([$event_id, $ref_code]);
    $affiliate_data = $stmt->fetch();
    
    if ($affiliate_data) {
        $affiliate_id = $affiliate_data['id'];
        $discount_percentage = ($affiliate_data['event_discount'] !== null) ? $affiliate_data['event_discount'] : $affiliate_data['global_discount'];
        if ($affiliate_data['event_commission'] !== null) {
            $commission_percentage = $affiliate_data['event_commission'];
        }
    } else {
        $ref_code = null;
    }
}

// Calculate totals
$subtotal = 0;
$processed_tickets = [];
foreach ($tickets_input as $tt_id => $qty) {
    $qty = (int)$qty;
    if ($qty <= 0) continue;
    
    if ($tt_id == 0) {
        $price = $event['price'];
        $tt_name = "Regular";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM ticket_types WHERE id = ? AND event_id = ?");
        $stmt->execute([$tt_id, $event_id]);
        $tt = $stmt->fetch();
        if (!$tt) continue;
        $price = $tt['price'];
        $tt_name = $tt['name'];
    }
    
    $subtotal += ($price * $qty);
    $processed_tickets[] = [
        'id' => $tt_id,
        'price' => $price,
        'quantity' => $qty,
        'name' => $tt_name
    ];
}

$discount_amount = ($subtotal * $discount_percentage) / 100;
$total_price = $subtotal - $discount_amount;

// ... normalization logic remains same ...
$clean_phone = preg_replace('/[^0-9]/', '', $phone);
if (strlen($clean_phone) == 10 && substr($clean_phone, 0, 1) == '0') {
    $clean_phone = '254' . substr($clean_phone, 1);
} elseif (strlen($clean_phone) == 9 && substr($clean_phone, 0, 1) == '7') {
    $clean_phone = '254' . $clean_phone;
}

$transaction_id = null;
if ($payment_method === 'mpesa') {
    $accessToken = getMpesaAccessToken();
    if (!$accessToken) {
        $tickets_param = urlencode(json_encode($tickets_input));
        header('Location: ' . BASE_URL . "checkout?id={$event_id}&ref={$ref_code}&tickets={$tickets_param}&error=mpesa_auth_failed");
        exit;
    }

    $stkResponse = initiateStkPush($accessToken, $clean_phone, $total_price, 'NairobiTix Order');
    
    // DEBUG STK RESPONSE
    file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] STK RESPONSE: $stkResponse\n", FILE_APPEND);

    $res = json_decode($stkResponse, true);
    $_SESSION['mpesa_response'] = $res;

    if (isset($res['ResponseCode']) && $res['ResponseCode'] === "0") {
        $transaction_id = $res['CheckoutRequestID'];
        $status = 'pending';
    } else {
        $tickets_param = urlencode(json_encode($tickets_input));
        header('Location: ' . BASE_URL . "checkout?id={$event_id}&ref={$ref_code}&tickets={$tickets_param}&error=mpesa_init_failed");
        exit;
    }
} else {
    $transaction_id = 'NTX' . strtoupper(substr(md5(time() . rand()), 0, 10));
    $status = 'paid';
}

// === Create Individual Tickets & Payments ===
$ticket_ids = [];
foreach ($processed_tickets as $pt) {
    $item_price = $pt['price'];
    $discounted_item_price = $item_price * (1 - ($discount_percentage / 100));
    
    for ($i = 0; $i < $pt['quantity']; $i++) {
        $unique_id = 'TIX-' . strtoupper(substr(md5(uniqid()), 0, 8));
        $stmt = $pdo->prepare("INSERT INTO tickets (ticket_id, event_id, ticket_type_id, name, email, phone, affiliate_code, status, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$unique_id, $event_id, ($pt['id'] == 0 ? null : $pt['id']), $full_name, $email, $phone, $ref_code, $status, $payment_method]);
        $ticket_ids[] = $unique_id;

        $stmt = $pdo->prepare("INSERT INTO payments (ticket_id, transaction_id, amount, status) VALUES (?, ?, ?, ?)");
        $stmt->execute([$unique_id, $transaction_id, $discounted_item_price, $status]);

        // Handle affiliate referral
        if ($affiliate_id) {
            $commission = $discounted_item_price * ($commission_percentage / 100);
            $stmt = $pdo->prepare("INSERT INTO referrals (affiliate_id, ticket_id, event_id, commission) VALUES (?, ?, ?, ?)");
            $stmt->execute([$affiliate_id, $unique_id, $event_id, $commission]);
        }
    }
}

// === Send tickets via email if paid immediately ===
if ($status === 'paid') {
    sendTicketEmail($ticket_ids);
}

// === Store Order Info for Confirmation Page ===
$_SESSION['last_order_event_id'] = $event_id;
$_SESSION['last_order'] = [
    'event_title'     => $event['title'],
    'ticket_ids'      => $ticket_ids,
    'full_name'       => $full_name,
    'email'           => $email,
    'total_amount'    => $total_price,
    'transaction_id'  => $transaction_id,
    'payment_method'  => $payment_method,
    'status'          => $status, // 'pending' for mpesa, 'paid' for card
    'tickets'         => $processed_tickets
];

header('Location: ' . BASE_URL . 'confirmation');
exit;

// === FUNCTIONS ===
function getMpesaAccessToken() {
    $url = (MPESA_ENVIRONMENT == 'sandbox') 
        ? 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
        : 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET)]);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($curl);
    $result = json_decode($response, true);
    
    // DEBUG AUTH
    file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] AUTH RESPONSE: $response\n", FILE_APPEND);
    
    if (!isset($result['access_token'])) {
        $_SESSION['mpesa_response'] = $result;
        return null;
    }
    
    return $result['access_token'] ?? null;
}

function initiateStkPush($accessToken, $phone, $amount, $desc) {
    $accessToken = trim($accessToken);
    $url = (MPESA_ENVIRONMENT === 'sandbox') 
        ? 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
        : 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

    $timestamp = date('YmdHis');
    $password  = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);

    $data = [
        'BusinessShortCode' => MPESA_SHORTCODE,
        'Password'          => $password,
        'Timestamp'         => $timestamp,
        'TransactionType'   => 'CustomerPayBillOnline',
        'Amount'            => round($amount),
        'PartyA'            => $phone,
        'PartyB'            => MPESA_SHORTCODE,
        'PhoneNumber'       => $phone,
        'CallBackURL'       => MPESA_CALLBACK_URL,
        'AccountReference'  => 'NairobiTix',
        'TransactionDesc'   => $desc
    ];

    $curl = curl_init($url);
    $headers = [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ];
    
    curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($curl);
    
    // DEBUG STK HEADERS
    file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] STK SENDING TO: $url WITH TOKEN: $accessToken\n", FILE_APPEND);

    if (curl_errno($curl)) {
        file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] CURL ERROR: " . curl_error($curl) . "\n", FILE_APPEND);
    }
    return $response;
}