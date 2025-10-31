<?php
require_once 'config.php';
require_login();
$db = getDB();

// stats
$stmt = $db->query("SELECT SUM(amount_cents) as total_cents, COUNT(*) as total_payments FROM payments WHERE status='APPROVED'");
$stats = $stmt->fetch();
$total_paid = $stats['total_cents'] ? $stats['total_cents']/100 : 0;
$total_count = $stats['total_payments'] ?? 0;

// recent payments
$stmt = $db->query("SELECT * FROM payments ORDER BY created_at DESC LIMIT 10");
$recent = $stmt->fetchAll();

?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard - Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<nav class="navbar navbar-expand navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Admin</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="settings.php">Settings</a></li>
        <li class="nav-item"><a class="nav-link" href="payments.php">Payments</a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>
<div class="container mt-4">
  <div class="row">
    <div class="col-md-4">
      <div class="card p-3 mb-3">
        <h6>Total Pago</h6>
        <h3>R$ <?php echo number_format($total_paid, 2, ',', '.'); ?></h3>
        <small><?php echo $total_count; ?> pagamentos aprovados</small>
      </div>
      <div class="card p-3">
        <h6>Gerar Cobrança</h6>
        <p>Use a integração para gerar PIX ou Boleto.</p>
        <a href="settings.php" class="btn btn-sm btn-outline-primary">Configurar API</a>
      </div>
    </div>
    <div class="col-md-8">
      <div class="card p-3 mb-3">
        <h6>Últimos pagamentos</h6>
        <canvas id="chartPayments" height="120"></canvas>
      </div>
      <div class="card p-3">
        <h6>Recentes</h6>
        <table class="table">
          <thead><tr><th>ID</th><th>Método</th><th>Valor</th><th>Status</th><th>Payer</th><th>Data</th></tr></thead>
          <tbody>
            <?php foreach($recent as $r): ?>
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
    </div>
  </div>
</div>
<script>
const payments = <?php
$labels = [];
$values = [];
foreach($recent as $r) {
    $labels[] = $r['created_at'];
    $values[] = intval($r['amount_cents'])/100;
}
echo json_encode(['labels'=>$labels,'values'=>$values]);
?>;

const ctx = document.getElementById('chartPayments').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: payments.labels,
        datasets: [{
            label: 'Valor (R$)',
            data: payments.values
        }]
    },
    options: { responsive: true }
});
</script>
</body>
</html>
