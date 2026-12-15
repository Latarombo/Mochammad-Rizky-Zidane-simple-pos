<?php

require __DIR__ . '/../includes/bootstrap.php';

if (currentUser() === null) {
    sendJson(['message' => 'Sesi habis, silakan masuk lagi.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['message' => 'Metode tidak diizinkan.'], 405);
}

$saleDate = $_POST['sale_date'] ?? '';
$customerCode = strtoupper(trim($_POST['customer_code'] ?? ''));
$productIds = $_POST['product_id'] ?? [];
$quantities = $_POST['quantity'] ?? [];

if (DateTime::createFromFormat('Y-m-d', $saleDate) === false) {
    sendJson(['message' => 'Tanggal tidak valid.'], 422);
}

$statement = $db->prepare('SELECT id FROM customers WHERE customer_code = ?');
$statement->bind_param('s', $customerCode);
$statement->execute();

if ($statement->get_result()->fetch_assoc() === null) {
    sendJson(['message' => 'Kode pelanggan tidak ditemukan.'], 422);
}

$requestedQuantities = [];
foreach ($productIds as $index => $productId) {
    $productId = (int) $productId;
    $quantity = (int) ($quantities[$index] ?? 0);

    if ($productId <= 0 || $quantity <= 0) {
        sendJson(['message' => 'Barang dan qty wajib diisi.'], 422);
    }

    $requestedQuantities[$productId] = ($requestedQuantities[$productId] ?? 0) + $quantity;
}

if ($requestedQuantities === []) {
    sendJson(['message' => 'Minimal satu barang.'], 422);
}

$db->begin_transaction();

try {
    $saleItems = [];
    $totalAmount = 0;
    $productStatement = $db->prepare('SELECT id, name, unit_price, stock_quantity FROM products WHERE id = ?');

    foreach ($requestedQuantities as $productId => $quantity) {
        $productStatement->bind_param('i', $productId);
        $productStatement->execute();
        $product = $productStatement->get_result()->fetch_assoc();

        if ($product === null) {
            throw new RuntimeException('Barang tidak ditemukan.');
        }

        if ($product['stock_quantity'] < $quantity) {
            throw new RuntimeException('Stok ' . $product['name'] . ' tidak cukup.');
        }

        $subtotal = $product['unit_price'] * $quantity;
        $totalAmount += $subtotal;
        $saleItems[] = [
            'product_id' => $productId,
            'quantity' => $quantity,
            'unit_price' => $product['unit_price'],
            'subtotal' => $subtotal,
        ];
    }

    $statement = $db->prepare('SELECT COUNT(*) AS sale_count FROM sales WHERE sale_date = ?');
    $statement->bind_param('s', $saleDate);
    $statement->execute();
    $saleCount = (int) $statement->get_result()->fetch_assoc()['sale_count'];
    $invoiceNumber = 'INV-' . str_replace('-', '', $saleDate) . '-' . str_pad((string) ($saleCount + 1), 4, '0', STR_PAD_LEFT);

    $cashierId = currentUser()['id'];
    $statement = $db->prepare(
        "INSERT INTO sales (invoice_number, sale_date, customer_code, total_amount, status, cashier_id)
         VALUES (?, ?, ?, ?, 'completed', ?)"
    );
    $statement->bind_param('sssdi', $invoiceNumber, $saleDate, $customerCode, $totalAmount, $cashierId);
    $statement->execute();
    $saleId = $db->insert_id;

    $itemStatement = $db->prepare(
        'INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)'
    );
    $stockStatement = $db->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?');

    foreach ($saleItems as $item) {
        $itemStatement->bind_param('iiidd', $saleId, $item['product_id'], $item['quantity'], $item['unit_price'], $item['subtotal']);
        $itemStatement->execute();

        $stockStatement->bind_param('ii', $item['quantity'], $item['product_id']);
        $stockStatement->execute();
    }

    $db->commit();
} catch (RuntimeException $exception) {
    $db->rollback();
    sendJson(['message' => $exception->getMessage()], 422);
}

sendJson(['invoice_number' => $invoiceNumber]);
