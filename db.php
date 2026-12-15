<?php
declare(strict_types=1);

// Keep PHP date formatting and generated timestamps in the Prague time zone.
date_default_timezone_set('Europe/Prague');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$configPath = __DIR__ . '/config.local.php';
$config = is_file($configPath) ? require $configPath : require __DIR__ . '/config.example.php';

$host = getenv('DB_HOST') ?: ($config['host'] ?? '127.0.0.1');
$port = (int) (getenv('DB_PORT') ?: ($config['port'] ?? 3306));
$name = getenv('DB_NAME') ?: ($config['database'] ?? 'praxe_app');
$user = getenv('DB_USER') ?: ($config['username'] ?? 'root');
$pass = getenv('DB_PASSWORD');
if ($pass === false) {
    $pass = (string) ($config['password'] ?? '');
}

try {
    $spoj = new mysqli($host, $user, $pass, $name, $port);
    $spoj->set_charset('utf8mb4');

    // MySQL TIMESTAMP values are converted using the connection time zone.
    // Use Prague's current UTC offset (+01:00 in winter, +02:00 in summer).
    // Computing the offset on each request keeps daylight-saving changes correct
    // without depending on MySQL's installed named-time-zone tables.
    $pragueOffset = (new DateTimeImmutable('now', new DateTimeZone('Europe/Prague')))->format('P');
    $spoj->query("SET time_zone = '" . $pragueOffset . "'");
} catch (mysqli_sql_exception $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    $message = 'Databázi se nepodařilo připojit. Zkontrolujte MySQL a nastavení v config.local.php.';
    if (PHP_SAPI === 'cli') {
        throw new RuntimeException($message, 0, $exception);
    }
    echo '<!doctype html><html lang="cs"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Databáze není dostupná</title><link rel="stylesheet" href="style.css">';
    echo '<body><main class="auth-shell"><section class="auth-card"><div class="brand-mark">P</div><h1>Aplikace praxí</h1>';
    echo '<div class="alert alert-error">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>';
    echo '<p class="muted">Pokyny ke spuštění najdete v souboru README.md.</p></section></main></body></html>';
    exit;
}
