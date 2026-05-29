<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['staff','admin','owner']);
$user = current_user();
$orderId = (int)($_GET['id'] ?? $_POST['order_id'] ?? 0);
if ($orderId <= 0) {
    set_flash('danger', 'Order tidak ditemukan.');
    redirect($user['role'] === 'staff' ? 'staff_dashboard.php' : 'admin_dashboard.php');
}

$stmt = $pdo->prepare('SELECT o.*, u.full_name AS customer_name FROM orders o LEFT JOIN users u ON u.id = o.customer_id WHERE o.id = ? LIMIT 1');
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) {
    set_flash('danger', 'Order tidak ditemukan.');
    redirect($user['role'] === 'staff' ? 'staff_dashboard.php' : 'admin_dashboard.php');
}

$editableStatuses = ['pending','confirmed','processing'];
if (!in_array($order['status'], $editableStatuses, true)) {
    set_flash('danger', 'Order ini sudah tidak bisa diedit.');
    redirect('order_detail.php?id=' . $orderId);
}

if (is_post()) {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_item') {
            $menuId = (int)($_POST['menu_id'] ?? 0);
            $qty = max(1, (int)($_POST['quantity'] ?? 1));
            $notes = trim($_POST['notes'] ?? '');
            $menuStmt = $pdo->prepare('SELECT id, name, price FROM menus WHERE id = ? AND is_available = 1 LIMIT 1');
            $menuStmt->execute([$menuId]);
            $menu = $menuStmt->fetch();
            if ($menu) {
                $existingStmt = $pdo->prepare('SELECT id, quantity FROM order_items WHERE order_id = ? AND menu_id = ? LIMIT 1');
                $existingStmt->execute([$orderId, $menuId]);
                $existing = $existingStmt->fetch();
                if ($existing) {
                    $newQty = (int)$existing['quantity'] + $qty;
                    $pdo->prepare('UPDATE order_items SET quantity = ?, subtotal = ?, notes = ? WHERE id = ?')->execute([$newQty, $newQty * $menu['price'], $notes, $existing['id']]);
                } else {
                    $pdo->prepare('INSERT INTO order_items (order_id, menu_id, menu_name, price, quantity, subtotal, notes) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$orderId, $menu['id'], $menu['name'], $menu['price'], $qty, $qty * $menu['price'], $notes]);
                }
                recalculate_order($pdo, $orderId);
                sync_latest_payment_amount($pdo, $orderId);
                $pdo->prepare('INSERT INTO order_services_log (order_id, staff_id, action, description) VALUES (?, ?, ?, ?)')->execute([$orderId, $user['id'], 'edit_order_add_item', 'Staff menambah item ke order']);
                set_flash('success', 'Item berhasil ditambahkan.');
            }
            redirect('staff_order_edit.php?id=' . $orderId);
        }

        if ($action === 'update_item') {
            $itemId = (int)($_POST['item_id'] ?? 0);
            $qty = max(1, (int)($_POST['quantity'] ?? 1));
            $notes = trim($_POST['notes'] ?? '');
            $itemStmt = $pdo->prepare('SELECT id, price FROM order_items WHERE id = ? AND order_id = ? LIMIT 1');
            $itemStmt->execute([$itemId, $orderId]);
            $item = $itemStmt->fetch();
            if ($item) {
                $pdo->prepare('UPDATE order_items SET quantity = ?, subtotal = ?, notes = ? WHERE id = ?')->execute([$qty, $qty * $item['price'], $notes, $itemId]);
                recalculate_order($pdo, $orderId);
                sync_latest_payment_amount($pdo, $orderId);
                $pdo->prepare('INSERT INTO order_services_log (order_id, staff_id, action, description) VALUES (?, ?, ?, ?)')->execute([$orderId, $user['id'], 'edit_order_update_item', 'Staff mengubah item order']);
                set_flash('success', 'Item berhasil diperbarui.');
            }
            redirect('staff_order_edit.php?id=' . $orderId);
        }

        if ($action === 'remove_item') {
            $itemId = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare('DELETE FROM order_items WHERE id = ? AND order_id = ?')->execute([$itemId, $orderId]);
            recalculate_order($pdo, $orderId);
            sync_latest_payment_amount($pdo, $orderId);
            $pdo->prepare('INSERT INTO order_services_log (order_id, staff_id, action, description) VALUES (?, ?, ?, ?)')->execute([$orderId, $user['id'], 'edit_order_remove_item', 'Staff menghapus item order']);
            set_flash('success', 'Item berhasil dihapus.');
            redirect('staff_order_edit.php?id=' . $orderId);
        }

        if ($action === 'update_meta') {
            $orderType = $_POST['order_type'] ?? $order['order_type'];
            $tableId = (int)($_POST['table_id'] ?? 0);
            $staffNotes = trim($_POST['staff_notes'] ?? '');
            $pdo->prepare('UPDATE orders SET order_type = ?, table_id = ?, staff_notes = ? WHERE id = ?')->execute([$orderType, $tableId ?: null, $staffNotes, $orderId]);
            recalculate_order($pdo, $orderId);
            sync_latest_payment_amount($pdo, $orderId);
            update_table_status_from_order($pdo, $orderId);
            $pdo->prepare('INSERT INTO order_services_log (order_id, staff_id, action, description) VALUES (?, ?, ?, ?)')->execute([$orderId, $user['id'], 'edit_order_meta', 'Staff mengubah metadata order']);
            set_flash('success', 'Pengaturan order diperbarui.');
            redirect('staff_order_edit.php?id=' . $orderId);
        }
    } catch (Throwable $e) {
        set_flash('danger', 'Gagal menyimpan perubahan: ' . $e->getMessage());
        redirect('staff_order_edit.php?id=' . $orderId);
    }
}

$menus = $pdo->query('SELECT id, name, price FROM menus WHERE is_available = 1 ORDER BY name')->fetchAll();
$tables = $pdo->query('SELECT id, table_number, status FROM tables_cafe ORDER BY table_number')->fetchAll();
$items = get_order_items($pdo, $orderId);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$orderId]);
$order = $stmt->fetch();
$pageTitle = 'Edit Order ' . $order['order_code'];
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="section-card p-4 mb-4">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
          <h1 class="h4 fw-bold mb-1">Edit order aktif</h1>
          <div class="soft-muted"><?= e($order['order_code']) ?> • <?= e($order['customer_name']) ?></div>
        </div>
        <a href="order_detail.php?id=<?= $orderId ?>" class="btn btn-outline-rustic">Kembali ke detail</a>
      </div>
      <form method="post" class="row g-3">
        <input type="hidden" name="action" value="add_item">
        <input type="hidden" name="order_id" value="<?= $orderId ?>">
        <div class="col-md-6"><label class="form-label">Tambah menu</label><select name="menu_id" class="form-select"><?php foreach($menus as $menu): ?><option value="<?= $menu['id'] ?>"><?= e($menu['name']) ?> - <?= format_rupiah($menu['price']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Qty</label><input type="number" name="quantity" class="form-control" value="1" min="1"></div>
        <div class="col-md-4"><label class="form-label">Catatan item</label><input type="text" name="notes" class="form-control" placeholder="Less ice, no sugar, dll."></div>
        <div class="col-12"><button class="btn btn-rustic">Tambah item</button></div>
      </form>
    </div>

    <div class="section-card p-4">
      <h2 class="h5 fw-bold mb-3">Item pesanan</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>Menu</th><th>Harga</th><th>Qty</th><th>Catatan</th><th>Subtotal</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php foreach($items as $item): ?>
            <tr>
              <td class="fw-bold"><?= e($item['menu_name']) ?></td>
              <td><?= format_rupiah($item['price']) ?></td>
              <td colspan="2">
                <form method="post" class="row g-2 align-items-center">
                  <input type="hidden" name="action" value="update_item">
                  <input type="hidden" name="order_id" value="<?= $orderId ?>">
                  <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                  <div class="col-md-3"><input type="number" min="1" name="quantity" class="form-control form-control-sm" value="<?= (int)$item['quantity'] ?>"></div>
                  <div class="col-md-9"><input type="text" name="notes" class="form-control form-control-sm" value="<?= e($item['notes']) ?>"></div>
                  <div class="col-12"><button class="btn btn-sm btn-outline-rustic">Simpan perubahan item</button></div>
                </form>
              </td>
              <td><?= format_rupiah($item['subtotal']) ?></td>
              <td>
                <form method="post" onsubmit="return confirm('Hapus item ini?')">
                  <input type="hidden" name="action" value="remove_item">
                  <input type="hidden" name="order_id" value="<?= $orderId ?>">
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
      <h2 class="h5 fw-bold mb-3">Pengaturan order</h2>
      <form method="post" class="vstack gap-3">
        <input type="hidden" name="action" value="update_meta">
        <input type="hidden" name="order_id" value="<?= $orderId ?>">
        <div><label class="form-label">Tipe order</label><select name="order_type" class="form-select"><option value="dine_in" <?= $order['order_type']==='dine_in'?'selected':'' ?>>Dine In</option><option value="takeaway" <?= $order['order_type']==='takeaway'?'selected':'' ?>>Takeaway</option><option value="delivery" <?= $order['order_type']==='delivery'?'selected':'' ?>>Delivery</option></select></div>
        <div><label class="form-label">Meja</label><select name="table_id" class="form-select"><option value="0">Tanpa meja</option><?php foreach($tables as $table): ?><option value="<?= $table['id'] ?>" <?= (int)$order['table_id']===(int)$table['id']?'selected':'' ?>>Meja <?= e($table['table_number']) ?> (<?= e($table['status']) ?>)</option><?php endforeach; ?></select></div>
        <div><label class="form-label">Catatan staff</label><textarea name="staff_notes" class="form-control"><?= e($order['staff_notes']) ?></textarea></div>
        <button class="btn btn-outline-rustic">Simpan pengaturan</button>
      </form>
    </div>
    <div class="section-card p-4">
      <h2 class="h5 fw-bold mb-3">Ringkasan total</h2>
      <div class="list-group">
        <div class="list-group-item d-flex justify-content-between"><span>Status</span><strong><?= e($order['status']) ?></strong></div>
        <div class="list-group-item d-flex justify-content-between"><span>Subtotal</span><strong><?= format_rupiah($order['subtotal']) ?></strong></div>
        <div class="list-group-item d-flex justify-content-between"><span>Service</span><strong><?= format_rupiah($order['service_fee']) ?></strong></div>
        <div class="list-group-item d-flex justify-content-between"><span>Total</span><strong class="text-danger"><?= format_rupiah($order['total_amount']) ?></strong></div>
      </div>
      <div class="small soft-muted mt-3">Perubahan item akan ikut mengubah total order dan nominal pembayaran terakhir.</div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
