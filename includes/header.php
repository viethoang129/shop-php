<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Linh Kiện Điện Tử') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <header class="site-header">
        <div class="container header-top">
            <a href="index.php" class="logo">⚡ LinhKienShop</a>

            <form action="products.php" method="get" class="search-form">
                <input type="text" name="q" placeholder="Tìm tên hoặc mã linh kiện..."
                    value="<?= e($_GET['q'] ?? '') ?>">
                <button type="submit">Tìm</button>
            </form>

            <div class="header-actions">
                <?php if (is_logged_in()): ?>
                <a href="account.php">👤 <?= e(current_user()['name']) ?></a>
                <?php else: ?>
                <a href="login.php">Đăng nhập</a>
                <a href="register.php">Đăng ký</a>
                <?php endif; ?>
                <a href="cart.php" class="cart-link">
                    🛒 Giỏ hàng (<span id="cart-count"><?= cart_count() ?></span>)
                </a>
            </div>
        </div>

        <nav class="container main-nav">
            <a href="products.php">Tất cả</a>
            <?php foreach ($categories as $c): ?>
            <a href="products.php?category=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>
    <main class="container">
        <?php if ($flash = flash_get()): ?>
        <div class="alert alert-success"><?= e($flash) ?></div>
        <?php endif; ?>