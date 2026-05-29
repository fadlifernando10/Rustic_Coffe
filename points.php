<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/membership_helper.php';

require_login(['customer']);

$user = current_user();

// Ambil data user terbaru langsung dari database
$userStmt = $pdo->prepare("
    SELECT id, full_name, points
    FROM users
    WHERE id = ?
    LIMIT 1
");
$userStmt->execute([$user['id']]);
$userData = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$userData) {
    set_flash('danger', 'Data user tidak ditemukan.');
    redirect('customer_dashboard.php');
}

$points = (int) ($userData['points'] ?? 0);
$tier = getMemberTier($points);
$allowedVouchers = getVoucherAmountsByTier($tier);
$tierClass = getTierBadgeClass($tier);
$nextTierInfo = getNextTierInfo($points);

// Ambil voucher user
$voucherStmt = $pdo->prepare("
    SELECT *
    FROM vouchers
    WHERE user_id = ?
    ORDER BY id DESC
");
$voucherStmt->execute([$user['id']]);
$vouchers = $voucherStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Point Saya';
include __DIR__ . '/includes/header.php';
?>

<style>
    .tier-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.3px;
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

    .voucher-option-card {
        border: 1px solid rgba(0,0,0,0.08);
        border-radius: 16px;
        padding: 16px;
        background: #fff;
        height: 100%;
    }

    .voucher-value {
        font-size: 1.4rem;
        font-weight: 700;
        color: #8b2e34;
    }

    .progress {
        height: 10px;
        border-radius: 999px;
        overflow: hidden;
        background: rgba(0,0,0,0.08);
    }

    .progress-bar-rustic {
        background: #8b2e34;
    }
</style>

<div class="container py-3">

    <div class="section-card p-4 mb-4 text-center">
        <h4 class="fw-bold mb-2">Total Point</h4>
        <h1 class="fw-bold text-danger mb-2"><?= number_format($points) ?></h1>

        <div class="mb-2">
            <span class="tier-badge <?= e($tierClass) ?>">
                <?= e($tier) ?>
            </span>
        </div>

        <div class="text-muted">
            Setiap pembelian kelipatan Rp10.000 akan menambah 100 point.
        </div>
    </div>

    <div class="section-card p-4 mb-4">
        <h5 class="fw-bold mb-3">Progress Tier</h5>

        <?php if ($nextTierInfo['current_tier'] === 'Platinum'): ?>
            <div class="mb-2">
                Kamu sudah berada di tier tertinggi: <strong>Platinum</strong>.
            </div>
            <div class="progress">
                <div class="progress-bar progress-bar-rustic" style="width: 100%;"></div>
            </div>
            <div class="small text-muted mt-2">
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

            <div class="small text-muted">
                Butuh <strong><?= number_format($nextTierInfo['remaining_points']) ?> point</strong>
                lagi untuk naik ke <strong><?= e($nextTierInfo['next_tier']) ?></strong>.
            </div>
        <?php endif; ?>
    </div>

    <div class="section-card p-4 mb-4">
        <h5 class="fw-bold mb-3">Tukar Point</h5>

        <div class="alert alert-info">
            Voucher yang tersedia untuk tier <strong><?= e($tier) ?></strong>:
            Rp<?= number_format($allowedVouchers[0]) ?>,
            Rp<?= number_format($allowedVouchers[1]) ?>,
            Rp<?= number_format($allowedVouchers[2]) ?>
        </div>

        <div class="row g-3">
            <?php foreach ($allowedVouchers as $amount): ?>
                <?php $pointsCost = getVoucherPointCost($amount); ?>
                <div class="col-md-4">
                    <div class="voucher-option-card">
                        <div class="voucher-value">Rp<?= number_format($amount) ?></div>
                        <div class="text-muted mb-3">
                            Tukar dengan <?= number_format($pointsCost) ?> point
                        </div>

                        <form method="POST" action="redeem_point.php">
                            <input type="hidden" name="voucher" value="<?= (int) $amount ?>">
                            <button
                                type="submit"
                                class="btn btn-rustic w-100"
                                <?= $points < $pointsCost ? 'disabled' : '' ?>
                            >
                                <?= $points < $pointsCost ? 'Point Tidak Cukup' : 'Tukar Sekarang' ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="section-card p-4">
        <h5 class="fw-bold mb-3">Voucher Saya</h5>

        <?php if (empty($vouchers)): ?>
            <div class="text-muted">Belum ada voucher.</div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($vouchers as $v): ?>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <div class="fw-bold mb-1"><?= e($v['code']) ?></div>
                            <div class="mb-1">
                                Diskon: <strong><?= format_rupiah($v['discount_amount']) ?></strong>
                            </div>
                            <div class="mb-1">
                                Point dipakai: <?= (int) $v['points_used'] ?>
                            </div>
                            <div class="mb-1">
                                Status:
                                <?php if ((int) $v['is_used'] === 1): ?>
                                    <span class="text-danger">Terpakai</span>
                                <?php else: ?>
                                    <span class="text-success">Belum dipakai</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted">
                                Dibuat: <?= e($v['created_at']) ?>
                            </div>
                            <?php if (!empty($v['used_at'])): ?>
                                <div class="small text-muted">
                                    Dipakai: <?= e($v['used_at']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/customer_footer.php'; ?>