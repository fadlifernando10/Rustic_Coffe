<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['admin','owner']);
if (is_post()) {
  $action = $_POST['action'] ?? '';
  if ($action === 'create') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $position = trim($_POST['position'] ?? 'Staff');
    $employeeCode = trim($_POST['employee_code'] ?? '');
    $pdo->beginTransaction();
    try {
      $pdo->prepare("INSERT INTO users (full_name,email,phone,password_hash,role,status) VALUES (?,?,?,?, 'staff','active')")->execute([$fullName,$email,$phone,password_hash($password,PASSWORD_DEFAULT)]);
      $uid = (int)$pdo->lastInsertId();
      $pdo->prepare('INSERT INTO staff_profiles (user_id, employee_code, position) VALUES (?,?,?)')->execute([$uid,$employeeCode ?: ('STF-' . str_pad((string)$uid,3,'0',STR_PAD_LEFT)),$position]);
      $pdo->commit();
      set_flash('success','Karyawan baru berhasil ditambahkan.');
    } catch (Throwable $e) {
      $pdo->rollBack();
      set_flash('danger','Gagal menambahkan karyawan. Pastikan email/nomor unik.');
    }
    redirect('admin_staff.php');
  }
  if ($action === 'update') {
    $id = (int)($_POST['id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $position = trim($_POST['position'] ?? 'Staff');
    $employeeCode = trim($_POST['employee_code'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $pdo->beginTransaction();
    try {
      $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, status = ? WHERE id = ?')->execute([$fullName,$email,$phone,$status,$id]);
      $pdo->prepare('UPDATE staff_profiles SET employee_code = ?, position = ? WHERE user_id = ?')->execute([$employeeCode,$position,$id]);
      $pdo->commit();
      set_flash('success','Data karyawan diperbarui.');
    } catch (Throwable $e) {
      $pdo->rollBack();
      set_flash('danger','Gagal memperbarui karyawan.');
    }
    redirect('admin_staff.php');
  }
  if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "staff"')->execute([$id]);
    set_flash('success','Karyawan dihapus.');
    redirect('admin_staff.php');
  }
}
$edit = null; if (isset($_GET['edit'])) { $st=$pdo->prepare('SELECT u.*, sp.employee_code, sp.position FROM users u LEFT JOIN staff_profiles sp ON sp.user_id=u.id WHERE u.id=? AND u.role="staff"'); $st->execute([(int)$_GET['edit']]); $edit=$st->fetch(); }
$rows = $pdo->query("SELECT u.*, sp.employee_code, sp.position FROM users u LEFT JOIN staff_profiles sp ON sp.user_id=u.id WHERE u.role='staff' ORDER BY u.id DESC")->fetchAll();
$pageTitle = 'CRUD Karyawan';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-5"><div class="section-card p-4"><h1 class="h4 fw-bold mb-3"><?= $edit ? 'Edit karyawan' : 'Tambah karyawan baru' ?></h1><form method="post" class="row g-3"><input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>"><?php if($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?><div class="col-md-6"><label class="form-label">Nama</label><input class="form-control" name="full_name" value="<?= e($edit['full_name'] ?? '') ?>" required></div><div class="col-md-6"><label class="form-label">Kode pegawai</label><input class="form-control" name="employee_code" value="<?= e($edit['employee_code'] ?? '') ?>"></div><div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?= e($edit['email'] ?? '') ?>" required></div><div class="col-md-6"><label class="form-label">No. HP</label><input class="form-control" name="phone" value="<?= e($edit['phone'] ?? '') ?>" required></div><?php if(!$edit): ?><div class="col-md-6"><label class="form-label">Password awal</label><input type="password" class="form-control" name="password" required></div><?php endif; ?><div class="col-md-6"><label class="form-label">Posisi</label><input class="form-control" name="position" value="<?= e($edit['position'] ?? '') ?>" required></div><?php if($edit): ?><div class="col-md-6"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active" <?= $edit['status']==='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $edit['status']==='inactive'?'selected':'' ?>>Inactive</option><option value="suspended" <?= $edit['status']==='suspended'?'selected':'' ?>>Suspended</option></select></div><?php endif; ?><div class="col-12 d-flex gap-2"><button class="btn btn-rustic">Simpan</button><a href="admin_staff.php" class="btn btn-outline-rustic">Reset</a></div></form></div></div>
  <div class="col-lg-7"><div class="section-card p-4"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Daftar karyawan</h2><a href="admin_dashboard.php" class="btn btn-outline-rustic">Dashboard</a></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Kode</th><th>Nama</th><th>Kontak</th><th>Posisi</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= e($row['employee_code']) ?></td><td><?= e($row['full_name']) ?></td><td><div><?= e($row['email']) ?></div><div class="small soft-muted"><?= e($row['phone']) ?></div></td><td><?= e($row['position']) ?></td><td><span class="badge bg-<?= $row['status']==='active' ? 'success' : ($row['status']==='inactive' ? 'secondary' : 'danger') ?> rounded-pill"><?= e($row['status']) ?></span></td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-rustic" href="admin_staff.php?edit=<?= $row['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Hapus karyawan ini?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
