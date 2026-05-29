<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function redirect(string $url): void { header('Location: ' . $url); exit; }
function set_flash(string $type, string $message): void { $_SESSION['flash'] = ['type' => $type, 'message' => $message]; }
function flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function is_logged_in(): bool { return current_user() !== null; }
function has_role(array $roles): bool { $u = current_user(); return $u && in_array($u['role'], $roles, true); }
function require_login(array $roles = []): void {
    if (!is_logged_in()) { set_flash('danger', 'Silakan login terlebih dahulu.'); redirect('login.php'); }
    if ($roles && !has_role($roles)) { set_flash('danger', 'Kamu tidak punya akses ke halaman itu.'); redirect('index.php'); }
}
function format_rupiah($amount): string { return 'Rp' . number_format((float)$amount, 0, ',', '.'); }
function order_badge(string $status): string {
    return match ($status) {
        'draft' => 'secondary',
        'pending' => 'warning',
        'confirmed' => 'info',
        'processing' => 'primary',
        'ready' => 'success',
        'completed' => 'dark',
        'cancelled' => 'danger',
        default => 'secondary',
    };
}
function payment_badge(string $status): string {
    return match ($status) {
        'paid' => 'success',
        'pending' => 'warning',
        'failed' => 'danger',
        'expired' => 'secondary',
        'refunded' => 'dark',
        default => 'secondary',
    };
}
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    return trim($text, '-') ?: 'item';
}
function generate_order_code(PDO $pdo): string {
    $prefix = 'ORD-' . date('Ymd') . '-';
    $count = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn() + 1;
    return $prefix . str_pad((string)$count, 4, '0', STR_PAD_LEFT);
}
function recalculate_order(PDO $pdo, int $orderId): void {
    $stmt = $pdo->prepare('SELECT order_type FROM orders WHERE id = ? LIMIT 1');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) return;
    $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(subtotal),0) FROM order_items WHERE order_id = ?');
    $sumStmt->execute([$orderId]);
    $subtotal = (float) $sumStmt->fetchColumn();
    $serviceFee = $order['order_type'] === 'delivery' ? 5000 : 0;
    $tax = 0;
    $total = $subtotal + $serviceFee + $tax;
    $upd = $pdo->prepare('UPDATE orders SET subtotal = ?, tax = ?, service_fee = ?, total_amount = ? WHERE id = ?');
    $upd->execute([$subtotal, $tax, $serviceFee, $total, $orderId]);
}
function create_or_get_draft_order(PDO $pdo, int $customerId): int {
    $stmt = $pdo->prepare("SELECT id FROM orders WHERE customer_id = ? AND status = 'draft' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$customerId]);
    $existing = $stmt->fetchColumn();
    if ($existing) return (int) $existing;

    $code = generate_order_code($pdo);
    $insert = $pdo->prepare("INSERT INTO orders (order_code, customer_id, order_type, status, payment_status, subtotal, tax, service_fee, total_amount, ordered_at) VALUES (?, ?, 'takeaway', 'draft', 'unpaid', 0, 0, 0, 0, NOW())");
    $insert->execute([$code, $customerId]);
    return (int) $pdo->lastInsertId();
}
function upload_image(string $field, string $targetDir, array $allowed = ['jpg','jpeg','png','webp']): ?string {
    if (empty($_FILES[$field]['name'])) return null;
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    $name = $_FILES[$field]['name'];
    $tmp = $_FILES[$field]['tmp_name'];
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return null;
    $filename = uniqid('img_', true) . '.' . $ext;
    $path = rtrim($targetDir, '/') . '/' . $filename;
    if (move_uploaded_file($tmp, $path)) return $path;
    return null;
}
function get_or_create_walkin_customer(PDO $pdo): int {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'walkin@rustic.local' LIMIT 1");
    $stmt->execute();
    $id = $stmt->fetchColumn();
    if ($id) return (int) $id;

    $passwordHash = password_hash('walkin-only', PASSWORD_DEFAULT);
    $insert = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'customer', 'active')");
    $insert->execute(['Walk-in Guest', 'walkin@rustic.local', '081100000099', $passwordHash]);
    return (int) $pdo->lastInsertId();
}
function get_order_items(PDO $pdo, int $orderId): array {
    $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}
function can_access_order(PDO $pdo, int $orderId, array $user): bool {
    if (in_array($user['role'], ['staff', 'admin', 'owner'], true)) return true;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE id = ? AND customer_id = ?');
    $stmt->execute([$orderId, $user['id']]);
    return (int) $stmt->fetchColumn() > 0;
}

function sync_latest_payment_amount(PDO $pdo, int $orderId): void {
    $stmt = $pdo->prepare('SELECT total_amount FROM orders WHERE id = ? LIMIT 1');
    $stmt->execute([$orderId]);
    $amount = $stmt->fetchColumn();
    if ($amount === False) return;
    $pdo->prepare('UPDATE payments SET amount = ? WHERE order_id = ? ORDER BY id DESC LIMIT 1')->execute([$amount, $orderId]);
}
function update_table_status_from_order(PDO $pdo, int $orderId): void {
    $stmt = $pdo->prepare('SELECT table_id, order_type, status FROM orders WHERE id = ? LIMIT 1');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order || empty($order['table_id'])) return;
    $status = ($order['order_type'] === 'dine_in' && !in_array($order['status'], ['completed','cancelled'], true)) ? 'occupied' : 'available';
    $pdo->prepare('UPDATE tables_cafe SET status = ? WHERE id = ?')->execute([$status, $order['table_id']]);
}
