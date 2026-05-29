<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['admin','owner']);

if (is_post()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $tableNumber = trim($_POST['table_number'] ?? '');
        $capacity = max(1, (int)($_POST['capacity'] ?? 2));
        $status = $_POST['status'] ?? 'available';
        try {
            $pdo->prepare('INSERT INTO tables_cafe (table_number, capacity, status) VALUES (?, ?, ?)')->execute([$tableNumber, $capacity, $status]);
            set_flash('success', 'Meja berhasil ditambahkan.');
        } catch (Throwable $e) {
            set_flash('danger', 'Gagal menambahkan meja. Nomor meja harus unik.');
        }
        redirect('admin_tables.php');
    }
    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $tableNumber = trim($_POST['table_number'] ?? '');
        $capacity = max(1, (int)($_POST['capacity'] ?? 2));
        $status = $_POST['status'] ?? 'available';
        try {
            $pdo->prepare('UPDATE tables_cafe SET table_number = ?, capacity = ?, status = ? WHERE id = ?')->execute([$tableNumber, $capacity, $status, $id]);
            set_flash('success', 'Meja berhasil diperbarui.');
        } catch (Throwable $e) {
            set_flash('danger', 'Gagal memperbarui meja.');
        }
        redirect('admin_tables.php');
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $activeOrders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE table_id = ? AND status IN ('pending','confirmed','processing','ready')");
        $activeOrders->execute([$id]);
        if ((int)$activeOrders->fetchColumn() > 0) {
            set_flash('danger', 'Meja masih dipakai order aktif, belum bisa dihapus.');
        } else {
            $pdo->prepare('DELETE FROM tables_cafe WHERE id = ?')->execute([$id]);
            set_flash('success', 'Meja berhasil dihapus.');
        }
        redirect('admin_tables.php');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM tables_cafe WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
$tables = $pdo->query('SELECT t.*, (SELECT COUNT(*) FROM orders o WHERE o.table_id = t.id AND o.status IN ("pending","confirmed","processing","ready")) AS active_orders FROM tables_cafe t ORDER BY CAST(table_number AS UNSIGNED), table_number')->fetchAll();
$pageTitle = 'Kelola Meja Cafe';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="section-card p-4">
      <h1 class="h4 fw-bold mb-3"><?= $edit ? 'Edit meja' : 'Tambah meja baru' ?></h1>
      <form method="post" class="row g-3">
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
        <div class="col-12"><label class="form-label">Nomor meja</label><input name="table_number" class="form-control" value="<?= e($edit['table_number'] ?? '') ?>" required></div>
        <div class="col-12"><label class="form-label">Kapasitas</label><input type="number" min="1" name="capacity" class="form-control" value="<?= e($edit['capacity'] ?? 2) ?>" required></div>
        <div class="col-12"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['available','occupied','reserved'] as $status): ?><option value="<?= $status ?>" <?= isset($edit['status']) && $edit['status']===$status ? 'selected' : '' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-rustic">Simpan</button><a href="admin_tables.php" class="btn btn-outline-rustic">Reset</a></div>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="section-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
          <h2 class="h5 fw-bold mb-1">Daftar meja</h2>
          <div class="soft-muted">Atur meja dine in untuk membantu staff saat membuat order offline.</div>
        </div>
        <a href="admin_dashboard.php" class="btn btn-outline-rustic">Dashboard</a>
      </div>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>Meja</th><th>Kapasitas</th><th>Status</th><th>Order aktif</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php foreach($tables as $table): ?>
            <tr>
              <td class="fw-bold">Meja <?= e($table['table_number']) ?></td>
              <td><?= (int)$table['capacity'] ?> orang</td>
              <td><span class="badge bg-<?= $table['status']==='available' ? 'success' : ($table['status']==='reserved' ? 'warning text-dark' : 'secondary') ?> rounded-pill"><?= e($table['status']) ?></span></td>
              <td><?= (int)$table['active_orders'] ?></td>
              <td>
                <div class="d-flex gap-2">
                  <a href="admin_tables.php?edit=<?= $table['id'] ?>" class="btn btn-sm btn-outline-rustic">Edit</a>
                  <form method="post" onsubmit="return confirm('Hapus meja ini?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $table['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
