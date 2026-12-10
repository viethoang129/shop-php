<?php
$pageTitle = 'Trang chủ - Linh Kiện Điện Tử';
require_once 'includes/header.php';

$featured = $pdo->query("SELECT * FROM products WHERE is_featured = 1 ORDER BY id DESC LIMIT 8")->fetchAll();
$latest   = $pdo->query("SELECT * FROM products ORDER BY created_at DESC, id DESC LIMIT 8")->fetchAll();



?>

<h2 class="section-title">Sản phẩm nổi bật</h2>
<?php render_products($featured); ?>

<h2 class="section-title">Sản phẩm mới</h2>
<?php render_products($latest); ?>

<?php require_once 'includes/footer.php'; ?>