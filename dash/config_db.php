<?php


$servername = "localhost";
$username = "root"; 
$password = "";    
$dbname = "sistema_pix_db"; 


$mysqli = new mysqli($servername, $username, $password, $dbname);
if ($mysqli->connect_error) {
    die("Falha na conexão com o banco de dados: " . $mysqli->connect_error);
}

$mysqli->set_charset("utf8mb4");

define('SESSION_KEY', 'SUPER_SECRETO_PIX_KEY_2025'); 
?>