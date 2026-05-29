<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/midtrans.php';

$json = file_get_contents('php://input');
$data = json_decode($json);

$orderId = $data->order_id ?? '';
$transactionStatus = $data->transaction_status ?? '';

$stmt = $pdo->prepare("
    SELECT * FROM payments
    WHERE transaction_reference = :ref
    LIMIT 1
");

$stmt->execute([
    ':ref' => $orderId
]);

$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    http_response_code(404);
    exit;
}

if ($transactionStatus == 'settlement' || $transactionStatus == 'capture') {

    $update = $pdo->prepare("
        UPDATE payments
        SET payment_status = 'paid',
            paid_at = NOW()
        WHERE id = :id
    ");

    $update->execute([
        ':id' => $payment['id']
    ]);

    $updateOrder = $pdo->prepare("
        UPDATE orders
        SET payment_status = 'paid',
            status = 'pending'
        WHERE id = :id
    ");

    $updateOrder->execute([
        ':id' => $payment['order_id']
    ]);
}