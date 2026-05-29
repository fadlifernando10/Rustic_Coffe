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
$customerNotes = trim($_POST['customer_notes'] ?? '');
$deliveryAddress = trim($_POST['delivery_address'] ?? '');

if ($orderId <= 0) {
    set_flash('danger', 'Order tidak valid.');
    redirect('menu.php');
}

try {
    $stmt = $pdo->prepare("
        UPDATE orders
        SET customer_notes = :customer_notes,
            delivery_address = :delivery_address,
            updated_at = NOW()
        WHERE id = :id
          AND customer_id = :customer_id
          AND status = 'draft'
    ");
    $stmt->execute([
        ':customer_notes' => $customerNotes !== '' ? $customerNotes : null,
        ':delivery_address' => $deliveryAddress !== '' ? $deliveryAddress : null,
        ':id' => $orderId,
        ':customer_id' => $user['id']
    ]);

    set_flash('success', 'Catatan pesanan berhasil disimpan.');
    redirect('order_detail.php?id=' . $orderId);
} catch (Throwable $e) {
    set_flash('danger', $e->getMessage() ?: 'Gagal menyimpan catatan.');
    redirect('order_detail.php?id=' . $orderId);
}