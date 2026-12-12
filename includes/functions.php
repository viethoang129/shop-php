<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,   
        'samesite' => 'Lax',  
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}


function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}


function format_price($price) {
    return number_format($price, 0, ',', '.') . 'đ';
}


function cart_count() {
    return isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
}

function render_products(array $products) {
    echo '<div class="product-grid">';
    foreach ($products as $p) {
        ?>
<div class="product-card">
    <a href="product-detail.php?id=<?= (int)$p['id'] ?>">
        <img src="assets/images/<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>">
        <h3><?= e($p['name']) ?></h3>
    </a>
    <div class="price"><?= format_price($p['price']) ?></div>
    <?php if ($p['stock'] > 0): ?>
    <button class="btn btn-add" data-id="<?= (int)$p['id'] ?>">Thêm vào giỏ</button>
    <?php else: ?>
    <button class="btn btn-add" disabled>Hết hàng</button>
    <?php endif; ?>
</div>
<?php
    }
    echo '</div>';
}

function get_cart_items(PDO $pdo): array {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        return ['items' => [], 'total' => 0];
    }

    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);

    $items = [];
    $total = 0;
    $found = [];

    foreach ($stmt->fetchAll() as $p) {
        $id  = (int)$p['id'];
        $found[] = $id;

        $qty = min((int)$cart[$id], (int)$p['stock']);
        if ($qty < 1) {
            unset($_SESSION['cart'][$id]);
            continue;
        }
        $_SESSION['cart'][$id] = $qty;

        $p['qty']      = $qty;
        $p['subtotal'] = $qty * $p['price'];
        $total        += $p['subtotal'];
        $items[]       = $p;
    }

    foreach ($ids as $id) {
        if (!in_array($id, $found, true)) {
            unset($_SESSION['cart'][$id]);
        }
    }

    return ['items' => $items, 'total' => $total];
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool {
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && hash_equals($_SESSION['csrf'] ?? '', $sent);
}


function is_logged_in(): bool {
    return !empty($_SESSION['user']);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function require_login(): void {
    if (!is_logged_in()) {
        redirect('login.php?next=' . urlencode(basename($_SERVER['REQUEST_URI'])));
    }
}


function safe_next(string $next): string {
    if ($next !== '' && preg_match('/^[a-zA-Z0-9_\-]+\.php(\?[a-zA-Z0-9_=&%\-]*)?$/', $next)) {
        return $next;
    }
    return 'account.php';
}


function flash_set(string $msg): void {
    $_SESSION['flash'] = $msg;
}

function flash_get(): ?string {
    $msg = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $msg;
}

function shipping_fee(int $subtotal): int {
    return $subtotal >= 500000 ? 0 : 30000;
}

function payment_methods(): array {
    return [
        'cod'  => 'Thanh toán khi nhận hàng (COD)',
        'bank' => 'Chuyển khoản ngân hàng',
    ];
}

function order_status_label(string $status): string {
    return [
        'pending'    => 'Chờ xác nhận',
        'processing' => 'Đang xử lý',
        'shipping'   => 'Đang giao',
        'done'       => 'Hoàn thành',
        'cancelled'  => 'Đã hủy',
    ][$status] ?? $status;
}


function generate_order_code(): string {
    return 'DH' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}