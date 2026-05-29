<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['admin','owner']);
$summary = [
  'sales_today' => (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at)=CURDATE() AND status IN ('completed','ready','processing','confirmed','pending')")->fetchColumn(),
  'orders_today' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE() AND status <> 'draft'")->fetchColumn(),
  'menus' => (int)$pdo->query("SELECT COUNT(*) FROM menus")->fetchColumn(),
  'staffs' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='staff'")->fetchColumn(),
];
$recentOrders = $pdo->query("SELECT o.*, u.full_name AS customer_name FROM orders o LEFT JOIN users u ON u.id = o.customer_id WHERE o.status <> 'draft' ORDER BY o.id DESC LIMIT 8")->fetchAll();
$galleryCount = (int)$pdo->query("SELECT COUNT(*) FROM gallery WHERE is_active = 1")->fetchColumn();
$pageTitle = 'Dashboard Admin';
include __DIR__ . '/includes/header.php';
?>
<div class="hero-rustic mb-4"><div class="inner"><span class="kicker">🏯 Admin / Owner • Phase 5</span><h1 class="display-6 fw-bold mt-3">Kontrol penuh operasional Rustic Coffee</h1><p class="text-white-50">Sekarang admin bisa mengelola profil cafe, mengatur galeri public, dan menampilkan carousel yang lebih hidup untuk website.</p></div></div>
<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3"><div class="metric-card p-4"><div class="soft-muted">Penjualan hari ini</div><div class="h3 fw-bold text-danger"><?= format_rupiah($summary['sales_today']) ?></div></div></div>
  <div class="col-md-6 col-xl-3"><div class="metric-card p-4"><div class="soft-muted">Order hari ini</div><div class="h3 fw-bold"><?= $summary['orders_today'] ?></div></div></div>
  <div class="col-md-6 col-xl-3"><div class="metric-card p-4"><div class="soft-muted">Total menu</div><div class="h3 fw-bold"><?= $summary['menus'] ?></div></div></div>
  <div class="col-md-6 col-xl-3"><div class="metric-card p-4"><div class="soft-muted">Galeri aktif</div><div class="h3 fw-bold"><?= $galleryCount ?></div></div></div>
</div>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="section-card p-4 h-100">
      <h2 class="h5 fw-bold">Modul admin</h2>
      <div class="admin-link-grid mt-3">
        <a href="admin_menus.php"><div class="fw-bold">CRUD Menu</div><div class="small soft-muted">Atur daftar menu dan gambar</div></a>
        <a href="admin_categories.php"><div class="fw-bold">Kategori</div><div class="small soft-muted">Kelola kategori menu</div></a>
        <a href="admin_staff.php"><div class="fw-bold">Karyawan</div><div class="small soft-muted">Tambah, edit, hapus staff</div></a>
        <a href="admin_tables.php"><div class="fw-bold">Meja Cafe</div><div class="small soft-muted">Atur kapasitas dan status meja</div></a>
        <a href="admin_cafe.php"><div class="fw-bold">Profil Cafe</div><div class="small soft-muted">Edit identitas dan kontak</div></a>
        <a href="admin_gallery.php"><div class="fw-bold">Galeri Public</div><div class="small soft-muted">Atur foto carousel dan suasana</div></a>
        <a href="admin_reports.php"><div class="fw-bold">Laporan</div><div class="small soft-muted">Pantau penjualan dan order</div></a>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="section-card p-4 mb-4">
      <h2 class="h5 fw-bold mb-3">Order terbaru</h2>
      <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Kode</th><th>Pelanggan</th><th>Status</th><th>Total</th><th></th></tr></thead><tbody><?php foreach($recentOrders as $o): ?><tr><td><?= e($o['order_code']) ?></td><td><?= e($o['customer_name']) ?></td><td><span class="badge bg-<?= order_badge($o['status']) ?> rounded-pill"><?= e($o['status']) ?></span></td><td><?= format_rupiah($o['total_amount']) ?></td><td><a class="btn btn-sm btn-outline-rustic" href="order_detail.php?id=<?= $o['id'] ?>">Detail</a></td></tr><?php endforeach; ?></tbody></table></div>
    </div>
    <div class="section-card p-4">
      <h2 class="h5 fw-bold mb-3">Snapshot performa</h2>
      <div class="row g-3">
        <div class="col-md-4">
          <div class="j-stat">
            <div class="soft-muted small mb-2">Order selesai</div>
            <?php $done = max(1, (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='completed'")->fetchColumn()); ?>
            <div class="chart-bar"><span style="width:<?= min(100, $done * 18) ?>%"></span></div>
            <div class="small mt-2"><?= $done ?> order completed</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="j-stat">
            <div class="soft-muted small mb-2">Pembayaran lunas</div>
            <?php $paid = max(1, (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status='paid'")->fetchColumn()); ?>
            <div class="chart-bar"><span style="width:<?= min(100, $paid * 18) ?>%"></span></div>
            <div class="small mt-2"><?= $paid ?> order paid</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="j-stat">
            <div class="soft-muted small mb-2">Order diproses</div>
            <?php $proc = max(1, (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','confirmed','processing','ready')")->fetchColumn()); ?>
            <div class="chart-bar"><span style="width:<?= min(100, $proc * 18) ?>%"></span></div>
            <div class="small mt-2"><?= $proc ?> order aktif</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
