<?php
// config_db.php

$servername = "localhost";
$username = "root"; // Seu usuário do MySQL
$password = "";     // Sua senha do MySQL (geralmente vazia em ambientes locais como XAMPP)
$dbname = "sistema_pix_db"; // O nome do banco que você criou

// Cria a conexão
$mysqli = new mysqli($servername, $username, $password, $dbname);

// Checa a conexão
if ($mysqli->connect_error) {
    die("Falha na conexão com o banco de dados: " . $mysqli->connect_error);
}

// Configura o charset para aceitar acentuação
$mysqli->set_charset("utf8mb4");

// Definição da chave de sessão (para evitar ataques de sequestro de sessão)
define('SESSION_KEY', 'SUPER_SECRETO_PIX_KEY_2025'); 
?>