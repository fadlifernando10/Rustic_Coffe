<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function attempt_login(PDO $pdo, string $identity, string $password, ?string $selectedRole = null): bool {
    $sql = "
        SELECT id, full_name, email, phone, password_hash, role, status, points
        FROM users
        WHERE (email = :email OR phone = :phone)
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':email' => $identity,
        ':phone' => $identity
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION['login_error'] = 'Akun tidak ditemukan.';
        return false;
    }

    if ($user['status'] !== 'active') {
        $_SESSION['login_error'] = 'Akun tidak aktif.';
        return false;
    }

    if (!password_verify($password, $user['password_hash'])) {
        $_SESSION['login_error'] = 'Password salah.';
        return false;
    }

    if ($selectedRole && $user['role'] !== $selectedRole) {
        $_SESSION['login_error'] = 'Role login tidak sesuai dengan akun.';
        return false;
    }

    unset($user['password_hash']);

    $_SESSION['user'] = $user;
    $_SESSION['login_error'] = null;

    $update = $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id");
    $update->execute([':id' => $user['id']]);

    return true;
}

function redirect_by_role(string $role): void {
    switch ($role) {
        case 'customer':
            header('Location: customer_dashboard.php');
            exit;
        case 'staff':
            header('Location: staff_dashboard.php');
            exit;
        case 'admin':
        case 'owner':
            header('Location: admin_dashboard.php');
            exit;
        default:
            header('Location: login.php');
            exit;
    }
}

function require_login(): void {
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function require_role(array $roles): void {
    require_login();

    $userRole = $_SESSION['user']['role'] ?? '';
    if (!in_array($userRole, $roles, true)) {
        header('Location: login.php');
        exit;
    }
}

function logout_user(): void {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}