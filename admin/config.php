<?php
// config.php - carregamento básico de configuração e DB helper para MySQL
// Now prefers environment variables for production secrets.
session_start();
define('BASE_PATH', __DIR__);

$configFile = __DIR__ . '/config.json';
if (!file_exists($configFile)) {
    file_put_contents($configFile, json_encode([
        'admin_user'=>'admin',
        'admin_pass'=>'changeme',
        'payment_api'=>[],
        'db_host'=>'127.0.0.1',
        'db_name'=>'payments_db',
        'db_user'=>'root',
        'db_pass'=>''
    ], JSON_PRETTY_PRINT));
}
$config = json_decode(file_get_contents($configFile), true);

// Override with environment variables if present (recommended for production)
$config['admin_user'] = getenv('ADMIN_USER') ?: ($config['admin_user'] ?? 'admin');
$config['admin_pass'] = getenv('ADMIN_PASS') ?: ($config['admin_pass'] ?? 'changeme');

$config['db_host'] = getenv('DB_HOST') ?: ($config['db_host'] ?? '127.0.0.1');
$config['db_name'] = getenv('DB_NAME') ?: ($config['db_name'] ?? 'payments_db');
$config['db_user'] = getenv('DB_USER') ?: ($config['db_user'] ?? 'root');
$config['db_pass'] = getenv('DB_PASS') ?: ($config['db_pass'] ?? '');

$config['payment_api']['client_id'] = getenv('PAYMENT_CLIENT_ID') ?: ($config['payment_api']['client_id'] ?? '');
$config['payment_api']['client_secret'] = getenv('PAYMENT_CLIENT_SECRET') ?: ($config['payment_api']['client_secret'] ?? '');
$config['payment_api']['psp_base'] = getenv('PSP_BASE') ?: ($config['payment_api']['psp_base'] ?? '');
$config['payment_api']['pix_emit_path'] = getenv('PIX_EMIT_PATH') ?: ($config['payment_api']['pix_emit_path'] ?? '');
$config['payment_api']['boleto_emit_path'] = getenv('BOLETO_EMIT_PATH') ?: ($config['payment_api']['boleto_emit_path'] ?? '');

function getDB() {
    $host = $GLOBALS['config']['db_host'] ?? '127.0.0.1';
    $dbname = $GLOBALS['config']['db_name'] ?? 'payments_db';
    $user = $GLOBALS['config']['db_user'] ?? 'root';
    $pass = $GLOBALS['config']['db_pass'] ?? '';
    try {
        $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        return $pdo;
    } catch (Exception $e) {
        die('Erro ao conectar ao MySQL: ' . $e->getMessage());
    }
}

function is_logged_in() {
    return isset($_SESSION['user']) && $_SESSION['user'] === ($GLOBALS['config']['admin_user'] ?? 'admin');
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}
