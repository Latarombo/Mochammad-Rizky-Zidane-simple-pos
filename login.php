<?php

require __DIR__ . '/includes/bootstrap.php';

if (currentUser() !== null) {
    redirectTo('sales/create.php');
}

$errorMessage = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $statement = $db->prepare('SELECT id, username, full_name, password_hash FROM users WHERE username = ?');
    $statement->bind_param('s', $username);
    $statement->execute();
    $user = $statement->get_result()->fetch_assoc();

    if ($user !== null && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
        ];
        redirectTo('sales/create.php');
    }

    $errorMessage = 'Username atau password salah.';
}

$pageTitle = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="card narrow">
    <?php if ($errorMessage !== null): ?>
        <div class="alert error"><?= escapeHtml($errorMessage) ?></div>
    <?php endif; ?>
    <label>Username
        <input type="text" name="username" value="<?= escapeHtml($username) ?>" required autofocus>
    </label>
    <label>Password
        <input type="password" name="password" required>
    </label>
    <button type="submit">Masuk</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
