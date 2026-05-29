<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['customer']);

$user = $_SESSION['user'];
$menuId = (int)($_GET['id'] ?? 0);

if ($menuId <= 0) {
    header('Location: menu.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        m.id,
        m.name,
        m.slug,
        m.description,
        m.price,
        m.stock,
        m.image_url,
        m.is_available,
        c.name AS category_name
    FROM menus m
    LEFT JOIN categories c ON c.id = m.category_id
    WHERE m.id = :id
      AND m.is_available = 1
    LIMIT 1
");
$stmt->execute([':id' => $menuId]);
$menu = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$menu) {
    header('Location: menu.php');
    exit;
}

function rupiah($value) {
    return 'Rp' . number_format((float)$value, 0, ',', '.');
}

function menuImage($imageUrl) {
    $default = 'assets/img/food.jpg';

    if (!empty($imageUrl)) {
        $cleanPath = ltrim($imageUrl, '/');
        $fullPath = __DIR__ . '/' . $cleanPath;

        if (file_exists($fullPath)) {
            return $cleanPath;
        }
    }

    if (file_exists(__DIR__ . '/' . $default)) {
        return $default;
    }

    return 'https://via.placeholder.com/700x500?text=Rustic+Coffee';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Menu | Rustic Coffee</title>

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
            max-width: 980px;
            margin: 0 auto;
            padding: 24px 16px 0;
        }

        .detail-card {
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

        .menu-image {
            width: 100%;
            height: 380px;
            object-fit: cover;
            border-radius: 24px;
            background: #f2ece3;
        }

        .badge-cat {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(139,46,52,0.08);
            color: #8b2e34;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .menu-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .menu-price {
            font-size: 1.35rem;
            font-weight: 700;
            color: #8b2e34;
            margin-bottom: 8px;
        }

        .menu-stock {
            color: #8a7d75;
            margin-bottom: 18px;
        }

        .menu-desc {
            color: #5f524c;
            line-height: 1.7;
            margin-bottom: 22px;
        }

        .btn-rustic {
            border: none;
            border-radius: 16px;
            min-height: 50px;
            background: linear-gradient(135deg, #8b2e34, #bf4952);
            color: #fff;
            font-weight: 600;
            padding: 12px 18px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-soft:hover {
            color: #8b2e34;
            background: #fff;
        }

        @media (max-width: 576px) {
            .detail-card {
                border-radius: 22px;
                padding: 18px;
            }

            .menu-image {
                height: 250px;
                border-radius: 20px;
            }

            .menu-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body class="has-customer-footer">

<div class="page-shell">
    <a href="menu.php" class="back-link">← Kembali ke daftar menu</a>

    <div class="detail-card">
        <div class="row g-4 align-items-start">
            <div class="col-lg-6">
                <img src="<?= htmlspecialchars(menuImage($menu['image_url'])) ?>" alt="<?= htmlspecialchars($menu['name']) ?>" class="menu-image">
            </div>

            <div class="col-lg-6">
                <div class="badge-cat"><?= htmlspecialchars($menu['category_name'] ?: 'Menu') ?></div>
                <div class="menu-title"><?= htmlspecialchars($menu['name']) ?></div>
                <div class="menu-price"><?= rupiah($menu['price']) ?></div>
                <div class="menu-stock">Stok tersedia: <?= (int)$menu['stock'] ?></div>

                <div class="menu-desc">
                    <?= nl2br(htmlspecialchars($menu['description'] ?: 'Menu spesial Rustic Coffee dengan nuansa hangat dan cita rasa yang khas.')) ?>
                </div>

                <div class="d-grid gap-2 d-sm-flex">
                    <a href="customer_order_create.php?menu_id=<?= (int)$menu['id'] ?>" class="btn-rustic flex-fill">
                        Pesan Sekarang
                    </a>
                    <a href="menu.php" class="btn-soft flex-fill">
                        Lihat Menu Lain
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/customer_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>