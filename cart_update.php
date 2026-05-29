<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login(['customer']);

$user = current_user();
$action = $_GET['action'] ?? '';
$itemId = (int)($_GET['item_id'] ?? 0);
$orderId = (int)($_GET['order_id'] ?? 0);

if (!in_array($action, ['plus', 'minus'], true) || $itemId <= 0 || $orderId <= 0) {
    set_flash('danger', 'Permintaan tidak valid.');
    redirect('customer_history.php');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT
            oi.*,
            o.customer_id,
            o.status,
            m.stock,
            m.is_available
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        INNER JOIN menus m ON m.id = oi.menu_id
        WHERE oi.id = :item_id
          AND oi.order_id = :order_id
        LIMIT 1
    ");
    $stmt->execute([
        ':item_id' => $itemId,
        ':order_id' => $orderId
    ]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        throw new Exception('Item pesanan tidak ditemukan.');
    }

    if ((int)$item['customer_id'] !== (int)$user['id']) {
        throw new Exception('Kamu tidak punya akses ke keranjang ini.');
    }

    if ($item['status'] !== 'draft') {
        throw new Exception('Pesanan sudah diproses dan tidak bisa diubah.');
    }

    $currentQty = (int)$item['quantity'];
    $newQty = $action === 'plus' ? $currentQty + 1 : $currentQty - 1;

    if ($action === 'plus' && $newQty > (int)$item['stock']) {
        throw new Exception('Jumlah melebihi stok tersedia.');
    }

    if ($newQty <= 0) {
        $deleteStmt = $pdo->prepare("DELETE FROM order_items WHERE id = :id LIMIT 1");
        $deleteStmt->execute([':id' => $itemId]);
    } else {
        $newSubtotal = $newQty * (float)$item['price'];

        $updateStmt = $pdo->prepare("
            UPDATE order_items
            SET quantity = :quantity,
                subtotal = :subtotal,
                updated_at = NOW()
            WHERE id = :id
        ");
        $updateStmt->execute([
            ':quantity' => $newQty,
            ':subtotal' => $newSubtotal,
            ':id' => $itemId
        ]);
    }

    $sumStmt = $pdo->prepare("
        SELECT COALESCE(SUM(subtotal), 0) AS subtotal, COUNT(*) AS total_items
        FROM order_items
        WHERE order_id = :order_id
    ");
    $sumStmt->execute([':order_id' => $orderId]);
    $sum = $sumStmt->fetch(PDO::FETCH_ASSOC);

    $subtotal = (float)($sum['subtotal'] ?? 0);
    $totalItems = (int)($sum['total_items'] ?? 0);
    $tax = 0;
    $serviceFee = 0;
    $totalAmount = $subtotal + $tax + $serviceFee;

    if ($totalItems <= 0) {
        $deleteOrderStmt = $pdo->prepare("
            DELETE FROM orders
            WHERE id = :id
              AND customer_id = :customer_id
              AND status = 'draft'
            LIMIT 1
        ");
        $deleteOrderStmt->execute([
            ':id' => $orderId,
            ':customer_id' => $user['id']
        ]);

        $pdo->commit();
        set_flash('success', 'Keranjang kosong dan draft order dihapus.');
        redirect('menu.php');
    }

    $updateOrderStmt = $pdo->prepare("
        UPDATE orders
        SET subtotal = :subtotal,
            tax = :tax,
            service_fee = :service_fee,
            total_amount = :total_amount,
            updated_at = NOW()
        WHERE id = :id
    ");
    $updateOrderStmt->execute([
        ':subtotal' => $subtotal,
        ':tax' => $tax,
        ':service_fee' => $serviceFee,
        ':total_amount' => $totalAmount,
        ':id' => $orderId
    ]);

    $pdo->commit();

    set_flash('success', 'Keranjang berhasil diperbarui.');
    redirect('order_detail.php?id=' . $orderId);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    set_flash('danger', $e->getMessage() ?: 'Gagal memperbarui keranjang.');
    redirect('order_detail.php?id=' . $orderId);
}