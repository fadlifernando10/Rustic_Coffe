<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
$profile = $pdo->query('SELECT * FROM cafe_profiles LIMIT 1')->fetch();
$menus = $pdo->query("SELECT m.*, c.name AS category_name FROM menus m LEFT JOIN categories c ON c.id = m.category_id WHERE m.is_available = 1 ORDER BY m.is_featured DESC, m.id DESC LIMIT 6")->fetchAll();
$gallery = $pdo->query("SELECT * FROM gallery WHERE is_active = 1 ORDER BY sort_order ASC, id DESC LIMIT 3")->fetchAll();
$stats = [
    'menu' => (int)$pdo->query("SELECT COUNT(*) FROM menus WHERE is_available = 1")->fetchColumn(),
    'customer' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer' AND status='active'")->fetchColumn(),
    'staff' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'staff' AND status='active'")->fetchColumn(),
    'tables' => (int)$pdo->query("SELECT COUNT(*) FROM tables_cafe")->fetchColumn(),
];
$pageTitle = 'Rustic Coffee • Public';
include __DIR__ . '/includes/header.php';
?>
<section class="mb-4">
  <div id="publicHeroCarousel" class="carousel slide carousel-fade carousel-rustic" data-bs-ride="carousel" data-bs-interval="4200">
    <div class="carousel-indicators">
      <button type="button" data-bs-target="#publicHeroCarousel" data-bs-slide-to="0" class="active"></button>
      <button type="button" data-bs-target="#publicHeroCarousel" data-bs-slide-to="1"></button>
      <button type="button" data-bs-target="#publicHeroCarousel" data-bs-slide-to="2"></button>
    </div>
    <div class="carousel-inner">
      <div class="carousel-item active">
        <img src="assets/img/drink.jpg" alt="Signature drink">
        <div class="overlay"></div>
        <div class="caption-wrap">
          <div class="container px-0">
            <span class="badge-float mb-3">⛩️ Public website • desa jejepangan</span>
            <h1 class="display-5 fw-bold mb-2"><?= e($profile['cafe_name'] ?? 'Rustic Coffee') ?></h1>
            <p class="lead mb-4" style="max-width:720px"><?= e($profile['biography'] ?? 'Cafe bernuansa desa jejepangan, dengan taman batu, kayu hangat, lentera, dan menu signature untuk suasana santai.') ?></p>
            <div class="d-flex gap-2 flex-wrap">
              <a href="public_menu.php" class="btn btn-light btn-lg rounded-pill px-4">Lihat Menu</a>
              <a href="login.php" class="btn btn-outline-light btn-lg rounded-pill px-4">Masuk Dashboard</a>
            </div>
          </div>
        </div>
      </div>
      <div class="carousel-item">
        <img src="assets/img/food.jpg" alt="Makanan dan pastry">
        <div class="overlay"></div>
        <div class="caption-wrap">
          <div class="container px-0">
            <span class="badge-float mb-3">🍡 Makanan & dessert</span>
            <h2 class="display-6 fw-bold mb-2">Snack, pastry, dan dessert untuk quality time</h2>
            <p class="lead mb-4" style="max-width:720px">Kami tampilkan foto random bertema minuman, makanan, dan view tempat agar public page terasa hidup sejak pertama dibuka.</p>
            <div class="kpi-strip" style="max-width:860px">
              <div class="kpi"><div class="soft-muted small">Menu aktif</div><div class="h4 mb-0"><?= $stats['menu'] ?></div></div>
              <div class="kpi"><div class="soft-muted small">Customer</div><div class="h4 mb-0"><?= $stats['customer'] ?></div></div>
              <div class="kpi"><div class="soft-muted small">Staff</div><div class="h4 mb-0"><?= $stats['staff'] ?></div></div>
              <div class="kpi"><div class="soft-muted small">Meja cafe</div><div class="h4 mb-0"><?= $stats['tables'] ?></div></div>
            </div>
          </div>
        </div>
      </div>
      <div class="carousel-item">
        <img src="assets/img/place.jpg" alt="View tempat">
        <div class="overlay"></div>
        <div class="caption-wrap">
          <div class="container px-0">
            <span class="badge-float mb-3">🏮 View tempat</span>
            <h2 class="display-6 fw-bold mb-2">Sudut duduk hangat ala village retreat</h2>
            <p class="lead mb-4" style="max-width:720px">Cocok untuk nongkrong, meeting santai, ataupun customer yang ingin memesan langsung dari tampilan website.</p>
            <div class="d-flex gap-3 flex-wrap text-white-50">
              <div>📍 <?= e($profile['address'] ?? 'Dukupuntang, Cirebon') ?></div>
              <div>🕒 <?= e(substr($profile['open_time'] ?? '10:00:00',0,5)) ?> - <?= e(substr($profile['close_time'] ?? '22:00:00',0,5)) ?></div>
              <div>☎️ <?= e($profile['phone'] ?? '-') ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#publicHeroCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
    <button class="carousel-control-next" type="button" data-bs-target="#publicHeroCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
  </div>
</section>

<div class="row g-4 mb-4">
  <div class="col-md-4"><div class="section-card p-4 h-100"><div class="category-pill mb-3">🌾 Suasana</div><h3 class="h4">Hangat, tenang, dan estetik</h3><p class="soft-muted mb-0">Dominasi kayu, warna tanah, lentera, dan sentuhan taman ala desa Jepang bikin cafe terasa santai untuk nongkrong.</p></div></div>
  <div class="col-md-4"><div class="section-card p-4 h-100"><div class="category-pill mb-3">☕ Signature</div><h3 class="h4">Carousel public yang lebih hidup</h3><p class="soft-muted mb-0">Phase 5 menambah carousel besar dengan foto random minuman, makanan, dan view tempat yang tetap selaras dengan tema.</p></div></div>
  <div class="col-md-4"><div class="section-card p-4 h-100"><div class="category-pill mb-3">🧑‍🍳 Operasional</div><h3 class="h4">Admin bisa atur profil & galeri</h3><p class="soft-muted mb-0">Owner dapat mengubah identitas cafe dan item galeri supaya public page mudah diperbarui tanpa menyentuh kode.</p></div></div>
</div>

<div class="d-flex justify-content-between align-items-end mb-3">
  <div>
    <h2 class="fw-bold mb-1">Galeri suasana</h2>
    <p class="soft-muted mb-0">Foto random awal sudah disiapkan, dan bisa diganti lagi dari dashboard admin.</p>
  </div>
  <a href="public_menu.php" class="btn btn-outline-rustic">Lihat menu lengkap</a>
</div>
<div class="row g-4 mb-5">
  <?php foreach ($gallery as $item): ?>
    <?php $img = $item['image_url'] ?: 'assets/img/place.jpg'; ?>
    <div class="col-md-4">
      <div class="gallery-card">
        <img src="<?= e($img) ?>" alt="<?= e($item['title'] ?: 'Galeri') ?>">
        <div class="content">
          <span class="photo-badge mb-2"><?= e($item['title'] ?: 'Galeri') ?></span>
          <div class="small text-white-50"><?= e($item['description'] ?: 'Suasana rustic dengan sentuhan desa jejepangan.') ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="d-flex justify-content-between align-items-end mb-3">
  <div>
    <h2 class="fw-bold mb-1">Menu unggulan</h2>
    <p class="soft-muted mb-0">Contoh menu yang tampil di public dan customer.</p>
  </div>
  <a href="public_menu.php" class="btn btn-outline-rustic">Semua menu</a>
</div>
<div class="row g-4">
  <?php foreach ($menus as $menu): ?>
    <?php
      $fallback = ($menu['category_name'] ?? '') === 'Snack' || ($menu['category_name'] ?? '') === 'Dessert' ? 'assets/img/food.jpg' : 'assets/img/drink.jpg';
      $thumb = $menu['image_url'] ?: $fallback;
    ?>
    <div class="col-md-6 col-xl-4">
      <div class="menu-card p-3 h-100">
        <div class="gallery-card mb-3" style="min-height:220px">
          <img src="<?= e($thumb) ?>" alt="<?= e($menu['name']) ?>">
          <div class="content"><span class="photo-badge"><?= e($menu['category_name'] ?? 'Menu') ?></span></div>
        </div>
        <div class="d-flex justify-content-between align-items-start gap-3">
          <div>
            <div class="category-pill mb-2"><?= e($menu['category_name'] ?? 'Menu') ?></div>
            <h3 class="h5 mb-2"><?= e($menu['name']) ?></h3>
            <p class="soft-muted small mb-2"><?= e($menu['description']) ?></p>
          </div>
          <?php if ((int)$menu['is_featured'] === 1): ?><span class="badge bg-danger rounded-pill">Featured</span><?php endif; ?>
        </div>
        <div class="fw-bold text-danger fs-5"><?= format_rupiah($menu['price']) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="text-center mt-5 footer-note">Phase 5 memakai Bootstrap 5.0.2, carousel public yang lebih hidup, dan modul admin untuk profil cafe serta galeri.</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
