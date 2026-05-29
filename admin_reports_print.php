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
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Admin - Print</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #222;
            margin: 24px;
            font-size: 12px;
        }
        h1, h2, h3 {
            margin: 0 0 10px;
        }
        .header {
            margin-bottom: 24px;
        }
        .muted {
            color: #666;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        .card {
            border: 1px solid #ddd;
            padding: 12px;
            border-radius: 8px;
        }
        .card .label {
            color: #666;
            font-size: 11px;
        }
        .card .value {
            font-size: 20px;
            font-weight: bold;
            margin-top: 6px;
        }
        .section {
            margin-bottom: 26px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f5f5f5;
        }
        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }
        .print-actions {
            margin-bottom: 20px;
        }
        .print-actions button,
        .print-actions a {
            display: inline-block;
            padding: 8px 12px;
            border: 1px solid #999;
            background: #fff;
            color: #222;
            text-decoration: none;
            border-radius: 6px;
            margin-right: 8px;
            cursor: pointer;
        }
        @media print {
            .print-actions {
                display: none;
            }
            body {
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="print-actions">
        <button onclick="window.print()">Print / Save as PDF</button>
        <a href="admin_reports.php?date_from=<?= e($dateFrom) ?>&date_to=<?= e($dateTo) ?>">Kembali</a>
    </div>

    <div class="header">
        <h1>Laporan Admin Rustic Coffee</h1>
        <div class="muted">Periode: <?= e($dateFrom) ?> s/d <?= e($dateTo) ?></div>
        <div class="muted">Dicetak pada: <?= date('Y-m-d H:i:s') ?></div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="label">Total Order</div>
            <div class="value"><?= (int)($summary['total_orders'] ?? 0) ?></div>
        </div>
        <div class="card">
            <div class="label">Total Omzet</div>
            <div class="value"><?= format_rupiah($summary['total_sales'] ?? 0) ?></div>
        </div>
        <div class="card">
            <div class="label">Total Diskon</div>
            <div class="value"><?= format_rupiah($summary['total_discount'] ?? 0) ?></div>
        </div>
        <div class="card">
            <div class="label">Voucher Terpakai</div>
            <div class="value"><?= $voucherUsed ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="label">Order Selesai</div>
            <div class="value"><?= (int)($summary['completed_orders'] ?? 0) ?></div>
        </div>
        <div class="card">
            <div class="label">Pembayaran Lunas</div>
            <div class="value"><?= (int)($summary['paid_orders'] ?? 0) ?></div>
        </div>
        <div class="card">
            <div class="label">Point Ditukar</div>
            <div class="value"><?= number_format($totalPointUsed) ?></div>
        </div>
        <div class="card">
            <div class="label">Periode</div>
            <div class="value" style="font-size:14px;"><?= e($dateFrom) ?> - <?= e($dateTo) ?></div>
        </div>
    </div>

    <div class="two-col">
        <div class="section">
            <h3>Penjualan per Status</h3>
            <table>
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Jumlah</th>
                        <th>Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($salesByStatus)): ?>
                        <tr><td colspan="3">Belum ada data.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($salesByStatus as $r): ?>
                        <tr>
                            <td><?= e($r['status']) ?></td>
                            <td><?= e($r['total_order']) ?></td>
                            <td><?= format_rupiah($r['total_sales']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h3>Menu Terlaris</h3>
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Qty</th>
                        <th>Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topMenus)): ?>
                        <tr><td colspan="3">Belum ada data.</td></tr>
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

    <div class="section">
        <h3>Rekap Pembayaran</h3>
        <table>
            <thead>
                <tr>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Total Transaksi</th>
                    <th>Nominal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="4">Belum ada data.</td></tr>
                <?php endif; ?>
                <?php foreach ($payments as $r): ?>
                    <tr>
                        <td><?= e($r['payment_method']) ?></td>
                        <td><?= e($r['payment_status']) ?></td>
                        <td><?= e($r['total']) ?></td>
                        <td><?= format_rupiah($r['amount']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="section">
        <h3>Customer Paling Loyal</h3>
        <table>
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Total Order</th>
                    <th>Total Belanja</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topCustomers)): ?>
                    <tr><td colspan="3">Belum ada data.</td></tr>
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

    <script>
        window.onload = function () {
            setTimeout(function () {
                window.print();
            }, 400);
        };
    </script>
</body>
</html>