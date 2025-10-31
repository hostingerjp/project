<?php
header('Content-Type: application/json; charset=utf-8');
require 'vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelLow;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeNone;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Writer\PngWriter;

date_default_timezone_set('America/Sao_Paulo');
require_once 'config_db.php';

$raw = file_get_contents('php://input');
$body = json_decode($raw, true);

if (!$body || !isset($body['renavam'], $body['ano'], $body['cota'], $body['valor'], $body['vencimento'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Dados inválidos. Envie renavam, ano, cota, valor e vencimento.']);
    exit;
}

$chave_ativa = null;
$sql_read = "SELECT chave_pix FROM pix_gerado LIMIT 1";
if ($result = $mysqli->query($sql_read)) {
    if ($result->num_rows > 0) {
        $pix_row = $result->fetch_assoc();
        $chave_ativa = $pix_row['chave_pix'];
    }
    $result->free();
}

if ($chave_ativa) {
    $chave_para_registrar = $chave_ativa;
} else {
    die("ERRO FATAL: Nenhuma chave PIX ativa encontrada. Configure uma chave primeiro.");
}

$ip_teste = $_SERVER['REMOTE_ADDR']; 
$valor_in = (string)$body['valor'];
$renavam = (string)$body['renavam'];

if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip_teste = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip_teste = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
} else {
    $ip_teste = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
}

if ($ip_teste === '::1') {
    $ip_teste = '127.0.0.1';
}

$sql_insert = "INSERT INTO historico_geracoes (chave_pix_usada, ip_geracao, valor_pix, renavam) VALUES (?, ?, ?, ?)";
$stmt = $mysqli->prepare($sql_insert);
if ($stmt === false) {
    die('Erro ao preparar a declaração: ' . $mysqli->error);
}
$stmt->bind_param("ssss", $chave_para_registrar, $ip_teste, $valor_in, $renavam);
$stmt->execute();
$stmt->close();
$mysqli->close();

$PIX_KEY = $chave_ativa;
$PIX_MERCHANT_NAME = 'Detran Pagamentos';
$PIX_MERCHANT_CITY = 'RIO DE JANEIRO';

$renavam = (string)$body['renavam'];
$ano = (string)$body['ano'];
$cota = (string)$body['cota'];
$valor_in = (string)$body['valor'];
$valor = str_replace(',', '.', $valor_in); 
$vencimento = (string)$body['vencimento'];

if (!is_numeric($valor)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Valor inválido']);
    exit;
}

function tlv($id, $value) {
    $len = str_pad(strlen($value), 2, '0', STR_PAD_LEFT); 
    return $id . $len . $value;
}

function crc16ccitt($input) {
    $crc = 0xFFFF;
    for ($i = 0; $i < strlen($input); $i++) {
        $crc ^= ord($input[$i]) << 8;
        for ($j = 0; $j < 8; $j++) {
            if (($crc & 0x8000) != 0)
                $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
            else
                $crc = ($crc << 1) & 0xFFFF;
        }
    }
    return strtoupper(str_pad(dechex($crc & 0xFFFF), 4, '0', STR_PAD_LEFT));
}

function buildPixPayload($pixKey, $merchantName, $merchantCity, $amount, $txid) {
    $payloadFormat = tlv("00", "01");
    $merchantAccountInfo = tlv("26", tlv("00", "BR.GOV.BCB.PIX") . tlv("01", $pixKey));
    $mcc = tlv("52", "0000");
    $currency = tlv("53", "986");
    $amountField = '';
    if ($amount > 0) {
        $formattedAmount = sprintf("%.2f", $amount); 
        $amountField = tlv("54", $formattedAmount);
    }
    $country = tlv("58", "BR");
    $name = tlv("59", substr($merchantName, 0, 25)); 
    $city = tlv("60", substr($merchantCity, 0, 15)); 
    $txidField = tlv("05", $txid);
    $additionalData = tlv("62", $txidField);
    $withoutCrc = $payloadFormat . $merchantAccountInfo . $mcc . $currency . $amountField . $country . $name . $city . $additionalData . "63" . "04";
    $crc = crc16ccitt($withoutCrc);
    return $withoutCrc . $crc;
}

$txid = 'D' . substr($renavam, -8) . substr(md5(time()), 0, 10);
$pixPayload = buildPixPayload($PIX_KEY, $PIX_MERCHANT_NAME, $PIX_MERCHANT_CITY, $valor, $txid);

try {
    $result = Builder::create()
        ->data($pixPayload)
        ->encoding(new Encoding('UTF-8'))
        ->errorCorrectionLevel(new ErrorCorrectionLevelLow())
        ->size(200)
        ->margin(10)
        ->roundBlockSizeMode(new RoundBlockSizeModeNone())
        ->foregroundColor(new Color(0, 0, 0))
        ->backgroundColor(new Color(255, 255, 255))
        ->logoPath(__DIR__.'/logo.png')
        ->writer(new PngWriter())
        ->build();

    $qrCodeDataURL = $result->getDataUri();
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Erro ao gerar QR Code: ' . $e->getMessage()]);
    exit;
}

function fakeBoletoLine($renavam, $ano, $cota, $valor) {
    $clean = preg_replace('/[^0-9]/', '', str_replace('.', '', $valor));
    $part = substr($renavam, -6);
    $v = str_pad($clean, 10, '0', STR_PAD_LEFT);
    return substr($part, 0, 3) . '.' . substr($part, 3, 3) . ' ' .
           substr($v, 0, 5) . ' ' . substr($v, 5) . ' ' .
           substr($renavam, -4) . ' ' . date('Ymd');
}

$boletoLine = fakeBoletoLine($renavam, $ano, $cota, $valor);

echo json_encode([
    'success' => true,
    'renavam' => $renavam,
    'ano' => $ano,
    'cota' => $cota,
    'valor' => $valor,
    'vencimento' => $vencimento,
    'txid' => $txid,
    'pixPayload' => $pixPayload,
    'pixCopy' => $pixPayload,
    'qrCodeDataURL' => $qrCodeDataURL,
    'boletoLine' => $boletoLine
]);
