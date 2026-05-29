<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['admin','owner']);

if (is_post()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $path = upload_image('gallery_image', __DIR__ . '/uploads/menu') ?: trim($_POST['image_url'] ?? '');
        $pdo->prepare("INSERT INTO gallery (title, image_url, description, sort_order, is_active, created_by) VALUES (?,?,?,?,?,?)")
            ->execute([
                trim($_POST['title'] ?? ''),
                $path,
                trim($_POST['description'] ?? ''),
                (int)($_POST['sort_order'] ?? 0),
                isset($_POST['is_active']) ? 1 : 0,
                current_user()['id']
            ]);
        set_flash('success', 'Item galeri ditambahkan.');
        redirect('admin_gallery.php');
    }
    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $current = $pdo->prepare('SELECT * FROM gallery WHERE id = ?');
        $current->execute([$id]);
        $row = $current->fetch();
        if ($row) {
            $path = upload_image('gallery_image', __DIR__ . '/uploads/menu') ?: trim($_POST['image_url'] ?? '') ?: $row['image_url'];
            $pdo->prepare("UPDATE gallery SET title=?, image_url=?, description=?, sort_order=?, is_active=? WHERE id=?")
                ->execute([
                    trim($_POST['title'] ?? ''),
                    $path,
                    trim($_POST['description'] ?? ''),
                    (int)($_POST['sort_order'] ?? 0),
                    isset($_POST['is_active']) ? 1 : 0,
                    $id
                ]);
            set_flash('success', 'Item galeri diperbarui.');
        }
        redirect('admin_gallery.php');
    }
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM gallery WHERE id = ?')->execute([(int)$_GET['delete']]);
    set_flash('success', 'Item galeri dihapus.');
    redirect('admin_gallery.php');
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM gallery WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}
$gallery = $pdo->query('SELECT * FROM gallery ORDER BY sort_order ASC, id DESC')->fetchAll();
$pageTitle = 'Admin • Galeri';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="section-card p-4">
      <h1 class="h5 fw-bold mb-3"><?= $editing ? 'Edit item galeri' : 'Tambah item galeri' ?></h1>
      <form method="post" enctype="multipart/form-data" class="row g-3">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"><?php endif; ?>
        <div class="col-12">
          <label class="form-label">Judul</label>
          <input type="text" name="title" class="form-control" value="<?= e($editing['title'] ?? '') ?>" required>
        </div>
        <div class="col-12">
          <label class="form-label">URL gambar / path</label>
          <input type="text" name="image_url" class="form-control" value="<?= e($editing['image_url'] ?? '') ?>" placeholder="contoh: assets/img/place.jpg">
        </div>
        <div class="col-12">
          <label class="form-label">Atau upload gambar</label>
          <input type="file" name="gallery_image" class="form-control">
        </div>
        <div class="col-12">
          <label class="form-label">Deskripsi</label>
          <textarea name="description" class="form-control" rows="3"><?= e($editing['description'] ?? '') ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label">Urutan</label>
          <input type="number" name="sort_order" class="form-control" value="<?= e($editing['sort_order'] ?? 0) ?>">
        </div>
        <div class="col-md-6 d-flex align-items-end">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= !isset($editing['is_active']) || (int)$editing['is_active'] === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_active">Aktif tampil</label>
          </div>
        </div>
        <div class="col-12 d-flex justify-content-end gap-2">
          <?php if ($editing): ?><a class="btn btn-outline-rustic" href="admin_gallery.php">Batal</a><?php endif; ?>
          <button class="btn btn-rustic"><?= $editing ? 'Simpan perubahan' : 'Tambah galeri' ?></button>
        </div>
      </form>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="section-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold mb-0">Daftar galeri public</h2>
        <a class="btn btn-outline-rustic" href="admin_dashboard.php">Dashboard</a>
      </div>
      <div class="row g-3">
        <?php foreach ($gallery as $item): ?>
          <div class="col-md-6">
            <div class="gallery-card">
              <img src="<?= e($item['image_url'] ?: 'assets/img/place.jpg') ?>" alt="<?= e($item['title']) ?>">
              <div class="content">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <span class="photo-badge mb-2"><?= e($item['title']) ?></span>
                    <div class="small text-white-50"><?= e($item['description']) ?></div>
                  </div>
                  <div class="d-flex flex-column gap-2">
                    <a class="btn btn-sm btn-light" href="?edit=<?= $item['id'] ?>">Edit</a>
                    <a class="btn btn-sm btn-danger" href="?delete=<?= $item['id'] ?>" onclick="return confirm('Hapus item ini?')">Hapus</a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
