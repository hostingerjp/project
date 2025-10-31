<?php
// db_init_mysql.php - cria tabela payments e insere dados de exemplo em MySQL usando config.json
$config = json_decode(file_get_contents(__DIR__ . '/config.json'), true);

$host = $config['db_host'] ?? 'localhost';
$dbname = $config['db_name'] ?? 'payments_db';
$user = $config['db_user'] ?? 'root';
$pass = $config['db_pass'] ?? '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (Exception $e) {
    die('Erro ao conectar ao MySQL: ' . $e->getMessage());
}

// criar tabela payments se não existir
$pdo->exec("CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(100) NOT NULL,
    method VARCHAR(50),
    amount_cents INT,
    status VARCHAR(50),
    payer VARCHAR(255),
    created_at DATETIME,
    UNIQUE KEY unique_external (external_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
$stmt = $pdo->prepare('INSERT INTO payments (external_id, method, amount_cents, status, payer, created_at) VALUES (?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE external_id=external_id');

$samples = [
    ['EXT123','PIX', 15000, 'APPROVED', 'Carlos Silva', date('Y-m-d H:i:s', strtotime('-2 days'))],
    ['EXT124','BOLETO', 50000, 'APPROVED', 'Mariana Costa', date('Y-m-d H:i:s', strtotime('-1 day'))],
    ['EXT125','PIX', 2500, 'PENDING', 'João Souza', date('Y-m-d H:i:s')]
];

foreach ($samples as $s) {
    $stmt->execute($s);
}

echo "Tabela 'payments' criada (se não existia) e dados de exemplo inseridos.\n";
echo "Acesse index.php para logar (admin / changeme).\n";
