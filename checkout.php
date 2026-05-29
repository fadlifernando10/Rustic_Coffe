<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login(['customer']);

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('danger', 'Metode request tidak valid.');
    redirect('menu.php');
}

$orderId = (int)($_POST['order_id'] ?? 0);

if ($orderId <= 0) {
    set_flash('danger', 'Order tidak valid.');
    redirect('menu.php');
}

try {
    $stmt = $pdo->prepare("
        SELECT id, customer_id, status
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
        throw new Exception('Order tidak ditemukan.');
    }

    if ($order['status'] !== 'draft') {
        throw new Exception('Order ini sudah tidak bisa di-checkout.');
    }

    $itemStmt = $pdo->prepare("
        SELECT COUNT(*) AS total_items
        FROM order_items
        WHERE order_id = :order_id
    ");
    $itemStmt->execute([':order_id' => $orderId]);
    $itemData = $itemStmt->fetch(PDO::FETCH_ASSOC);

    if ((int)($itemData['total_items'] ?? 0) <= 0) {
        throw new Exception('Keranjang kosong. Tambahkan item terlebih dahulu.');
    }

    redirect('payment_checkout.php?id=' . $orderId);
} catch (Throwable $e) {
    set_flash('danger', $e->getMessage() ?: 'Checkout gagal.');
    redirect('order_detail.php?id=' . $orderId);
}