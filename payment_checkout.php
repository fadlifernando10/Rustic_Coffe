<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/midtrans.php';


require_login(['customer']);

$user = current_user();
$orderId = (int)($_GET['id'] ?? $_POST['order_id'] ?? 0);

if ($orderId <= 0) {
    set_flash('danger', 'Order tidak valid.');
    redirect('menu.php');
}

$stmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE id = :id
      AND customer_id = :customer_id
    LIMIT 1
");
$stmt->execute([
    ':id' => $orderId,
    ':customer_id' => $user['id']
]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    set_flash('danger', 'Order tidak ditemukan.');
    redirect('customer_history.php');
}

if ($order['status'] !== 'draft') {
    set_flash('danger', 'Order ini sudah diproses.');
    redirect('order_detail.php?id=' . $orderId);
}

$itemStmt = $pdo->prepare("
    SELECT *
    FROM order_items
    WHERE order_id = :order_id
    ORDER BY id ASC
");
$itemStmt->execute([':order_id' => $orderId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$items) {
    set_flash('danger', 'Keranjang kosong.');
    redirect('menu.php');
}

$availableVouchers = [];
$error = '';

$subtotal = (float)($order['subtotal'] ?? 0);
$tax = (float)($order['tax'] ?? 0);
$serviceFee = (float)($order['service_fee'] ?? 0);
$baseTotal = $subtotal + $tax + $serviceFee;

$selectedVoucherId = (int)($_POST['voucher_id'] ?? 0);
$selectedDiscountAmount = 0;
$previewTotal = $baseTotal;

$selectedDiscountAmount = 0;
$previewTotal = $baseTotal;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentMethod = trim($_POST['payment_method'] ?? '');
    $transactionReference = trim($_POST['transaction_reference'] ?? '');
    $voucherId = (int)($_POST['voucher_id'] ?? 0);

    if (!in_array($paymentMethod, ['cash', 'transfer', 'qris', 'ewallet'], true)) {
        $error = 'Metode pembayaran tidak valid.';
    } else {
        try {
            $pdo->beginTransaction();

            $sumStmt = $pdo->prepare("
                SELECT COALESCE(SUM(subtotal), 0) AS subtotal
                FROM order_items
                WHERE order_id = :order_id
            ");
            $sumStmt->execute([':order_id' => $orderId]);
            $sum = $sumStmt->fetch(PDO::FETCH_ASSOC);

            $subtotal = (float)($sum['subtotal'] ?? 0);
            $tax = 0;
            $serviceFee = 0;
            $baseTotal = $subtotal + $tax + $serviceFee;

            $discountAmount = 0;
$voucherUsedId = null;

$totalAmount = max(0, $baseTotal - $discountAmount);
            $proofImageUrl = null;

            $orderCode = 'ORDER-' . time() . '-' . $orderId;

$params = [
    'transaction_details' => [
        'order_id' => $orderCode,
        'gross_amount' => (int)$totalAmount,
    ],
    'customer_details' => [
    'first_name' => $user['full_name'],
    'email' => $user['email'] ?? 'customer@gmail.com',
],
    'enabled_payments' => [
        'gopay',
        'bank_transfer',
        'qris',
        'shopeepay'
    ]
];

$snapToken = \Midtrans\Snap::getSnapToken($params);

$paymentStmt = $pdo->prepare("
    INSERT INTO payments (
        order_id,
        amount,
        payment_method,
        payment_status,
        transaction_reference,
        snap_token,
        created_at,
        updated_at
    ) VALUES (
        :order_id,
        :amount,
        'midtrans',
        'pending',
        :transaction_reference,
        :snap_token,
        NOW(),
        NOW()
    )
");

$paymentStmt->execute([
    ':order_id' => $orderId,
    ':amount' => $totalAmount,
    ':transaction_reference' => $orderCode,
    ':snap_token' => $snapToken
]);

            $updateOrderStmt = $pdo->prepare("
                UPDATE orders
                SET subtotal = :subtotal,
                    tax = :tax,
                    service_fee = :service_fee,
                    discount_amount = :discount_amount,
                    total_amount = :total_amount,
                    status = 'pending',
                    payment_status = 'pending',
                    ordered_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
                  AND customer_id = :customer_id
                  AND status = 'draft'
            ");
            $updateOrderStmt->execute([
                ':subtotal' => $subtotal,
                ':tax' => $tax,
                ':service_fee' => $serviceFee,
                ':discount_amount' => $discountAmount,
                ':total_amount' => $totalAmount,
                ':id' => $orderId,
                ':customer_id' => $user['id']
            ]);

            if ($updateOrderStmt->rowCount() < 1) {
                throw new Exception('Gagal memperbarui status order.');
            }

            // Tambah point: setiap Rp10.000 = 100 point
            $earnedPoints = (int)(floor($totalAmount / 10000) * 100);

            if ($earnedPoints > 0) {
                $pointStmt = $pdo->prepare("
                    UPDATE users
                    SET points = COALESCE(points, 0) + :points
                    WHERE id = :user_id
                    LIMIT 1
                ");
                $pointStmt->execute([
                    ':points' => $earnedPoints,
                    ':user_id' => $user['id']
                ]);

                if ($pointStmt->rowCount() < 1) {
                    throw new Exception('Gagal menambahkan point ke akun customer.');
                }
            }

            // Refresh session user biar point langsung update di halaman lain
            $refreshUserStmt = $pdo->prepare("
                SELECT *
                FROM users
                WHERE id = :id
                LIMIT 1
            ");
            $refreshUserStmt->execute([':id' => $user['id']]);
            $freshUser = $refreshUserStmt->fetch(PDO::FETCH_ASSOC);

            if ($freshUser) {
                $_SESSION['user'] = $freshUser;
            }

            
$paymentId = $pdo->lastInsertId();
$getPayment = $pdo->prepare("
    SELECT id
    FROM payments
    WHERE order_id = :order_id
    ORDER BY id DESC
    LIMIT 1
");

$getPayment->execute([
    ':order_id' => $orderId
]);

$paymentData = $getPayment->fetch(PDO::FETCH_ASSOC);

$paymentId = (int)($paymentData['id'] ?? 0);

if ($paymentId <= 0) {
    throw new Exception('ID payment gagal ditemukan');
}
$pdo->commit();

echo $paymentId;
die;
header('Location: midtrans_pay.php?id=' . $paymentId);
exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage() ?: 'Pembayaran gagal diproses.';
        }
    }
}

$pageTitle = 'Pembayaran Order';
include __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="section-card p-4">
            <h1 class="h4 fw-bold mb-3">Pembayaran</h1>
            <div class="soft-muted mb-4">Kode Order: <?= e($order['order_code']) ?></div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="order_id" value="<?= $orderId ?>">

                <div class="mb-3">
                    <label class="form-label">Metode Pembayaran</label>
                    <select name="payment_method" class="form-select" required>
                        <option value="">-- Pilih Metode --</option>
                        <option value="cash" <?= ($_POST['payment_method'] ?? '') === 'cash' ? 'selected' : '' ?>>Cash</option>
                        <option value="transfer" <?= ($_POST['payment_method'] ?? '') === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                        <option value="qris" <?= ($_POST['payment_method'] ?? '') === 'qris' ? 'selected' : '' ?>>QRIS</option>
                        <option value="ewallet" <?= ($_POST['payment_method'] ?? '') === 'ewallet' ? 'selected' : '' ?>>E-Wallet</option>
                    </select>
                </div>

                <div class="mb-3">
                    
                </div>

                <div class="mb-3">
                    <label class="form-label">Referensi Transaksi</label>
                    <input
                        type="text"
                        name="transaction_reference"
                        class="form-control"
                        placeholder="Contoh: TRX-123456 / opsional untuk cash"
                        value="<?= htmlspecialchars($_POST['transaction_reference'] ?? '') ?>"
                    >
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <a href="order_detail.php?id=<?= $orderId ?>" class="btn btn-outline-rustic">Kembali ke Keranjang</a>
                    <button type="submit" class="btn btn-rustic">Bayar & Kirim Pesanan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="section-card p-4">
            <h2 class="h5 fw-bold mb-3">Ringkasan Pesanan</h2>

            <div class="mb-3">
                <?php foreach ($items as $item): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?= e($item['menu_name']) ?> x <?= (int)$item['quantity'] ?></span>
                        <strong><?= format_rupiah($item['subtotal']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <hr>

            <div class="d-flex justify-content-between mb-2">
                <span>Subtotal</span>
                <strong><?= format_rupiah($baseTotal) ?></strong>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <span>Diskon Voucher</span>
                <strong class="text-success">- <?= format_rupiah($selectedDiscountAmount) ?></strong>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <span>Point Didapat</span>
                <strong><?= (int)(floor($previewTotal / 10000) * 100) ?> point</strong>
            </div>

            <div class="d-flex justify-content-between">
                <span>Total Bayar</span>
                <strong class="text-danger"><?= format_rupiah($previewTotal) ?></strong>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/customer_footer.php'; ?>