<?php
// sistema_hospitalar/index.php — Dashboard Principal
require_once 'config/conexao.php';

// ── Estatísticas rápidas para o dashboard ──────────────────
try {
    $total_pacientes  = $pdo->query("SELECT COUNT(*) FROM paciente")->fetchColumn();
    $total_medicos    = $pdo->query("SELECT COUNT(*) FROM medico")->fetchColumn();
    $total_consultas  = $pdo->query("SELECT COUNT(*) FROM consulta WHERE status = 'Agendada'")->fetchColumn();
    $total_realizadas = $pdo->query("SELECT COUNT(*) FROM consulta WHERE status = 'Realizada'")->fetchColumn();
} catch (PDOException $e) {
    $total_pacientes = $total_medicos = $total_consultas = $total_realizadas = '—';
}
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de Gestão Hospitalar — Painel de controlo central.">
    <title>Dashboard — Sistema Hospitalar</title>
    <link rel="stylesheet" href="views/assets/style.css">
</head>
<body>

<div class="app-shell">

    <!-- ── Topbar ──────────────────────────────────────────── -->
    <header class="topbar">
        <a href="index.php" class="topbar-brand">
            <div class="brand-icon">🏥</div>
            <span>HospitalSys</span>
        </a>
        <div class="topbar-right">
            <span class="topbar-badge">Angola · AOA</span>
            <span><?= date('d/m/Y · H:i') ?></span>
        </div>
    </header>

    <!-- ── Sidebar ─────────────────────────────────────────── -->
    <nav class="sidebar" aria-label="Navegação principal">
        <span class="sidebar-section-label">Menu</span>
        <a href="index.php" class="sidebar-link active" id="nav-dashboard">
            <span class="icon">🏠</span> Dashboard
        </a>
        <a href="views/agendamento.php" class="sidebar-link" id="nav-agendamento">
            <span class="icon">📅</span> Agendamento
        </a>
        <a href="views/cadastros.php" class="sidebar-link" id="nav-cadastros">
            <span class="icon">👥</span> Pacientes &amp; Médicos
        </a>
        <a href="views/relatorios.php" class="sidebar-link" id="nav-relatorios">
            <span class="icon">📊</span> Relatórios
        </a>
    </nav>

    <!-- ── Main Content ────────────────────────────────────── -->
    <main class="main-content animate-in">

        <div class="page-header">
            <h1>🏠 Painel de Controlo</h1>
            <p>Bem-vindo ao sistema de gestão hospitalar. Aceda às secções abaixo para gerir o fluxo clínico.</p>
        </div>
        <hr class="page-divider">

        <!-- Estatísticas -->
        <div class="dashboard-grid">
            <a href="views/cadastros.php" class="stat-card" id="card-pacientes">
                <div class="stat-icon blue">👤</div>
                <span class="stat-label">Pacientes</span>
                <span class="stat-value"><?= htmlspecialchars($total_pacientes) ?></span>
                <span class="stat-desc">Total de pacientes registados no sistema</span>
            </a>
            <a href="views/cadastros.php" class="stat-card" id="card-medicos">
                <div class="stat-icon green">🩺</div>
                <span class="stat-label">Médicos</span>
                <span class="stat-value"><?= htmlspecialchars($total_medicos) ?></span>
                <span class="stat-desc">Profissionais no corpo clínico activo</span>
            </a>
            <a href="views/agendamento.php" class="stat-card" id="card-agendadas">
                <div class="stat-icon orange">📅</div>
                <span class="stat-label">Agendadas</span>
                <span class="stat-value"><?= htmlspecialchars($total_consultas) ?></span>
                <span class="stat-desc">Consultas marcadas e pendentes</span>
            </a>
            <a href="views/relatorios.php" class="stat-card" id="card-realizadas">
                <div class="stat-icon purple">✅</div>
                <span class="stat-label">Realizadas</span>
                <span class="stat-value"><?= htmlspecialchars($total_realizadas) ?></span>
                <span class="stat-desc">Consultas concluídas com sucesso</span>
            </a>
        </div>

        <!-- Acções Rápidas -->
        <div class="card">
            <h2 class="card-title">⚡ Acções Rápidas</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
                <a href="views/agendamento.php" class="btn btn-primary" id="btn-novo-agendamento">
                    📅 Nova Consulta
                </a>
                <a href="views/cadastros.php" class="btn btn-secondary" id="btn-ver-cadastros">
                    👥 Ver Cadastros
                </a>
                <a href="views/relatorios.php" class="btn btn-secondary" id="btn-ver-relatorios">
                    📊 Ver Relatórios
                </a>
            </div>
        </div>

    </main>
</div>

</body>
</html>
