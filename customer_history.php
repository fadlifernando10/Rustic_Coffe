<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login(['customer']);

$user = current_user();
$statusFilter = trim($_GET['status'] ?? '');

$allowedStatuses = ['pending', 'confirmed', 'processing', 'ready', 'completed', 'cancelled'];
$params = [':customer_id' => $user['id']];

$sql = "
    SELECT
        o.*,
        p.payment_method,
        p.transaction_reference
    FROM orders o
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.customer_id = :customer_id
      AND o.status <> 'draft'
";

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= " AND o.status = :status ";
    $params[':status'] = $statusFilter;
}

$sql .= " ORDER BY o.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

function customer_status_hint($status) {
    $map = [
        'pending' => 'Menunggu konfirmasi staff',
        'confirmed' => 'Sudah dikonfirmasi',
        'processing' => 'Sedang disiapkan',
        'ready' => 'Pesanan siap',
        'completed' => 'Pesanan selesai',
        'cancelled' => 'Pesanan dibatalkan',
    ];
    return $map[$status] ?? '-';
}

$pageTitle = 'Riwayat Pemesanan';
include __DIR__ . '/includes/header.php';
?>

<div class="section-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="h4 fw-bold mb-1">Riwayat Pemesanan</h1>
            <div class="soft-muted">Pantau status semua pesanan yang sudah dibayar.</div>
        </div>
        <a href="menu.php" class="btn btn-rustic">Pesan Lagi</a>
    </div>
</div>

<div class="section-card p-4 mb-4">
    <form method="GET" class="d-flex gap-2 flex-wrap align-items-end">
        <div>
            <label class="form-label">Filter status</label>
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                <?php foreach ($allowedStatuses as $status): ?>
                    <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                        <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <button class="btn btn-outline-rustic">Filter</button>
        </div>
    </form>
</div>

<div class="row g-4">
    <?php if (empty($orders)): ?>
        <div class="col-12">
            <div class="section-card p-4 text-center text-muted">
                Belum ada riwayat pemesanan.
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($orders as $order): ?>
        <div class="col-12">
            <div class="section-card p-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <div class="fw-bold fs-5"><?= e($order['order_code']) ?></div>
                        <div class="small soft-muted mb-2">
                            <?= e(ucwords(str_replace('_', ' ', $order['order_type']))) ?> •
                            <?= e($order['created_at']) ?>
                        </div>
                        <div class="small text-muted">
                            <?= e(customer_status_hint($order['status'])) ?>
                        </div>
                    </div>

                    <div class="text-end">
                        <div class="mb-2">
                            <span class="badge bg-<?= order_badge($order['status']) ?> rounded-pill">
                                <?= e(ucwords(str_replace('_', ' ', $order['status']))) ?>
                            </span>
                        </div>
                        <div class="mb-2">
                            <span class="badge bg-<?= payment_badge($order['payment_status']) ?> rounded-pill">
                                <?= e(ucwords(str_replace('_', ' ', $order['payment_status']))) ?>
                            </span>
                        </div>
                        <div class="small soft-muted"><?= e($order['payment_method'] ?? '-') ?></div>
                    </div>
                </div>

                <hr>

                <div class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <div class="small text-muted">Total Pembayaran</div>
                        <div class="fw-bold text-danger"><?= format_rupiah($order['total_amount']) ?></div>
                    </div>

                    <div class="col-md-4">
                        <div class="small text-muted">Referensi Transaksi</div>
                        <div><?= e($order['transaction_reference'] ?: '-') ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-muted">Diskon Voucher</div>
                        <div class="text-success">- <?= format_rupiah($order['discount_amount'] ?? 0) ?></div>
                    </div>

                    <div class="col-md-4 text-md-end">
                        <a href="order_detail.php?id=<?= (int)$order['id'] ?>" class="btn btn-outline-rustic">
                            Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/customer_footer.php'; ?>