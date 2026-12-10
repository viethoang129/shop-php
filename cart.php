<?php
$pageTitle = 'Giỏ hàng';
require_once 'includes/header.php';

$cart  = get_cart_items($pdo);
$items = $cart['items'];
?>

<h2 class="section-title">Giỏ hàng của bạn</h2>

<?php if (!$items): ?>
<div class="cart-empty">
    <p>Giỏ hàng đang trống.</p>
    <a class="btn" href="products.php">Tiếp tục mua sắm</a>
</div>
<?php else: ?>
<div class="cart-wrap">
    <table class="cart-table">
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Đơn giá</th>
                <th>Số lượng</th>
                <th>Thành tiền</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr data-id="<?= (int)$item['id'] ?>" data-price="<?= (int)$item['price'] ?>">
                <td class="cart-product">
                    <img src="assets/images/<?= e($item['image']) ?>" alt="">
                    <div>
                        <a href="product-detail.php?id=<?= (int)$item['id'] ?>"><?= e($item['name']) ?></a>
                        <small>Mã: <?= e($item['sku']) ?></small>
                    </div>
                </td>
                <td><?= format_price($item['price']) ?></td>
                <td>
                    <input type="number" class="cart-qty" value="<?= (int)$item['qty'] ?>" min="1"
                        max="<?= (int)$item['stock'] ?>">
                </td>
                <td class="line-total"><?= format_price($item['subtotal']) ?></td>
                <td><button class="cart-remove" title="Xóa">✕</button></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <aside class="cart-summary">
        <h3>Tổng đơn hàng</h3>
        <p class="summary-row">
            <span>Tạm tính</span>
            <strong id="cart-total"><?= format_price($cart['total']) ?></strong>
        </p>
        <p class="summary-note">Phí vận chuyển được tính ở bước thanh toán.</p>
        <a class="btn btn-block" href="checkout.php">Tiến hành thanh toán</a>
        <a class="continue-link" href="products.php">← Tiếp tục mua sắm</a>
    </aside>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>