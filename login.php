<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (isset($_SESSION['user'])) {
    redirect_by_role($_SESSION['user']['role']);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['identity'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role     = trim($_POST['role'] ?? 'customer');

    if ($identity === '' || $password === '' || $role === '') {
        $error = 'Semua field wajib diisi.';
    } else {
        if (attempt_login($pdo, $identity, $password, $role)) {
            redirect_by_role($_SESSION['user']['role']);
        } else {
            $error = $_SESSION['login_error'] ?? 'Login gagal.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Rustic Coffee</title>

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

        .login-card {
            width: 100%;
            max-width: 470px;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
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

        .login-badge {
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

        .login-title {
            font-size: 2rem;
            line-height: 1.25;
            font-weight: 700;
            text-align: center;
            margin-bottom: 8px;
            color: #fffaf4;
        }

        .login-subtitle {
            text-align: center;
            color: rgba(255,255,255,0.82);
            font-size: 0.98rem;
            margin-bottom: 24px;
        }

        .role-switch {
            display: flex;
            gap: 10px;
            background: rgba(255,255,255,0.08);
            padding: 8px;
            border-radius: 18px;
            margin-bottom: 22px;
            border: 1px solid rgba(255,255,255,0.14);
        }

        .role-tab {
            flex: 1;
            border: none;
            border-radius: 14px;
            padding: 10px 8px;
            background: transparent;
            color: rgba(255,255,255,0.8);
            font-weight: 600;
            transition: 0.25s ease;
        }

        .role-tab.active {
            background: linear-gradient(135deg, rgba(255,255,255,0.25), rgba(216,185,138,0.22));
            color: #fff;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.18);
        }

        .role-note {
            font-size: 0.84rem;
            color: rgba(255,255,255,0.72);
            text-align: center;
            margin-top: -8px;
            margin-bottom: 18px;
        }

        .form-label {
            color: #fff4de;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .form-control {
            border-radius: 16px;
            min-height: 52px;
            background: var(--input-bg);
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
            transform: translateY(-1px);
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

        .demo-box {
            margin-top: 22px;
            border-top: 1px solid rgba(255,255,255,0.18);
            padding-top: 18px;
            color: rgba(255,255,255,0.82);
            font-size: 0.92rem;
        }

        .demo-box strong {
            color: #fff2d8;
        }

        .alert {
            border-radius: 16px;
            border: none;
        }

        .footer-note {
            margin-top: 12px;
            text-align: center;
            font-size: 0.8rem;
            color: rgba(255,255,255,0.68);
        }

        @media (max-width: 576px) {
            .login-card {
                padding: 26px 18px 22px;
                border-radius: 22px;
            }

            .login-title {
                font-size: 1.6rem;
            }

            .avatar-wrap {
                width: 78px;
                height: 78px;
            }

            .role-tab {
                font-size: 0.9rem;
                padding: 9px 6px;
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-rustic">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Rustic Coffee</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navLoginPage">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navLoginPage">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Public</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="menu.php">Menu</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a class="nav-link active px-3 py-2 rounded-pill" href="login.php" style="background: rgba(255,255,255,0.12);">Login</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="page-wrap">
    <div class="login-card">
        <div class="text-center">
            <div class="login-badge">🍵 Multi Login</div>
        </div>

        <div class="avatar-wrap">
            <img id="roleAvatar" src="assets/img/avatar-login.png" alt="Avatar Login">
        </div>

        <h1 class="login-title">Masuk ke Rustic Coffee</h1>
        <p class="login-subtitle">
            Sistem login konsumen, karyawan, dan admin dengan nuansa desa jejepangan.
        </p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="role-switch">
            <button type="button" class="role-tab active" data-role="customer">Konsumen</button>
            <button type="button" class="role-tab" data-role="staff">Karyawan</button>
            <button type="button" class="role-tab" data-role="admin">Admin</button>
        </div>

        <div class="role-note" id="roleNote">
            Login sebagai konsumen untuk memesan menu secara virtual.
        </div>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="role" id="selectedRole" value="customer">

            <div class="mb-3">
                <label class="form-label" for="identity">Email atau No. HP</label>
                <input
                    type="text"
                    class="form-control"
                    id="identity"
                    name="identity"
                    placeholder="Masukkan email atau nomor HP"
                    value="<?= htmlspecialchars($_POST['identity'] ?? '') ?>"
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
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <div class="d-grid gap-2 d-sm-flex">
                <button type="submit" class="btn btn-rustic flex-fill">Login</button>
                <a href="register.php" class="btn btn-outline-rustic flex-fill">Daftar customer baru</a>
            </div>
        </form>

        <div class="demo-box">
            <div class="mb-2"><strong>Demo akun:</strong></div>
            <div>Admin: admin@rustic.local / admin123</div>
            <div>Staff: staff@rustic.local / staff123</div>
            <div>Customer: customer@rustic.local / customer123</div>
        </div>

        <div class="footer-note">
            Rustic Coffee • Japanese Village Theme
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const tabs = document.querySelectorAll('.role-tab');
    const selectedRole = document.getElementById('selectedRole');
    const roleNote = document.getElementById('roleNote');
    const roleAvatar = document.getElementById('roleAvatar');

    const roleConfig = {
        customer: {
            note: 'Login sebagai konsumen untuk memesan menu secara virtual.',
            avatar: 'assets/img/avatar-login.png'
        },
        staff: {
            note: 'Login sebagai karyawan untuk mengelola order masuk dan pesanan offline.',
            avatar: 'assets/img/avatar-login.png'
        },
        admin: {
            note: 'Login sebagai admin untuk mengelola menu, karyawan, galeri, dan data cafe.',
            avatar: 'assets/img/avatar-login.png'
        }
    };

    tabs.forEach(tab => {
        tab.addEventListener('click', function () {
            tabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');

            const role = this.getAttribute('data-role');
            selectedRole.value = role;
            roleNote.textContent = roleConfig[role].note;
            roleAvatar.src = roleConfig[role].avatar;
        });
    });
</script>

</body>
</html>