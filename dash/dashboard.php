<?php
// dashboard.php
session_start();
require_once 'config_db.php';

// *** CORREÇÃO CRUCIAL: DEFINIR FUSO HORÁRIO PARA BRASÍLIA ***
date_default_timezone_set('America/Sao_Paulo');

// Verifica se o usuário está logado
if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header("Location: login.php");
    exit();
}

// --- INICIALIZAÇÃO DE VARIÁVEIS DE FILTRO ---
$filtro_data_where = "";
$periodo_selecionado = "hoje"; // Padrão para 'hoje'
$data_inicio = date('Y-m-d 00:00:00');
$data_fim = date('Y-m-d H:i:s'); // Padrão para HORA ATUAL (melhor para o primeiro carregamento)

// --- PROCESSAMENTO DE FILTROS (PHP) ---

// Se há um filtro de período padrão (vindo do SELECT)
if (isset($_POST['periodo'])) {
    $periodo = $_POST['periodo'];
    $periodo_selecionado = $periodo;

    switch ($periodo) {
        case 'hoje': 
            $data_inicio = date('Y-m-d 00:00:00');
            $data_fim = date('Y-m-d H:i:s'); 
            break;
        case '7dias': 
            $data_inicio = date('Y-m-d 00:00:00', strtotime("-7 days")); 
            $data_fim = date('Y-m-d H:i:s'); // Fim na hora atual
            break;
        case 'mes':
            $data_inicio = date('Y-m-01 00:00:00');
            $data_fim = date('Y-m-d H:i:s'); // Fim na hora atual
            break;
        case 'ano': 
            $data_inicio = date('Y-01-01 00:00:00'); 
            $data_fim = date('Y-m-d H:i:s'); // Fim na hora atual
            break;
    }
}

// Se houver um filtro de data personalizada (Sobrescreve qualquer período)
if (isset($_POST['data_inicio_custom']) && !empty($_POST['data_inicio_custom'])) {
    $periodo_selecionado = "custom";
    // Converte data YYYY-MM-DD para YYYY-MM-DD 00:00:00
    $data_inicio = $_POST['data_inicio_custom'] . ' 00:00:00';
    
    // Se data_fim_custom existir, usa, senão usa o fim do dia selecionado
    if (!empty($_POST['data_fim_custom'])) {
        $data_fim = $_POST['data_fim_custom'] . ' 23:59:59';
    } else {
        // Se só selecionar data de início, define o fim como o fim do dia
        $data_fim = $_POST['data_inicio_custom'] . ' 23:59:59';
    }
}

// Aplica o WHERE com base nas datas finais ajustadas
$filtro_data_where = "WHERE data_geracao BETWEEN ? AND ?";


// 1. Consultar o PIX Vigente (Sem mudanças)
$pix_exibido_chave = "Nenhuma chave configurada";
$pix_exibido_data = "";

$sql_vigente = "SELECT chave_pix, data_cadastro FROM pix_gerado LIMIT 1";
if ($result_vigente = $mysqli->query($sql_vigente)) {
    if ($result_vigente->num_rows > 0) {
        $row = $result_vigente->fetch_assoc();
        $pix_exibido_chave = htmlspecialchars($row['chave_pix']);
        $data_cad = new DateTime($row['data_cadastro']);
        $pix_exibido_data = "Configurado em: " . $data_cad->format('d/m/Y H:i:s');
    }
    $result_vigente->free();
}

// 2. CONSULTA PARA OBTER DADOS AGRUPADOS (PARA GRÁFICO)
$dados_grafico = [];
$labels_grafico = [];
$dados_contagem = [];

$agrupamento = "HOUR";
$formato_label = "%H:00";

if ($periodo_selecionado != 'hoje' && $periodo_selecionado != 'custom') {
    $agrupamento = "DAY";
    $formato_label = "%d/%m";
}

$sql_agrupamento = "
    SELECT 
        DATE_FORMAT(data_geracao, '{$formato_label}') AS label, 
        COUNT(*) AS total,
        DATE_FORMAT(data_geracao, '%Y-%m-%d %H') AS ordem_data
    FROM historico_geracoes
    {$filtro_data_where}
    GROUP BY label, ordem_data
    ORDER BY ordem_data ASC
";

$stmt_agrupamento = $mysqli->prepare($sql_agrupamento);

$stmt_agrupamento->bind_param("ss", $data_inicio, $data_fim);

$stmt_agrupamento->execute();
$result_agrupamento = $stmt_agrupamento->get_result();

while ($row = $result_agrupamento->fetch_assoc()) {
    $dados_grafico[$row['label']] = (int)$row['total'];
}
$stmt_agrupamento->close();

$contagem_total = array_sum($dados_grafico); 

// 3. PREENCHIMENTO DE ZEROS E GARANTIA DE ORDEM CORRETA
$data_ref = new DateTime($data_inicio);
$data_fim_obj = new DateTime($data_fim);

if ($periodo_selecionado == 'hoje' || ( $periodo_selecionado == 'custom' && date('Y-m-d', strtotime($data_inicio)) === date('Y-m-d', strtotime($data_fim)) )) {
    // Filtro de Hora: Garante que não mostre horas futuras
    $limite_hora_atual = new DateTime(); 
    while ($data_ref <= $limite_hora_atual) {
        $label = $data_ref->format('H:00');
        $labels_grafico[] = $label;
        $dados_contagem[] = $dados_grafico[$label] ?? 0;
        
        $data_ref->modify('+1 hour');
        if ($data_ref > $limite_hora_atual) break;
    }
} else {
    // Filtro de Dia (7dias, mês, ano, ou custom com mais de 1 dia): Usa loop de dias
    while ($data_ref <= $data_fim_obj) {
        $label = $data_ref->format('d/m');
        $labels_grafico[] = $label;
        $dados_contagem[] = $dados_grafico[$label] ?? 0;
        $data_ref->modify('+1 day');
    }
}

$labels_json = json_encode($labels_grafico);
$dados_json = json_encode($dados_contagem);


// 4. CONSULTA PARA OBTER O HISTÓRICO DETALHADO (USANDO OS FILTROS DEFINIDOS)
$historico_detalhado = [];
$sql_detalhado = "
    SELECT 
        id, 
        chave_pix_usada, 
        data_geracao, 
        ip_geracao, 
        valor_pix, 
        renavam 
    FROM historico_geracoes
    {$filtro_data_where}
    ORDER BY data_geracao DESC
";

$stmt_detalhado = $mysqli->prepare($sql_detalhado);
$stmt_detalhado->bind_param("ss", $data_inicio, $data_fim);

$stmt_detalhado->execute();
$result_detalhado = $stmt_detalhado->get_result();

while ($row = $result_detalhado->fetch_assoc()) {
    $historico_detalhado[] = $row;
}
$stmt_detalhado->close();


// 5. CONSULTA PARA OBTER O VALOR TOTAL PIX GERADO (USANDO OS FILTROS DEFINIDOS)
$valor_total_pix_gerado = 0.00;
$sql_soma_valor = "
    SELECT SUM(CAST(valor_pix AS DECIMAL(10, 2))) AS total_valor
    FROM historico_geracoes
    {$filtro_data_where}
";

$stmt_soma_valor = $mysqli->prepare($sql_soma_valor);
$stmt_soma_valor->bind_param("ss", $data_inicio, $data_fim);
$stmt_soma_valor->execute();
$result_soma_valor = $stmt_soma_valor->get_result();

if ($row_soma = $result_soma_valor->fetch_assoc()) {
    $valor_total_pix_gerado = $row_soma['total_valor'] ?? 0.00;
}
$stmt_soma_valor->close();

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel de Controle PIX - Profissional</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Estilos Otimizados */
        body { 
            font-family: 'Roboto', 'Inter', sans-serif;
            background-color: #f8f9fa;
            color: #343a40;
        }
        .header-bar {
            background-color: #ffffff;
            border-bottom: 1px solid #dee2e6;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        .info-card { 
            border: none; 
            border-radius: 10px;
            background-color: #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease-in-out;
        }
        .info-card:hover {
            transform: translateY(-2px);
        }
        .btn-action {
            border-radius: 8px;
            transition: background-color 0.2s, box-shadow 0.2s;
            border: none;
        }
        .text-brand { color: #007bff; }
        .metric-value {
            font-size: 2.5rem;
            font-weight: 700;
        }
        .text-green-success { color: #28a745; }
        .text-blue-primary { color: #007bff; }
    </style>
</head>
<body>
    <div class="header-bar sticky-top">
        <div class="container-fluid py-2">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="mb-0 text-dark">Painel de Gestão PIX</h4>
                <div class="d-flex align-items-center">
                    <span class="badge bg-secondary me-3">Logado como: <?php echo htmlspecialchars($_SESSION['user_login']); ?></span>
                    <a href="sair.php" class="btn btn-outline-danger btn-sm btn-action">Sair</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid mt-4">
        <div class="row">
            
            <div class="col-lg-4 mb-4">
                <div class="info-card h-100 p-4">
                    <h5 class="card-title text-brand mb-3">Chave PIX VIGENTE</h5>
                    <p class="text-muted mb-1" style="font-size: 0.9rem;">Esta é a chave que será usada nos QR Codes.</p>
                    
                    <div class="border p-3 rounded bg-light mt-3">
                        <p class="fs-5 fw-bold text-dark mb-1 break-word"><?php echo $pix_exibido_chave; ?></p>
                        <p class="text-muted mb-0" style="font-size: 0.8rem;"><?php echo $pix_exibido_data; ?></p>
                    </div>

                    <button class="btn btn-primary btn-action w-100 mt-4" data-bs-toggle="modal" data-bs-target="#pixUpdateModal">
                        Atualizar Chave PIX
                    </button>
                </div>
            </div>

            <div class="col-lg-8 mb-4">
                <div class="info-card p-4">
                    <h5 class="card-title mb-3">Histórico de Gerações de QR Code</h5>
                    
                    <form method="POST" action="" class="row g-3 mb-4 align-items-end">
                        <div class="col-md-4">
                            <label for="periodo" class="form-label" style="font-size: 0.85rem;">Período Rápido:</label>
                            <select name="periodo" class="form-select shadow-sm" id="periodo" onchange="this.form.submit()">
                                <option value="hoje" <?php if($periodo_selecionado == 'hoje') echo 'selected'; ?>>Hoje</option>
                                <option value="7dias" <?php if($periodo_selecionado == '7dias') echo 'selected'; ?>>Últimos 7 Dias</option>
                                <option value="mes" <?php if($periodo_selecionado == 'mes') echo 'selected'; ?>>Este Mês</option>
                                <option value="ano" <?php if($periodo_selecionado == 'ano') echo 'selected'; ?>>Este Ano</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="data_inicio_custom" class="form-label" style="font-size: 0.85rem;">Data Início (Custom)</label>
                            <input type="date" name="data_inicio_custom" id="data_inicio_custom" class="form-control shadow-sm" value="<?php echo $periodo_selecionado == 'custom' ? date('Y-m-d', strtotime($data_inicio)) : ''; ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="data_fim_custom" class="form-label" style="font-size: 0.85rem;">Data Fim (Custom)</label>
                            <input type="date" name="data_fim_custom" id="data_fim_custom" class="form-control shadow-sm" value="<?php echo $periodo_selecionado == 'custom' ? date('Y-m-d', strtotime($data_fim)) : ''; ?>">
                        </div>
                        
                        <div class="col-md-2">
                             <button type="submit" class="btn btn-secondary btn-action w-100 mt-auto" style="margin-top: 14px;">
                                <i class="fas fa-filter"></i> Aplicar
                            </button>
                        </div>
                    </form>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="text-center p-3 border rounded h-100">
                                <p class="text-muted mb-1" style="font-size: 1rem;">TOTAL DE QR CODES GERADOS</p>
                                <span class="metric-value text-green-success"><?php echo number_format($contagem_total, 0, ',', '.'); ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-center p-3 border rounded h-100">
                                <p class="text-muted mb-1" style="font-size: 1rem;">VALOR TOTAL PIX GERADO</p>
                                <span class="metric-value text-blue-primary">R$ <?php echo number_format($valor_total_pix_gerado, 2, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>

                    <div style="height: 350px; width: 100%;">
                        <canvas id="qrCodeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-lg-12 mb-4">
                <div class="info-card p-4">
                    <h5 class="card-title mb-3">Histórico Completo de Gerações (<?php echo $periodo_selecionado == 'hoje' ? 'Hoje' : ($periodo_selecionado == 'custom' ? 'Data Personalizada' : $periodo_selecionado); ?>)</h5>

                    <?php if (empty($historico_detalhado)): ?>
                        <div class="alert alert-warning text-center" role="alert">
                            Nenhum registro de QR Code gerado encontrado no período selecionado.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Data/Hora</th>
                                        <th>Valor PIX</th>
                                        <th>RENAVAM</th>
                                        <th>Chave PIX Usada</th>
                                        <th>IP Geração</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($historico_detalhado as $registro): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($registro['id']); ?></td>
                                        <td>
                                            <?php 
                                            // Formata a data para visualização em PT-BR
                                            $data_formatada = new DateTime($registro['data_geracao']);
                                            echo $data_formatada->format('d/m/Y H:i:s');
                                            ?>
                                        </td>
                                        <td class="fw-bold text-success">
                                            R$ <?php echo number_format((float)$registro['valor_pix'], 2, ',', '.'); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($registro['renavam'] ?? 'N/D'); ?></td>
                                        <td><code class="text-dark"><?php echo htmlspecialchars($registro['chave_pix_usada']); ?></code></td>
                                        <td><?php echo htmlspecialchars($registro['ip_geracao']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="pixUpdateModal" tabindex="-1" aria-labelledby="pixUpdateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content info-card">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-dark" id="pixUpdateModalLabel">Atualizar Chave PIX</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Insira a nova chave PIX. A antiga será excluída imediatamente.</p>
                    <form action="processar_cadastro_pix.php" method="POST">
                        <div class="mb-3">
                            <label for="chave_pix_modal" class="form-label">Nova Chave PIX:</label>
                            <input type="text" class="form-control shadow-sm" id="chave_pix_modal" name="chave_pix" value="<?php echo $pix_exibido_chave != 'Nenhuma chave configurada' ? $pix_exibido_chave : ''; ?>" required>
                        </div>
                        <button type="submit" class="btn btn-success btn-action w-100 mt-3">Salvar Substituição</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Recebe os dados agrupados do PHP
        const labelsGrafico = <?php echo $labels_json; ?>;
        const dadosContagem = <?php echo $dados_json; ?>;
        const periodoSelecionado = "<?php echo $periodo_selecionado; ?>";
        
        let chartTitle = 'Gerações por Hora';
        if (periodoSelecionado === '7dias' || periodoSelecionado === 'mes' || periodoSelecionado === 'ano' || periodoSelecionado === 'custom') {
             chartTitle = 'Gerações por Dia';
        }
        
        // Se for 'hoje', o eixo X mostra a hora. Se for qualquer outro, mostra o dia.
        let xAxisLabel = 'Hora';
        if (periodoSelecionado !== 'hoje') {
            xAxisLabel = 'Dia/Mês';
        }


        const ctx = document.getElementById('qrCodeChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar', 
            data: {
                labels: labelsGrafico,
                datasets: [{
                    label: chartTitle,
                    data: dadosContagem,
                    backgroundColor: 'rgba(0, 123, 255, 0.7)',
                    borderColor: 'rgba(0, 123, 255, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    title: {
                        display: true,
                        text: chartTitle + ' (' + periodoSelecionado + ')',
                        color: '#343a40',
                        font: { size: 16 }
                    },
                    tooltip: {
                        backgroundColor: '#343a40',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += new Intl.NumberFormat('pt-BR').format(context.parsed.y) + ' Gerações';
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true,
                        grid: { color: '#e9ecef' },
                        ticks: { color: '#495057', precision: 0 }
                    },
                    x: { 
                        grid: { display: false },
                        ticks: { color: '#495057' }
                    }
                }
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>