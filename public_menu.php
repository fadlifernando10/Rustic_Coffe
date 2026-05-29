<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
$keyword = trim($_GET['search'] ?? '');
$categoryId = (int)($_GET['category_id'] ?? 0);
$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
$sql = "SELECT m.*, c.name AS category_name FROM menus m LEFT JOIN categories c ON c.id = m.category_id WHERE m.is_available = 1";
$params = [];
if ($keyword !== '') {
    $sql .= " AND (m.name LIKE :search OR m.description LIKE :search)";
    $params['search'] = '%' . $keyword . '%';
}
if ($categoryId > 0) {
    $sql .= " AND m.category_id = :category_id";
    $params['category_id'] = $categoryId;
}
$sql .= " ORDER BY c.name, m.name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$menus = $stmt->fetchAll();
$pageTitle = 'Menu Public';
include __DIR__ . '/includes/header.php';
?>
<div class="section-card p-4 mb-4">
  <div class="row g-3 align-items-end">
    <div class="col-lg-7">
      <span class="kicker text-dark" style="background:#fff4e1">🍵 Daftar Menu Public</span>
      <h1 class="h2 fw-bold mt-3 mb-2">Jelajahi menu Rustic Coffee</h1>
      <p class="soft-muted mb-0">Tampilan public bebas, dibuat lebih editorial dan hangat dengan nuansa desa jejepangan.</p>
    </div>
    <div class="col-lg-5">
      <form class="row g-2">
        <div class="col-md-7"><input type="text" class="form-control" name="search" placeholder="Cari menu..." value="<?= e($keyword) ?>"></div>
        <div class="col-md-5"><select class="form-select" name="category_id"><option value="0">Semua kategori</option><?php foreach($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $categoryId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-rustic" type="submit">Filter</button><a class="btn btn-outline-rustic" href="public_menu.php">Reset</a></div>
      </form>
    </div>
  </div>
</div>
<div class="row g-4">
  <?php foreach ($menus as $menu): ?>
    <div class="col-md-6 col-xl-4">
      <div class="menu-card p-3 h-100">
        <div class="menu-thumb mb-3"><?= e(substr($menu['name'], 0, 20)) ?></div>
        <div class="category-pill mb-2"><?= e($menu['category_name'] ?? 'Menu') ?></div>
        <h3 class="h5"><?= e($menu['name']) ?></h3>
        <p class="small soft-muted"><?= e($menu['description']) ?></p>
        <div class="fw-bold text-danger fs-5"><?= format_rupiah($menu['price']) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
