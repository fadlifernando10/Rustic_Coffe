<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/membership_helper.php';

require_login(['customer']);

$user = current_user();
$userId = (int) $user['id'];
$voucherValue = (int) ($_POST['voucher'] ?? 0);

if ($voucherValue <= 0) {
    set_flash('danger', 'Voucher tidak valid.');
    redirect('points.php');
}

// Ambil data user terbaru dari database
$stmt = $pdo->prepare("
    SELECT id, full_name, email, phone, role, status, points
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    set_flash('danger', 'User tidak ditemukan.');
    redirect('points.php');
}

$currentPoints = (int) ($data['points'] ?? 0);
$tier = getMemberTier($currentPoints);
$allowedVouchers = getVoucherAmountsByTier($tier);

if (!in_array($voucherValue, $allowedVouchers, true)) {
    set_flash('danger', 'Voucher tidak tersedia untuk tier kamu.');
    redirect('points.php');
}

$neededPoints = getVoucherPointCost($voucherValue);

if ($neededPoints <= 0) {
    set_flash('danger', 'Voucher tidak valid.');
    redirect('points.php');
}

if ($currentPoints < $neededPoints) {
    set_flash('danger', 'Point tidak cukup.');
    redirect('points.php');
}

try {
    $pdo->beginTransaction();

    $update = $pdo->prepare("
        UPDATE users
        SET points = points - ?
        WHERE id = ?
          AND points >= ?
    ");
    $update->execute([$neededPoints, $userId, $neededPoints]);

    if ($update->rowCount() <= 0) {
        throw new Exception('Gagal mengurangi point.');
    }

    $code = 'VCR-' . strtoupper(substr(md5(uniqid((string) time(), true)), 0, 8));

    $insert = $pdo->prepare("
        INSERT INTO vouchers (
            user_id,
            code,
            discount_amount,
            points_used,
            is_used,
            created_at
        ) VALUES (?, ?, ?, ?, 0, NOW())
    ");

    $insert->execute([
        $userId,
        $code,
        $voucherValue,
        $neededPoints
    ]);

    $pdo->commit();

    // Ambil ulang points terbaru lalu sinkronkan session
    $refreshStmt = $pdo->prepare("
        SELECT id, full_name, email, phone, role, status, points
        FROM users
        WHERE id = ?
        LIMIT 1
    ");
    $refreshStmt->execute([$userId]);
    $freshUser = $refreshStmt->fetch(PDO::FETCH_ASSOC);

    if ($freshUser) {
        $_SESSION['user'] = $freshUser;
    } else {
        $_SESSION['user']['points'] = max(0, $currentPoints - $neededPoints);
    }

    set_flash('success', 'Voucher berhasil dibuat! Kode: ' . $code);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    set_flash('danger', 'Terjadi kesalahan saat redeem voucher.');
}

redirect('points.php');