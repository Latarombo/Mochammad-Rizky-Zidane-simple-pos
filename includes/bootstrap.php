<?php

ini_set('display_errors', '1');
error_reporting(E_ALL);

session_start();

$config = require __DIR__ . '/../config/app.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$databaseConfig = $config['database'];
$db = new mysqli(
    $databaseConfig['host'],
    $databaseConfig['username'],
    $databaseConfig['password'],
    $databaseConfig['name'],
    $databaseConfig['port']
);
$db->set_charset('utf8mb4');

function detectBasePath(): string
{
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $documentRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));

    if ($documentRoot === '' || stripos($projectRoot, $documentRoot) !== 0) {
        return '';
    }

    return rtrim(substr($projectRoot, strlen($documentRoot)), '/');
}

function url(string $path = ''): string
{
    static $basePath = null;
    $basePath ??= detectBasePath();

    return $basePath . '/' . ltrim($path, '/');
}

function redirectTo(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatCurrency($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function formatDate(string $date): string
{
    return date('d-m-Y', strtotime($date));
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void
{
    if (currentUser() === null) {
        redirectTo('login.php');
    }
}

function sendJson(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;

        return null;
    }

    $storedMessage = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $storedMessage;
}
