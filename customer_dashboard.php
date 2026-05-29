<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/membership_helper.php';

require_login(['customer']);

$user = current_user();

// Ambil data user terbaru langsung dari database
$userStmt = $pdo->prepare("
    SELECT id, full_name, email, phone, role, status, points
    FROM users
    WHERE id = ?
    LIMIT 1
");
$userStmt->execute([$user['id']]);
$userData = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$userData) {
    set_flash('danger', 'Data user tidak ditemukan.');
    redirect('login.php');
}

// Sinkronkan ke session
$_SESSION['user'] = $userData;
$user = $userData;

$points = (int) ($user['points'] ?? 0);
$tier = getMemberTier($points);
$allowedVouchers = getVoucherAmountsByTier($tier);
$tierClass = getTierBadgeClass($tier);
$nextTierInfo = getNextTierInfo($points);
$tierBenefits = getTierBenefits($tier);

/**
 * Ambil order aktif (belum selesai)
 */
$activeOrderStmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE customer_id = :customer_id
      AND status IN ('pending','confirmed','processing','ready')
    ORDER BY id DESC
    LIMIT 1
");
$activeOrderStmt->execute([':customer_id' => $user['id']]);
$activeOrder = $activeOrderStmt->fetch(PDO::FETCH_ASSOC);

/**
 * Statistik customer
 */
$statsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_orders,
        SUM(CASE WHEN status IN ('pending','confirmed','processing','ready') THEN 1 ELSE 0 END) AS active_orders,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_orders
    FROM orders
    WHERE customer_id = :customer_id
      AND status <> 'draft'
");
$statsStmt->execute([':customer_id' => $user['id']]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

/**
 * Order terakhir
 */
$lastOrderStmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE customer_id = :customer_id
      AND status <> 'draft'
    ORDER BY id DESC
    LIMIT 1
");
$lastOrderStmt->execute([':customer_id' => $user['id']]);
$lastOrder = $lastOrderStmt->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Dashboard Customer';
include __DIR__ . '/includes/header.php';
?>

<style>
    .dashboard-card {
        border-radius: 22px;
        padding: 20px;
    }

    .stats-box {
        text-align: center;
        padding: 18px 14px;
        border-radius: 18px;
        background: rgba(255,255,255,0.92) !important;
        border: 1px solid rgba(139,46,52,0.08) !important;
        box-shadow: 0 10px 24px rgba(0,0,0,0.06);
    }

    .stats-value {
        font-size: 1.6rem;
        font-weight: 700;
        color: #2d2420;
    }

    .stats-label {
        font-size: 13px;
        color: #8a7c74;
    }

    .active-order {
        border: 2px solid #8b2e34 !important;
        background: rgba(255,255,255,0.94) !important;
    }

    .pulse {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #8b2e34;
        margin-right: 6px;
        animation: pulseAnim 1.2s infinite;
    }

    .tier-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.3px;
        line-height: 1.2;
    }

    .tier-bronze {
        background: #cd7f32;
        color: #fff;
    }

    .tier-silver {
        background: #6c757d;
        color: #fff;
    }

    .tier-gold {
        background: #ffc107;
        color: #212529;
    }

    .tier-platinum {
        background: #212529;
        color: #fff;
    }

    /* INI YANG MEMPERBAIKI CARD MEMBER AGAR TIDAK PUTIH POLOS */
    .points-card {
        background: linear-gradient(135deg, rgba(139, 46, 52, 0.92), rgba(180, 91, 99, 0.88)) !important;
        border: 1px solid rgba(255,255,255,0.18) !important;
        box-shadow: 0 16px 34px rgba(139, 46, 52, 0.22) !important;
        color: #fff !important;
        overflow: hidden;
        position: relative;
    }

    .points-card::before {
        content: '';
        position: absolute;
        inset: 0;
        background:
            radial-gradient(circle at top right, rgba(255,255,255,0.14), transparent 28%),
            radial-gradient(circle at bottom left, rgba(255,255,255,0.08), transparent 24%);
        pointer-events: none;
    }

    .points-card > * {
        position: relative;
        z-index: 1;
    }

    .points-card .small,
    .points-card .fw-semibold,
    .points-card .text-md-end,
    .points-card .text-start {
        color: #fff !important;
    }

    .points-card .opacity-75 {
        opacity: 0.88 !important;
    }

    .points-value {
        font-size: 2.2rem;
        font-weight: 800;
        line-height: 1;
        color: #fff !important;
    }

    .progress {
        height: 10px;
        border-radius: 999px;
        background: rgba(0,0,0,0.08);
        overflow: hidden;
    }

    .progress-bar-rustic {
        background: linear-gradient(90deg, #8b2e34, #b45b63);
        border-radius: 999px;
    }

    .benefit-list {
        margin: 0;
        padding-left: 18px;
    }

    .benefit-list li {
        margin-bottom: 8px;
        color: #3d342f;
    }

    .welcome-subtext {
        color: #7b6f69;
    }

    .subtle-text {
        color: #7b6f69;
    }

    @keyframes pulseAnim {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.5); opacity: 0.5; }
        100% { transform: scale(1); opacity: 1; }
    }
</style>

<div class="container py-3">

    <div class="mb-4">
        <h2 class="fw-bold">Halo, <?= e($user['full_name']) ?> 👋</h2>
        <div class="mt-2">
            <span class="tier-badge <?= e($tierClass) ?>">
                <?= e($tier) ?>
            </span>
            <span class="small subtle-text ms-2">
                <?= number_format($points) ?> points
            </span>
        </div>
        <div class="welcome-subtext mt-2">Selamat datang di Rustic Coffee</div>
    </div>

    <div class="dashboard-card points-card mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <div class="small opacity-75 mb-2">Status Member</div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="tier-badge <?= e($tierClass) ?>">
                        <?= e($tier) ?>
                    </span>
                    <span class="small">Tier berdasarkan points</span>
                </div>
                <div class="points-value mt-3"><?= number_format($points) ?></div>
                <div class="small opacity-75">Total points kamu saat ini</div>
            </div>

            <div class="text-start text-md-end">
                <div class="small opacity-75 mb-1">Voucher tier tersedia</div>
                <div class="fw-semibold">
                    Rp<?= number_format($allowedVouchers[0]) ?> /
                    Rp<?= number_format($allowedVouchers[1]) ?> /
                    Rp<?= number_format($allowedVouchers[2]) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-card mb-4">
        <div class="fw-bold mb-3">Progress Tier</div>

        <?php if ($nextTierInfo['current_tier'] === 'Platinum'): ?>
            <div class="mb-2">
                Kamu sudah berada di tier tertinggi: <strong>Platinum</strong>.
            </div>
            <div class="progress">
                <div class="progress-bar progress-bar-rustic" style="width: 100%;"></div>
            </div>
            <div class="small subtle-text mt-2">
                Progress maksimal tercapai.
            </div>
        <?php else: ?>
            <div class="d-flex justify-content-between mb-2">
                <span><strong><?= e($nextTierInfo['current_tier']) ?></strong></span>
                <span><strong><?= e($nextTierInfo['next_tier']) ?></strong></span>
            </div>

            <div class="progress mb-2">
                <div
                    class="progress-bar progress-bar-rustic"
                    style="width: <?= (float) $nextTierInfo['progress_percent'] ?>%;"
                ></div>
            </div>

            <div class="small subtle-text">
                Butuh <strong><?= number_format($nextTierInfo['remaining_points']) ?> points</strong>
                lagi untuk naik ke <strong><?= e($nextTierInfo['next_tier']) ?></strong>.
            </div>
        <?php endif; ?>
    </div>

    <div class="dashboard-card mb-4">
        <div class="fw-bold mb-3">Benefit Tier <?= e($tier) ?></div>
        <ul class="benefit-list">
            <?php foreach ($tierBenefits as $benefit): ?>
                <li><?= e($benefit) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <?php if ($activeOrder): ?>
        <div class="dashboard-card active-order mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-bold mb-1">
                        <span class="pulse"></span>
                        Pesanan Aktif
                    </div>
                    <div class="small subtle-text">
                        <?= e($activeOrder['order_code']) ?>
                    </div>
                    <div class="mt-1">
                        <span class="badge bg-<?= order_badge($activeOrder['status']) ?>">
                            <?= e(ucwords($activeOrder['status'])) ?>
                        </span>
                    </div>
                </div>

                <div>
                    <a href="order_detail.php?id=<?= $activeOrder['id'] ?>" class="btn btn-rustic">
                        Lihat
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="stats-box">
                <div class="stats-value"><?= (int) $stats['total_orders'] ?></div>
                <div class="stats-label">Total</div>
            </div>
        </div>
        <div class="col-4">
            <div class="stats-box">
                <div class="stats-value"><?= (int) $stats['active_orders'] ?></div>
                <div class="stats-label">Aktif</div>
            </div>
        </div>
        <div class="col-4">
            <div class="stats-box">
                <div class="stats-value"><?= (int) $stats['completed_orders'] ?></div>
                <div class="stats-label">Selesai</div>
            </div>
        </div>
    </div>

    <div class="dashboard-card mb-4">
        <div class="fw-bold mb-3">Aksi Cepat</div>

        <div class="d-flex gap-2 flex-wrap">
            <a href="menu.php" class="btn btn-rustic">
                Pesan Sekarang
            </a>

            <a href="customer_history.php" class="btn btn-outline-rustic">
                Riwayat
            </a>
        </div>
    </div>

    <?php if ($lastOrder): ?>
        <div class="dashboard-card">
            <div class="fw-bold mb-2">Pesanan Terakhir</div>

            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div><?= e($lastOrder['order_code']) ?></div>
                    <div class="small subtle-text">
                        <?= e($lastOrder['created_at']) ?>
                    </div>
                </div>

                <div class="text-end">
                    <span class="badge bg-<?= order_badge($lastOrder['status']) ?>">
                        <?= e($lastOrder['status']) ?>
                    </span>
                    <br>
                    <a href="order_detail.php?id=<?= $lastOrder['id'] ?>" class="small">
                        Lihat detail
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/customer_footer.php'; ?>