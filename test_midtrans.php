<?php

require_once __DIR__ . '/vendor/autoload.php';

\Midtrans\Config::$serverKey = 'ISI_SERVER_KEY_ASLI';
\Midtrans\Config::$isProduction = false;
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;

$params = [
    'transaction_details' => [
        'order_id' => 'TEST-' . time(),
        'gross_amount' => 10000
    ]
];

try {

    $snapToken = \Midtrans\Snap::getSnapToken($params);

    echo '<h1>BERHASIL</h1>';
    echo $snapToken;

} catch (Exception $e) {

    echo '<h1>ERROR</h1>';
    echo $e->getMessage();

}