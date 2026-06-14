<?php
// sistema_hospitalar/views/cadastros.php
require_once '../config/conexao.php';

try {
    // ── Detectar colunas disponíveis no esquema actual (compatibilidade) ──
    $db_name = $pdo->query("SELECT DATABASE()")->fetchColumn();

    $cols_paciente = $pdo->query(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = '$db_name' AND TABLE_NAME = 'paciente'"
    )->fetchAll(PDO::FETCH_COLUMN);

    $cols_medico = $pdo->query(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = '$db_name' AND TABLE_NAME = 'medico'"
    )->fetchAll(PDO::FETCH_COLUMN);

    // ── Pacientes: colunas base + opcionais se existirem ──
    $sel_paciente = ['nome', 'data_nascimento',
                     'TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) AS idade'];
    if (in_array('telefone', $cols_paciente)) $sel_paciente[] = 'telefone';
    if (in_array('bi',       $cols_paciente)) $sel_paciente[] = 'bi';
    if (in_array('email',    $cols_paciente)) $sel_paciente[] = 'email';

    $lista_pacientes = $pdo->query(
        "SELECT " . implode(', ', $sel_paciente) . "
         FROM paciente ORDER BY nome"
    )->fetchAll();

    // ── Médicos: colunas base + opcionais se existirem ──
    // Detecta o campo de número de ordem (antigo: crm | novo: n_ordem)
    $campo_ordem = in_array('n_ordem', $cols_medico) ? 'm.n_ordem'
                 : (in_array('crm',    $cols_medico) ? 'm.crm' : 'NULL');

    $sel_medico = ["m.nome", "$campo_ordem AS num_ordem"];
    if (in_array('telefone', $cols_medico)) $sel_medico[] = 'm.telefone';
    if (in_array('email',    $cols_medico)) $sel_medico[] = 'm.email';

    $lista_medicos = $pdo->query(
        "SELECT " . implode(', ', $sel_medico) . ", e.nome AS especialidade
         FROM medico m
         LEFT JOIN especialidade e ON m.id_especialidade = e.id_especialidade
         ORDER BY m.nome"
    )->fetchAll();

    // Flags para saber o que mostrar na tabela
    $tem_bi    = in_array('bi',    $cols_paciente);
    $tem_email_pac = in_array('email', $cols_paciente);
    $tem_email_med = in_array('email', $cols_medico);

} catch (PDOException $e) {
    die("Erro ao carregar dados: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Lista de pacientes e médicos registados no sistema hospitalar.">
    <title>Pacientes &amp; Médicos — Sistema Hospitalar</title>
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
        <a href="cadastros.php"   class="sidebar-link active" id="nav-cadastros">
            <span class="icon">👥</span> Pacientes &amp; Médicos
        </a>
        <a href="relatorios.php"  class="sidebar-link" id="nav-relatorios">
            <span class="icon">📊</span> Relatórios
        </a>
    </nav>

    <!-- Main Content -->
    <main class="main-content">

        <div class="page-header animate-in">
            <h1>👥 Registos Gerais do Sistema</h1>
            <p>Consulta rápida de dados base — corpo clínico e pacientes registados.</p>
        </div>
        <hr class="page-divider">

        <div class="section-grid animate-in">

            <!-- Médicos -->
            <div class="card">
                <h2 class="card-title">
                    🩺 Corpo Clínico
                    <span class="badge badge-blue" style="margin-left: auto;"><?= count($lista_medicos) ?> médicos</span>
                </h2>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Nº ORMED</th>
                                <th>Especialidade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lista_medicos)): ?>
                                <tr>
                                    <td colspan="3">
                                        <div class="empty-state">
                                            <div class="empty-icon">🩺</div>
                                            <p>Nenhum médico registado.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lista_medicos as $m): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($m['nome']) ?></strong>
                                            <?php if ($m['email']): ?>
                                                <div class="td-muted"><?= htmlspecialchars($m['email']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="td-muted"><?= htmlspecialchars($m['n_ordem']) ?></td>
                                        <td>
                                            <span class="badge badge-blue">
                                                <?= htmlspecialchars($m['especialidade'] ?? 'Sem Especialidade') ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pacientes -->
            <div class="card">
                <h2 class="card-title">
                    👤 Pacientes Registados
                    <span class="badge badge-blue" style="margin-left: auto;"><?= count($lista_pacientes) ?> pacientes</span>
                </h2>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>B.I.</th>
                                <th>Idade</th>
                                <th>Telefone</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lista_pacientes)): ?>
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <div class="empty-icon">👤</div>
                                            <p>Nenhum paciente registado.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lista_pacientes as $p): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($p['nome']) ?></strong>
                                            <?php if ($p['email']): ?>
                                                <div class="td-muted"><?= htmlspecialchars($p['email']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="td-muted"><?= htmlspecialchars($p['bi']) ?></td>
                                        <td><?= (int)$p['idade'] ?> anos</td>
                                        <td class="td-muted"><?= htmlspecialchars($p['telefone'] ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </main>
</div>

</body>
</html>