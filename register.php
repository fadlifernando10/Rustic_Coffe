<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (isset($_SESSION['user'])) {
    redirect_by_role($_SESSION['user']['role']);
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if ($full_name === '' || $email === '' || $phone === '' || $password === '' || $confirm_password === '') {
        $error = 'Semua field wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = :email OR phone = :phone LIMIT 1");
        $check->execute([
            ':email' => $email,
            ':phone' => $phone
        ]);

        if ($check->fetch()) {
            $error = 'Email atau nomor HP sudah terdaftar.';
        } else {
            try {
                $pdo->beginTransaction();

                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users (
                        full_name, email, phone, password_hash, role, status, created_at, updated_at
                    ) VALUES (
                        :full_name, :email, :phone, :password_hash, 'customer', 'active', NOW(), NOW()
                    )
                ");

                $stmt->execute([
                    ':full_name' => $full_name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':password_hash' => $password_hash
                ]);

                $user_id = $pdo->lastInsertId();

                $profile = $pdo->prepare("
                    INSERT INTO customer_profiles (
                        user_id, created_at, updated_at
                    ) VALUES (
                        :user_id, NOW(), NOW()
                    )
                ");

                $profile->execute([
                    ':user_id' => $user_id
                ]);

                $pdo->commit();

                $success = 'Registrasi berhasil. Silakan login dengan akun kamu.';
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Registrasi gagal. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Rustic Coffee</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #8b2e34;
            --primary-dark: #6e2027;
            --accent: #d8b98a;
            --text-light: #f8f5ef;
            --glass-bg: rgba(255, 255, 255, 0.14);
            --glass-border: rgba(255, 255, 255, 0.28);
            --input-bg: rgba(255, 255, 255, 0.18);
            --shadow: 0 10px 35px rgba(0,0,0,0.25);
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background:
                linear-gradient(rgba(20, 18, 18, 0.45), rgba(20, 18, 18, 0.45)),
                url('assets/img/bg-login.jpg') center center / cover no-repeat fixed;
            overflow-x: hidden;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(circle at 20% 20%, rgba(255,255,255,0.12), transparent 30%),
                radial-gradient(circle at 80% 25%, rgba(255,255,255,0.08), transparent 25%),
                radial-gradient(circle at 50% 80%, rgba(255,255,255,0.05), transparent 30%);
            pointer-events: none;
            animation: floatFog 10s ease-in-out infinite alternate;
        }

        @keyframes floatFog {
            0% {
                transform: translateY(0px) scale(1);
                opacity: 0.9;
            }
            100% {
                transform: translateY(-10px) scale(1.03);
                opacity: 1;
            }
        }

        .navbar-rustic {
            background: linear-gradient(90deg, rgba(95,23,31,0.92), rgba(152,39,49,0.88));
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 4px 18px rgba(0,0,0,0.18);
        }

        .navbar-rustic .navbar-brand,
        .navbar-rustic .nav-link {
            color: #fff !important;
            font-weight: 600;
        }

        .navbar-rustic .nav-link.active,
        .navbar-rustic .nav-link:hover {
            color: #ffe7c2 !important;
        }

        .page-wrap {
            min-height: calc(100vh - 72px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 16px;
            position: relative;
            z-index: 2;
        }

        .register-card {
            width: 100%;
            max-width: 520px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 28px;
            box-shadow: var(--shadow);
            padding: 34px 28px 26px;
            color: var(--text-light);
            animation: fadeSlideIn 0.9s ease;
        }

        @keyframes fadeSlideIn {
            0% {
                opacity: 0;
                transform: translateY(30px) scale(0.97);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .top-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 999px;
            background: rgba(216, 185, 138, 0.22);
            border: 1px solid rgba(255,255,255,0.18);
            color: #ffe7c2;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 18px;
        }

        .avatar-wrap {
            width: 92px;
            height: 92px;
            margin: 0 auto 18px;
            border-radius: 50%;
            padding: 4px;
            background: linear-gradient(135deg, rgba(255,255,255,0.65), rgba(216,185,138,0.75));
            box-shadow: 0 8px 18px rgba(0,0,0,0.18);
        }

        .avatar-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            display: block;
            background: #fff;
        }

        .register-title {
            font-size: 2rem;
            line-height: 1.25;
            font-weight: 700;
            text-align: center;
            margin-bottom: 8px;
            color: #fffaf4;
        }

        .register-subtitle {
            text-align: center;
            color: rgba(255,255,255,0.82);
            font-size: 0.98rem;
            margin-bottom: 24px;
        }

        .form-label {
            color: #fff4de;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .form-control {
            border-radius: 16px;
            min-height: 52px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255,255,255,0.22);
            color: #fff;
            padding-left: 16px;
            padding-right: 16px;
        }

        .form-control:focus {
            background: rgba(255,255,255,0.22);
            color: #fff;
            border-color: rgba(255,255,255,0.4);
            box-shadow: 0 0 0 0.2rem rgba(216,185,138,0.18);
        }

        .form-control::placeholder {
            color: rgba(255,255,255,0.65);
        }

        .btn-rustic {
            border: none;
            border-radius: 16px;
            min-height: 50px;
            padding: 12px 18px;
            background: linear-gradient(135deg, var(--primary), #c2474f);
            color: #fff;
            font-weight: 600;
            transition: 0.25s ease;
            box-shadow: 0 8px 18px rgba(139, 46, 52, 0.28);
        }

        .btn-rustic:hover {
            background: linear-gradient(135deg, var(--primary-dark), #aa3942);
            color: #fff;
        }

        .btn-outline-rustic {
            border-radius: 16px;
            min-height: 50px;
            border: 1px solid rgba(255,255,255,0.35);
            color: #fff;
            background: rgba(255,255,255,0.06);
            font-weight: 500;
        }

        .btn-outline-rustic:hover {
            background: rgba(255,255,255,0.12);
            color: #fff;
        }

        .alert {
            border-radius: 16px;
            border: none;
        }

        .footer-note {
            margin-top: 14px;
            text-align: center;
            font-size: 0.84rem;
            color: rgba(255,255,255,0.72);
        }

        @media (max-width: 576px) {
            .register-card {
                padding: 26px 18px 22px;
                border-radius: 22px;
            }

            .register-title {
                font-size: 1.6rem;
            }

            .avatar-wrap {
                width: 78px;
                height: 78px;
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-rustic">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Rustic Coffee</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navRegisterPage">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navRegisterPage">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Public</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="menu.php">Menu</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a class="nav-link active px-3 py-2 rounded-pill" href="register.php" style="background: rgba(255,255,255,0.12);">Register</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="page-wrap">
    <div class="register-card">
        <div class="text-center">
            <div class="top-badge">🌸 Daftar Konsumen</div>
        </div>

        <div class="avatar-wrap">
            <img src="assets/img/avatar-login.png" alt="Avatar Register">
        </div>

        <h1 class="register-title">Buat akun Rustic Coffee</h1>
        <p class="register-subtitle">
            Daftar sebagai konsumen untuk mulai memesan menu dan menikmati suasana ala desa jejepangan.
        </p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label" for="full_name">Nama Lengkap</label>
                <input
                    type="text"
                    class="form-control"
                    id="full_name"
                    name="full_name"
                    placeholder="Masukkan nama lengkap"
                    value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input
                    type="email"
                    class="form-control"
                    id="email"
                    name="email"
                    placeholder="Masukkan email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label" for="phone">No. HP</label>
                <input
                    type="text"
                    class="form-control"
                    id="phone"
                    name="phone"
                    placeholder="Masukkan nomor HP"
                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input
                    type="password"
                    class="form-control"
                    id="password"
                    name="password"
                    placeholder="Minimal 6 karakter"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label" for="confirm_password">Konfirmasi Password</label>
                <input
                    type="password"
                    class="form-control"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Ulangi password"
                    required
                >
            </div>

            <div class="d-grid gap-2 d-sm-flex">
                <button type="submit" class="btn btn-rustic flex-fill">Daftar Sekarang</button>
                <a href="login.php" class="btn btn-outline-rustic flex-fill">Sudah punya akun</a>
            </div>
        </form>

        <div class="footer-note">
            Rustic Coffee • Customer Registration
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>