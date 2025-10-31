<?php


$senha_plana = '102060';
$hash = password_hash($senha_plana, PASSWORD_DEFAULT);

echo "A senha para o login 'admin' deve ser inserida no banco como: " . $hash;
?>