<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if (is_logged_in()) {
    redirect('account.php');
}

$errors = [];
$old    = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Phiên làm việc không hợp lệ, vui lòng thử lại.';
    } else {
        $name      = trim($_POST['name'] ?? '');
        $email     = strtolower(trim($_POST['email'] ?? ''));
        $password  = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';
        $old = ['name' => $name, 'email' => $email];

        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Họ tên không hợp lệ (tối đa 100 ký tự).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors[] = 'Email không hợp lệ.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Mật khẩu phải có ít nhất 8 ký tự.';
        }
        if ($password !== $password2) {
            $errors[] = 'Mật khẩu nhập lại không khớp.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = 'Email này đã được đăng ký.';
            }
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, password_hash)
                     VALUES (:name, :email, :hash)"
                );
                $stmt->execute([
                    ':name'  => $name,
                    ':email' => $email,
                    ':hash'  => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $userId = (int)$pdo->lastInsertId();

                
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'    => $userId,
                    'name'  => $name,
                    'email' => $email,
                    'role'  => 'customer',
                ];
                flash_set('Đăng ký thành công. Chào mừng bạn!');
                redirect('account.php');
            } catch (PDOException $ex) {
        
                $errors[] = $ex->getCode() === '23000'
                    ? 'Email này đã được đăng ký.'
                    : 'Không thể tạo tài khoản, vui lòng thử lại.';
            }
        }
    }
}

$pageTitle = 'Đăng ký';
require_once 'includes/header.php';
?>

<div class="auth-box">
    <h2>Đăng ký tài khoản</h2>

    <?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>

        <label>Họ tên
            <input type="text" name="name" value="<?= e($old['name']) ?>" required maxlength="100">
        </label>

        <label>Email
            <input type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="150">
        </label>

        <label>Mật khẩu (tối thiểu 8 ký tự)
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
        </label>

        <label>Nhập lại mật khẩu
            <input type="password" name="password2" required minlength="8" autocomplete="new-password">
        </label>

        <button class="btn btn-block" type="submit">Đăng ký</button>
    </form>

    <p class="auth-switch">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
</div>

<?php require_once 'includes/footer.php'; ?>