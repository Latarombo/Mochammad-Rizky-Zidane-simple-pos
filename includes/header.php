<?php
$flashMessage = flash();
$currentScript = basename(dirname($_SERVER['SCRIPT_NAME'])) . '/' . basename($_SERVER['SCRIPT_NAME']);
$navigationLinks = [
    'sales/create.php' => 'Input Transaksi',
    'sales/index.php' => 'Daftar Transaksi',
    'reports/daily.php' => 'Laporan Harian',
    'reports/stock.php' => 'Laporan Stok',
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escapeHtml($pageTitle ?? 'Simple POS') ?> - Simple POS</title>
    <link rel="stylesheet" href="<?= url('assets/style.css') ?>">
</head>
<body>
<header class="topbar">
    <span class="brand">Simple POS</span>
    <?php if (currentUser() !== null): ?>
        <nav>
            <?php foreach ($navigationLinks as $path => $label): ?>
                <a href="<?= url($path) ?>"<?= $currentScript === $path ? ' aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <span class="user">
            <?= escapeHtml(currentUser()['full_name']) ?>
            <a href="<?= url('logout.php') ?>">Keluar</a>
        </span>
    <?php endif; ?>
</header>
<main>
    <h1><?= escapeHtml($pageTitle ?? '') ?></h1>
    <?php if ($flashMessage !== null): ?>
        <div class="alert"><?= escapeHtml($flashMessage) ?></div>
    <?php endif; ?>
