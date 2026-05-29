<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['customer']);

$user = $_SESSION['user'];

$search = trim($_GET['search'] ?? '');
$categorySlug = trim($_GET['category'] ?? '');

$categoriesStmt = $pdo->prepare("
    SELECT id, name, slug
    FROM categories
    WHERE is_active = 1
    ORDER BY name ASC
");
$categoriesStmt->execute();
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "
    SELECT 
        m.id,
        m.name,
        m.slug,
        m.description,
        m.price,
        m.stock,
        m.image_url,
        m.is_available,
        c.name AS category_name,
        c.slug AS category_slug
    FROM menus m
    LEFT JOIN categories c ON c.id = m.category_id
    WHERE m.is_available = 1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (m.name LIKE :search OR m.description LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if ($categorySlug !== '') {
    $sql .= " AND c.slug = :category_slug";
    $params[':category_slug'] = $categorySlug;
}

$sql .= " ORDER BY m.id DESC, m.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$menus = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

    return 'https://via.placeholder.com/600x400?text=Rustic+Coffee';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu | Rustic Coffee</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #8b2e34;
            --primary-dark: #6e2027;
            --accent: #d8b98a;
            --text-dark: #3c2d28;
            --muted: #8a7d75;
            --card-bg: rgba(255,255,255,0.76);
            --shadow: 0 10px 28px rgba(66,39,30,0.12);
        }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background:
                linear-gradient(rgba(246,239,229,0.92), rgba(246,239,229,0.95)),
                url('assets/img/bg-login.jpg') center center / cover no-repeat fixed;
            color: var(--text-dark);
        }

        .page-shell {
            max-width: 1100px;
            margin: 0 auto;
            padding: 24px 16px 0;
        }

        .hero-card,
        .filter-card,
        .menu-card {
            background: var(--card-bg);
            border: 1px solid rgba(139,46,52,0.10);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 28px;
            box-shadow: var(--shadow);
            padding: 22px;
            margin-bottom: 18px;
            animation: fadeSlideIn 0.7s ease;
        }

        @keyframes fadeSlideIn {
            0% {
                opacity: 0;
                transform: translateY(20px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero-flex {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            align-items: center;
            flex-wrap: wrap;
        }

        .hero-title {
            font-size: 1.85rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .hero-subtitle {
            color: var(--muted);
            margin-bottom: 0;
        }

        .hero-badge {
            padding: 10px 16px;
            border-radius: 999px;
            background: rgba(139, 46, 52, 0.08);
            color: var(--primary);
            font-weight: 700;
            white-space: nowrap;
        }

        .search-box .form-control,
        .search-box .form-select {
            min-height: 52px;
            border-radius: 16px;
            border: 1px solid rgba(139,46,52,0.12);
            box-shadow: none;
            background: rgba(255,255,255,0.86);
        }

        .search-box .form-control:focus,
        .search-box .form-select:focus {
            border-color: rgba(139,46,52,0.25);
            box-shadow: 0 0 0 0.2rem rgba(139,46,52,0.08);
        }

        .category-scroll {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding-bottom: 4px;
        }

        .category-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 999px;
            text-decoration: none;
            color: var(--text-dark);
            background: rgba(255,255,255,0.78);
            border: 1px solid rgba(139,46,52,0.10);
            white-space: nowrap;
            font-weight: 600;
            transition: 0.25s ease;
        }

        .category-pill:hover {
            color: var(--primary);
            transform: translateY(-1px);
        }

        .category-pill.active {
            background: linear-gradient(135deg, var(--primary), #bf4952);
            color: #fff;
            border-color: transparent;
            box-shadow: 0 8px 18px rgba(139,46,52,0.18);
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .menu-item-card {
            background: rgba(255,255,255,0.88);
            border: 1px solid rgba(139,46,52,0.08);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 8px 22px rgba(66,39,30,0.10);
            transition: 0.28s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .menu-item-card:hover {
            transform: translateY(-4px);
        }

        .menu-image-wrap {
            position: relative;
            height: 220px;
            overflow: hidden;
            background: #f2ece3;
        }

        .menu-image-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .menu-badge {
            position: absolute;
            top: 14px;
            left: 14px;
            background: rgba(255,250,244,0.92);
            color: var(--primary);
            font-size: 12px;
            font-weight: 700;
            padding: 7px 12px;
            border-radius: 999px;
        }

        .menu-body {
            padding: 16px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .menu-name {
            font-size: 1.08rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .menu-desc {
            color: var(--muted);
            font-size: 0.92rem;
            line-height: 1.55;
            min-height: 44px;
            margin-bottom: 12px;
        }

        .menu-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: auto;
        }

        .menu-price {
            font-size: 1.08rem;
            font-weight: 700;
            color: var(--primary);
        }

        .menu-stock {
            font-size: 0.84rem;
            color: var(--muted);
        }

        .btn-rustic {
            border: none;
            border-radius: 14px;
            min-height: 44px;
            background: linear-gradient(135deg, var(--primary), #bf4952);
            color: #fff;
            font-weight: 600;
            padding: 10px 14px;
            box-shadow: 0 8px 18px rgba(139,46,52,0.18);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-rustic:hover {
            color: #fff;
            background: linear-gradient(135deg, var(--primary-dark), #a93b43);
        }

        .btn-soft {
            border-radius: 14px;
            min-height: 44px;
            padding: 10px 14px;
            background: rgba(255,255,255,0.86);
            border: 1px solid rgba(139,46,52,0.10);
            color: var(--text-dark);
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-soft:hover {
            color: var(--primary);
            background: #fff;
        }

        .empty-state {
            text-align: center;
            padding: 36px 20px;
            color: var(--muted);
        }

        .empty-state .emoji {
            font-size: 52px;
            margin-bottom: 12px;
        }

        @media (max-width: 992px) {
            .menu-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 576px) {
            .hero-card,
            .filter-card,
            .menu-card {
                border-radius: 22px;
                padding: 18px;
            }

            .hero-title {
                font-size: 1.45rem;
            }

            .menu-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .menu-image-wrap {
                height: 210px;
            }
        }
    </style>
</head>
<body class="has-customer-footer">

<div class="page-shell">
    <div class="hero-card">
        <div class="hero-flex">
            <div>
                <div class="hero-title">Menu Rustic Coffee 🍵</div>
                <p class="hero-subtitle">
                    Pilih minuman dan makanan favoritmu dengan nuansa hangat ala desa jejepangan.
                </p>
            </div>
            <div class="hero-badge">
                Halo, <?= htmlspecialchars($user['full_name']) ?>
            </div>
        </div>
    </div>

    <div class="filter-card">
        <form method="GET" class="search-box">
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="search" class="form-label fw-semibold">Cari Menu</label>
                    <input
                        type="text"
                        class="form-control"
                        id="search"
                        name="search"
                        placeholder="Cari kopi, snack, dessert..."
                        value="<?= htmlspecialchars($search) ?>"
                    >
                </div>

                <div class="col-md-4">
                    <label for="category" class="form-label fw-semibold">Kategori</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= htmlspecialchars($category['slug']) ?>" <?= $categorySlug === $category['slug'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-rustic">Filter</button>
                </div>
            </div>
        </form>

        <hr class="my-4">

        <div class="category-scroll">
            <a href="menu.php" class="category-pill <?= $categorySlug === '' ? 'active' : '' ?>">
                🌸 Semua
            </a>

            <?php foreach ($categories as $category): ?>
                <a
                    href="menu.php?category=<?= urlencode($category['slug']) ?>"
                    class="category-pill <?= $categorySlug === $category['slug'] ? 'active' : '' ?>"
                >
                    🍡 <?= htmlspecialchars($category['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="menu-card">
        <?php if (!empty($menus)): ?>
            <div class="menu-grid">
                <?php foreach ($menus as $menu): ?>
                    <div class="menu-item-card">
                        <div class="menu-image-wrap">
                            <img src="<?= htmlspecialchars(menuImage($menu['image_url'])) ?>" alt="<?= htmlspecialchars($menu['name']) ?>">
                            <div class="menu-badge">
                                <?= htmlspecialchars($menu['category_name'] ?: 'Menu') ?>
                            </div>
                        </div>

                        <div class="menu-body">
                            <div class="menu-name"><?= htmlspecialchars($menu['name']) ?></div>

                            <div class="menu-desc">
                                <?= htmlspecialchars($menu['description'] ?: 'Menu spesial Rustic Coffee dengan suasana hangat dan cita rasa khas.') ?>
                            </div>

                            <div class="menu-meta mb-3">
                                <div>
                                    <div class="menu-price"><?= rupiah($menu['price']) ?></div>
                                    <div class="menu-stock">Stok: <?= (int)$menu['stock'] ?></div>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <a href="customer_order_create.php?menu_id=<?= (int)$menu['id'] ?>" class="btn-rustic">
                                    Pesan Sekarang
                                </a>
                                <a href="customer_menu_detail.php?id=<?= (int)$menu['id'] ?>" class="btn-soft">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="emoji">🍂</div>
                <h5 class="fw-bold">Menu tidak ditemukan</h5>
                <p class="mb-0">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/customer_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>