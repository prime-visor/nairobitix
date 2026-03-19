<?php
require_once '../includes/config.php';
require_once '../includes/mail.php';

/*
 Safaricom sends JSON data to this file after the user completes the STK push
*/

$data = file_get_contents('php://input');
$logFile = "mpesa_log.txt";

// Save raw response for debugging
file_put_contents($logFile, $data.PHP_EOL, FILE_APPEND);

$response = json_decode($data);

if(isset($response->Body->stkCallback)){

    $callback = $response->Body->stkCallback;

    $resultCode = $callback->ResultCode;
    $checkoutID = $callback->CheckoutRequestID;

    if($resultCode == 0){

        // Payment successful
        $metadata = $callback->CallbackMetadata->Item;

        $amount = $metadata[0]->Value;
        $mpesaReceipt = $metadata[1]->Value;
        $phone = $metadata[4]->Value;

        // Update payment record
        $stmt = $pdo->prepare("UPDATE payments SET status='paid', transaction_id=? WHERE transaction_id=?");
        $stmt->execute([$mpesaReceipt, $checkoutID]);

        // Update ticket status
        $stmt = $pdo->prepare("UPDATE tickets SET status='paid' WHERE ticket_id IN (SELECT ticket_id FROM payments WHERE transaction_id=?)");
        $stmt->execute([$checkoutID]);

        // Get ticket IDs for this order to send email
        $stmt = $pdo->prepare("SELECT ticket_id FROM payments WHERE transaction_id=?");
        $stmt->execute([$checkoutID]);
        $ticket_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if ($ticket_ids) {
            sendTicketEmail($ticket_ids);
        }

    } else {

        // Payment failed or cancelled
        $stmt = $pdo->prepare("UPDATE payments SET status='failed' WHERE transaction_id=?");
        $stmt->execute([$checkoutID]);

    }
}

// Safaricom requires a response
echo json_encode(["ResultCode"=>0,"ResultDesc"=>"Accepted"]);