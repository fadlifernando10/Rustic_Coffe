<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<style>
    .customer-bottom-nav {
        position: fixed;
        bottom: 14px;
        left: 50%;
        transform: translateX(-50%);
        width: min(96%, 760px);
        background: rgba(255, 248, 244, 0.82);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        border: 1px solid rgba(139, 46, 52, 0.08);
        border-radius: 28px;
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.14);
        padding: 10px 8px;
        z-index: 999;
    }

    .customer-bottom-nav .nav-wrap {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 6px;
    }

    .customer-bottom-nav .nav-item-link {
        flex: 1;
        text-decoration: none;
        color: #8a7c74;
        text-align: center;
        font-size: 13px;
        font-weight: 500;
        padding: 4px 2px;
        transition: 0.25s ease;
    }

    .customer-bottom-nav .nav-icon {
        width: 52px;
        height: 52px;
        margin: 0 auto 6px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255,255,255,0.65);
        border: 1px solid rgba(139, 46, 52, 0.12);
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.7);
        font-size: 20px;
        transition: 0.25s ease;
    }

    .customer-bottom-nav .nav-item-link.active {
        color: #9a2f37;
        font-weight: 700;
    }

    .customer-bottom-nav .nav-item-link.active .nav-icon {
        background: rgba(154, 47, 55, 0.12);
        border-color: rgba(154, 47, 55, 0.18);
        transform: translateY(-2px);
    }

    body.has-customer-footer {
        padding-bottom: 110px;
    }

    @media (max-width: 576px) {
        .customer-bottom-nav {
            bottom: 10px;
            border-radius: 24px;
        }

        .customer-bottom-nav .nav-icon {
            width: 46px;
            height: 46px;
            font-size: 18px;
        }

        .customer-bottom-nav .nav-item-link {
            font-size: 12px;
        }
    }
</style>

<div class="customer-bottom-nav">
    <div class="nav-wrap">
        <a href="customer_dashboard.php" class="nav-item-link <?= $currentPage === 'customer_dashboard.php' ? 'active' : '' ?>">
            <div class="nav-icon">🏠</div>
            <div>Beranda</div>
        </a>

        <a href="menu.php" class="nav-item-link <?= in_array($currentPage, ['menu.php', 'customer_menu_detail.php', 'customer_order_create.php'], true) ? 'active' : '' ?>">
            <div class="nav-icon">📋</div>
            <div>Menu</div>
        </a>

        <a href="customer_history.php" class="nav-item-link <?= in_array($currentPage, ['customer_history.php', 'customer_orders.php', 'order_detail.php', 'payment_checkout.php'], true) ? 'active' : '' ?>">
            <div class="nav-icon">🧾</div>
            <div>Riwayat</div>
        </a>

        <a href="points.php" class="nav-item-link <?= $currentPage === 'points.php' ? 'active' : '' ?>">
            <div class="nav-icon">⭐</div>
            <div>Point</div>
        </a>

        <a href="customer_profile.php" class="nav-item-link <?= in_array($currentPage, ['customer_profile.php', 'customer_profile_edit.php'], true) ? 'active' : '' ?>">
            <div class="nav-icon">👤</div>
            <div>Saya</div>
        </a>
    </div>
</div>