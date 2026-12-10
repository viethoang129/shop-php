<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name
                       FROM products p JOIN categories c ON c.id = p.category_id
                       WHERE p.id = :id");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy sản phẩm';
    require_once 'includes/header.php';
    echo '<p>Sản phẩm không tồn tại.</p>';
    require_once 'includes/footer.php';
    exit;
}

$pageTitle = $product['name'];
require_once 'includes/header.php';


$relStmt = $pdo->prepare("SELECT * FROM products WHERE category_id = :cat AND id != :id LIMIT 4");
$relStmt->execute([':cat' => $product['category_id'], ':id' => $product['id']]);
$related = $relStmt->fetchAll();
?>

<div class="detail">
    <div>
        <img src="assets/images/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
    </div>
    <div>
        <p><a href="products.php?category=<?= (int)$product['category_id'] ?>"><?= e($product['category_name']) ?></a>
        </p>
        <h1><?= e($product['name']) ?></h1>
        <p>Mã: <strong><?= e($product['sku']) ?></strong></p>
        <div class="price"><?= format_price($product['price']) ?></div>

        <?php if ($product['stock'] > 0): ?>
        <p class="in-stock">Còn hàng (<?= (int)$product['stock'] ?>)</p>
        <div style="margin:14px 0">
            <input type="number" id="qty" class="qty-input" value="1" min="1" max="<?= (int)$product['stock'] ?>">
            <button class="btn btn-add" data-id="<?= (int)$product['id'] ?>" data-qty-input="#qty">Thêm vào giỏ</button>
        </div>
        <?php else: ?>
        <p class="out-stock">Hết hàng</p>
        <?php endif; ?>

        <h3>Mô tả</h3>
        <p><?= nl2br(e($product['description'])) ?></p>

        <h3 style="margin-top:14px">Thông số kỹ thuật</h3>
        <div class="specs"><?= e($product['specs']) ?></div>

        <?php if (!empty($product['datasheet_url'])): ?>
        <p style="margin-top:10px"><a class="btn" href="<?= e($product['datasheet_url']) ?>" target="_blank"
                rel="noopener">📄 Tải datasheet</a></p>
        <?php endif; ?>
    </div>
</div>

<?php if ($related): ?>
<h2 class="section-title">Sản phẩm liên quan</h2>
<?php render_products($related); ?>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>