<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login(['admin', 'owner']);

$dateFrom = trim($_GET['date_from'] ?? date('Y-m-01'));
$dateTo = trim($_GET['date_to'] ?? date('Y-m-d'));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $dateFrom = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $dateTo = date('Y-m-d');
}
if ($dateFrom > $dateTo) {
    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
}

$startDateTime = $dateFrom . ' 00:00:00';
$endDateTime = $dateTo . ' 23:59:59';

/**
 * Summary filtered by selected period
 */
$summaryStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_sales,
        COALESCE(SUM(discount_amount), 0) AS total_discount,
        SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_orders,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_orders
    FROM orders
    WHERE status <> 'draft'
      AND created_at BETWEEN :start_dt AND :end_dt
");
$summaryStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

/**
 * Sales by status
 */
$salesByStatusStmt = $pdo->prepare("
    SELECT
        status,
        COUNT(*) AS total_order,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
    WHERE status <> 'draft'
      AND created_at BETWEEN :start_dt AND :end_dt
    GROUP BY status
    ORDER BY total_sales DESC, total_order DESC
");
$salesByStatusStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$salesByStatus = $salesByStatusStmt->fetchAll(PDO::FETCH_ASSOC);

/**
 * Top menus
 */
$topMenusStmt = $pdo->prepare("
    SELECT
        oi.menu_name,
        SUM(oi.quantity) AS qty,
        SUM(oi.subtotal) AS omzet
    FROM order_items oi
    INNER JOIN orders o ON o.id = oi.order_id
    WHERE o.status <> 'draft'
      AND o.created_at BETWEEN :start_dt AND :end_dt
    GROUP BY oi.menu_name
    ORDER BY qty DESC, omzet DESC
    LIMIT 10
");
$topMenusStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$topMenus = $topMenusStmt->fetchAll(PDO::FETCH_ASSOC);

/**
 * Payments recap
 */
$paymentsStmt = $pdo->prepare("
    SELECT
        payment_method,
        payment_status,
        COUNT(*) AS total,
        COALESCE(SUM(amount), 0) AS amount
    FROM payments
    WHERE created_at BETWEEN :start_dt AND :end_dt
    GROUP BY payment_method, payment_status
    ORDER BY amount DESC, total DESC
");
$paymentsStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$payments = $paymentsStmt->fetchAll(PDO::FETCH_ASSOC);

/**
 * Loyalty summary
 */
$voucherUsedStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM vouchers
    WHERE is_used = 1
      AND used_at IS NOT NULL
      AND used_at BETWEEN :start_dt AND :end_dt
");
$voucherUsedStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$voucherUsed = (int)$voucherUsedStmt->fetchColumn();

$totalPointUsedStmt = $pdo->prepare("
    SELECT COALESCE(SUM(points_used), 0)
    FROM vouchers
    WHERE created_at BETWEEN :start_dt AND :end_dt
");
$totalPointUsedStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$totalPointUsed = (int)$totalPointUsedStmt->fetchColumn();

/**
 * Top customers
 */
$topCustomersStmt = $pdo->prepare("
    SELECT
        u.full_name,
        COUNT(o.id) AS total_order,
        COALESCE(SUM(o.total_amount), 0) AS total_spent
    FROM orders o
    INNER JOIN users u ON u.id = o.customer_id
    WHERE o.status <> 'draft'
      AND o.created_at BETWEEN :start_dt AND :end_dt
    GROUP BY o.customer_id, u.full_name
    ORDER BY total_spent DESC, total_order DESC
    LIMIT 5
");
$topCustomersStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$topCustomers = $topCustomersStmt->fetchAll(PDO::FETCH_ASSOC);

/**
 * Daily sales chart
 */
$dailySalesStmt = $pdo->prepare("
    SELECT
        DATE(created_at) AS sale_date,
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
    WHERE status <> 'draft'
      AND created_at BETWEEN :start_dt AND :end_dt
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at) ASC
");
$dailySalesStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$dailySalesRaw = $dailySalesStmt->fetchAll(PDO::FETCH_ASSOC);

$dailySalesMap = [];
foreach ($dailySalesRaw as $row) {
    $dailySalesMap[$row['sale_date']] = [
        'orders' => (int)$row['total_orders'],
        'sales' => (float)$row['total_sales'],
    ];
}

$chartLabels = [];
$chartSalesData = [];
$chartOrdersData = [];

$current = strtotime($dateFrom);
$end = strtotime($dateTo);
while ($current <= $end) {
    $ymd = date('Y-m-d', $current);
    $chartLabels[] = date('d M', $current);
    $chartSalesData[] = $dailySalesMap[$ymd]['sales'] ?? 0;
    $chartOrdersData[] = $dailySalesMap[$ymd]['orders'] ?? 0;
    $current = strtotime('+1 day', $current);
}

/**
 * Status chart
 */
$statusLabels = [];
$statusData = [];
foreach ($salesByStatus as $row) {
    $statusLabels[] = ucfirst(str_replace('_', ' ', $row['status']));
    $statusData[] = (int)$row['total_order'];
}

/**
 * Payment method chart
 */
$paymentMethodSummary = [];
foreach ($payments as $row) {
    $method = $row['payment_method'] ?: 'unknown';
    if (!isset($paymentMethodSummary[$method])) {
        $paymentMethodSummary[$method] = 0;
    }
    $paymentMethodSummary[$method] += (float)$row['amount'];
}

$paymentMethodLabels = array_map(
    fn($v) => ucfirst(str_replace('_', ' ', $v)),
    array_keys($paymentMethodSummary)
);
$paymentMethodData = array_values($paymentMethodSummary);

/**
 * AI INSIGHT SECTION
 * Scoped to selected period when possible
 */
$topMenuStmt = $pdo->prepare("
    SELECT oi.menu_name, SUM(oi.quantity) AS qty
    FROM order_items oi
    INNER JOIN orders o ON o.id = oi.order_id
    WHERE o.status <> 'draft'
      AND o.created_at BETWEEN :start_dt AND :end_dt
    GROUP BY oi.menu_name
    ORDER BY qty DESC, oi.menu_name ASC
    LIMIT 1
");
$topMenuStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$topMenu = $topMenuStmt->fetch(PDO::FETCH_ASSOC);

$lowMenuStmt = $pdo->prepare("
    SELECT oi.menu_name, SUM(oi.quantity) AS qty
    FROM order_items oi
    INNER JOIN orders o ON o.id = oi.order_id
    WHERE o.status <> 'draft'
      AND o.created_at BETWEEN :start_dt AND :end_dt
    GROUP BY oi.menu_name
    HAVING SUM(oi.quantity) > 0
    ORDER BY qty ASC, oi.menu_name ASC
    LIMIT 1
");
$lowMenuStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$lowMenu = $lowMenuStmt->fetch(PDO::FETCH_ASSOC);

$busyDayStmt = $pdo->prepare("
    SELECT DAYNAME(created_at) AS day_name, COUNT(*) AS total
    FROM orders
    WHERE status <> 'draft'
      AND created_at BETWEEN :start_dt AND :end_dt
    GROUP BY DAYNAME(created_at)
    ORDER BY total DESC
    LIMIT 1
");
$busyDayStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$busyDay = $busyDayStmt->fetch(PDO::FETCH_ASSOC);

$avgOrderStmt = $pdo->prepare("
    SELECT AVG(total_amount) AS avg_total
    FROM orders
    WHERE status <> 'draft'
      AND created_at BETWEEN :start_dt AND :end_dt
");
$avgOrderStmt->execute([
    ':start_dt' => $startDateTime,
    ':end_dt' => $endDateTime,
]);
$avgOrder = $avgOrderStmt->fetch(PDO::FETCH_ASSOC);
$avgValue = (float)($avgOrder['avg_total'] ?? 0);

/**
 * PREDICTION + ALERT SYSTEM
 */

// Today's sales and orders
$todaySummaryStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
    WHERE status <> 'draft'
      AND DATE(created_at) = CURDATE()
");
$todaySummary = $todaySummaryStmt->fetch(PDO::FETCH_ASSOC);
$todayOrders = (int)($todaySummary['total_orders'] ?? 0);
$todaySales = (float)($todaySummary['total_sales'] ?? 0);

// Last 7 days daily sales
$last7DaysStmt = $pdo->query("
    SELECT
        DATE(created_at) AS sale_date,
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
    WHERE status <> 'draft'
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
      AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at) ASC
");
$last7DaysRaw = $last7DaysStmt->fetchAll(PDO::FETCH_ASSOC);

$last7Map = [];
foreach ($last7DaysRaw as $row) {
    $last7Map[$row['sale_date']] = [
        'orders' => (int)$row['total_orders'],
        'sales' => (float)$row['total_sales'],
    ];
}

$last7SalesSeries = [];
$last7OrdersSeries = [];
$cursor = strtotime(date('Y-m-d', strtotime('-6 days')));
$cursorEnd = strtotime(date('Y-m-d'));
while ($cursor <= $cursorEnd) {
    $ymd = date('Y-m-d', $cursor);
    $last7SalesSeries[] = $last7Map[$ymd]['sales'] ?? 0;
    $last7OrdersSeries[] = $last7Map[$ymd]['orders'] ?? 0;
    $cursor = strtotime('+1 day', $cursor);
}

$avg7Sales = count($last7SalesSeries) > 0 ? array_sum($last7SalesSeries) / count($last7SalesSeries) : 0;
$avg7Orders = count($last7OrdersSeries) > 0 ? array_sum($last7OrdersSeries) / count($last7OrdersSeries) : 0;

// Simple prediction for tomorrow
$predictedTomorrowSales = round($avg7Sales);
$predictedTomorrowOrders = round($avg7Orders);

// Active orders now
$activeOrdersNow = (int)$pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE status IN ('pending', 'confirmed', 'processing', 'ready')
")->fetchColumn();

// Discount ratio in selected period
$totalSalesValue = (float)($summary['total_sales'] ?? 0);
$totalDiscountValue = (float)($summary['total_discount'] ?? 0);
$discountRatio = $totalSalesValue > 0 ? ($totalDiscountValue / $totalSalesValue) * 100 : 0;

// Alerts
$alerts = [];

if ($avg7Sales > 0 && $todaySales < ($avg7Sales * 0.7)) {
    $alerts[] = [
        'type' => 'danger',
        'title' => 'Penjualan hari ini turun',
        'message' => 'Omzet hari ini lebih rendah dari 70% rata-rata 7 hari terakhir.'
    ];
}

if ($activeOrdersNow >= 8) {
    $alerts[] = [
        'type' => 'warning',
        'title' => 'Order aktif sedang tinggi',
        'message' => 'Jumlah order aktif cukup tinggi. Pertimbangkan tambah staff jaga atau percepat proses dapur.'
    ];
}

if ($discountRatio >= 20) {
    $alerts[] = [
        'type' => 'info',
        'title' => 'Diskon relatif tinggi',
        'message' => 'Nilai diskon pada periode ini sudah melewati 20% dari omzet. Cek efektivitas voucher dan promo.'
    ];
}

if (empty($alerts)) {
    $alerts[] = [
        'type' => 'success',
        'title' => 'Kondisi operasional stabil',
        'message' => 'Belum ada alert penting. Penjualan dan operasional terlihat aman.'
    ];
}

$pageTitle = 'Laporan Admin';
include __DIR__ . '/includes/header.php';
?>

<div class="section-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="h4 fw-bold mb-1">Laporan Admin</h1>
            <div class="soft-muted">Pantau penjualan, pembayaran, loyalty, performa menu, prediksi, dan alert operasional.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="admin_dashboard.php" class="btn btn-outline-rustic">Dashboard</a>
            <a href="admin_reports_print.php?date_from=<?= e($dateFrom) ?>&date_to=<?= e($dateTo) ?>" target="_blank" class="btn btn-rustic">
                Print / PDF
            </a>
            <a href="admin_reports_export.php?date_from=<?= e($dateFrom) ?>&date_to=<?= e($dateTo) ?>" class="btn btn-success">
                Export Excel
            </a>
        </div>
    </div>
</div>

<div class="section-card p-4 mb-4">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Dari tanggal</label>
            <input type="date" name="date_from" class="form-control" value="<?= e($dateFrom) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Sampai tanggal</label>
            <input type="date" name="date_to" class="form-control" value="<?= e($dateTo) ?>" required>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-rustic">Terapkan Filter</button>
            <a href="admin_reports.php" class="btn btn-outline-rustic">Reset</a>
        </div>
    </form>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="section-card p-4 h-100">
            <div class="soft-muted">Total order</div>
            <div class="h3 fw-bold"><?= (int)($summary['total_orders'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="section-card p-4 h-100">
            <div class="soft-muted">Total omzet</div>
            <div class="h3 fw-bold text-danger"><?= format_rupiah($summary['total_sales'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="section-card p-4 h-100">
            <div class="soft-muted">Total diskon</div>
            <div class="h3 fw-bold text-success"><?= format_rupiah($summary['total_discount'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="section-card p-4 h-100">
            <div class="soft-muted">Voucher terpakai</div>
            <div class="h3 fw-bold"><?= $voucherUsed ?></div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="section-card p-4 h-100">
            <div class="soft-muted">Order selesai</div>
            <div class="h3 fw-bold"><?= (int)($summary['completed_orders'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="section-card p-4 h-100">
            <div class="soft-muted">Pembayaran lunas</div>
            <div class="h3 fw-bold"><?= (int)($summary['paid_orders'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="section-card p-4 h-100">
            <div class="soft-muted">Point ditukar</div>
            <div class="h3 fw-bold text-danger"><?= number_format($totalPointUsed) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="section-card p-4 h-100">
            <div class="soft-muted">Periode</div>
            <div class="fw-bold"><?= e($dateFrom) ?></div>
            <div class="soft-muted small">sampai <?= e($dateTo) ?></div>
        </div>
    </div>
</div>

<div class="section-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">🧠 Insight Otomatis</h2>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted mb-1">🏆 Menu Terlaris</div>
                <div class="fw-bold"><?= e($topMenu['menu_name'] ?? '-') ?></div>
                <div class="small"><?= (int)($topMenu['qty'] ?? 0) ?> terjual</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted mb-1">📉 Menu Kurang Laku</div>
                <div class="fw-bold"><?= e($lowMenu['menu_name'] ?? '-') ?></div>
                <div class="small"><?= (int)($lowMenu['qty'] ?? 0) ?> terjual</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted mb-1">📅 Hari Paling Ramai</div>
                <div class="fw-bold"><?= e($busyDay['day_name'] ?? '-') ?></div>
                <div class="small"><?= (int)($busyDay['total'] ?? 0) ?> order</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted mb-1">💸 Rata-rata Transaksi</div>
                <div class="fw-bold"><?= format_rupiah($avgValue) ?></div>
                <div class="small">per order di periode terpilih</div>
            </div>
        </div>
    </div>
</div>

<div class="section-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">🔮 Prediksi Besok</h2>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted mb-1">Prediksi Omzet</div>
                <div class="h4 fw-bold text-danger mb-1"><?= format_rupiah($predictedTomorrowSales) ?></div>
                <div class="small text-muted">berdasarkan rata-rata 7 hari terakhir</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted mb-1">Prediksi Jumlah Order</div>
                <div class="h4 fw-bold mb-1"><?= $predictedTomorrowOrders ?></div>
                <div class="small text-muted">estimasi order masuk besok</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted mb-1">Order Aktif Saat Ini</div>
                <div class="h4 fw-bold mb-1"><?= $activeOrdersNow ?></div>
                <div class="small text-muted">pending, confirmed, processing, ready</div>
            </div>
        </div>
    </div>
</div>

<div class="section-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">🚨 Alert System</h2>
    <div class="row g-3">
        <?php foreach ($alerts as $alert): ?>
            <div class="col-12">
                <div class="alert alert-<?= e($alert['type']) ?> mb-0">
                    <strong><?= e($alert['title']) ?></strong><br>
                    <?= e($alert['message']) ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="section-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">🎯 Rekomendasi Sistem</h2>
    <ul class="mb-0">
        <li class="mb-2">
            Menu <strong><?= e($topMenu['menu_name'] ?? '-') ?></strong> sangat populer, pertimbangkan stok lebih banyak atau bundling promo.
        </li>
        <li class="mb-2">
            Menu <strong><?= e($lowMenu['menu_name'] ?? '-') ?></strong> kurang diminati, bisa diuji dengan promo atau evaluasi resep.
        </li>
        <li class="mb-2">
            Hari <strong><?= e($busyDay['day_name'] ?? '-') ?></strong> paling ramai, pertimbangkan penambahan staff atau prep lebih awal.
        </li>
        <li class="mb-0">
            Rata-rata transaksi customer adalah <strong><?= format_rupiah($avgValue) ?></strong>, bisa dibuat promo minimum belanja agar basket size naik.
        </li>
    </ul>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="section-card p-4">
            <h2 class="h5 fw-bold mb-3">Grafik Penjualan Harian</h2>
            <canvas id="dailySalesChart" height="110"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="section-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Distribusi Status Order</h2>
            <canvas id="statusChart" height="220"></canvas>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="section-card p-4">
            <h2 class="h5 fw-bold mb-3">Grafik Jumlah Order Harian</h2>
            <canvas id="dailyOrdersChart" height="110"></canvas>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="section-card p-4">
            <h2 class="h5 fw-bold mb-3">Nominal per Metode Pembayaran</h2>
            <canvas id="paymentMethodChart" height="110"></canvas>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="section-card p-4">
            <h2 class="h5 fw-bold mb-3">Ringkasan penjualan per status order</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Jumlah</th>
                            <th>Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($salesByStatus)): ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($salesByStatus as $r): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-<?= order_badge($r['status']) ?> rounded-pill">
                                        <?= e($r['status']) ?>
                                    </span>
                                </td>
                                <td><?= e($r['total_order']) ?></td>
                                <td><?= format_rupiah($r['total_sales']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="section-card p-4">
            <h2 class="h5 fw-bold mb-3">Menu terlaris</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Qty</th>
                            <th>Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topMenus)): ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($topMenus as $r): ?>
                            <tr>
                                <td><?= e($r['menu_name']) ?></td>
                                <td><?= e($r['qty']) ?></td>
                                <td><?= format_rupiah($r['omzet']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="section-card p-4">
            <h2 class="h5 fw-bold mb-3">Rekap pembayaran</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Total transaksi</th>
                            <th>Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="4" class="text-center text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($payments as $r): ?>
                            <tr>
                                <td><?= e($r['payment_method']) ?></td>
                                <td>
                                    <span class="badge bg-<?= payment_badge($r['payment_status']) ?> rounded-pill">
                                        <?= e($r['payment_status']) ?>
                                    </span>
                                </td>
                                <td><?= e($r['total']) ?></td>
                                <td><?= format_rupiah($r['amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="section-card p-4">
            <h2 class="h5 fw-bold mb-3">Customer paling loyal</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Order</th>
                            <th>Belanja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topCustomers)): ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($topCustomers as $c): ?>
                            <tr>
                                <td><?= e($c['full_name']) ?></td>
                                <td><?= e($c['total_order']) ?></td>
                                <td><?= format_rupiah($c['total_spent']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const chartLabels = <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>;
const chartSalesData = <?= json_encode($chartSalesData) ?>;
const chartOrdersData = <?= json_encode($chartOrdersData) ?>;
const statusLabels = <?= json_encode($statusLabels, JSON_UNESCAPED_UNICODE) ?>;
const statusData = <?= json_encode($statusData) ?>;
const paymentMethodLabels = <?= json_encode($paymentMethodLabels, JSON_UNESCAPED_UNICODE) ?>;
const paymentMethodData = <?= json_encode($paymentMethodData) ?>;

new Chart(document.getElementById('dailySalesChart'), {
    type: 'line',
    data: {
        labels: chartLabels,
        datasets: [{
            label: 'Omzet',
            data: chartSalesData,
            tension: 0.35,
            fill: false
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: true }
        }
    }
});

new Chart(document.getElementById('dailyOrdersChart'), {
    type: 'bar',
    data: {
        labels: chartLabels,
        datasets: [{
            label: 'Jumlah Order',
            data: chartOrdersData
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: true }
        }
    }
});

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: statusLabels,
        datasets: [{
            data: statusData
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

new Chart(document.getElementById('paymentMethodChart'), {
    type: 'bar',
    data: {
        labels: paymentMethodLabels,
        datasets: [{
            label: 'Nominal Pembayaran',
            data: paymentMethodData
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: true }
        }
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>