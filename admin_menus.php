<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['admin','owner']);

if (is_post()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $name = trim($_POST['name'] ?? '');
        $slug = slugify($_POST['slug'] ?: $name);
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $upload = upload_image('image_file', __DIR__ . '/uploads/menu');
        $imageUrl = $upload ? basename($upload) : trim($_POST['image_url'] ?? '');
        if ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO menus (category_id, name, slug, description, price, stock, image_url, is_available, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$categoryId ?: null, $name, $slug, $description, $price, $stock, $imageUrl ?: null, $isAvailable, $isFeatured]);
            set_flash('success', 'Menu berhasil ditambahkan.');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('UPDATE menus SET category_id = ?, name = ?, slug = ?, description = ?, price = ?, stock = ?, image_url = COALESCE(NULLIF(?,""), image_url), is_available = ?, is_featured = ? WHERE id = ?');
            $stmt->execute([$categoryId ?: null, $name, $slug, $description, $price, $stock, $imageUrl, $isAvailable, $isFeatured, $id]);
            set_flash('success', 'Menu berhasil diperbarui.');
        }
        redirect('admin_menus.php');
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM menus WHERE id = ?')->execute([$id]);
        set_flash('success', 'Menu berhasil dihapus.');
        redirect('admin_menus.php');
    }
}
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$menus = $pdo->query('SELECT m.*, c.name AS category_name FROM menus m LEFT JOIN categories c ON c.id = m.category_id ORDER BY m.id DESC')->fetchAll();
$edit = null; if (isset($_GET['edit'])) { $stmt = $pdo->prepare('SELECT * FROM menus WHERE id = ?'); $stmt->execute([(int)$_GET['edit']]); $edit = $stmt->fetch(); }
$pageTitle = 'CRUD Menu';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="section-card p-4">
      <h1 class="h4 fw-bold mb-3"><?= $edit ? 'Edit menu' : 'Tambah menu baru' ?></h1>
      <form method="post" enctype="multipart/form-data" class="row g-3">
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
        <div class="col-md-6"><label class="form-label">Nama menu</label><input class="form-control" name="name" value="<?= e($edit['name'] ?? '') ?>" required></div>
        <div class="col-md-6"><label class="form-label">Slug</label><input class="form-control" name="slug" value="<?= e($edit['slug'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Kategori</label><select class="form-select" name="category_id"><?php foreach($categories as $c): ?><option value="<?= $c['id'] ?>" <?= isset($edit['category_id']) && (int)$edit['category_id']===(int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Harga</label><input type="number" class="form-control" name="price" value="<?= e($edit['price'] ?? 0) ?>" required></div>
        <div class="col-md-3"><label class="form-label">Stok</label><input type="number" class="form-control" name="stock" value="<?= e($edit['stock'] ?? 0) ?>" required></div>
        <div class="col-12"><label class="form-label">Deskripsi</label><textarea class="form-control" name="description"><?= e($edit['description'] ?? '') ?></textarea></div>
        <div class="col-md-6"><label class="form-label">Upload gambar</label><input type="file" class="form-control" id="image_file" name="image_file" accept="image/*"></div>
        <div class="col-md-6"><label class="form-label">Atau nama file gambar</label><input class="form-control" name="image_url" value="<?= e($edit['image_url'] ?? '') ?>"></div>
        <div class="col-12">
          <label class="form-label">Preview gambar</label>
          <div class="border rounded-4 p-3 bg-light text-center">
            <img id="previewImage" src="<?= !empty($edit['image_url']) ? 'uploads/menu/' . e($edit['image_url']) : 'https://via.placeholder.com/360x220?text=Preview+Menu' ?>" alt="Preview" style="max-width:100%;max-height:220px;border-radius:18px;object-fit:cover;">
          </div>
        </div>
        <div class="col-12 d-flex gap-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_available" id="avail" <?= !isset($edit['is_available']) || (int)$edit['is_available']===1 ? 'checked' : '' ?>><label class="form-check-label" for="avail">Tersedia</label></div><div class="form-check"><input class="form-check-input" type="checkbox" name="is_featured" id="feat" <?= isset($edit['is_featured']) && (int)$edit['is_featured']===1 ? 'checked' : '' ?>><label class="form-check-label" for="feat">Featured</label></div></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-rustic"><?= $edit ? 'Update menu' : 'Tambah menu' ?></button><a href="admin_menus.php" class="btn btn-outline-rustic">Reset</a></div>
      </form>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="section-card p-4"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Daftar menu</h2><a href="admin_dashboard.php" class="btn btn-outline-rustic">Dashboard</a></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead><tbody><?php foreach($menus as $menu): ?><tr><td><div class="fw-bold"><?= e($menu['name']) ?></div><div class="small soft-muted"><?= e($menu['slug']) ?></div></td><td><?= e($menu['category_name'] ?? '-') ?></td><td><?= format_rupiah($menu['price']) ?></td><td><?= e($menu['stock']) ?></td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-rustic" href="admin_menus.php?edit=<?= $menu['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Hapus menu ini?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $menu['id'] ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function(){
  const input = document.getElementById('image_file');
  const preview = document.getElementById('previewImage');
  if (!input || !preview) return;
  input.addEventListener('change', function(){
    const file = this.files && this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e){ preview.src = e.target.result; };
    reader.readAsDataURL(file);
  });
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
