<?php
require_once 'config_db.php';

$chave_vigente = null;

$sql_vigente = "SELECT chave_pix FROM pix_vigente LIMIT 1";
if ($result_vigente = $mysqli->query($sql_vigente)) {
    if ($result_vigente->num_rows == 1) {
        $row_vigente = $result_vigente->fetch_assoc();
        $chave_vigente = $row_vigente['chave_pix'];
    }
    $result_vigente->free();
}

if ($chave_vigente) {
    $sql_insert_historico = "INSERT INTO historico_geracoes (chave_pix_usada) VALUES (?)";
    $stmt_historico = $mysqli->prepare($sql_insert_historico);
    $stmt_historico->bind_param("s", $chave_vigente);
    $stmt_historico->execute();
    $stmt_historico->close();

    
    echo "QR Code gerado com sucesso para a chave: " . htmlspecialchars($chave_vigente);
} else {
    echo "Erro: Nenhuma chave PIX ativa configurada pelo administrador.";
}

$mysqli->close();
?>