<?php
// inc/api_interop.php
// Integration helper for Banco Inter (or any PSP) using OAuth2 client_credentials.
// This implementation attempts common token endpoints and allows configuring API paths
// (so you can paste the exact 'emitir' paths from Inter docs in Settings).
//
// Settings used from config.json:
//  - payment_api.client_id
//  - payment_api.client_secret
//  - payment_api.psp_base  (e.g. https://api-homologacao.bancointer.com.br)
//  - payment_api.token_path (optional, e.g. /oauth2/v1/token)
//  - payment_api.pix_emit_path (optional, e.g. /pix/v1/cob)
//  - payment_api.boleto_emit_path (optional, e.g. /cobranca-boletos/v1/emitir)
//  - payment_api.webhook_base (optional)
//
function load_api_config() {
    $cfg = json_decode(file_get_contents(__DIR__ . '/../config.json'), true);
    return $cfg['payment_api'] ?? [];
}

function http_request($method, $url, $body=null, $headers=[]) {
    $ch = curl_init();
    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => false,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
    ];
    if ($body !== null) {
        $json = is_string($body) ? $body : json_encode($body);
        $opts[CURLOPT_POSTFIELDS] = $json;
        $headers[] = 'Content-Type: application/json';
    }
    if (!empty($headers)) $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code'=>$code, 'body'=>$resp, 'error'=>$err];
}

function obtain_token() {
    $api = load_api_config();
    $base = rtrim($api['psp_base'] ?? '', '/');
    $client = $api['client_id'] ?? '';
    $secret = $api['client_secret'] ?? '';
    if (!$base || !$client || !$secret) {
        return ['success'=>false, 'error'=>'PSP base, client_id or client_secret not configured.'];
    }

    // candidate token endpoints (try common variations)
    $candidates = [];
    if (!empty($api['token_path'])) {
        $candidates[] = $base . $api['token_path'];
    }
    $candidates[] = $base . '/oauth2/v1/token';
    $candidates[] = $base . '/oauth2/token';
    $candidates[] = $base . '/oauth/v2/token';
    $candidates[] = $base . '/oauth/token';

    foreach ($candidates as $url) {
        $auth = base64_encode($client . ':' . $secret);
        $res = http_request('POST', $url, http_build_query(['grant_type'=>'client_credentials']), [
            'Authorization: Basic ' . $auth,
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        if ($res['error']) {
            // try next
            continue;
        }
        $body = json_decode($res['body'], true);
        if (isset($body['access_token'])) {
            return ['success'=>true, 'token'=>$body['access_token'], 'raw'=>$body];
        }
        // sometimes token comes as 'token' or different structure
        if (isset($body['token'])) {
            return ['success'=>true, 'token'=>$body['token'], 'raw'=>$body];
        }
    }
    return ['success'=>false, 'error'=>'Could not obtain token from any candidate endpoint. Check PSP base and credentials.'];
}

function api_call($method, $path, $payload=null) {
    $api = load_api_config();
    $base = rtrim($api['psp_base'] ?? '', '/');
    if (!$base) return ['success'=>false,'error'=>'psp_base not set'];

    $tokenRes = obtain_token();
    if (!$tokenRes['success']) return $tokenRes;
    $token = $tokenRes['token'];

    // allow absolute path (if path starts with http)
    if (strpos($path, 'http') === 0) {
        $url = $path;
    } else {
        $url = $base . (substr($path,0,1) === '/' ? $path : '/' . $path);
    }

    $headers = ['Authorization: Bearer ' . $token];
    $res = http_request(strtoupper($method), $url, $payload, $headers);
    if ($res['error']) return ['success'=>false,'error'=>$res['error'],'code'=>$res['code'],'body'=>$res['body']];
    $data = json_decode($res['body'], true);
    return ['success'=>true,'code'=>$res['code'],'body_raw'=>$res['body'],'body'=>$data];
}

// public helpers

function gerar_pix_charge($amount_cents, $payer_name, $external_id, $expires_at=null) {
    // Build a minimal payload that matches common Inter 'pix cobrança' expectations.
    // Because API shapes change, the exact payload may need adjustments per Inter docs.
    $api = load_api_config();
    $path = $api['pix_emit_path'] ?? '/pix/v1/cob'; // default suggestion, replace in settings if different

    $payload = [
        'txid' => $external_id,
        'valor' => [
            'original' => number_format($amount_cents/100, 2, '.', '')
        ],
        'solicitacaoPagador' => 'Pagamento via PIX',
        'devedor' => [
            'nome' => $payer_name
        ]
    ];
    if ($expires_at) {
        $payload['vencimento'] = $expires_at; // format per API expected (YYYY-MM-DD)
    }

    $res = api_call('POST', $path, $payload);
    if (!$res['success']) return $res;

    // Try to extract common fields (txid, qrCode, qrCodeBase64)
    $b = $res['body'];
    $out = ['raw'=>$b];
    if (isset($b['txid'])) $out['txid'] = $b['txid'];
    if (isset($b['qrcode']) ) $out['qrcode'] = $b['qrcode'];
    if (isset($b['qrCode'])) $out['qrcode'] = $b['qrCode'];
    // Some responses include an 'emv' or 'imagem' field
    if (isset($b['imagem'])) $out['imagem'] = $b['imagem'];
    if (isset($b['location'])) $out['location'] = $b['location'];
    return ['success'=>true,'data'=>$out,'raw'=>$res];
}

function gerar_boleto_charge($amount_cents, $payer_name, $external_id, $due_date=null) {
    $api = load_api_config();
    $path = $api['boleto_emit_path'] ?? '/cobranca-boletos/v1/emitir'; // default suggestion

    $payload = [
        'titulo' => [
            'nossoNumero' => $external_id,
            'valor' => number_format($amount_cents/100, 2, '.', ''),
            'dataVencimento' => $due_date ?? date('Y-m-d', strtotime('+3 days')),
            'nome' => $payer_name
        ],
        'pagador' => [
            'nome' => $payer_name
        ]
    ];

    $res = api_call('POST', $path, $payload);
    if (!$res['success']) return $res;

    $b = $res['body'];
    $out = ['raw'=>$b];
    // Common fields: linhaDigitavel, codigoBarras, boletoUrl, imagemBoleto (base64)
    if (isset($b['linhaDigitavel'])) $out['linha_digitavel'] = $b['linhaDigitavel'];
    if (isset($b['codigoBarras'])) $out['codigo_barras'] = $b['codigoBarras'];
    if (isset($b['urlBoleto'])) $out['boleto_url'] = $b['urlBoleto'];
    if (isset($b['imagemBoleto'])) $out['imagem_boleto'] = $b['imagemBoleto'];
    return ['success'=>true,'data'=>$out,'raw'=>$res];
}
