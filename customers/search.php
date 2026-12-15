<?php

require __DIR__ . '/../includes/bootstrap.php';

if (currentUser() === null) {
    sendJson(['message' => 'Sesi habis, silakan masuk lagi.'], 401);
}

const SUGGESTION_LIMIT = 10;

$keyword = trim($_GET['q'] ?? '');

if (mb_strlen($keyword) < 2) {
    sendJson(['customers' => []]);
}

$codePattern = $keyword . '%';
$namePattern = '%' . $keyword . '%';
$limit = SUGGESTION_LIMIT;

$statement = $db->prepare(
    'SELECT customer_code, name, city
     FROM customers
     WHERE customer_code LIKE ? OR name LIKE ?
     ORDER BY customer_code
     LIMIT ?'
);
$statement->bind_param('ssi', $codePattern, $namePattern, $limit);
$statement->execute();

sendJson(['customers' => $statement->get_result()->fetch_all(MYSQLI_ASSOC)]);
