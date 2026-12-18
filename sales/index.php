<?php

require __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$latestSaleDate = $db->query('SELECT MAX(sale_date) AS latest_date FROM sales')->fetch_assoc()['latest_date'];
$selectedMonth = $_GET['month'] ?? substr($latestSaleDate ?? date('Y-m-d'), 0, 7);

if (preg_match('/^\d{4}-\d{2}$/', $selectedMonth) !== 1) {
    $selectedMonth = date('Y-m');
}

$monthStart = $selectedMonth . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

$statement = $db->prepare(
    "SELECT s.id, s.invoice_number, s.sale_date, s.customer_code,
    COALESCE(c.name, '-') AS customer_name, s.total_amount, s.status
     FROM sales s
     LEFT JOIN customers c ON c.customer_code = s.customer_code
     WHERE s.sale_date BETWEEN ? AND ?
     ORDER BY s.sale_date, s.id"
);
$statement->bind_param('ss', $monthStart, $monthEnd);
$statement->execute();
$sales = $statement->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Daftar Transaksi';
require __DIR__ . '/../includes/header.php';
?>
<form method="get" class="card row">
    <label>Bulan
        <input type="month" name="month" value="<?= escapeHtml($selectedMonth) ?>">
    </label>
    <button type="submit">Tampilkan</button>
</form>

<p><?= count($sales) ?> transaksi</p>

<table class="grid">
    <thead>
        <tr>
            <th>No. Faktur</th>
            <th>Tanggal</th>
            <th>Pelanggan</th>
            <th class="number">Total</th>
            <th>Status</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($sales as $sale): ?>
            <tr class="<?= $sale['status'] === 'cancelled' ? 'muted' : '' ?>">
                <td><?= escapeHtml($sale['invoice_number']) ?></td>
                <td><?= formatDate($sale['sale_date']) ?></td>
                <td><?= escapeHtml($sale['customer_code'] . ' - ' . $sale['customer_name']) ?></td>
                <td class="number"><?= formatCurrency($sale['total_amount']) ?></td>
                <td><?= $sale['status'] === 'cancelled' ? 'Batal' : 'Selesai' ?></td>
                <td>
                    <?php if ($sale['status'] === 'completed'): ?>
                        <form method="post" action="<?= url('sales/cancel.php') ?>" onsubmit="return confirm('Batalkan transaksi ini?')">
                            <input type="hidden" name="sale_id" value="<?= $sale['id'] ?>">
                            <input type="hidden" name="month" value="<?= escapeHtml($selectedMonth) ?>">
                            <button type="submit" class="secondary">Batalkan</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
