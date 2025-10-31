<?php
require_once 'config.php';
require_login();
$db = getDB();

// search / filter
$status = $_GET['status'] ?? '';
$method = $_GET['method'] ?? '';

$query = 'SELECT * FROM payments WHERE 1=1';
$params = [];
if ($status) { $query .= ' AND status = ?'; $params[] = $status; }
if ($method) { $query .= ' AND method = ?'; $params[] = $method; }
$query .= ' ORDER BY created_at DESC LIMIT 500';
$stmt = $db->prepare($query);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Payments</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">Admin</a>
    <ul class="navbar-nav ms-auto">
      <li class="nav-item"><a class="nav-link" href="settings.php">Settings</a></li>
      <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
    </ul>
  </div>
</nav>
<div class="container mt-4">
  <h5>Histórico de Pagamentos</h5>
  <form class="row g-2 mb-3">
    <div class="col-auto">
      <select name="status" class="form-select">
        <option value="">Todos status</option>
        <option value="APPROVED" <?php if($status=='APPROVED') echo 'selected'; ?>>APPROVED</option>
        <option value="PENDING" <?php if($status=='PENDING') echo 'selected'; ?>>PENDING</option>
      </select>
    </div>
    <div class="col-auto">
      <select name="method" class="form-select">
        <option value="">Todos métodos</option>
        <option value="PIX" <?php if($method=='PIX') echo 'selected'; ?>>PIX</option>
        <option value="BOLETO" <?php if($method=='BOLETO') echo 'selected'; ?>>BOLETO</option>
      </select>
    </div>
    <div class="col-auto"><button class="btn btn-secondary">Filtrar</button></div>
  </form>
  <table class="table table-sm">
    <thead><tr><th>ID</th><th>Metodo</th><th>Valor</th><th>Status</th><th>Payer</th><th>Data</th></tr></thead>
    <tbody>
      <?php foreach($rows as $r): ?>
        <tr>
          <td><?php echo htmlspecialchars($r['external_id']); ?></td>
          <td><?php echo htmlspecialchars($r['method']); ?></td>
          <td>R$ <?php echo number_format($r['amount_cents']/100,2,',','.'); ?></td>
          <td><?php echo htmlspecialchars($r['status']); ?></td>
          <td><?php echo htmlspecialchars($r['payer']); ?></td>
          <td><?php echo htmlspecialchars($r['created_at']); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
</body>
</html>
