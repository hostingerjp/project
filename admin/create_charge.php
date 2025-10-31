<?php
// create_charge.php
// Accepts POST: method=PIX|BOLETO, amount (decimal or cents), payer, external_id, due_date (optional)
// Returns JSON with API response (qrcode, linha digitavel, boleto URL, etc).

header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';
require_once 'inc/api_interop.php';



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Use POST']);
    exit;
}

$method = strtoupper($_POST['method'] ?? '');
$payer = $_POST['payer'] ?? 'Cliente';
$external = $_POST['external_id'] ?? 'EXT' . time();
$amount = $_POST['amount'] ?? '';
$due = $_POST['due_date'] ?? null;

// accept amount as decimal "123.45" or in cents integer
if (strpos($amount, '.') !== false) {
    $amount_cents = intval(round(floatval($amount) * 100));
} else {
    $amount_cents = intval($amount);
}

if (!$method || !$amount_cents) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'method and amount are required']);
    exit;
}

if ($method === 'PIX') {
    $res = gerar_pix_charge($amount_cents, $payer, $external, $due);
} else {
    // BOLETO
    $res = gerar_boleto_charge($amount_cents, $payer, $external, $due);
}

// persist minimal record in payments table (non-blocking)
try {
    $db = getDB();
    $stmt = $db->prepare('INSERT INTO payments (external_id, method, amount_cents, status, payer, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $status = ($res['success']) ? 'APPROVED' : 'PENDING';
    $stmt->execute([$external, $method, $amount_cents, $status, $payer, date('Y-m-d H:i:s')]);
} catch (Exception $e) {
    // ignore DB errors but include in response
    $res['db_error'] = $e->getMessage();
}

echo json_encode($res);
