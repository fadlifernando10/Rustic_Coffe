<?php
require_once __DIR__ . '/functions.php';
$flash = flash();
$user = current_user();
$pageTitle = $pageTitle ?? 'Rustic Coffee Phase 5';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/custom.css">

  <style>
    :root {
      --rustic-primary: #8b2e34;
      --rustic-primary-dark: #74252b;
      --rustic-secondary: #b45b63;
      --rustic-dark: #2b1d1a;
      --rustic-text: #2d2420;
      --rustic-muted: #7a6d66;
      --rustic-cream: #f6f1eb;
      --rustic-card-solid: rgba(255, 255, 255, 0.88);
      --rustic-card-soft: rgba(255, 255, 255, 0.82);
      --rustic-border: rgba(139, 46, 52, 0.10);
      --rustic-shadow: 0 14px 34px rgba(43, 29, 26, 0.08);
      --rustic-shadow-soft: 0 8px 20px rgba(43, 29, 26, 0.05);
    }

    html, body {
      min-height: 100%;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      position: relative;
      color: var(--rustic-text);
      background:
        linear-gradient(rgba(255, 255, 255, 0.55), rgba(246, 241, 235, 0.72)),
        url('assets/img/bg-login.jpg') center center / cover no-repeat fixed;
    }

    body::before {
      content: '';
      position: fixed;
      inset: 0;
      background:
        radial-gradient(circle at top left, rgba(255, 255, 255, 0.12), transparent 30%),
        radial-gradient(circle at bottom right, rgba(139, 46, 52, 0.10), transparent 30%);
      backdrop-filter: blur(4px);
      -webkit-backdrop-filter: blur(4px);
      pointer-events: none;
      z-index: 0;
    }

    body > * {
      position: relative;
      z-index: 1;
    }

    a {
      text-decoration: none;
    }

    .container,
    .container-fluid {
      position: relative;
      z-index: 1;
    }

    .section-card,
    .dashboard-card,
    .stats-box,
    .voucher-option-card,
    .login-card,
    .card,
    .table-responsive,
    .modal-content,
    .list-group-item {
      background: var(--rustic-card-solid) !important;
      border: 1px solid rgba(255, 255, 255, 0.25) !important;
      box-shadow: 0 12px 28px rgba(0, 0, 0, 0.10);
      border-radius: 22px !important;
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
    }

    .dashboard-card,
    .section-card,
    .card {
      overflow: hidden;
    }

    .table {
      margin-bottom: 0;
      background: transparent;
    }

    .alert {
      background: var(--rustic-card-soft);
      border: 1px solid rgba(255, 255, 255, 0.28);
      box-shadow: var(--rustic-shadow-soft);
      border-radius: 16px;
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
    }

    .navbar,
    .rustic-nav,
    .navbar-rustic,
    .topbar {
      background: linear-gradient(135deg, rgba(139, 46, 52, 0.92), rgba(116, 37, 43, 0.92)) !important;
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      box-shadow: 0 10px 24px rgba(43, 29, 26, 0.16);
    }

    .navbar-brand,
    .navbar .nav-link {
      color: #fff !important;
      font-weight: 600;
    }

    .navbar .nav-link {
      opacity: 0.9;
    }

    .navbar .nav-link:hover,
    .navbar .nav-link:focus {
      opacity: 1;
    }

    .btn-rustic {
      background: linear-gradient(135deg, #8b2e34, #b45b63);
      border: none;
      color: #fff;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(139, 46, 52, 0.22);
      transition: all 0.2s ease;
    }

    .btn-rustic:hover,
    .btn-rustic:focus {
      background: linear-gradient(135deg, #7a252c, #a94d56);
      color: #fff;
      transform: translateY(-1px);
      box-shadow: 0 10px 24px rgba(139, 46, 52, 0.25);
    }

    .btn-outline-rustic {
      border: 1px solid rgba(139, 46, 52, 0.25);
      color: var(--rustic-primary);
      background: rgba(255, 255, 255, 0.72);
      border-radius: 12px;
      transition: all 0.2s ease;
    }

    .btn-outline-rustic:hover,
    .btn-outline-rustic:focus {
      background: rgba(139, 46, 52, 0.08);
      color: var(--rustic-primary);
      border-color: rgba(139, 46, 52, 0.35);
    }

    .form-control,
    .form-select {
      border-radius: 14px;
      border: 1px solid rgba(0, 0, 0, 0.08);
      box-shadow: none;
      background: rgba(255, 255, 255, 0.9);
    }

    .form-control:focus,
    .form-select:focus {
      border-color: rgba(139, 46, 52, 0.35);
      box-shadow: 0 0 0 0.2rem rgba(139, 46, 52, 0.10);
      background: rgba(255, 255, 255, 0.96);
    }

    .badge {
      border-radius: 999px;
      padding: 0.5em 0.8em;
    }

    .shadow-sm {
      box-shadow: var(--rustic-shadow-soft) !important;
    }

    @media (max-width: 991.98px) {
      .navbar .btn {
        width: 100%;
        margin-top: 8px;
      }
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark rustic-nav sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">Rustic Coffee</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item">
          <a class="nav-link" href="index.php">Public</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="public_menu.php">Menu</a>
        </li>

        <?php if ($user): ?>
          <?php
            $dash = $user['role'] === 'customer'
              ? 'customer_dashboard.php'
              : ($user['role'] === 'staff' ? 'staff_dashboard.php' : 'admin_dashboard.php');
          ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= e($dash) ?>">Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="btn btn-sm btn-rustic ms-lg-2" href="logout.php">Logout</a>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="btn btn-sm btn-rustic ms-lg-2" href="login.php">Login</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div class="container py-4">
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> shadow-sm rounded-3">
      <?= e($flash['message']) ?>
    </div>
  <?php endif; ?>