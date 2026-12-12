<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_login();

$user = current_user();

$stmt = $pdo->prepare("SELECT created_at FROM users WHERE id = :id");
$stmt->execute([':id' => $user['id']]);
$row = $stmt->fetch();
$ordStmt = $pdo->prepare(
    "SELECT id, order_code, total, status, created_at
     FROM orders WHERE user_id = :uid ORDER BY created_at DESC, id DESC LIMIT 20"
);
$ordStmt->execute([':uid' => $user['id']]);
$orders = $ordStmt->fetchAll();
$pageTitle = 'Tài khoản của tôi';
require_once 'includes/header.php';
?>

<h2 class="section-title">Tài khoản của tôi</h2>

<div class="account-card">
    <p><strong>Họ tên:</strong> <?= e($user['name']) ?></p>
    <p><strong>Email:</strong> <?= e($user['email']) ?></p>
    <p><strong>Thành viên từ:</strong> <?= e(date('d/m/Y', strtotime($row['created_at']))) ?></p>

    <form method="post" action="logout.php" style="margin-top:16px">
        <?= csrf_field() ?>
        <button class="btn" type="submit">Đăng xuất</button>
    </form>
</div>
<h2 class="section-title">Đơn hàng của tôi</h2>
<?php if (!$orders): ?>
<p>Bạn chưa có đơn hàng nào.</p>
<?php else: ?>
<table class="cart-table">
    <thead>
        <tr>
            <th>Mã đơn</th>
            <th>Ngày đặt</th>
            <th>Tổng tiền</th>
            <th>Trạng thái</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($orders as $o): ?>
        <tr>
            <td><?= e($o['order_code']) ?></td>
            <td><?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></td>
            <td class="line-total"><?= format_price($o['total']) ?></td>
            <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
            <td><a href="order-detail.php?id=<?= (int)$o['id'] ?>">Chi tiết</a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
<?php require_once 'includes/footer.php'; ?>