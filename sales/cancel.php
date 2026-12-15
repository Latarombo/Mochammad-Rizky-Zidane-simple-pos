<?php

require __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('sales/index.php');
}

$saleId = (int) ($_POST['sale_id'] ?? 0);
$selectedMonth = preg_match('/^\d{4}-\d{2}$/', $_POST['month'] ?? '') === 1 ? $_POST['month'] : '';

$db->begin_transaction();

$statement = $db->prepare("UPDATE sales SET status = 'cancelled' WHERE id = ? AND status = 'completed'");
$statement->bind_param('i', $saleId);
$statement->execute();

if ($statement->affected_rows === 1) {
    $statement = $db->prepare(
        'UPDATE products p
         JOIN sale_items si ON si.product_id = p.id
         SET p.stock_quantity = p.stock_quantity + si.quantity
         WHERE si.sale_id = ?'
    );
    $statement->bind_param('i', $saleId);
    $statement->execute();
    flash('Transaksi dibatalkan, stok dikembalikan.');
} else {
    flash('Transaksi tidak ditemukan atau sudah dibatalkan.');
}

$db->commit();

redirectTo('sales/index.php' . ($selectedMonth !== '' ? '?month=' . $selectedMonth : ''));
