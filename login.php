<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');

if (is_logged_in()) {
    redirect($next);
}

const MAX_ATTEMPTS = 5;
const LOCK_SECONDS = 300;

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lockedUntil = $_SESSION['login_locked_until'] ?? 0;

    if (!csrf_verify()) {
        $errors[] = 'Phiên làm việc không hợp lệ, vui lòng thử lại.';
    } elseif ($lockedUntil > time()) {
        $wait = (int)ceil(($lockedUntil - time()) / 60);
        $errors[] = "Bạn đã nhập sai quá nhiều lần. Thử lại sau khoảng $wait phút.";
    } else {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        
        $dummyHash = '$2y$10$usesomesillystringforsalt.abcdefghijklmnopqrstuvwxyz012';
        $hash      = $user['password_hash'] ?? $dummyHash;
        $valid     = password_verify($password, $hash) && $user;

        if ($valid) {
            
            session_regenerate_id(true);
            unset($_SESSION['login_fails'], $_SESSION['login_locked_until']);

            
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $up = $pdo->prepare("UPDATE users SET password_hash = :h WHERE id = :id");
                $up->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
            }

            $_SESSION['user'] = [
                'id'    => (int)$user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];
            redirect($next);
        }

        
        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= MAX_ATTEMPTS) {
            $_SESSION['login_locked_until'] = time() + LOCK_SECONDS;
            $_SESSION['login_fails'] = 0;
        }
        $errors[] = 'Email hoặc mật khẩu không đúng.';
    }
}

$pageTitle = 'Đăng nhập';
require_once 'includes/header.php';
?>

<div class="auth-box">
    <h2>Đăng nhập</h2>

    <?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <label>Email
            <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
        </label>

        <label>Mật khẩu
            <input type="password" name="password" required autocomplete="current-password">
        </label>

        <button class="btn btn-block" type="submit">Đăng nhập</button>
    </form>

    <p class="auth-switch">Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a></p>
</div>

<?php require_once 'includes/footer.php'; ?>