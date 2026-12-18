<?php

require __DIR__ . '/../includes/bootstrap.php';
requireLogin();

const PRODUCTS_PER_PAGE = 25;

$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$keyword = trim($_GET['keyword'] ?? '');
$keywordPattern = '%' . $keyword . '%';

$statement = $db->prepare('SELECT COUNT(*) AS total_rows FROM products WHERE name LIKE ? OR sku LIKE ?');
$statement->bind_param('ss', $keywordPattern, $keywordPattern);
$statement->execute();
$totalProducts = (int) $statement->get_result()->fetch_assoc()['total_rows'];

$totalPages = max(1, (int) ceil($totalProducts / PRODUCTS_PER_PAGE));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * PRODUCTS_PER_PAGE;
$limit = PRODUCTS_PER_PAGE;

$statement = $db->prepare(
    'SELECT sku, name, unit, unit_price, stock_quantity, unit_price * stock_quantity AS stock_value
     FROM products
     WHERE name LIKE ? OR sku LIKE ?
     ORDER BY sku
     LIMIT ? OFFSET ?'
);
$statement->bind_param('ssii', $keywordPattern, $keywordPattern, $limit, $offset);
$statement->execute();
$products = $statement->get_result()->fetch_all(MYSQLI_ASSOC);

$stockValueTotal = $db->query('SELECT COALESCE(SUM(unit_price * stock_quantity), 0) AS total FROM products')->fetch_assoc()['total'];

$pageTitle = 'Laporan Stok';
require __DIR__ . '/../includes/header.php';
?>
<form method="get" class="card row">
    <label>Cari Barang
        <input type="text" name="keyword" value="<?= escapeHtml($keyword) ?>" placeholder="nama atau SKU">
    </label>
    <button type="submit">Cari</button>
</form>

<p>Nilai seluruh stok: <strong><?= formatCurrency($stockValueTotal) ?></strong></p>

<table class="grid">
    <thead>
    <tr>
        <th>SKU</th>
        <th>Nama Barang</th>
        <th>Satuan</th>
        <th class="number">Harga</th>
        <th class="number">Stok</th>
        <th class="number">Nilai Stok</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($products as $product): ?>
        <tr>
            <td><?= escapeHtml($product['sku']) ?></td>
            <td><?= escapeHtml($product['name']) ?></td>
            <td><?= escapeHtml($product['unit']) ?></td>
            <td class="number"><?= formatCurrency($product['unit_price']) ?></td>
            <td class="number"><?= number_format((int) $product['stock_quantity'], 0, ',', '.') ?></td>
            <td class="number"><?= formatCurrency($product['stock_value']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<nav class="pagination">
    <?php for ($page = 1; $page <= $totalPages; $page++): ?>
        <?php if ($page === $currentPage): ?>
            <strong><?= $page ?></strong>
        <?php else: ?>
            <a href="?<?= escapeHtml(http_build_query(['page' => $page, 'keyword' => $keyword])) ?>"><?= $page ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</nav>
<?php require __DIR__ . '/../includes/footer.php'; ?>
