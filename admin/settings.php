<?php
require_once 'config.php';
require_login();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $config['payment_api'] = [
        'client_id' => $_POST['client_id'] ?? '',
        'client_secret' => $_POST['client_secret'] ?? '',
        'psp_base' => $_POST['psp_base'] ?? ''
    ];
    // update DB config too
    $config['db_host'] = $_POST['db_host'] ?? $config['db_host'];
    $config['db_name'] = $_POST['db_name'] ?? $config['db_name'];
    $config['db_user'] = $_POST['db_user'] ?? $config['db_user'];
    $config['db_pass'] = $_POST['db_pass'] ?? $config['db_pass'];
    file_put_contents(__DIR__ . '/config.json', json_encode($config, JSON_PRETTY_PRINT));
    $msg = 'Configurações salvas.';
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Settings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">Admin</a>
    <ul class="navbar-nav ms-auto">
      <li class="nav-item"><a class="nav-link" href="payments.php">Payments</a></li>
      <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
    </ul>
  </div>
</nav>
<div class="container mt-4">
  <?php if($msg): ?><div class="alert alert-success"><?php echo $msg; ?></div><?php endif; ?>
  <form method="post">
    <h5>API / PIX (credenciais)</h5>
    <div class="row">
      <div class="col-md-6 mb-3"><label class="form-label">Client ID</label><input name="client_id" class="form-control" value="<?php echo htmlspecialchars($config['payment_api']['client_id'] ?? ''); ?>"></div>
      <div class="col-md-6 mb-3"><label class="form-label">Client Secret</label><input name="client_secret" class="form-control" value="<?php echo htmlspecialchars($config['payment_api']['client_secret'] ?? ''); ?>"></div>
      <div class="col-md-12 mb-3"><label class="form-label">PSP Base URL</label><input name="psp_base" class="form-control" value="<?php echo htmlspecialchars($config['payment_api']['psp_base'] ?? ''); ?>"></div>
    </div>
    <h5>MySQL</h5>
    <div class="row">
      <div class="col-md-3 mb-3"><label class="form-label">Host</label><input name="db_host" class="form-control" value="<?php echo htmlspecialchars($config['db_host'] ?? '127.0.0.1'); ?>"></div>
      <div class="col-md-3 mb-3"><label class="form-label">DB Name</label><input name="db_name" class="form-control" value="<?php echo htmlspecialchars($config['db_name'] ?? 'payments_db'); ?>"></div>
      <div class="col-md-3 mb-3"><label class="form-label">User</label><input name="db_user" class="form-control" value="<?php echo htmlspecialchars($config['db_user'] ?? 'root'); ?>"></div>
      <div class="col-md-3 mb-3"><label class="form-label">Pass</label><input name="db_pass" type="password" class="form-control" value="<?php echo htmlspecialchars($config['db_pass'] ?? ''); ?>"></div>
    </div>
    <button class="btn btn-primary">Salvar</button>
  </form>
</div>
</body>
</html>
