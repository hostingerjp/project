<?php
// webhook_inter.php
// Recebe callbacks do PSP (Inter). Protegido por um HMAC-like header or shared secret.
// Configure the shared secret in environment variable WEBHOOK_SECRET or in config.json under payment_api.webhook_secret.

require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');

$secret = getenv('WEBHOOK_SECRET') ?: ($config['payment_api']['webhook_secret'] ?? '');
if (!$secret) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Webhook secret not configured']);
    exit;
}

// simple shared-secret check: require header X-WEBHOOK-SECRET to match
$provided = $_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? '';
if (hash_equals($secret, $provided) === false) {
    http_response_code(403);
    echo json_encode(['success'=>false,'error'=>'invalid webhook secret']);
    exit;
}

// read payload
$payload = file_get_contents('php://input');
$data = json_decode($payload, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'invalid json']);
    exit;
}

// Attempt to map known fields from Inter callbacks and update payments table
$db = getDB();
try {
    // Example mapping: try to find external id (txid or nossoNumero or linhaDigitavel)
    $external = $data['txid'] ?? ($data['nossoNumero'] ?? ($data['linhaDigitavel'] ?? null));
    $status = 'PENDING';
    // Map status from incoming payload - adjust according to actual Inter payload
    if (isset($data['status'])) {
        $s = strtoupper($data['status']);
        if (in_array($s, ['CONCLUIDO','PAID','PAGO','LIQUIDADO','LIQUIDADO'])) $status = 'APPROVED';
        elseif (in_array($s, ['CANCELLED','CANCELADO','EXPIRED','VENCIDO'])) $status = 'CANCELLED';
        else $status = $s;
    } elseif (isset($data['cobertura']) && $data['cobertura'] === 'pago') {
        $status = 'APPROVED';
    }

    if ($external) {
        $stmt = $db->prepare('UPDATE payments SET status = ? WHERE external_id = ?');
        $stmt->execute([$status, $external]);
    }

    http_response_code(200);
    echo json_encode(['success'=>true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
