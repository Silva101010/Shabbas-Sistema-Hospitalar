<?php
// sistema_hospitalar/views/relatorios.php
// BUGS CORRIGIDOS:
// 1. Coluna na tabela consulta é "data_hora" (não "data_consulta")
// 2. Query 4 (medicamentos) reescrita com JOIN correcto via receita_medicamento
// 3. Filtro de período agora usa o mês corrente dinamicamente
require_once '../config/conexao.php';

// Período dinâmico: mês corrente
$data_inicio = date('Y-m-01 00:00:00');
$data_fim    = date('Y-m-t 23:59:59');
$label_periodo = date('F \d\e Y', strtotime($data_inicio));

try {
    // 1. Consultas realizadas por médico — BUG FIX: data_hora (não data_consulta)
    $q1 = "SELECT m.nome AS medico, c.data_hora, p.nome AS paciente, c.status
            FROM consulta c
            JOIN medico m  ON c.id_medico   = m.id_medico
            JOIN paciente p ON c.id_paciente = p.id_paciente
            ORDER BY m.nome, c.data_hora";
    $consultas_por_medico = $pdo->query($q1)->fetchAll();

    // 2. Pacientes atendidos no período — BUG FIX: data_hora (não data_consulta)
    $q2 = "SELECT DISTINCT p.nome, p.telefone, c.data_hora
            FROM consulta c
            JOIN paciente p ON c.id_paciente = p.id_paciente
            WHERE c.data_hora BETWEEN ? AND ?
            ORDER BY c.data_hora";
    $stmt2 = $pdo->prepare($q2);
    $stmt2->execute([$data_inicio, $data_fim]);
    $pacientes_periodo = $stmt2->fetchAll();

    // 3. Médico com mais consultas
    $q3 = "SELECT m.nome, COUNT(c.id_consulta) AS total_consultas
            FROM consulta c
            JOIN medico m ON c.id_medico = m.id_medico
            GROUP BY m.id_medico, m.nome
            ORDER BY total_consultas DESC
            LIMIT 1";
    $medico_top = $pdo->query($q3)->fetch();

    // 4. Medicamentos receitados — BUG FIX: JOIN correcto via receita_medicamento
    //    A coluna "instrucoes" está em "receita", não em "receita_medicamento"
    $q4 = "SELECT DISTINCT med.nome AS nome_medicamento,
                            med.substancia_ativa,
                            med.laboratorio,
                            rm.dosagem,
                            r.instrucoes
            FROM receita_medicamento rm
            JOIN medicamento med ON rm.id_medicamento = med.id_medicamento
            JOIN receita     r   ON rm.id_receita     = r.id_receita
            ORDER BY med.nome";
    $medicamentos_receitados = $pdo->query($q4)->fetchAll();

    // 5. Pacientes sem consultas
    $q5 = "SELECT p.nome, p.telefone
            FROM paciente p
            LEFT JOIN consulta c ON p.id_paciente = c.id_paciente
            WHERE c.id_consulta IS NULL
            ORDER BY p.nome";
    $pacientes_sem_consulta = $pdo->query($q5)->fetchAll();

} catch (PDOException $e) {
    die("Erro ao gerar relatórios: " . htmlspecialchars($e->getMessage()));
}

// Helper para badge de status
function status_badge(string $status): string {
    $map = [
        'Realizada'  => 'badge-success',
        'Agendada'   => 'badge-blue',
        'Cancelada'  => 'badge-danger',
    ];
    $cls = $map[$status] ?? 'badge-warning';
    return "<span class=\"badge $cls\">$status</span>";
}
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Relatórios analíticos do sistema hospitalar.">
    <title>Relatórios — Sistema Hospitalar</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="app-shell">

    <!-- Topbar -->
    <header class="topbar">
        <a href="../index.php" class="topbar-brand">
            <div class="brand-icon">🏥</div>
            <span>HospitalSys</span>
        </a>
        <div class="topbar-right">
            <span class="topbar-badge">Angola · AOA</span>
            <span><?= date('d/m/Y · H:i') ?></span>
        </div>
    </header>

    <!-- Sidebar -->
    <nav class="sidebar" aria-label="Navegação principal">
        <span class="sidebar-section-label">Menu</span>
        <a href="../index.php"     class="sidebar-link" id="nav-dashboard">
            <span class="icon">🏠</span> Dashboard
        </a>
        <a href="agendamento.php" class="sidebar-link" id="nav-agendamento">
            <span class="icon">📅</span> Agendamento
        </a>
        <a href="cadastros.php"   class="sidebar-link" id="nav-cadastros">
            <span class="icon">👥</span> Pacientes &amp; Médicos
        </a>
        <a href="relatorios.php"  class="sidebar-link active" id="nav-relatorios">
            <span class="icon">📊</span> Relatórios
        </a>
    </nav>

    <!-- Main Content -->
    <main class="main-content">

        <div class="page-header animate-in">
            <h1>📊 Relatórios de Negócio</h1>
            <p>Dados analíticos gerados em tempo real a partir da base de dados.</p>
        </div>
        <hr class="page-divider">

        <!-- ── Relatório 3: Médico Destaque (topo, em destaque) ── -->
        <?php if ($medico_top): ?>
        <div class="highlight-block animate-in" style="margin-bottom: 28px;">
            <div class="hl-icon">🏆</div>
            <div>
                <div class="hl-label">Médico Líder em Atendimentos</div>
                <div class="hl-value"><?= htmlspecialchars($medico_top['nome']) ?></div>
                <div class="hl-sub"><?= (int)$medico_top['total_consultas'] ?> consulta(s) registada(s) no sistema</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ── Relatório 1: Consultas por Médico ── -->
        <div class="card animate-in" style="margin-bottom: 24px;">
            <h2 class="card-title">
                1. Consultas Realizadas por Médico
                <span class="badge badge-blue" style="margin-left:auto;"><?= count($consultas_por_medico) ?> registos</span>
            </h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Médico</th>
                            <th>Data / Hora</th>
                            <th>Paciente</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($consultas_por_medico)): ?>
                            <tr><td colspan="4">
                                <div class="empty-state">
                                    <div class="empty-icon">📋</div>
                                    <p>Nenhuma consulta registada.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($consultas_por_medico as $c): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($c['medico']) ?></strong></td>
                                    <!-- BUG FIX: coluna correcta é data_hora -->
                                    <td class="td-muted"><?= date('d/m/Y H:i', strtotime($c['data_hora'])) ?></td>
                                    <td><?= htmlspecialchars($c['paciente']) ?></td>
                                    <td><?= status_badge(htmlspecialchars($c['status'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── Relatório 2: Pacientes do Período ── -->
        <div class="card animate-in" style="margin-bottom: 24px;">
            <h2 class="card-title">
                2. Pacientes Atendidos em <?= ucfirst($label_periodo) ?>
                <span class="badge badge-blue" style="margin-left:auto;"><?= count($pacientes_periodo) ?> paciente(s)</span>
            </h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nome do Paciente</th>
                            <th>Telefone</th>
                            <th>Data do Atendimento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pacientes_periodo)): ?>
                            <tr><td colspan="3">
                                <div class="empty-state">
                                    <div class="empty-icon">📅</div>
                                    <p>Nenhum paciente atendido neste período.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($pacientes_periodo as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['nome']) ?></td>
                                    <td class="td-muted"><?= htmlspecialchars($p['telefone'] ?? '—') ?></td>
                                    <!-- BUG FIX: coluna correcta é data_hora -->
                                    <td class="td-muted"><?= date('d/m/Y H:i', strtotime($p['data_hora'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── Relatório 4: Medicamentos ── -->
        <div class="card animate-in" style="margin-bottom: 24px;">
            <h2 class="card-title">
                3. Histórico de Medicamentos Receitados
                <span class="badge badge-blue" style="margin-left:auto;"><?= count($medicamentos_receitados) ?> item(s)</span>
            </h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Medicamento</th>
                            <th>Substância Activa</th>
                            <th>Laboratório</th>
                            <th>Dosagem / Instruções</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($medicamentos_receitados)): ?>
                            <tr><td colspan="4">
                                <div class="empty-state">
                                    <div class="empty-icon">💊</div>
                                    <p>Nenhum medicamento receitado ainda.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($medicamentos_receitados as $m): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($m['nome_medicamento']) ?></strong></td>
                                    <td class="td-muted"><?= htmlspecialchars($m['substancia_ativa']) ?></td>
                                    <td class="td-muted"><?= htmlspecialchars($m['laboratorio'] ?? '—') ?></td>
                                    <td class="td-muted" style="max-width: 260px;"><?= htmlspecialchars($m['dosagem']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── Relatório 5: Pacientes sem Consultas ── -->
        <div class="card animate-in">
            <h2 class="card-title">
                4. Pacientes Sem Consultas Registadas
                <span class="badge badge-warning" style="margin-left:auto;"><?= count($pacientes_sem_consulta) ?> paciente(s)</span>
            </h2>
            <?php if (empty($pacientes_sem_consulta)): ?>
                <div class="empty-state">
                    <div class="empty-icon">✅</div>
                    <p>Todos os pacientes possuem consultas agendadas ou realizadas.</p>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Nome do Paciente</th>
                                <th>Telefone de Contacto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pacientes_sem_consulta as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['nome']) ?></td>
                                    <td class="td-muted"><?= htmlspecialchars($p['telefone'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

</body>
</html>