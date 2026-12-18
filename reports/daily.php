<?php

require __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$latestSaleDate = $db->query('SELECT MAX(sale_date) AS latest_date FROM sales')->fetch_assoc()['latest_date'];
$reportDate = $_GET['date'] ?? ($latestSaleDate ?? date('Y-m-d'));

if (DateTime::createFromFormat('Y-m-d', $reportDate) === false) {
    $reportDate = date('Y-m-d');
}

$statement = $db->prepare(
    "SELECT COUNT(*) AS transaction_count, COALESCE(SUM(total_amount), 0) AS sales_total
     FROM sales
     WHERE sale_date = ? AND status = 'completed'"
);
$statement->bind_param('s', $reportDate);
$statement->execute();
$summary = $statement->get_result()->fetch_assoc();

$statement = $db->prepare(
    "SELECT u.full_name, COUNT(*) AS transaction_count, SUM(s.total_amount) AS sales_total
     FROM sales s
     JOIN users u ON u.id = s.cashier_id
     WHERE s.sale_date = ? AND s.status = 'completed'
     GROUP BY u.id, u.full_name
     ORDER BY u.full_name"
);
$statement->bind_param('s', $reportDate);
$statement->execute();
$cashierSummaries = $statement->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Laporan Penjualan Harian';
require __DIR__ . '/../includes/header.php';
?>
<form method="get" class="card row">
    <label>Tanggal
        <input type="date" name="date" value="<?= escapeHtml($reportDate) ?>">
    </label>
    <button type="submit">Tampilkan</button>
</form>

<div class="card summary">
    <div>
        <span>Jumlah Transaksi</span>
        <strong><?= number_format((int) $summary['transaction_count'], 0, ',', '.') ?></strong>
    </div>
    <div>
        <span>Total Penjualan</span>
        <strong><?= formatCurrency($summary['sales_total']) ?></strong>
    </div>
</div>

<table class="grid">
    <thead>
    <tr>
        <th>Kasir</th>
        <th class="number">Transaksi</th>
        <th class="number">Total</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($cashierSummaries as $cashierSummary): ?>
        <tr>
            <td><?= escapeHtml($cashierSummary['full_name']) ?></td>
            <td class="number"><?= number_format((int) $cashierSummary['transaction_count'], 0, ',', '.') ?></td>
            <td class="number"><?= formatCurrency($cashierSummary['sales_total']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
