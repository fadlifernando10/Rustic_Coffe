<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['staff','admin','owner']);
$user = current_user();
$menus = $pdo->query('SELECT id, name, price, stock FROM menus WHERE is_available = 1 ORDER BY name')->fetchAll();
$tables = $pdo->query('SELECT id, table_number, status FROM tables_cafe ORDER BY table_number')->fetchAll();

if (is_post()) {
    $customerLabel = trim($_POST['customer_label'] ?? 'Pelanggan walk-in');
    $orderType = $_POST['order_type'] ?? 'dine_in';
    $tableId = (int)($_POST['table_id'] ?? 0);
    $paymentMethod = $_POST['payment_method'] ?? 'cash';
    $staffNotes = trim($_POST['staff_notes'] ?? '');
    $menuIds = $_POST['menu_id'] ?? [];
    $qtys = $_POST['quantity'] ?? [];
    $notes = $_POST['item_notes'] ?? [];

    $items = [];
    foreach ($menuIds as $idx => $menuIdRaw) {
        $menuId = (int)$menuIdRaw;
        $qty = max(0, (int)($qtys[$idx] ?? 0));
        if ($menuId <= 0 || $qty <= 0) continue;
        $stmt = $pdo->prepare('SELECT id, name, price FROM menus WHERE id = ? AND is_available = 1 LIMIT 1');
        $stmt->execute([$menuId]);
        $menu = $stmt->fetch();
        if ($menu) {
            $items[] = [
                'menu_id' => $menu['id'],
                'menu_name' => $menu['name'],
                'price' => (float)$menu['price'],
                'qty' => $qty,
                'subtotal' => $qty * (float)$menu['price'],
                'notes' => trim($notes[$idx] ?? ''),
            ];
        }
    }

    if (!$items) {
        set_flash('danger', 'Minimal pilih satu item dengan qty lebih dari 0.');
        redirect('staff_pos.php');
    }

    $pdo->beginTransaction();
    try {
        $walkinCustomerId = get_or_create_walkin_customer($pdo);
        $orderCode = generate_order_code($pdo);
        $customerNotes = 'Walk-in: ' . $customerLabel;
        $status = 'confirmed';
        $paymentStatus = $paymentMethod === 'cash' ? 'paid' : 'unpaid';

        $insertOrder = $pdo->prepare("INSERT INTO orders (order_code, customer_id, handled_by, table_id, order_type, status, payment_status, subtotal, tax, service_fee, total_amount, customer_notes, staff_notes, ordered_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, 0, 0, ?, ?, NOW())");
        $insertOrder->execute([$orderCode, $walkinCustomerId, $user['id'], $tableId ?: null, $orderType, $status, $paymentStatus, $customerNotes, $staffNotes]);
        $orderId = (int)$pdo->lastInsertId();

        $insertItem = $pdo->prepare('INSERT INTO order_items (order_id, menu_id, menu_name, price, quantity, subtotal, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($items as $item) {
            $insertItem->execute([$orderId, $item['menu_id'], $item['menu_name'], $item['price'], $item['qty'], $item['subtotal'], $item['notes']]);
        }

        recalculate_order($pdo, $orderId);
        $orderStmt = $pdo->prepare('SELECT total_amount FROM orders WHERE id = ?');
        $orderStmt->execute([$orderId]);
        $totalAmount = (float)$orderStmt->fetchColumn();

        $insertPayment = $pdo->prepare('INSERT INTO payments (order_id, payment_method, payment_status, amount, transaction_reference, created_by, verified_by, paid_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $insertPayment->execute([
            $orderId,
            $paymentMethod,
            $paymentMethod === 'cash' ? 'paid' : 'pending',
            $totalAmount,
            $paymentMethod === 'cash' ? ('WALKIN-CASH-' . $orderCode) : null,
            $user['id'],
            $paymentMethod === 'cash' ? $user['id'] : null,
            $paymentMethod === 'cash' ? date('Y-m-d H:i:s') : null,
        ]);

        $pdo->prepare('INSERT INTO order_services_log (order_id, staff_id, action, description) VALUES (?, ?, ?, ?)')->execute([
            $orderId,
            $user['id'],
            'create_walkin_order',
            'Staff membuat order offline untuk ' . $customerLabel,
        ]);

        if ($tableId > 0 && $orderType === 'dine_in') {
            $pdo->prepare("UPDATE tables_cafe SET status = 'occupied' WHERE id = ?")->execute([$tableId]);
        }

        $pdo->commit();
        set_flash('success', 'Order offline berhasil dibuat oleh staff.');
        redirect('order_detail.php?id=' . $orderId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', 'Gagal membuat order offline: ' . $e->getMessage());
        redirect('staff_pos.php');
    }
}

$pageTitle = 'Buat Order Offline';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="section-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
          <h1 class="h4 fw-bold mb-1">POS Staff / Order Offline</h1>
          <div class="soft-muted">Untuk pelanggan yang pesan langsung di kasir, bukan secara virtual.</div>
        </div>
        <a href="staff_dashboard.php" class="btn btn-outline-rustic">Kembali ke dashboard</a>
      </div>
      <form method="post" class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nama / label pelanggan</label>
          <input type="text" class="form-control" name="customer_label" placeholder="Contoh: Meja 3 / Pak Dedi" value="Pelanggan walk-in">
        </div>
        <div class="col-md-3">
          <label class="form-label">Tipe order</label>
          <select class="form-select" name="order_type">
            <option value="dine_in">Dine In</option>
            <option value="takeaway">Takeaway</option>
            <option value="delivery">Delivery</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Meja</label>
          <select class="form-select" name="table_id">
            <option value="0">Tanpa meja</option>
            <?php foreach($tables as $table): ?>
              <option value="<?= $table['id'] ?>">Meja <?= e($table['table_number']) ?> (<?= e($table['status']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Metode pembayaran</label>
          <select class="form-select" name="payment_method">
            <option value="cash">Cash</option>
            <option value="qris">QRIS</option>
            <option value="transfer">Transfer</option>
            <option value="ewallet">E-Wallet</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Catatan staff</label>
          <input type="text" class="form-control" name="staff_notes" placeholder="Contoh: pelanggan minta cepat">
        </div>

        <div class="col-12">
          <div class="border rounded-4 p-3 bg-light">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
              <h2 class="h5 fw-bold mb-0">Item pesanan</h2>
              <div class="small soft-muted">Isi minimal satu baris. Kamu bisa pakai beberapa baris sekaligus.</div>
            </div>
            <div class="row g-3">
              <?php for ($i = 0; $i < 6; $i++): ?>
                <div class="col-12">
                  <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                      <label class="form-label">Menu</label>
                      <select class="form-select" name="menu_id[]">
                        <option value="0">Pilih menu</option>
                        <?php foreach($menus as $menu): ?>
                          <option value="<?= $menu['id'] ?>"><?= e($menu['name']) ?> - <?= format_rupiah($menu['price']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-2">
                      <label class="form-label">Qty</label>
                      <input type="number" class="form-control" name="quantity[]" min="0" value="<?= $i === 0 ? 1 : 0 ?>">
                    </div>
                    <div class="col-md-5">
                      <label class="form-label">Catatan item</label>
                      <input type="text" class="form-control" name="item_notes[]" placeholder="Less sugar / no ice / dsb.">
                    </div>
                  </div>
                </div>
              <?php endfor; ?>
            </div>
          </div>
        </div>

        <div class="col-12 d-flex gap-2 flex-wrap">
          <button class="btn btn-rustic btn-lg">Buat order offline</button>
          <a href="staff_dashboard.php" class="btn btn-outline-rustic btn-lg">Batal</a>
        </div>
      </form>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="section-card p-4 mb-4">
      <h2 class="h5 fw-bold mb-3">Alur yang dipakai</h2>
      <div class="small soft-muted">
        Staff sekarang bisa membuat order langsung dari kasir. Order akan masuk sebagai <strong>confirmed</strong>, lalu bisa dilanjutkan ke <strong>processing</strong>, <strong>ready</strong>, dan <strong>completed</strong> dari dashboard staff.
      </div>
    </div>
    <div class="section-card p-4">
      <h2 class="h5 fw-bold mb-3">Catatan phase 3</h2>
      <ul class="mb-0 small soft-muted">
        <li>Bootstrap 5.0.2 tetap dipakai.</li>
        <li>Order detail sekarang punya halaman sendiri.</li>
        <li>Staff bisa membuat pesanan offline / walk-in.</li>
      </ul>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
