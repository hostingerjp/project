<?php
session_start();
if (isset($_SESSION['logado']) && $_SESSION['logado'] === true) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login - Acesso ao Painel PIX</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      
        body { 
            font-family: 'Roboto', 'Inter', sans-serif;
            background-color: #f0f2f5; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh;
            margin: 0;
        }
        .login-box { 
            background: #ffffff; 
            padding: 40px; 
            border-radius: 12px; 
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 400px; 
            transition: all 0.3s ease-in-out;
        }
        .login-box:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2); 
        }
        .btn-login { 
            background-color: #007bff; 
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.2s ease-in-out;
        }
        .btn-login:hover {
            background-color: #0056b3;
            transform: translateY(-1px); 
        }
        .btn-login:active {
            transform: scale(0.98); 
        }
    </style>
</head>
<body>
    <div class="login-box">
        <h2 class="text-center mb-4 text-dark">Acesso ao Painel PIX</h2>
        
        <?php 
        if (isset($_GET['erro'])) {
            echo '<div class="alert alert-danger text-center" role="alert">Login ou senha inválidos. Tente novamente.</div>';
        }
        ?>
        
        <form action="autenticar.php" method="POST">
            
            <div class="mb-3">
                <label for="login" class="form-label text-muted">Usuário / Login</label>
                <input type="text" id="login" name="login" class="form-control" placeholder="Digite seu nome de usuário" required autofocus>
            </div>
            
            <div class="mb-4">
                <label for="senha" class="form-label text-muted">Senha</label>
                <input type="password" id="senha" name="senha" class="form-control" placeholder="Sua senha" required>
            </div>
            
            <button type="submit" class="btn btn-login text-white w-100">
                Acessar Dashboard
            </button>
        </form>
        
        <p class="mt-4 text-center text-muted" style="font-size: 0.85rem;">Sistema de Gestão de PIX. Apenas para administradores.</p>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>