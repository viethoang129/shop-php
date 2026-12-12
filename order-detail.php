<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_login();

$user = current_user();
$id   = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id AND user_id = :uid");
$stmt->execute([':id' => $id, ':uid' => $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy đơn hàng';
    require_once 'includes/header.php';
    echo '<p>Không tìm thấy đơn hàng.</p>';
    require_once 'includes/footer.php';
    exit;
}

$itemStmt = $pdo->prepare(
    "SELECT oi.quantity, oi.price, p.id AS product_id, p.name
     FROM order_items oi JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = :id"
);
$itemStmt->execute([':id' => $id]);
$orderItems = $itemStmt->fetchAll();

$pageTitle = 'Đơn hàng ' . $order['order_code'];
require_once 'includes/header.php';
?>

<h2 class="section-title">Đơn hàng <?= e($order['order_code']) ?></h2>

<div class="account-card" style="max-width:none">
    <p><strong>Ngày đặt:</strong> <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></p>
    <p><strong>Trạng thái:</strong>
        <span class="badge badge-<?= e($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span>
    </p>
    <p><strong>Người nhận:</strong> <?= e($order['customer_name']) ?> - <?= e($order['phone']) ?></p>
    <p><strong>Địa chỉ:</strong> <?= e($order['address']) ?></p>
    <p><strong>Thanh toán:</strong> <?= e(payment_methods()[$order['payment_method']] ?? $order['payment_method']) ?>
    </p>
    <?php if (!empty($order['note'])): ?>
    <p><strong>Ghi chú:</strong> <?= e($order['note']) ?></p>
    <?php endif; ?>
</div>

<table class="cart-table" style="margin-top:16px">
    <thead>
        <tr>
            <th>Sản phẩm</th>
            <th>Đơn giá</th>
            <th>SL</th>
            <th>Thành tiền</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($orderItems as $it): ?>
        <tr>
            <td><a href="product-detail.php?id=<?= (int)$it['product_id'] ?>"><?= e($it['name']) ?></a></td>
            <td><?= format_price($it['price']) ?></td>
            <td><?= (int)$it['quantity'] ?></td>
            <td><?= format_price($it['quantity'] * $it['price']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="3">Phí vận chuyển</td>
            <td><?= $order['shipping_fee'] > 0 ? format_price($order['shipping_fee']) : 'Miễn phí' ?></td>
        </tr>
        <tr>
            <td colspan="3"><strong>Tổng cộng</strong></td>
            <td class="line-total"><?= format_price($order['total']) ?></td>
        </tr>
    </tbody>
</table>

<p style="margin-top:16px"><a href="account.php">← Quay lại tài khoản</a></p>

<?php require_once 'includes/footer.php'; ?>