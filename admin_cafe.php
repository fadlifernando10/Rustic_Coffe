<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login(['admin','owner']);

$profile = $pdo->query('SELECT * FROM cafe_profiles LIMIT 1')->fetch();

if (is_post()) {
    $id = (int)($profile['id'] ?? 0);
    $logoPath = upload_image('logo_image', __DIR__ . '/uploads/menu');
    $bannerPath = upload_image('banner_image', __DIR__ . '/uploads/menu');
    $data = [
        trim($_POST['cafe_name'] ?? 'Rustic Coffee'),
        trim($_POST['tagline'] ?? ''),
        trim($_POST['biography'] ?? ''),
        trim($_POST['address'] ?? ''),
        trim($_POST['phone'] ?? ''),
        trim($_POST['email'] ?? ''),
        trim($_POST['instagram'] ?? ''),
        trim($_POST['whatsapp'] ?? ''),
        trim($_POST['open_time'] ?? ''),
        trim($_POST['close_time'] ?? ''),
        trim($_POST['maps_link'] ?? ''),
        $logoPath ?: ($profile['logo_url'] ?? null),
        $bannerPath ?: ($profile['banner_url'] ?? null),
        current_user()['id']
    ];
    if ($id > 0) {
        $sql = "UPDATE cafe_profiles SET cafe_name=?, tagline=?, biography=?, address=?, phone=?, email=?, instagram=?, whatsapp=?, open_time=?, close_time=?, maps_link=?, logo_url=?, banner_url=?, updated_by=? WHERE id=?";
        $data[] = $id;
        $pdo->prepare($sql)->execute($data);
    } else {
        $sql = "INSERT INTO cafe_profiles (cafe_name, tagline, biography, address, phone, email, instagram, whatsapp, open_time, close_time, maps_link, logo_url, banner_url, updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $pdo->prepare($sql)->execute($data);
    }
    set_flash('success', 'Profil cafe berhasil diperbarui.');
    redirect('admin_cafe.php');
}

$profile = $pdo->query('SELECT * FROM cafe_profiles LIMIT 1')->fetch();
$pageTitle = 'Admin • Profil Cafe';
include __DIR__ . '/includes/header.php';
?>
<div class="section-card p-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
      <h1 class="h4 fw-bold mb-1">Kelola profil cafe</h1>
      <div class="soft-muted">Atur identitas cafe yang tampil di halaman public dan customer.</div>
    </div>
    <a class="btn btn-outline-rustic" href="admin_dashboard.php">Kembali ke dashboard</a>
  </div>

  <form method="post" enctype="multipart/form-data" class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Nama cafe</label>
      <input type="text" name="cafe_name" class="form-control" value="<?= e($profile['cafe_name'] ?? '') ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Tagline</label>
      <input type="text" name="tagline" class="form-control" value="<?= e($profile['tagline'] ?? '') ?>">
    </div>
    <div class="col-12">
      <label class="form-label">Biografi</label>
      <textarea name="biography" class="form-control" rows="4"><?= e($profile['biography'] ?? '') ?></textarea>
    </div>
    <div class="col-md-6">
      <label class="form-label">Alamat</label>
      <textarea name="address" class="form-control" rows="3"><?= e($profile['address'] ?? '') ?></textarea>
    </div>
    <div class="col-md-3">
      <label class="form-label">Jam buka</label>
      <input type="time" name="open_time" class="form-control" value="<?= e(substr($profile['open_time'] ?? '',0,5)) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Jam tutup</label>
      <input type="time" name="close_time" class="form-control" value="<?= e(substr($profile['close_time'] ?? '',0,5)) ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Telepon</label>
      <input type="text" name="phone" class="form-control" value="<?= e($profile['phone'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="<?= e($profile['email'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Instagram</label>
      <input type="text" name="instagram" class="form-control" value="<?= e($profile['instagram'] ?? '') ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">WhatsApp</label>
      <input type="text" name="whatsapp" class="form-control" value="<?= e($profile['whatsapp'] ?? '') ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Google Maps link</label>
      <input type="text" name="maps_link" class="form-control" value="<?= e($profile['maps_link'] ?? '') ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Upload logo</label>
      <input type="file" name="logo_image" class="form-control">
      <?php if (!empty($profile['logo_url'])): ?><div class="small mt-2 soft-muted"><?= e($profile['logo_url']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label class="form-label">Upload banner</label>
      <input type="file" name="banner_image" class="form-control">
      <?php if (!empty($profile['banner_url'])): ?><div class="small mt-2 soft-muted"><?= e($profile['banner_url']) ?></div><?php endif; ?>
    </div>
    <div class="col-12 d-flex justify-content-end">
      <button class="btn btn-rustic">Simpan profil cafe</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
