<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['customer']);
$user = current_user();
$orderId = create_or_get_draft_order($pdo, (int)$user['id']);

if (is_post()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_item') {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $menuStmt = $pdo->prepare('SELECT * FROM menus WHERE id = ? AND is_available = 1 LIMIT 1');
        $menuStmt->execute([$menuId]);
        $menu = $menuStmt->fetch();
        if ($menu) {
            $existingStmt = $pdo->prepare('SELECT id, quantity FROM order_items WHERE order_id = ? AND menu_id = ? LIMIT 1');
            $existingStmt->execute([$orderId, $menuId]);
            $existing = $existingStmt->fetch();
            if ($existing) {
                $newQty = $existing['quantity'] + $qty;
                $pdo->prepare('UPDATE order_items SET quantity = ?, subtotal = ? WHERE id = ?')->execute([$newQty, $newQty * $menu['price'], $existing['id']]);
            } else {
                $pdo->prepare('INSERT INTO order_items (order_id, menu_id, menu_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)')->execute([$orderId, $menuId, $menu['name'], $menu['price'], $qty, $menu['price'] * $qty]);
            }
            recalculate_order($pdo, $orderId);
            set_flash('success', 'Item berhasil ditambahkan ke keranjang.');
        }
        redirect('customer_order.php');
    }
    if ($action === 'update_qty') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $itemStmt = $pdo->prepare('SELECT oi.*, o.customer_id FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id WHERE oi.id = ? AND o.id = ? AND o.customer_id = ? LIMIT 1');
        $itemStmt->execute([$itemId, $orderId, $user['id']]);
        $item = $itemStmt->fetch();
        if ($item) {
            $pdo->prepare('UPDATE order_items SET quantity = ?, subtotal = ? WHERE id = ?')->execute([$qty, $qty * $item['price'], $itemId]);
            recalculate_order($pdo, $orderId);
            set_flash('success', 'Qty berhasil diperbarui.');
        }
        redirect('customer_order.php');
    }
    if ($action === 'remove_item') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $pdo->prepare('DELETE oi FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id WHERE oi.id = ? AND o.id = ? AND o.customer_id = ?')->execute([$itemId, $orderId, $user['id']]);
        recalculate_order($pdo, $orderId);
        set_flash('success', 'Item dihapus dari keranjang.');
        redirect('customer_order.php');
    }
    if ($action === 'update_order_meta') {
        $orderType = $_POST['order_type'] ?? 'takeaway';
        $notes = trim($_POST['customer_notes'] ?? '');
        $deliveryAddress = trim($_POST['delivery_address'] ?? '');
        $pdo->prepare('UPDATE orders SET order_type = ?, customer_notes = ?, delivery_address = ? WHERE id = ? AND customer_id = ? AND status = "draft"')->execute([$orderType, $notes, $deliveryAddress, $orderId, $user['id']]);
        recalculate_order($pdo, $orderId);
        set_flash('success', 'Pengaturan order diperbarui.');
        redirect('customer_order.php');
    }
    if ($action === 'checkout') {
        $paymentMethod = $_POST['payment_method'] ?? 'qris';
        $proofPath = upload_image('proof_image', __DIR__ . '/uploads/payment_proofs');
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE order_id = ?');
        $countStmt->execute([$orderId]);
        if ((int)$countStmt->fetchColumn() === 0) {
            set_flash('danger', 'Keranjang masih kosong.');
            redirect('customer_order.php');
        }
        recalculate_order($pdo, $orderId);
        $orderStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ? LIMIT 1');
        $orderStmt->execute([$orderId, $user['id']]);
        $order = $orderStmt->fetch();
        $pdo->prepare("UPDATE orders SET status = 'pending', payment_status = 'unpaid', ordered_at = NOW() WHERE id = ?")->execute([$orderId]);
        $pdo->prepare('INSERT INTO payments (order_id, payment_method, payment_status, amount, proof_image_url, created_by) VALUES (?, ?, ?, ?, ?, ?)')->execute([$orderId, $paymentMethod, $paymentMethod === 'cash' ? 'pending' : 'pending', $order['total_amount'], $proofPath ? basename($proofPath) : null, $user['id']]);
        $_SESSION['last_checkout_order'] = $orderId;
        unset($_SESSION['flash']);
        set_flash('success', 'Checkout berhasil. Staff akan memproses pesanan kamu.');
        // create new draft automatically
        create_or_get_draft_order($pdo, (int)$user['id']);
        redirect('customer_history.php');
    }
}

$orderStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ? LIMIT 1');
$orderStmt->execute([$orderId, $user['id']]);
$order = $orderStmt->fetch();
$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id DESC');
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();
$menus = $pdo->query('SELECT id, name, price FROM menus WHERE is_available = 1 ORDER BY name')->fetchAll();
$pageTitle = 'Keranjang Customer';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="section-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h1 class="h4 fw-bold mb-1">Keranjang & draft order</h1><div class="soft-muted">Kode draft: <?= e($order['order_code']) ?></div></div>
        <a class="btn btn-outline-rustic" href="customer_dashboard.php">Tambah menu lagi</a>
      </div>
      <form method="post" class="row g-3 mb-4">
        <input type="hidden" name="action" value="add_item">
        <div class="col-md-7"><label class="form-label">Tambah menu cepat</label><select class="form-select" name="menu_id"><?php foreach($menus as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['name']) ?> (<?= format_rupiah($m['price']) ?>)</option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Qty</label><input type="number" class="form-control" min="1" value="1" name="quantity"></div>
        <div class="col-md-3 d-grid"><label class="form-label">&nbsp;</label><button class="btn btn-rustic">Tambah</button></div>
      </form>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>Menu</th><th>Harga</th><th>Qty</th><th>Subtotal</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php if (!$items): ?>
            <tr><td colspan="5" class="text-center soft-muted">Belum ada item.</td></tr>
          <?php endif; ?>
          <?php foreach($items as $item): ?>
            <tr>
              <td><div class="fw-bold"><?= e($item['menu_name']) ?></div></td>
              <td><?= format_rupiah($item['price']) ?></td>
              <td>
                <form method="post" class="d-flex gap-2 align-items-center">
                  <input type="hidden" name="action" value="update_qty">
                  <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                  <input type="number" class="form-control form-control-sm" min="1" style="width:80px" name="quantity" value="<?= $item['quantity'] ?>">
                  <button class="btn btn-outline-rustic btn-sm">Simpan</button>
                </form>
              </td>
              <td><?= format_rupiah($item['subtotal']) ?></td>
              <td>
                <form method="post" onsubmit="return confirm('Hapus item ini?')">
                  <input type="hidden" name="action" value="remove_item">
                  <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="section-card p-4 mb-4">
      <h2 class="h5 fw-bold">Pengaturan order</h2>
      <form method="post" class="vstack gap-3 mt-3">
        <input type="hidden" name="action" value="update_order_meta">
        <div><label class="form-label">Tipe order</label><select class="form-select" name="order_type"><option value="takeaway" <?= $order['order_type']==='takeaway'?'selected':'' ?>>Takeaway</option><option value="delivery" <?= $order['order_type']==='delivery'?'selected':'' ?>>Delivery</option><option value="dine_in" <?= $order['order_type']==='dine_in'?'selected':'' ?>>Dine In</option></select></div>
        <div><label class="form-label">Catatan</label><textarea class="form-control" name="customer_notes"><?= e($order['customer_notes']) ?></textarea></div>
        <div><label class="form-label">Alamat delivery</label><textarea class="form-control" name="delivery_address"><?= e($order['delivery_address']) ?></textarea></div>
        <button class="btn btn-outline-rustic">Simpan pengaturan</button>
      </form>
    </div>
    <div class="section-card p-4">
      <h2 class="h5 fw-bold">Checkout</h2>
      <div class="list-group my-3">
        <div class="list-group-item d-flex justify-content-between"><span>Subtotal</span><strong><?= format_rupiah($order['subtotal']) ?></strong></div>
        <div class="list-group-item d-flex justify-content-between"><span>Service / Ongkir</span><strong><?= format_rupiah($order['service_fee']) ?></strong></div>
        <div class="list-group-item d-flex justify-content-between"><span>Total</span><strong class="text-danger"><?= format_rupiah($order['total_amount']) ?></strong></div>
      </div>
      <form method="post" enctype="multipart/form-data" class="vstack gap-3">
        <input type="hidden" name="action" value="checkout">
        <div><label class="form-label">Metode pembayaran</label><select class="form-select" name="payment_method"><option value="qris">QRIS</option><option value="transfer">Transfer</option><option value="ewallet">E-Wallet</option><option value="cash">Cash</option></select></div>
        <div><label class="form-label">Upload bukti bayar (opsional)</label><input type="file" class="form-control" name="proof_image" accept="image/*"></div>
        <button class="btn btn-rustic btn-lg" onclick="return confirm('Checkout order ini sekarang?')">Checkout sekarang</button>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
