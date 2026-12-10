<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

function respond(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$input     = json_decode(file_get_contents('php://input'), true) ?? [];
$action    = $input['action'] ?? 'add';
$productId = (int)($input['id'] ?? 0);
$qty       = (int)($input['qty'] ?? 1);


$stmt = $pdo->prepare("SELECT id, price, stock FROM products WHERE id = :id");
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();

switch ($action) {

    case 'add':
        if (!$product) {
            respond(['ok' => false, 'message' => 'Sản phẩm không tồn tại']);
        }
        $qty    = max(1, $qty);
        $newQty = ($_SESSION['cart'][$productId] ?? 0) + $qty;

        if ($newQty > (int)$product['stock']) {
            respond(['ok' => false, 'message' => 'Vượt quá số lượng tồn kho']);
        }
        $_SESSION['cart'][$productId] = $newQty;
        respond(['ok' => true, 'message' => 'Đã thêm vào giỏ hàng', 'count' => cart_count()]);

    case 'update':
        if (!$product || !isset($_SESSION['cart'][$productId])) {
            respond(['ok' => false, 'message' => 'Sản phẩm không có trong giỏ']);
        }
        $message = 'Đã cập nhật';
        $qty = max(1, $qty);
        if ($qty > (int)$product['stock']) {
            $qty = (int)$product['stock'];
            $message = 'Chỉ còn ' . $qty . ' sản phẩm trong kho';
        }
        $_SESSION['cart'][$productId] = $qty;

        respond([
            'ok'         => true,
            'message'    => $message,
            'qty'        => $qty,
            'line_total' => $qty * $product['price'],
            'total'      => get_cart_items($pdo)['total'],
            'count'      => cart_count(),
        ]);

    case 'remove':
        unset($_SESSION['cart'][$productId]);
        respond([
            'ok'      => true,
            'message' => 'Đã xóa sản phẩm',
            'total'   => get_cart_items($pdo)['total'],
            'count'   => cart_count(),
        ]);

    default:
        respond(['ok' => false, 'message' => 'Hành động không hợp lệ'], 400);
}