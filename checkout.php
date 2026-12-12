<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$cart  = get_cart_items($pdo);
$items = $cart['items'];

if (!$items) {
    flash_set('Giỏ hàng đang trống.');
    redirect('cart.php');
}

$user     = current_user();
$subtotal = (int)$cart['total'];
$shipping = shipping_fee($subtotal);
$errors   = [];

$old = [
    'name'    => $user['name']  ?? '',
    'email'   => $user['email'] ?? '',
    'phone'   => '',
    'address' => '',
    'note'    => '',
    'payment' => 'cod',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Phiên làm việc không hợp lệ, vui lòng thử lại.';
    } else {
        $old = [
            'name'    => trim($_POST['name'] ?? ''),
            'email'   => strtolower(trim($_POST['email'] ?? '')),
            'phone'   => preg_replace('/[\s.\-]/', '', $_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'note'    => trim($_POST['note'] ?? ''),
            'payment' => $_POST['payment'] ?? '',
        ];

        if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
            $errors[] = 'Họ tên không hợp lệ.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        }
        if (!preg_match('/^(0|\+84)[0-9]{9}$/', $old['phone'])) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }
        if (mb_strlen($old['address']) < 10 || mb_strlen($old['address']) > 255) {
            $errors[] = 'Vui lòng nhập địa chỉ giao hàng đầy đủ (10-255 ký tự).';
        }
        if (mb_strlen($old['note']) > 500) {
            $errors[] = 'Ghi chú tối đa 500 ký tự.';
        }
        if (!array_key_exists($old['payment'], payment_methods())) {
            $errors[] = 'Phương thức thanh toán không hợp lệ.';
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                $ids = array_map(fn($i) => (int)$i['id'], $items);
                sort($ids); 
                $ph   = implode(',', array_fill(0, count($ids), '?'));
                $lock = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id IN ($ph) FOR UPDATE");
                $lock->execute($ids);
                $fresh = [];
                foreach ($lock->fetchAll() as $row) {
                    $fresh[(int)$row['id']] = $row;
                }

                $orderLines = [];
                $subtotalDb = 0;
                foreach ($_SESSION['cart'] as $pid => $qty) {
                    $pid = (int)$pid;
                    $qty = (int)$qty;
                    if (!isset($fresh[$pid]) || $qty < 1) {
                        throw new RuntimeException('Có sản phẩm không còn tồn tại, vui lòng kiểm tra lại giỏ hàng.');
                    }
                    if ($qty > (int)$fresh[$pid]['stock']) {
                        throw new RuntimeException('Sản phẩm "' . $fresh[$pid]['name'] . '" chỉ còn ' . $fresh[$pid]['stock'] . ' trong kho.');
                    }
                    $orderLines[] = ['id' => $pid, 'qty' => $qty, 'price' => (int)$fresh[$pid]['price']];
                    $subtotalDb  += $qty * (int)$fresh[$pid]['price'];
                }

                $shippingDb = shipping_fee($subtotalDb);
                $totalDb    = $subtotalDb + $shippingDb;

                $orderId = 0;
                $code    = '';
                for ($try = 0; $try < 3 && !$orderId; $try++) {
                    $code = generate_order_code();
                    try {
                        $ins = $pdo->prepare(
                            "INSERT INTO orders
                             (order_code, user_id, customer_name, email, phone, address, note,
                              total, shipping_fee, payment_method, status)
                             VALUES (:code, :uid, :name, :email, :phone, :addr, :note,
                                     :total, :ship, :pay, 'pending')"
                        );
                        $ins->execute([
                            ':code'  => $code,
                            ':uid'   => $user['id'] ?? null,
                            ':name'  => $old['name'],
                            ':email' => $old['email'],
                            ':phone' => $old['phone'],
                            ':addr'  => $old['address'],
                            ':note'  => $old['note'] !== '' ? $old['note'] : null,
                            ':total' => $totalDb,
                            ':ship'  => $shippingDb,
                            ':pay'   => $old['payment'],
                        ]);
                        $orderId = (int)$pdo->lastInsertId();
                    } catch (PDOException $ex) {
                        if ($ex->getCode() !== '23000') throw $ex;
                    }
                }
                if (!$orderId) {
                    throw new RuntimeException('Không thể tạo mã đơn hàng, vui lòng thử lại.');
                }

                $insItem = $pdo->prepare(
                    "INSERT INTO order_items (order_id, product_id, quantity, price)
                     VALUES (:oid, :pid, :qty, :price)"
                );
                $upStock = $pdo->prepare(
                    "UPDATE products SET stock = stock - :qty WHERE id = :pid AND stock >= :qty2"
                );
                foreach ($orderLines as $line) {
                    $insItem->execute([
                        ':oid'   => $orderId,
                        ':pid'   => $line['id'],
                        ':qty'   => $line['qty'],
                        ':price' => $line['price'],
                    ]);
                    $upStock->execute([
                        ':qty'  => $line['qty'],
                        ':qty2' => $line['qty'],
                        ':pid'  => $line['id'],
                    ]);
                    if ($upStock->rowCount() !== 1) {
                        throw new RuntimeException('Không đủ hàng, vui lòng kiểm tra lại giỏ hàng.');
                    }
                }

                $pdo->commit();

                unset($_SESSION['cart']);
                $_SESSION['last_order'] = $orderId;
                redirect('order-success.php');

            } catch (RuntimeException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = $ex->getMessage();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Checkout error: ' . $ex->getMessage());
                $errors[] = 'Không thể đặt hàng lúc này, vui lòng thử lại sau.';
            }

            $cart     = get_cart_items($pdo);
            $items    = $cart['items'];
            $subtotal = (int)$cart['total'];
            $shipping = shipping_fee($subtotal);
            if (!$items) {
                flash_set('Giỏ hàng đang trống.');
                redirect('cart.php');
            }
        }
    }
}

$pageTitle = 'Thanh toán';
require_once 'includes/header.php';
?>

<h2 class="section-title">Thanh toán</h2>

<?php foreach ($errors as $err): ?>
<div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<?php if (!is_logged_in()): ?>
<div class="alert alert-info">
    Bạn có tài khoản? <a href="login.php?next=checkout.php">Đăng nhập</a> để lưu lịch sử đơn hàng.
    Hoặc cứ tiếp tục đặt hàng không cần tài khoản.
</div>
<?php endif; ?>

<form method="post" class="checkout-wrap" novalidate>
    <?= csrf_field() ?>

    <section class="checkout-form">
        <h3>Thông tin giao hàng</h3>

        <label>Họ tên
            <input type="text" name="name" value="<?= e($old['name']) ?>" required maxlength="100">
        </label>
        <div class="form-row">
            <label>Số điện thoại
                <input type="tel" name="phone" value="<?= e($old['phone']) ?>" required placeholder="0901234567">
            </label>
            <label>Email
                <input type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="150">
            </label>
        </div>
        <label>Địa chỉ giao hàng
            <input type="text" name="address" value="<?= e($old['address']) ?>" required maxlength="255"
                placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố">
        </label>
        <label>Ghi chú (không bắt buộc)
            <textarea name="note" rows="3" maxlength="500"><?= e($old['note']) ?></textarea>
        </label>

        <h3>Phương thức thanh toán</h3>
        <?php foreach (payment_methods() as $key => $label): ?>
        <label class="radio-row">
            <input type="radio" name="payment" value="<?= e($key) ?>" <?= $old['payment'] === $key ? 'checked' : '' ?>>
            <?= e($label) ?>
        </label>
        <?php endforeach; ?>
    </section>

    <aside class="cart-summary">
        <h3>Đơn hàng của bạn</h3>
        <ul class="mini-items">
            <?php foreach ($items as $it): ?>
            <li>
                <span><?= e($it['name']) ?> × <?= (int)$it['qty'] ?></span>
                <span><?= format_price($it['subtotal']) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <p class="summary-row"><span>Tạm tính</span><span><?= format_price($subtotal) ?></span></p>
        <p class="summary-row"><span>Phí vận chuyển</span>
            <span><?= $shipping === 0 ? 'Miễn phí' : format_price($shipping) ?></span>
        </p>
        <p class="summary-row total-row"><span>Tổng cộng</span>
            <strong><?= format_price($subtotal + $shipping) ?></strong>
        </p>
        <button class="btn btn-block" type="submit">Đặt hàng</button>
        <a class="continue-link" href="cart.php">← Quay lại giỏ hàng</a>
    </aside>
</form>

<?php require_once 'includes/footer.php'; ?>