<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['admin','owner']);
if (is_post()) {
  $action = $_POST['action'] ?? '';
  if ($action === 'create') {
    $name = trim($_POST['name'] ?? '');
    $slug = slugify($_POST['slug'] ?: $name);
    $description = trim($_POST['description'] ?? '');
    $pdo->prepare('INSERT INTO categories (name, slug, description, is_active) VALUES (?, ?, ?, 1)')->execute([$name, $slug, $description]);
    set_flash('success', 'Kategori ditambahkan.');
  }
  if ($action === 'update') {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare('UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?')->execute([trim($_POST['name']), slugify($_POST['slug'] ?: $_POST['name']), trim($_POST['description']), $id]);
    set_flash('success', 'Kategori diperbarui.');
  }
  if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    set_flash('success', 'Kategori dihapus.');
  }
  redirect('admin_categories.php');
}
$edit = null; if (isset($_GET['edit'])) { $st=$pdo->prepare('SELECT * FROM categories WHERE id=?'); $st->execute([(int)$_GET['edit']]); $edit=$st->fetch(); }
$rows = $pdo->query('SELECT * FROM categories ORDER BY id DESC')->fetchAll();
$pageTitle = 'CRUD Kategori';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-5"><div class="section-card p-4"><h1 class="h4 fw-bold mb-3"><?= $edit ? 'Edit kategori' : 'Tambah kategori' ?></h1><form method="post" class="row g-3"><input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>"><?php if($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?><div class="col-md-6"><label class="form-label">Nama</label><input class="form-control" name="name" value="<?= e($edit['name'] ?? '') ?>" required></div><div class="col-md-6"><label class="form-label">Slug</label><input class="form-control" name="slug" value="<?= e($edit['slug'] ?? '') ?>"></div><div class="col-12"><label class="form-label">Deskripsi</label><textarea class="form-control" name="description"><?= e($edit['description'] ?? '') ?></textarea></div><div class="col-12 d-flex gap-2"><button class="btn btn-rustic">Simpan</button><a class="btn btn-outline-rustic" href="admin_categories.php">Reset</a></div></form></div></div>
  <div class="col-lg-7"><div class="section-card p-4"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Daftar kategori</h2><a href="admin_dashboard.php" class="btn btn-outline-rustic">Dashboard</a></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama</th><th>Slug</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= e($row['slug']) ?></td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-rustic" href="admin_categories.php?edit=<?= $row['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Hapus kategori ini?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
