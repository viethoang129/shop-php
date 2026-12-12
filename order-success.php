<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$orderId = (int)($_SESSION['last_order'] ?? 0);
if (!$orderId) {
    redirect('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id");
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();
if (!$order) {
    redirect('index.php');
}

$itemStmt = $pdo->prepare(
    "SELECT oi.quantity, oi.price, p.name
     FROM order_items oi JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = :id"
);
$itemStmt->execute([':id' => $orderId]);
$orderItems = $itemStmt->fetchAll();

$pageTitle = 'Đặt hàng thành công';
require_once 'includes/header.php';
?>

<div class="success-box">
    <div class="success-icon">✅</div>
    <h2>Đặt hàng thành công!</h2>
    <p>Mã đơn hàng của bạn: <strong class="order-code"><?= e($order['order_code']) ?></strong></p>
    <p>Chúng tôi sẽ liên hệ qua số <strong><?= e($order['phone']) ?></strong> để xác nhận đơn.</p>

    <?php if ($order['payment_method'] === 'bank'): ?>
    <div class="alert alert-info bank-info">
        <strong>Thông tin chuyển khoản</strong><br>
        Ngân hàng: MB BANK<br>
        Số tài khoản: 039706xxxx<br>
        Chủ tài khoản: TRUONG VIET HOANG<br>
        Số tiền: <strong><?= format_price($order['total']) ?></strong><br>
        Nội dung chuyển khoản: <strong><?= e($order['order_code']) ?></strong>
    </div>
    <?php endif; ?>

    <table class="cart-table">
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>SL</th>
                <th>Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orderItems as $it): ?>
            <tr>
                <td><?= e($it['name']) ?></td>
                <td><?= (int)$it['quantity'] ?></td>
                <td><?= format_price($it['quantity'] * $it['price']) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="2">Phí vận chuyển</td>
                <td><?= $order['shipping_fee'] > 0 ? format_price($order['shipping_fee']) : 'Miễn phí' ?></td>
            </tr>
            <tr>
                <td colspan="2"><strong>Tổng cộng</strong></td>
                <td class="line-total"><?= format_price($order['total']) ?></td>
            </tr>
        </tbody>
    </table>

    <p style="margin-top:20px">
        <a class="btn" href="products.php">Tiếp tục mua sắm</a>
        <?php if (is_logged_in()): ?>
        <a class="btn" href="account.php">Xem đơn hàng của tôi</a>
        <?php endif; ?>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>