<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login(['admin','owner']);

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

$start = $dateFrom . ' 00:00:00';
$end = $dateTo . ' 23:59:59';

/**
 * AMBIL DATA ORDER
 */
$stmt = $pdo->prepare("
    SELECT 
        o.order_code,
        u.full_name,
        o.status,
        o.payment_status,
        o.total_amount,
        o.discount_amount,
        o.created_at
    FROM orders o
    JOIN users u ON u.id = o.customer_id
    WHERE o.status <> 'draft'
      AND o.created_at BETWEEN :start AND :end
    ORDER BY o.created_at DESC
");
$stmt->execute([
    ':start' => $start,
    ':end' => $end
]);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

/**
 * HEADER DOWNLOAD
 */
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="laporan_' . $dateFrom . '_to_' . $dateTo . '.csv"');

$output = fopen('php://output', 'w');

/**
 * JUDUL
 */
fputcsv($output, ['LAPORAN RUSTIC COFFEE']);
fputcsv($output, ["Periode: $dateFrom sampai $dateTo"]);
fputcsv($output, []);

/**
 * HEADER TABLE
 */
fputcsv($output, [
    'Kode Order',
    'Customer',
    'Status',
    'Payment',
    'Total',
    'Diskon',
    'Tanggal'
]);

/**
 * DATA
 */
foreach ($orders as $o) {
    fputcsv($output, [
        $o['order_code'],
        $o['full_name'],
        $o['status'],
        $o['payment_status'],
        $o['total_amount'],
        $o['discount_amount'],
        $o['created_at']
    ]);
}

/**
 * TOTAL
 */
$total = 0;
$discount = 0;

foreach ($orders as $o) {
    $total += $o['total_amount'];
    $discount += $o['discount_amount'];
}

fputcsv($output, []);
fputcsv($output, ['TOTAL', '', '', '', $total, $discount]);

fclose($output);
exit;