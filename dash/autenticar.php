<?php
session_start();
require_once 'config_db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login = $_POST['login'];
    $senha_digitada = $_POST['senha'];

    $sql = "SELECT id, senha FROM usuarios WHERE login = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("s", $login);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($senha_digitada, $user['senha'])) {
            $_SESSION['logado'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_login'] = $login;

            header("Location: dashboard.php");
            exit();
        }
    }
    header("Location: login.php?erro=1");
    exit();
} else {
    header("Location: login.php");
    exit();
}
?>