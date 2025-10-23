<?php
require_once('../includes/payment_gateways.php');

$payment_method = $_POST['payment_method'];
$order_id = $_POST['order_id'];
$amount = $_POST['amount'];

$success = false;

if ($payment_method === 'gcash') {
    $success = process_gcash_payment($order_id, $amount);
} elseif ($payment_method === 'paymaya') {
    $success = process_paymaya_payment($order_id, $amount);
}

if ($success) {
    // Redirect to a success page
    header('Location: /payment_success.php');
} else {
    // Redirect to a failure page
    header('Location: /payment_failure.php');
}
?>
