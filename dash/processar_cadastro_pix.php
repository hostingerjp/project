<?php

session_start();
if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header("Location: login.php");
    exit();
}

include 'config_db.php'; 
$nova_chave_pix = $_POST['chave_pix']; 

try {
    $mysqli->begin_transaction();
    $sql_delete = "DELETE FROM pix_gerado";
    $mysqli->query($sql_delete);
    $sql_insert = "INSERT INTO pix_gerado (chave_pix) VALUES (?)";
    $stmt = $mysqli->prepare($sql_insert);
    $stmt->bind_param("s", $nova_chave_pix);
    $stmt->execute();
    $mysqli->commit();

    header("Location: dashboard.php?status=sucesso");
    exit();

} catch (\Exception $e) {
    $mysqli->rollback();
    header("Location: dashboard.php?status=erro&msg=" . urlencode("Erro ao cadastrar PIX. Tente novamente."));
    exit();
}

$stmt->close();
$mysqli->close();
?>