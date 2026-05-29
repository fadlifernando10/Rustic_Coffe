<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['customer']);

$userId = $_SESSION['user']['id'];
$success = '';
$error = '';

$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.full_name,
        u.email,
        u.phone,
        cp.gender,
        cp.birth_date,
        cp.address,
        cp.notes
    FROM users u
    LEFT JOIN customer_profiles cp ON cp.user_id = u.id
    WHERE u.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $userId]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    die('Data customer tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name  = trim($_POST['full_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $gender     = trim($_POST['gender'] ?? '');
    $birth_date = trim($_POST['birth_date'] ?? '');
    $address    = trim($_POST['address'] ?? '');
    $notes      = trim($_POST['notes'] ?? '');

    if ($full_name === '' || $email === '' || $phone === '') {
        $error = 'Nama, email, dan nomor HP wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        $check = $pdo->prepare("
            SELECT id 
            FROM users 
            WHERE (email = :email OR phone = :phone) AND id != :id
            LIMIT 1
        ");
        $check->execute([
            ':email' => $email,
            ':phone' => $phone,
            ':id' => $userId
        ]);

        if ($check->fetch()) {
            $error = 'Email atau nomor HP sudah dipakai akun lain.';
        } else {
            try {
                $pdo->beginTransaction();

                $updateUser = $pdo->prepare("
                    UPDATE users
                    SET full_name = :full_name,
                        email = :email,
                        phone = :phone,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $updateUser->execute([
                    ':full_name' => $full_name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':id' => $userId
                ]);

                $checkProfile = $pdo->prepare("SELECT id FROM customer_profiles WHERE user_id = :user_id LIMIT 1");
                $checkProfile->execute([':user_id' => $userId]);
                $profileExists = $checkProfile->fetch();

                if ($profileExists) {
                    $updateProfile = $pdo->prepare("
                        UPDATE customer_profiles
                        SET gender = :gender,
                            birth_date = :birth_date,
                            address = :address,
                            notes = :notes,
                            updated_at = NOW()
                        WHERE user_id = :user_id
                    ");
                    $updateProfile->execute([
                        ':gender' => $gender !== '' ? $gender : null,
                        ':birth_date' => $birth_date !== '' ? $birth_date : null,
                        ':address' => $address !== '' ? $address : null,
                        ':notes' => $notes !== '' ? $notes : null,
                        ':user_id' => $userId
                    ]);
                } else {
                    $insertProfile = $pdo->prepare("
                        INSERT INTO customer_profiles (
                            user_id, gender, birth_date, address, notes, created_at, updated_at
                        ) VALUES (
                            :user_id, :gender, :birth_date, :address, :notes, NOW(), NOW()
                        )
                    ");
                    $insertProfile->execute([
                        ':user_id' => $userId,
                        ':gender' => $gender !== '' ? $gender : null,
                        ':birth_date' => $birth_date !== '' ? $birth_date : null,
                        ':address' => $address !== '' ? $address : null,
                        ':notes' => $notes !== '' ? $notes : null
                    ]);
                }

                $pdo->commit();

                $_SESSION['user']['full_name'] = $full_name;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['phone'] = $phone;

                $success = 'Profil berhasil diperbarui.';

                $stmt = $pdo->prepare("
                    SELECT 
                        u.id,
                        u.full_name,
                        u.email,
                        u.phone,
                        cp.gender,
                        cp.birth_date,
                        cp.address,
                        cp.notes
                    FROM users u
                    LEFT JOIN customer_profiles cp ON cp.user_id = u.id
                    WHERE u.id = :id
                    LIMIT 1
                ");
                $stmt->execute([':id' => $userId]);
                $customer = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Gagal memperbarui profil.';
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
    <title>Edit Profil | Rustic Coffee</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #8b2e34;
            --primary-dark: #6e2027;
            --accent: #d8b98a;
            --cream: #f6efe5;
            --soft: #fffaf4;
            --text-dark: #3c2d28;
            --muted: #8d8178;
            --card: rgba(255,255,255,0.72);
            --border: rgba(139,46,52,0.10);
            --shadow: 0 10px 30px rgba(66, 39, 30, 0.12);
        }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background:
                linear-gradient(rgba(246, 239, 229, 0.86), rgba(246, 239, 229, 0.92)),
                url('assets/img/bg-login.jpg') center center / cover no-repeat fixed;
            color: var(--text-dark);
        }

        .profile-hero {
            padding: 34px 0 18px;
        }

        .page-shell {
            max-width: 820px;
            margin: 0 auto;
            padding: 0 16px;
        }

        .top-card {
            background: rgba(255,255,255,0.48);
            border: 1px solid rgba(255,255,255,0.55);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-radius: 28px;
            box-shadow: var(--shadow);
            padding: 22px;
            animation: fadeSlideIn 0.8s ease;
        }

        @keyframes fadeSlideIn {
            0% {
                opacity: 0;
                transform: translateY(22px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .back-link {
            text-decoration: none;
            color: var(--primary);
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }

        .profile-header {
            display: flex;
            gap: 18px;
            align-items: center;
            flex-wrap: wrap;
        }

        .avatar-box {
            width: 92px;
            height: 92px;
            border-radius: 50%;
            padding: 4px;
            background: linear-gradient(135deg, #fff, #e8cfaa);
            box-shadow: 0 8px 18px rgba(0,0,0,0.08);
            flex-shrink: 0;
        }

        .avatar-box img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
        }

        .profile-title {
            font-size: 1.9rem;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .profile-subtitle {
            color: var(--muted);
            margin-bottom: 0;
        }

        .section-card {
            margin-top: 18px;
            background: rgba(255,255,255,0.72);
            border: 1px solid var(--border);
            border-radius: 28px;
            box-shadow: var(--shadow);
            padding: 22px;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            animation: fadeSlideIn 0.95s ease;
        }

        .section-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .form-label {
            font-weight: 600;
            color: #5b423a;
        }

        .form-control,
        .form-select,
        textarea.form-control {
            min-height: 52px;
            border-radius: 16px;
            border: 1px solid rgba(139,46,52,0.12);
            background: rgba(255,255,255,0.72);
            color: var(--text-dark);
            box-shadow: none;
        }

        textarea.form-control {
            min-height: 110px;
            padding-top: 14px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: rgba(139,46,52,0.25);
            box-shadow: 0 0 0 0.2rem rgba(139,46,52,0.08);
            background: #fff;
        }

        .btn-rustic {
            border: none;
            border-radius: 16px;
            min-height: 50px;
            background: linear-gradient(135deg, var(--primary), #bf4952);
            color: #fff;
            font-weight: 600;
            padding: 12px 18px;
            box-shadow: 0 8px 18px rgba(139, 46, 52, 0.20);
        }

        .btn-rustic:hover {
            color: #fff;
            background: linear-gradient(135deg, var(--primary-dark), #a93b43);
        }

        .btn-soft {
            border-radius: 16px;
            min-height: 50px;
            padding: 12px 18px;
            background: rgba(255,255,255,0.72);
            border: 1px solid rgba(139,46,52,0.12);
            color: var(--text-dark);
            font-weight: 600;
        }

        .btn-soft:hover {
            background: #fff;
            color: var(--primary);
        }

        .alert {
            border-radius: 18px;
            border: none;
        }

        .small-note {
            color: var(--muted);
            font-size: 0.9rem;
        }

        @media (max-width: 576px) {
            .profile-title {
                font-size: 1.5rem;
            }

            .top-card,
            .section-card {
                border-radius: 22px;
                padding: 18px;
            }

            .avatar-box {
                width: 76px;
                height: 76px;
            }
        }
    </style>
</head>
<body class="has-customer-footer">

<div class="profile-hero">
    <div class="page-shell">
        <a href="customer_profile.php" class="back-link">← Kembali ke Profil</a>

        <div class="top-card">
            <div class="profile-header">
                <div class="avatar-box">
                    <img src="assets/img/avatar-login.png" alt="Avatar Customer">
                </div>
                <div>
                    <div class="profile-title">Edit Profil Saya</div>
                    <p class="profile-subtitle">
                        Perbarui data akun customer kamu dengan nuansa Rustic Coffee bertema desa jejepangan.
                    </p>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-title">Informasi Akun</div>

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

            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="full_name">Nama Lengkap</label>
                        <input
                            type="text"
                            class="form-control"
                            id="full_name"
                            name="full_name"
                            value="<?= htmlspecialchars($customer['full_name'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($customer['email'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="phone">No. HP</label>
                        <input
                            type="text"
                            class="form-control"
                            id="phone"
                            name="phone"
                            value="<?= htmlspecialchars($customer['phone'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="gender">Gender</label>
                        <select class="form-select" id="gender" name="gender">
                            <option value="">Pilih</option>
                            <option value="male" <?= ($customer['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="female" <?= ($customer['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Perempuan</option>
                            <option value="other" <?= ($customer['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Lainnya</option>
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="birth_date">Tanggal Lahir</label>
                        <input
                            type="date"
                            class="form-control"
                            id="birth_date"
                            name="birth_date"
                            value="<?= htmlspecialchars($customer['birth_date'] ?? '') ?>"
                        >
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label" for="address">Alamat</label>
                        <textarea
                            class="form-control"
                            id="address"
                            name="address"
                            placeholder="Masukkan alamat lengkap"
                        ><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label" for="notes">Catatan Tambahan</label>
                        <textarea
                            class="form-control"
                            id="notes"
                            name="notes"
                            placeholder="Contoh: preferensi pesanan, catatan akun, dll."
                        ><?= htmlspecialchars($customer['notes'] ?? '') ?></textarea>
                        <div class="small-note mt-2">Kolom ini opsional.</div>
                    </div>
                </div>

                <div class="d-grid gap-2 d-sm-flex">
                    <button type="submit" class="btn btn-rustic flex-fill">Simpan Perubahan</button>
                    <a href="customer_profile.php" class="btn btn-soft flex-fill">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/customer_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>