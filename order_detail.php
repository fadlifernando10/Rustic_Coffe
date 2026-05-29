<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login(['customer', 'staff', 'admin', 'owner']);

$user = current_user();
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0 || !can_access_order($pdo, $orderId, $user)) {
    set_flash('danger', 'Order tidak ditemukan atau tidak bisa diakses.');
    redirect(
        $user['role'] === 'customer'
            ? 'customer_history.php'
            : ($user['role'] === 'staff' ? 'staff_dashboard.php' : 'admin_dashboard.php')
    );
}

$stmt = $pdo->prepare("
    SELECT
        o.*,
        u.full_name AS customer_name,
        h.full_name AS staff_name,
        p.payment_method,
        p.transaction_reference,
        p.proof_image_url
    FROM orders o
    LEFT JOIN users u ON u.id = o.customer_id
    LEFT JOIN users h ON h.id = o.handled_by
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.id = ?
    ORDER BY p.id DESC
    LIMIT 1
");
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    set_flash('danger', 'Detail order tidak ditemukan.');
    redirect(
        $user['role'] === 'customer'
            ? 'customer_history.php'
            : ($user['role'] === 'staff' ? 'staff_dashboard.php' : 'admin_dashboard.php')
    );
}

$items = get_order_items($pdo, $orderId);
$isDraftCart = ($order['status'] === 'draft' && $user['role'] === 'customer');

function get_order_progress_percent($status) {
    $map = [
        'draft' => 5,
        'pending' => 20,
        'confirmed' => 40,
        'processing' => 65,
        'ready' => 85,
        'completed' => 100,
        'cancelled' => 100,
    ];
    return $map[$status] ?? 0;
}

function get_order_status_message($status) {
    $map = [
        'draft' => 'Pesanan masih di keranjang dan belum dikirim.',
        'pending' => 'Pesanan sudah masuk dan sedang menunggu konfirmasi staff.',
        'confirmed' => 'Pesanan sudah dikonfirmasi oleh staff.',
        'processing' => 'Pesanan sedang disiapkan.',
        'ready' => 'Pesanan sudah siap.',
        'completed' => 'Pesanan selesai.',
        'cancelled' => 'Pesanan dibatalkan.',
    ];
    return $map[$status] ?? 'Status pesanan sedang diperbarui.';
}

$orderProgress = get_order_progress_percent($order['status']);
$orderStatusMessage = get_order_status_message($order['status']);
$shouldAutoRefresh = in_array($order['status'], ['pending', 'confirmed', 'processing', 'ready'], true);

$pageTitle = $isDraftCart ? 'Keranjang Saya' : ('Detail Order ' . $order['order_code']);
include __DIR__ . '/includes/header.php';
?>

<style>
    .tracking-card {
        border: 1px solid rgba(139, 46, 52, 0.12);
        border-radius: 18px;
        padding: 18px;
        background: rgba(255,255,255,0.72);
    }

    .tracking-progress {
        height: 10px;
        border-radius: 999px;
        background: #ece7e2;
        overflow: hidden;
    }

    .tracking-progress-bar {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #8b2e34, #c54d58);
        transition: width .3s ease;
    }

    .tracking-step-wrap {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 10px;
        margin-top: 18px;
    }

    .tracking-step {
        text-align: center;
        font-size: 13px;
        color: #8a7c74;
    }

    .tracking-step .dot {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        margin: 0 auto 8px;
        background: #d6d0ca;
    }

    .tracking-step.active {
        color: #8b2e34;
        font-weight: 700;
    }

    .tracking-step.active .dot {
        background: #8b2e34;
    }

    @media (max-width: 768px) {
        .tracking-step-wrap {
            grid-template-columns: 1fr;
            gap: 8px;
        }

        .tracking-step {
            text-align: left;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .tracking-step .dot {
            margin: 0;
        }
    }
</style>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="section-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <div class="soft-muted small"><?= $isDraftCart ? 'Keranjang aktif' : 'Kode order' ?></div>
                    <h1 class="h3 fw-bold mb-1"><?= e($order['order_code']) ?></h1>
                    <div class="soft-muted">Dibuat: <?= e($order['created_at']) ?></div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <?php if (in_array($user['role'], ['staff', 'admin', 'owner'], true) && in_array($order['status'], ['draft', 'pending', 'confirmed', 'processing'], true)): ?>
                        <a href="staff_order_edit.php?id=<?= $orderId ?>" class="btn btn-outline-rustic">Edit Order</a>
                    <?php endif; ?>

                    <span class="badge bg-<?= order_badge($order['status']) ?> rounded-pill">
                        <?= e(ucwords(str_replace('_', ' ', $order['status']))) ?>
                    </span>

                    <span class="badge bg-<?= payment_badge($order['payment_status']) ?> rounded-pill">
                        <?= e(ucwords(str_replace('_', ' ', $order['payment_status']))) ?>
                    </span>
                </div>
            </div>

            <?php if (!$isDraftCart): ?>
                <div class="tracking-card mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div>
                            <div class="fw-bold">Status Pesanan</div>
                            <div class="small text-muted"><?= e($orderStatusMessage) ?></div>
                        </div>
                        <div class="fw-semibold"><?= $orderProgress ?>%</div>
                    </div>

                    <div class="tracking-progress">
                        <div class="tracking-progress-bar" style="width: <?= $orderProgress ?>%"></div>
                    </div>

                    <?php
                    $steps = ['pending', 'confirmed', 'processing', 'ready', 'completed'];
                    $currentIndex = array_search($order['status'], $steps, true);
                    ?>
                    <div class="tracking-step-wrap">
                        <?php foreach ($steps as $index => $step): ?>
                            <?php
                            $active = ($currentIndex !== false && $index <= $currentIndex) || $order['status'] === 'completed';
                            ?>
                            <div class="tracking-step <?= $active ? 'active' : '' ?>">
                                <div class="dot"></div>
                                <div><?= e(ucwords(str_replace('_', ' ', $step))) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Harga</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                            <th>Catatan</th>
                            <?php if ($isDraftCart): ?>
                                <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($items)): ?>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td class="fw-bold"><?= e($item['menu_name']) ?></td>
                                    <td><?= format_rupiah($item['price']) ?></td>
                                    <td><?= (int)$item['quantity'] ?></td>
                                    <td><?= format_rupiah($item['subtotal']) ?></td>
                                    <td><?= e($item['notes'] ?: '-') ?></td>

                                    <?php if ($isDraftCart): ?>
                                        <td>
                                            <div class="d-flex flex-wrap gap-2">
                                                <a href="cart_update.php?action=minus&item_id=<?= (int)$item['id'] ?>&order_id=<?= $orderId ?>" class="btn btn-sm btn-outline-secondary">-</a>
                                                <a href="cart_update.php?action=plus&item_id=<?= (int)$item['id'] ?>&order_id=<?= $orderId ?>" class="btn btn-sm btn-outline-primary">+</a>
                                                <a href="cart_delete.php?item_id=<?= (int)$item['id'] ?>&order_id=<?= $orderId ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus item ini dari keranjang?')">Hapus</a>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= $isDraftCart ? 6 : 5 ?>" class="text-center text-muted">
                                    Belum ada item pada order ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($isDraftCart): ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
                    <a href="menu.php" class="btn btn-outline-rustic">
                        Tambah Menu Lain
                    </a>

                    <?php if (!empty($items)): ?>
                        <form method="POST" action="checkout.php" style="min-width: 260px;">
                            <input type="hidden" name="order_id" value="<?= $orderId ?>">
                            <button type="submit" class="btn btn-success w-100">
                                Lanjut ke Pembayaran
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="section-card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Ringkasan</h2>

            <div class="list-group">
                <div class="list-group-item d-flex justify-content-between">
                    <span>Pelanggan</span>
                    <strong><?= e($order['customer_name'] ?: '-') ?></strong>
                </div>

                <div class="list-group-item d-flex justify-content-between">
                    <span>Staff</span>
                    <strong><?= e($order['staff_name'] ?: '-') ?></strong>
                </div>

                <div class="list-group-item d-flex justify-content-between">
                    <span>Tipe</span>
                    <strong><?= e(ucwords(str_replace('_', ' ', $order['order_type']))) ?></strong>
                </div>

                <div class="list-group-item d-flex justify-content-between">
                    <span>Pembayaran</span>
                    <strong><?= e($order['payment_method'] ?: '-') ?></strong>
                </div>

                <div class="list-group-item d-flex justify-content-between">
                    <span>Subtotal</span>
                    <strong><?= format_rupiah($order['subtotal']) ?></strong>
                </div>

                <div class="list-group-item d-flex justify-content-between">
                    <span>Pajak</span>
                    <strong><?= format_rupiah($order['tax']) ?></strong>
                </div>

                <div class="list-group-item d-flex justify-content-between">
		    <span>Service</span>
                    <strong><?= format_rupiah($order['service_fee']) ?></strong>
                </div>

                <div class="list-group-item d-flex justify-content-between">
                    <span>Diskon</span>
                    <strong class="text-success">- <?= format_rupiah($order['discount_amount'] ?? 0) ?></strong>
                </div>

                <div class="list-group-item d-flex justify-content-between">
                    <span>Total</span>
                    <strong class="text-danger"><?= format_rupiah($order['total_amount']) ?></strong>
                </div>
            </div>
        </div>

        <div class="section-card p-4">
            <h2 class="h5 fw-bold mb-3">Informasi Tambahan</h2>

            <?php if ($isDraftCart): ?>
                <form method="POST" action="cart_note_update.php">
                    <input type="hidden" name="order_id" value="<?= $orderId ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Catatan customer</label>
                        <textarea
                            name="customer_notes"
                            class="form-control"
                            rows="4"
                            placeholder="Contoh: saus dipisah, tanpa es, packing rapi, dll."
                        ><?= htmlspecialchars($order['customer_notes'] ?? '') ?></textarea>
                    </div>

                    <?php if ($order['order_type'] === 'delivery'): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Alamat pengiriman</label>
                            <textarea
                                name="delivery_address"
                                class="form-control"
                                rows="3"
                                placeholder="Masukkan alamat lengkap"
                            ><?= htmlspecialchars($order['delivery_address'] ?? '') ?></textarea>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-rustic w-100">Simpan Catatan</button>
                </form>
            <?php else: ?>
                <div class="small mb-3">
                    <strong>Catatan customer:</strong><br>
                    <?= nl2br(e($order['customer_notes'] ?: '-')) ?>
                </div>

                <div class="small mb-3">
                    <strong>Catatan staff:</strong><br>
                    <?= nl2br(e($order['staff_notes'] ?: '-')) ?>
                </div>

                <?php if (!empty($order['delivery_address'])): ?>
                    <div class="small mb-3">
                        <strong>Alamat pengiriman:</strong><br>
                        <?= nl2br(e($order['delivery_address'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($order['transaction_reference'])): ?>
                    <div class="small mb-3">
                        <strong>Referensi transaksi:</strong><br>
                        <?= e($order['transaction_reference']) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($order['proof_image_url'])): ?>
                    <div class="small mb-3">
                        <strong>Bukti pembayaran:</strong><br>
                        <a href="<?= e($order['proof_image_url']) ?>" target="_blank">Lihat bukti</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="mt-3 d-flex gap-2 flex-wrap">
                <?php if ($user['role'] === 'customer'): ?>
                    <a href="customer_history.php" class="btn btn-outline-rustic">Kembali</a>
                <?php elseif ($user['role'] === 'staff'): ?>
                    <a href="staff_dashboard.php" class="btn btn-outline-rustic">Kembali</a>
                <?php else: ?>
                    <a href="admin_dashboard.php" class="btn btn-outline-rustic">Kembali</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($shouldAutoRefresh && $user['role'] === 'customer'): ?>
<script>
    setTimeout(function () {
        window.location.reload();
    }, 15000);
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php if ($user['role'] === 'customer'): ?>
    <?php include __DIR__ . '/includes/customer_footer.php'; ?>
<?php endif; ?>