<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['customer']);

$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | Rustic Coffee</title>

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
            max-width: 820px;
            margin: 0 auto;
            padding: 24px 16px 0;
        }

        .profile-card,
        .action-card {
            background: rgba(255,255,255,0.74);
            border: 1px solid rgba(139,46,52,0.10);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 28px;
            box-shadow: 0 10px 28px rgba(66,39,30,0.12);
            padding: 22px;
            margin-bottom: 18px;
        }

        .profile-title {
            font-size: 1.7rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .profile-subtitle {
            color: #8a7d75;
        }

        .info-box {
            padding: 14px 0;
            border-bottom: 1px dashed rgba(139,46,52,0.10);
        }

        .info-box:last-child {
            border-bottom: none;
        }

        .info-label {
            font-size: 0.88rem;
            color: #8a7d75;
            margin-bottom: 4px;
        }

        .info-value {
            font-weight: 600;
        }

        .btn-rustic {
            border: none;
            border-radius: 16px;
            min-height: 48px;
            background: linear-gradient(135deg, #8b2e34, #bf4952);
            color: #fff;
            font-weight: 600;
            padding: 10px 16px;
        }

        .btn-rustic:hover {
            color: #fff;
            background: linear-gradient(135deg, #6e2027, #a93b43);
        }

        .btn-soft {
            border-radius: 16px;
            min-height: 48px;
            padding: 10px 16px;
            background: rgba(255,255,255,0.80);
            border: 1px solid rgba(139,46,52,0.12);
            color: #3c2d28;
            font-weight: 600;
        }

        @media (max-width: 576px) {
            .profile-card,
            .action-card {
                border-radius: 22px;
                padding: 18px;
            }

            .profile-title {
                font-size: 1.4rem;
            }
        }
    </style>
</head>

<!-- INI PENTING -->
<body class="has-customer-footer">

    <div class="page-shell">
        <div class="profile-card">
            <div class="profile-title">Profil Saya</div>
            <p class="profile-subtitle">Informasi akun customer Rustic Coffee.</p>

            <div class="info-box">
                <div class="info-label">Nama Lengkap</div>
                <div class="info-value"><?= htmlspecialchars($user['full_name'] ?? '-') ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Email</div>
                <div class="info-value"><?= htmlspecialchars($user['email'] ?? '-') ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">No. HP</div>
                <div class="info-value"><?= htmlspecialchars($user['phone'] ?? '-') ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Role</div>
                <div class="info-value"><?= htmlspecialchars($user['role'] ?? '-') ?></div>
            </div>
        </div>

        <div class="action-card">
            <div class="d-grid gap-2 d-sm-flex">
                <a href="customer_profile_edit.php" class="btn btn-rustic flex-fill">Edit Profil</a>
                <a href="logout.php" class="btn btn-soft flex-fill">Logout</a>
            </div>
        </div>
    </div>

    <!-- INI PENTING JUGA -->
    <?php include __DIR__ . '/includes/customer_footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>