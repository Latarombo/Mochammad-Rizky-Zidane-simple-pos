<?php

require __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$products = $db->query('SELECT id, sku, name, unit, unit_price, stock_quantity FROM products ORDER BY name')->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Input Transaksi';
require __DIR__ . '/../includes/header.php';
?>
<form id="sale-form" class="card" action="<?= url('sales/store.php') ?>" method="post">
    <div class="row">
        <label>Tanggal
            <input type="date" name="sale_date" value="<?= date('Y-m-d') ?>" required>
        </label>
        <div class="customer-picker" data-search-url="<?= url('customers/search.php') ?>">
            <label>Pelanggan
                <input type="text" name="customer_code" placeholder="Ketik kode atau nama" autocomplete="off" required
                       role="combobox" aria-expanded="false" aria-controls="customer-options">
            </label>
            <ul id="customer-options" class="suggestions" role="listbox" hidden></ul>
            <span class="customer-name" aria-live="polite"></span>
        </div>
    </div>

    <table class="grid">
        <thead>
        <tr>
            <th>Barang</th>
            <th class="number">Harga</th>
            <th class="number">Qty</th>
            <th class="number">Subtotal</th>
            <th></th>
        </tr>
        </thead>
        <tbody id="item-rows"></tbody>
        <tfoot>
        <tr>
            <td colspan="3"><button type="button" id="add-item" class="secondary">+ Tambah Barang</button></td>
            <td class="number"><strong id="grand-total">Rp 0</strong></td>
            <td></td>
        </tr>
        </tfoot>
    </table>

    <div class="form-actions">
        <button type="submit" id="save-sale">Simpan</button>
        <button type="button" id="new-sale" class="secondary" hidden>Transaksi Baru</button>
        <div id="form-message" class="alert" role="status" hidden></div>
    </div>
</form>

<template id="item-row-template">
    <tr>
        <td>
            <select name="product_id[]" required>
                <option value="">- pilih barang -</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= $product['id'] ?>" data-price="<?= $product['unit_price'] ?>">
                        <?= escapeHtml($product['sku'] . ' - ' . $product['name'] . ' (stok ' . $product['stock_quantity'] . ' ' . $product['unit'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="number item-price">Rp 0</td>
        <td class="number"><input type="number" name="quantity[]" min="1" value="1" required></td>
        <td class="number item-subtotal">Rp 0</td>
        <td><button type="button" class="remove-item secondary">Hapus</button></td>
    </tr>
</template>

<script src="<?= url('assets/customer-picker.js') ?>"></script>
<script src="<?= url('assets/sales-form.js') ?>"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
