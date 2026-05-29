<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['customer']);

$userId = $_SESSION['user']['id'];
$menuId = (int)($_GET['menu_id'] ?? $_POST['menu_id'] ?? 0);

if ($menuId <= 0) {
    header('Location: menu.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, name, price, stock, is_available
    FROM menus
    WHERE id = :id
      AND is_available = 1
    LIMIT 1
");
$stmt->execute([':id' => $menuId]);
$menu = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$menu) {
    header('Location: menu.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantity = (int)($_POST['quantity'] ?? 1);
    $notes = trim($_POST['notes'] ?? '');
    $orderType = trim($_POST['order_type'] ?? 'takeaway');

    if ($quantity < 1) {
        $error = 'Jumlah pesanan minimal 1.';
    } elseif ($quantity > (int)$menu['stock']) {
        $error = 'Jumlah melebihi stok tersedia.';
    } elseif (!in_array($orderType, ['dine_in', 'takeaway', 'delivery'], true)) {
        $error = 'Tipe order tidak valid.';
    } else {
        try {
            $pdo->beginTransaction();

            $draftStmt = $pdo->prepare("
                SELECT id
                FROM orders
                WHERE customer_id = :customer_id
                  AND status = 'draft'
                ORDER BY id DESC
                LIMIT 1
            ");
            $draftStmt->execute([':customer_id' => $userId]);
            $draftOrder = $draftStmt->fetch(PDO::FETCH_ASSOC);

            if ($draftOrder) {
                $orderId = (int)$draftOrder['id'];

                $updateOrderType = $pdo->prepare("
                    UPDATE orders
                    SET order_type = :order_type,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $updateOrderType->execute([
                    ':order_type' => $orderType,
                    ':id' => $orderId
                ]);
            } else {
                $orderCode = 'ORD-' . date('YmdHis') . '-' . rand(100, 999);

                $createOrder = $pdo->prepare("
                    INSERT INTO orders (
                        order_code,
                        customer_id,
                        order_type,
                        status,
                        payment_status,
                        subtotal,
                        tax,
                        service_fee,
                        total_amount,
                        created_at,
                        updated_at
                    ) VALUES (
                        :order_code,
                        :customer_id,
                        :order_type,
                        'draft',
                        'unpaid',
                        0,
                        0,
                        0,
                        0,
                        NOW(),
                        NOW()
                    )
                ");
                $createOrder->execute([
                    ':order_code' => $orderCode,
                    ':customer_id' => $userId,
                    ':order_type' => $orderType
                ]);

                $orderId = (int)$pdo->lastInsertId();
            }

            $checkItem = $pdo->prepare("
                SELECT id, quantity
                FROM order_items
                WHERE order_id = :order_id
                  AND menu_id = :menu_id
                LIMIT 1
            ");
            $checkItem->execute([
                ':order_id' => $orderId,
                ':menu_id' => $menuId
            ]);
            $existingItem = $checkItem->fetch(PDO::FETCH_ASSOC);

            if ($existingItem) {
                $newQty = (int)$existingItem['quantity'] + $quantity;

                if ($newQty > (int)$menu['stock']) {
                    throw new Exception('Total quantity melebihi stok tersedia.');
                }

                $newSubtotal = $newQty * (float)$menu['price'];

                $updateItem = $pdo->prepare("
                    UPDATE order_items
                    SET quantity = :quantity,
                        subtotal = :subtotal,
                        notes = :notes,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $updateItem->execute([
                    ':quantity' => $newQty,
                    ':subtotal' => $newSubtotal,
                    ':notes' => $notes,
                    ':id' => $existingItem['id']
                ]);
            } else {
                $itemSubtotal = $quantity * (float)$menu['price'];

                $insertItem = $pdo->prepare("
                    INSERT INTO order_items (
                        order_id,
                        menu_id,
                        menu_name,
                        price,
                        quantity,
                        subtotal,
                        notes,
                        created_at,
                        updated_at
                    ) VALUES (
                        :order_id,
                        :menu_id,
                        :menu_name,
                        :price,
                        :quantity,
                        :subtotal,
                        :notes,
                        NOW(),
                        NOW()
                    )
                ");
                $insertItem->execute([
                    ':order_id' => $orderId,
                    ':menu_id' => $menuId,
                    ':menu_name' => $menu['name'],
                    ':price' => $menu['price'],
                    ':quantity' => $quantity,
                    ':subtotal' => $itemSubtotal,
                    ':notes' => $notes
                ]);
            }

            $sumStmt = $pdo->prepare("
                SELECT COALESCE(SUM(subtotal), 0) AS subtotal
                FROM order_items
                WHERE order_id = :order_id
            ");
            $sumStmt->execute([':order_id' => $orderId]);
            $sum = $sumStmt->fetch(PDO::FETCH_ASSOC);

            $subtotal = (float)($sum['subtotal'] ?? 0);
            $tax = 0;
            $serviceFee = 0;
            $totalAmount = $subtotal + $tax + $serviceFee;

            $updateOrder = $pdo->prepare("
                UPDATE orders
                SET subtotal = :subtotal,
                    tax = :tax,
                    service_fee = :service_fee,
                    total_amount = :total_amount,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $updateOrder->execute([
                ':subtotal' => $subtotal,
                ':tax' => $tax,
                ':service_fee' => $serviceFee,
                ':total_amount' => $totalAmount,
                ':id' => $orderId
            ]);

            $pdo->commit();

            header('Location: order_detail.php?id=' . $orderId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage() ?: 'Gagal menambahkan pesanan.';
        }
    }
}

function rupiah($value) {
    return 'Rp' . number_format((float)$value, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pesanan | Rustic Coffee</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background:
                linear-gradient(rgba(246,239,229,0.92), rgba(246,239,229,0.95)),
                url('assets/img/bg-login.jpg') center center / cover no-repeat fixed;
            color: #3c2d28;
        }

        .page-shell {
            max-width: 760px;
            margin: 0 auto;
            padding: 24px 16px 0;
        }

        .order-card {
            background: rgba(255,255,255,0.76);
            border: 1px solid rgba(139,46,52,0.10);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 28px;
            box-shadow: 0 10px 28px rgba(66,39,30,0.12);
            padding: 22px;
        }

        .back-link {
            text-decoration: none;
            color: #8b2e34;
            font-weight: 600;
            display: inline-flex;
            margin-bottom: 14px;
        }

        .menu-title {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .menu-price {
            font-size: 1.15rem;
            font-weight: 700;
            color: #8b2e34;
            margin-bottom: 6px;
        }

        .menu-stock {
            color: #8a7d75;
            margin-bottom: 18px;
        }

        .form-label {
            font-weight: 600;
            color: #5b423a;
        }

        .form-control,
        .form-select {
            min-height: 52px;
            border-radius: 16px;
            border: 1px solid rgba(139,46,52,0.12);
            background: rgba(255,255,255,0.82);
        }

        textarea.form-control {
            min-height: 110px;
            padding-top: 14px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: rgba(139,46,52,0.25);
            box-shadow: 0 0 0 0.2rem rgba(139,46,52,0.08);
        }

        .btn-rustic {
            border: none;
            border-radius: 16px;
            min-height: 50px;
            background: linear-gradient(135deg, #8b2e34, #bf4952);
            color: #fff;
            font-weight: 600;
            padding: 12px 18px;
        }

        .btn-rustic:hover {
            color: #fff;
            background: linear-gradient(135deg, #6e2027, #a93b43);
        }

        .btn-soft {
            border-radius: 16px;
            min-height: 50px;
            padding: 12px 18px;
            background: rgba(255,255,255,0.86);
            border: 1px solid rgba(139,46,52,0.10);
            color: #3c2d28;
            font-weight: 600;
        }

        .alert {
            border-radius: 16px;
            border: none;
        }
    </style>
</head>
<body class="has-customer-footer">

<div class="page-shell">
    <a href="customer_menu_detail.php?id=<?= (int)$menu['id'] ?>" class="back-link">← Kembali ke detail menu</a>

    <div class="order-card">
        <div class="menu-title"><?= htmlspecialchars($menu['name']) ?></div>
        <div class="menu-price"><?= rupiah($menu['price']) ?></div>
        <div class="menu-stock">Stok tersedia: <?= (int)$menu['stock'] ?></div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="menu_id" value="<?= (int)$menu['id'] ?>">

            <div class="mb-3">
                <label class="form-label" for="order_type">Tipe Pesanan</label>
                <select class="form-select" id="order_type" name="order_type" required>
                    <option value="takeaway" <?= (($_POST['order_type'] ?? '') === 'takeaway') ? 'selected' : '' ?>>Takeaway</option>
                    <option value="dine_in" <?= (($_POST['order_type'] ?? '') === 'dine_in') ? 'selected' : '' ?>>Dine In</option>
                    <option value="delivery" <?= (($_POST['order_type'] ?? '') === 'delivery') ? 'selected' : '' ?>>Delivery</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label" for="quantity">Jumlah</label>
                <input
                    type="number"
                    class="form-control"
                    id="quantity"
                    name="quantity"
                    min="1"
                    max="<?= (int)$menu['stock'] ?>"
                    value="<?= htmlspecialchars($_POST['quantity'] ?? '1') ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label" for="notes">Catatan Pesanan</label>
                <textarea
                    class="form-control"
                    id="notes"
                    name="notes"
                    placeholder="Contoh: less ice, less sugar, tanpa topping, dll."
                ><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
            </div>

            <div class="d-grid gap-2 d-sm-flex">
                <button type="submit" class="btn btn-rustic flex-fill">Tambahkan ke Pesanan</button>
                <a href="menu.php" class="btn btn-soft flex-fill">Kembali ke Menu</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/customer_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>