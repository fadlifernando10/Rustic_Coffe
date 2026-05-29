<?php

require_once __DIR__ . '/vendor/autoload.php';

\Midtrans\Config::$serverKey = 'PASTE_SERVER_KEY_SANDBOX';
\Midtrans\Config::$isProduction = false;

try {

    $status = \Midtrans\Transaction::status('test');

    echo 'Midtrans Connected';

} catch (Exception $e) {

    echo $e->getMessage();

}