<?php
$pageTitle = 'Sản phẩm - Linh Kiện Điện Tử';
require_once 'includes/header.php';

$perPage = 12;
$page    = max(1, (int)($_GET['page'] ?? 1));
$q       = trim($_GET['q'] ?? '');
$catId   = (int)($_GET['category'] ?? 0);
$sort    = $_GET['sort'] ?? 'newest';


$sortMap = [
    'newest'     => 'created_at DESC, id DESC',
    'price_asc'  => 'price ASC',
    'price_desc' => 'price DESC',
    'name'       => 'name ASC',
];
$orderBy = $sortMap[$sort] ?? $sortMap['newest'];


$where  = [];
$params = [];
if ($q !== '') {
    $where[] = '(name LIKE :q OR sku LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($catId > 0) {
    $where[] = 'category_id = :cat';
    $params[':cat'] = $catId;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';


$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereSql");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;


$stmt = $pdo->prepare("SELECT * FROM products $whereSql ORDER BY $orderBy LIMIT :limit OFFSET :offset");
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();


function page_url($page) {
    $query = $_GET;
    $query['page'] = $page;
    return 'products.php?' . http_build_query($query);
}
?>

<h2 class="section-title">Sản phẩm (<?= $total ?>)</h2>

<form method="get" class="filter-bar">
    <input type="text" name="q" placeholder="Từ khóa" value="<?= e($q) ?>">
    <select name="category">
        <option value="0">Tất cả danh mục</option>
        <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= $catId === (int)$c['id'] ? 'selected' : '' ?>>
            <?= e($c['name']) ?>
        </option>
        <?php endforeach; ?>
    </select>
    <select name="sort">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá tăng dần</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá giảm dần</option>
        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Tên A-Z</option>
    </select>
    <button class="btn" type="submit">Lọc</button>
</form>

<?php if ($products): ?>
<?php render_products($products); ?>
<?php else: ?>
<p>Không tìm thấy sản phẩm phù hợp.</p>
<?php endif; ?>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <?php if ($i === $page): ?>
    <span class="active"><?= $i ?></span>
    <?php else: ?>
    <a href="<?= e(page_url($i)) ?>"><?= $i ?></a>
    <?php endif; ?>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>