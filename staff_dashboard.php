<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login(['staff', 'admin', 'owner']);
$user = current_user();

function allowed_next_statuses(string $currentStatus): array
{
    $map = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['ready', 'cancelled'],
        'ready' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    return $map[$currentStatus] ?? [];
}

function can_claim_order(array $order, array $user): bool
{
    if (!in_array($order['status'], ['pending', 'confirmed', 'processing', 'ready'], true)) {
        return false;
    }

    if (empty($order['handled_by'])) {
        return true;
    }

    return (int)$order['handled_by'] === (int)$user['id'];
}

function can_update_order_status(array $order, array $user): bool
{
    if (in_array($order['status'], ['completed', 'cancelled'], true)) {
        return false;
    }

    if (empty($order['handled_by'])) {
        return false;
    }

    return (int)$order['handled_by'] === (int)$user['id'];
}

function can_verify_order_payment(array $order): bool
{
    return !in_array($order['status'], ['cancelled'], true);
}

function order_row_class(array $order): string
{
    if ($order['status'] === 'ready') {
        return 'table-success';
    }

    if ($order['status'] === 'pending') {
        return 'table-warning';
    }

    if ($order['status'] === 'cancelled') {
        return 'table-light';
    }

    return '';
}

if (is_post()) {
    $action = $_POST['action'] ?? '';
    $orderId = (int)($_POST['order_id'] ?? 0);

    if ($orderId <= 0) {
        set_flash('danger', 'Order tidak valid.');
        redirect('staff_dashboard.php');
    }

    $orderStmt = $pdo->prepare("
        SELECT *
        FROM orders
        WHERE id = ?
        LIMIT 1
    ");
    $orderStmt->execute([$orderId]);
    $currentOrder = $orderStmt->fetch(PDO::FETCH_ASSOC);

    if (!$currentOrder) {
        set_flash('danger', 'Order tidak ditemukan.');
        redirect('staff_dashboard.php');
    }

    if ($action === 'claim') {
        if (!can_claim_order($currentOrder, $user)) {
            set_flash('danger', 'Order ini tidak bisa di-claim.');
            redirect('staff_dashboard.php');
        }

        if (!empty($currentOrder['handled_by']) && (int)$currentOrder['handled_by'] !== (int)$user['id']) {
            set_flash('danger', 'Order ini sudah dipegang staff lain.');
            redirect('staff_dashboard.php');
        }

        $newStatus = $currentOrder['status'] === 'pending' ? 'confirmed' : $currentOrder['status'];

        $pdo->prepare("
            UPDATE orders
            SET handled_by = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ")->execute([$user['id'], $newStatus, $orderId]);

        $pdo->prepare("
            INSERT INTO order_services_log (order_id, staff_id, action, description)
            VALUES (?, ?, ?, ?)
        ")->execute([$orderId, $user['id'], 'claim_order', 'Order diambil oleh staff']);

        set_flash('success', 'Order berhasil di-claim.');
        redirect('staff_dashboard.php');
    }

    if ($action === 'quick_process') {
        if (!can_update_order_status($currentOrder, $user)) {
            set_flash('danger', 'Kamu tidak bisa memproses order ini.');
            redirect('staff_dashboard.php');
        }

        if ($currentOrder['status'] !== 'confirmed') {
            set_flash('danger', 'Quick process hanya untuk order confirmed.');
            redirect('staff_dashboard.php');
        }

        $newStatus = 'processing';

        $pdo->prepare("
            UPDATE orders
            SET status = ?, handled_by = ?, updated_at = NOW()
            WHERE id = ?
        ")->execute([$newStatus, $user['id'], $orderId]);

        $pdo->prepare("
            INSERT INTO order_services_log (order_id, staff_id, action, description)
            VALUES (?, ?, ?, ?)
        ")->execute([$orderId, $user['id'], 'quick_process', 'Order dipindahkan cepat ke processing']);

        set_flash('success', 'Order dipindahkan ke processing.');
        redirect('staff_dashboard.php');
    }

    if ($action === 'quick_ready') {
        if (!can_update_order_status($currentOrder, $user)) {
            set_flash('danger', 'Kamu tidak bisa mengubah order ini.');
            redirect('staff_dashboard.php');
        }

        if ($currentOrder['status'] !== 'processing') {
            set_flash('danger', 'Quick ready hanya untuk order processing.');
            redirect('staff_dashboard.php');
        }

        $newStatus = 'ready';

        $pdo->prepare("
            UPDATE orders
            SET status = ?, handled_by = ?, updated_at = NOW()
            WHERE id = ?
        ")->execute([$newStatus, $user['id'], $orderId]);

        $pdo->prepare("
            INSERT INTO order_services_log (order_id, staff_id, action, description)
            VALUES (?, ?, ?, ?)
        ")->execute([$orderId, $user['id'], 'quick_ready', 'Order dipindahkan cepat ke ready']);

        set_flash('success', 'Order ditandai siap.');
        redirect('staff_dashboard.php');
    }

    if ($action === 'quick_complete') {
        if (!can_update_order_status($currentOrder, $user)) {
            set_flash('danger', 'Kamu tidak bisa menyelesaikan order ini.');
            redirect('staff_dashboard.php');
        }

        if ($currentOrder['status'] !== 'ready') {
            set_flash('danger', 'Quick complete hanya untuk order ready.');
            redirect('staff_dashboard.php');
        }

        $newStatus = 'completed';

        $pdo->prepare("
            UPDATE orders
            SET status = ?, handled_by = ?, completed_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ")->execute([$newStatus, $user['id'], $orderId]);

        $pdo->prepare("
            INSERT INTO order_services_log (order_id, staff_id, action, description)
            VALUES (?, ?, ?, ?)
        ")->execute([$orderId, $user['id'], 'quick_complete', 'Order diselesaikan cepat']);

        set_flash('success', 'Order selesai.');
        redirect('staff_dashboard.php');
    }

    if ($action === 'update_status') {
        $newStatus = trim($_POST['status'] ?? '');
        $staffNotes = trim($_POST['staff_notes'] ?? '');

        if (!can_update_order_status($currentOrder, $user)) {
            set_flash('danger', 'Kamu tidak bisa mengubah status order ini.');
            redirect('staff_dashboard.php');
        }

        $allowedStatuses = allowed_next_statuses($currentOrder['status']);

        if (!in_array($newStatus, $allowedStatuses, true)) {
            set_flash('danger', 'Perpindahan status tidak valid dari ' . $currentOrder['status'] . ' ke ' . $newStatus . '.');
            redirect('staff_dashboard.php');
        }

        $pdo->prepare("
            UPDATE orders
            SET status = ?,
                handled_by = ?,
                staff_notes = ?,
                completed_at = IF(? = 'completed', NOW(), completed_at),
                updated_at = NOW()
            WHERE id = ?
        ")->execute([$newStatus, $user['id'], $staffNotes, $newStatus, $orderId]);

        $pdo->prepare("
            INSERT INTO order_services_log (order_id, staff_id, action, description)
            VALUES (?, ?, ?, ?)
        ")->execute([$orderId, $user['id'], 'update_status', 'Status diubah menjadi ' . $newStatus]);

        set_flash('success', 'Status order diperbarui.');
        redirect('staff_dashboard.php');
    }

    if ($action === 'verify_payment') {
        $paymentStatusInput = trim($_POST['payment_status'] ?? 'pending');

        if (!can_verify_order_payment($currentOrder)) {
            set_flash('danger', 'Pembayaran order ini tidak bisa diverifikasi.');
            redirect('staff_dashboard.php');
        }

        $validPaymentStatuses = ['paid', 'pending', 'failed'];
        if (!in_array($paymentStatusInput, $validPaymentStatuses, true)) {
            set_flash('danger', 'Status pembayaran tidak valid.');
            redirect('staff_dashboard.php');
        }

        $paymentOrderStatus = $paymentStatusInput === 'paid'
            ? 'paid'
            : ($paymentStatusInput === 'failed' ? 'failed' : 'unpaid');

        $latestPaymentStmt = $pdo->prepare("
            SELECT id
            FROM payments
            WHERE order_id = ?
            ORDER BY id DESC
            LIMIT 1
        ");
        $latestPaymentStmt->execute([$orderId]);
        $latestPayment = $latestPaymentStmt->fetch(PDO::FETCH_ASSOC);

        if ($latestPayment) {
            $pdo->prepare("
                UPDATE payments
                SET payment_status = ?,
                    verified_by = ?,
                    paid_at = IF(? = 'paid', NOW(), paid_at),
                    updated_at = NOW()
                WHERE id = ?
            ")->execute([$paymentStatusInput, $user['id'], $paymentStatusInput, $latestPayment['id']]);
        }

        $pdo->prepare("
            UPDATE orders
            SET payment_status = ?,
                updated_at = NOW()
            WHERE id = ?
        ")->execute([$paymentOrderStatus, $orderId]);

        $pdo->prepare("
            INSERT INTO order_services_log (order_id, staff_id, action, description)
            VALUES (?, ?, ?, ?)
        ")->execute([$orderId, $user['id'], 'verify_payment', 'Pembayaran diubah menjadi ' . $paymentStatusInput]);

        set_flash('success', 'Pembayaran berhasil diverifikasi.');
        redirect('staff_dashboard.php');
    }
}

$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT
        o.*,
        u.full_name AS customer_name,
        h.full_name AS staff_name,
        p.payment_method,
        p.proof_image_url
    FROM orders o
    LEFT JOIN users u ON u.id = o.customer_id
    LEFT JOIN users h ON h.id = o.handled_by
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.status <> 'draft'
";
$params = [];

if ($statusFilter !== '') {
    $sql .= " AND o.status = ? ";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY
            CASE
                WHEN o.status = 'ready' THEN 1
                WHEN o.status = 'processing' THEN 2
                WHEN o.status = 'confirmed' THEN 3
                WHEN o.status = 'pending' THEN 4
                WHEN o.status = 'completed' THEN 5
                WHEN o.status = 'cancelled' THEN 6
                ELSE 7
            END,
            o.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_orders,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS total_pending,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS total_confirmed,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) AS total_processing,
        SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) AS total_ready,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS total_completed
    FROM orders
    WHERE status <> 'draft'
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Dashboard Staff';
include __DIR__ . '/includes/header.php';
?>

<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(120px, 1fr));
        gap: 14px;
    }

    .stats-card {
        background: rgba(255,255,255,0.82);
        border: 1px solid rgba(139, 46, 52, 0.08);
        border-radius: 18px;
        padding: 16px;
    }

    .stats-card .label {
        color: #8a7c74;
        font-size: 13px;
        margin-bottom: 6px;
    }

    .stats-card .value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #3c2d28;
    }

    .order-chip {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .order-chip.pending {
        background: rgba(255, 193, 7, 0.18);
        color: #8a5a00;
    }

    .order-chip.ready {
        background: rgba(25, 135, 84, 0.16);
        color: #146c43;
    }

    .pulse-dot {
        display: inline-block;
        width: 9px;
        height: 9px;
        border-radius: 50%;
        margin-right: 6px;
        background: currentColor;
        animation: pulseDot 1.2s infinite;
    }

    @keyframes pulseDot {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.45); opacity: 0.55; }
        100% { transform: scale(1); opacity: 1; }
    }

    @media (max-width: 992px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 576px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="section-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="h4 fw-bold mb-1">Dashboard karyawan</h1>
            <div class="soft-muted">
                Kelola order customer, ambil order, update status proses, dan verifikasi pembayaran.
            </div>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <a href="staff_pos.php" class="btn btn-rustic">+ Buat order offline</a>
            <a href="staff_dashboard.php?status=processing" class="btn btn-outline-rustic">Lihat order diproses</a>

            <form class="d-flex gap-2">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    <?php foreach (['pending', 'confirmed', 'processing', 'ready', 'completed', 'cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>>
                            <?= ucfirst($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline-rustic">Filter</button>
            </form>
        </div>
    </div>
</div>

<div class="stats-grid mb-4">
    <div class="stats-card">
        <div class="label">Total Order</div>
        <div class="value"><?= (int)($stats['total_orders'] ?? 0) ?></div>
    </div>
    <div class="stats-card">
        <div class="label">Pending</div>
        <div class="value"><?= (int)($stats['total_pending'] ?? 0) ?></div>
    </div>
    <div class="stats-card">
        <div class="label">Confirmed</div>
        <div class="value"><?= (int)($stats['total_confirmed'] ?? 0) ?></div>
    </div>
    <div class="stats-card">
        <div class="label">Processing</div>
        <div class="value"><?= (int)($stats['total_processing'] ?? 0) ?></div>
    </div>
    <div class="stats-card">
        <div class="label">Ready</div>
        <div class="value"><?= (int)($stats['total_ready'] ?? 0) ?></div>
    </div>
    <div class="stats-card">
        <div class="label">Completed</div>
        <div class="value"><?= (int)($stats['total_completed'] ?? 0) ?></div>
    </div>
</div>

<div class="table-responsive section-card p-2">
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th style="min-width: 380px;">Order</th>
                <th>Pelanggan</th>
                <th>Status</th>
                <th>Pembayaran</th>
                <th>Total</th>
                <th>Staff</th>
                <th style="min-width: 280px;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        Belum ada order untuk ditampilkan.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($orders as $order): ?>
                <?php
                $orderItems = get_order_items($pdo, $order['id']);
                $claimable = can_claim_order($order, $user);
                $canUpdate = can_update_order_status($order, $user);
                $nextStatuses = allowed_next_statuses($order['status']);
                $canVerifyPayment = can_verify_order_payment($order);
                $rowClass = order_row_class($order);
                ?>
                <tr class="<?= $rowClass ?>">
                    <td>
                        <?php if ($order['status'] === 'pending'): ?>
                            <div class="order-chip pending"><span class="pulse-dot"></span>Order baru</div>
                        <?php elseif ($order['status'] === 'ready'): ?>
                            <div class="order-chip ready"><span class="pulse-dot"></span>Siap diambil / disajikan</div>
                        <?php endif; ?>

                        <div class="fw-bold"><?= e($order['order_code']) ?></div>
                        <div class="small soft-muted mb-2"><?= e(ucwords(str_replace('_', ' ', $order['order_type']))) ?></div>

                        <?php if (!empty($orderItems)): ?>
                            <div class="small mb-2">
                                <strong>Detail pesanan:</strong>
                                <ul class="mb-2 ps-3">
                                    <?php foreach ($orderItems as $item): ?>
                                        <li class="mb-1">
                                            <?= e($item['menu_name']) ?> x <?= (int)$item['quantity'] ?>
                                            <?php if (!empty($item['notes'])): ?>
                                                <br>
                                                <span class="text-muted">Catatan item: <?= e($item['notes']) ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php else: ?>
                            <div class="small text-muted mb-2">Belum ada item.</div>
                        <?php endif; ?>

                        <div class="small mb-2">
                            <strong>Catatan customer:</strong><br>
                            <?= nl2br(e($order['customer_notes'] ?: '-')) ?>
                        </div>

                        <div class="small mb-2">
                            <strong>Diskon:</strong><br>
                            <span class="text-success">- <?= format_rupiah($order['discount_amount'] ?? 0) ?></span>
                        </div>

                        <?php if (!empty($order['delivery_address'])): ?>
                            <div class="small mb-2">
                                <strong>Alamat:</strong><br>
                                <?= nl2br(e($order['delivery_address'])) ?>
                            </div>
                        <?php endif; ?>

                        <div class="small d-flex gap-2 flex-wrap">
                            <a class="text-decoration-none" href="order_detail.php?id=<?= (int)$order['id'] ?>">Lihat detail</a>
                            <?php if (in_array($order['status'], ['pending', 'confirmed', 'processing'], true)): ?>
                                <a class="text-decoration-none" href="staff_order_edit.php?id=<?= (int)$order['id'] ?>">Edit order</a>
                            <?php endif; ?>
                        </div>
                    </td>

                    <td><?= e($order['customer_name']) ?></td>

                    <td>
                        <span class="badge bg-<?= order_badge($order['status']) ?> rounded-pill">
                            <?= e($order['status']) ?>
                        </span>
                    </td>

                    <td>
                        <span class="badge bg-<?= payment_badge($order['payment_status']) ?> rounded-pill">
                            <?= e($order['payment_status']) ?>
                        </span>
                        <div class="small soft-muted"><?= e($order['payment_method'] ?? '-') ?></div>
                    </td>

                    <td><?= format_rupiah($order['total_amount']) ?></td>

                    <td>
                        <?php if (!empty($order['staff_name'])): ?>
                            <div><?= e($order['staff_name']) ?></div>
                            <?php if (!empty($order['handled_by']) && (int)$order['handled_by'] === (int)$user['id']): ?>
                                <div class="small text-success">Sedang kamu tangani</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <div class="d-flex flex-column gap-2">
                            <?php if ($claimable): ?>
                                <form method="post" class="d-flex gap-2 flex-wrap">
                                    <input type="hidden" name="action" value="claim">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-sm btn-outline-rustic">
                                        <?= !empty($order['handled_by']) && (int)$order['handled_by'] === (int)$user['id'] ? 'Sudah di-claim kamu' : 'Claim' ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="small text-muted">
                                    <?php if (in_array($order['status'], ['completed', 'cancelled'], true)): ?>
                                        Order sudah selesai.
                                    <?php elseif (!empty($order['handled_by']) && (int)$order['handled_by'] !== (int)$user['id']): ?>
                                        Sedang ditangani staff lain.
                                    <?php else: ?>
                                        Order tidak bisa di-claim.
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($canUpdate && $order['status'] === 'confirmed'): ?>
                                <form method="post" class="d-flex gap-2 flex-wrap">
                                    <input type="hidden" name="action" value="quick_process">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-sm btn-warning">Quick: Proses</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($canUpdate && $order['status'] === 'processing'): ?>
                                <form method="post" class="d-flex gap-2 flex-wrap">
                                    <input type="hidden" name="action" value="quick_ready">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-sm btn-success">Quick: Ready</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($canUpdate && $order['status'] === 'ready'): ?>
                                <form method="post" class="d-flex gap-2 flex-wrap">
                                    <input type="hidden" name="action" value="quick_complete">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-sm btn-dark">Quick: Complete</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($canUpdate && !empty($nextStatuses)): ?>
                                <form method="post" class="d-flex gap-2 flex-wrap align-items-center">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">

                                    <select name="status" class="form-select form-select-sm" style="width: 150px" required>
                                        <?php foreach ($nextStatuses as $status): ?>
                                            <option value="<?= $status ?>">
                                                <?= ucfirst($status) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <input
                                        type="text"
                                        name="staff_notes"
                                        class="form-control form-control-sm"
                                        style="width: 170px"
                                        placeholder="Catatan"
                                        value="<?= e($order['staff_notes'] ?? '') ?>"
                                    >

                                    <button class="btn btn-sm btn-rustic">Update</button>
                                </form>
                            <?php else: ?>
                                <div class="small text-muted">
                                    Status tidak bisa diubah.
                                </div>
                            <?php endif; ?>

                            <?php if ($canVerifyPayment): ?>
                                <form method="post" class="d-flex gap-2 flex-wrap align-items-center">
                                    <input type="hidden" name="action" value="verify_payment">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">

                                    <select name="payment_status" class="form-select form-select-sm" style="width: 140px">
                                        <option value="paid" <?= ($order['payment_status'] ?? '') === 'paid' ? 'selected' : '' ?>>Paid</option>
                                        <option value="pending" <?= ($order['payment_status'] ?? '') === 'unpaid' ? 'selected' : '' ?>>Pending</option>
                                        <option value="failed" <?= ($order['payment_status'] ?? '') === 'failed' ? 'selected' : '' ?>>Failed</option>
                                    </select>

                                    <button class="btn btn-sm btn-success">Verifikasi</button>
                                </form>
                            <?php else: ?>
                                <div class="small text-muted">Pembayaran tidak bisa diverifikasi.</div>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($statusFilter === '' || in_array($statusFilter, ['pending', 'confirmed', 'processing', 'ready'], true)): ?>
<script>
    setTimeout(function () {
        window.location.reload();
    }, 20000);
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>