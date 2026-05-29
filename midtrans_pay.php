<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/midtrans.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT * FROM payments
    WHERE id = :id
    LIMIT 1
");

$stmt->execute([':id' => $id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    die('Payment tidak ditemukan');
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pembayaran</title>

    <script src="https://app.sandbox.midtrans.com/snap/snap.js"
        data-client-key="ISI_CLIENT_KEY_KAMU"></script>
</head>
<body>

<button id="pay-button">Bayar Sekarang</button>

<script>
    document.getElementById('pay-button').onclick = function () {
        snap.pay('<?= $payment['snap_token']; ?>', {
            onSuccess: function(result){
                window.location.href = 'customer_history.php';
            },
            onPending: function(result){
                alert('Menunggu pembayaran');
            },
            onError: function(result){
                alert('Pembayaran gagal');
            }
        });
    };
</script>

</body>
</html>