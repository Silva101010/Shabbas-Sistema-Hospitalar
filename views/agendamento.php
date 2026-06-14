<?php
// sistema_hospitalar/views/agendamento.php
// BUG CORRIGIDO: a procedure chama-se "marcar_consulta" (não "sp_marcar_consulta")
require_once '../config/conexao.php';

$mensagem = '';
$tipo_alerta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizar inputs
    $id_paciente   = filter_input(INPUT_POST, 'id_paciente',   FILTER_VALIDATE_INT);
    $id_medico     = filter_input(INPUT_POST, 'id_medico',     FILTER_VALIDATE_INT);
    $data_consulta = trim($_POST['data_consulta'] ?? '');

    // Validação básica no PHP (defesa em profundidade além do trigger)
    if (!$id_paciente || !$id_medico || empty($data_consulta)) {
        $mensagem   = 'Preencha todos os campos obrigatórios.';
        $tipo_alerta = 'danger';
    } elseif (strtotime($data_consulta) <= time()) {
        $mensagem   = 'Não é possível agendar consultas para datas passadas. Escolha uma data futura.';
        $tipo_alerta = 'danger';
    } else {
        try {
            // CORRECÇÃO: nome correcto da procedure é "marcar_consulta"
            $stmt = $pdo->prepare("CALL marcar_consulta(?, ?, ?)");
            $stmt->execute([$id_paciente, $id_medico, $data_consulta]);

            $mensagem   = 'Consulta agendada com sucesso!';
            $tipo_alerta = 'success';
        } catch (PDOException $e) {
            // O TRIGGER devolve SQLSTATE '45000' com mensagem amigável
            $msg_bd     = $e->getMessage();
            // Extrair apenas a parte legível da mensagem MySQL
            if (preg_match("/SQLSTATE\[45000\]:.*: \d+ (.*)/", $msg_bd, $m)) {
                $msg_bd = $m[1];
            }
            $mensagem   = $msg_bd;
            $tipo_alerta = 'danger';
        }
    }
}

// Listas para os selects
$pacientes = $pdo->query(
    "SELECT id_paciente, nome FROM paciente ORDER BY nome"
)->fetchAll();

$medicos = $pdo->query(
    "SELECT m.id_medico, m.nome, e.nome AS especialidade
     FROM medico m
     LEFT JOIN especialidade e ON m.id_especialidade = e.id_especialidade
     ORDER BY m.nome"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Marcar nova consulta no Sistema Hospitalar.">
    <title>Agendar Consulta — Sistema Hospitalar</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        /* Mínimo data/hora: hoje */
        input[type="datetime-local"]::-webkit-calendar-picker-indicator {
            filter: invert(0.7);
        }
    </style>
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
        <a href="agendamento.php" class="sidebar-link active" id="nav-agendamento">
            <span class="icon">📅</span> Agendamento
        </a>
        <a href="cadastros.php"   class="sidebar-link" id="nav-cadastros">
            <span class="icon">👥</span> Pacientes &amp; Médicos
        </a>
        <a href="relatorios.php"  class="sidebar-link" id="nav-relatorios">
            <span class="icon">📊</span> Relatórios
        </a>
    </nav>

    <!-- Main Content -->
    <main class="main-content">

        <div class="page-header animate-in">
            <h1>📅 Novo Agendamento</h1>
            <p>Preencha o formulário para marcar uma consulta. O sistema validará a data e disponibilidade automaticamente.</p>
        </div>
        <hr class="page-divider">

        <div style="max-width: 560px;">

            <?php if ($mensagem): ?>
                <div class="alert alert-<?= htmlspecialchars($tipo_alerta) ?> animate-in" role="alert">
                    <?= $tipo_alerta === 'success' ? '✅' : '❌' ?>
                    <?= htmlspecialchars($mensagem) ?>
                </div>
            <?php endif; ?>

            <div class="card animate-in">
                <h2 class="card-title">📋 Dados da Consulta</h2>

                <form method="POST" action="agendamento.php" id="form-agendamento" novalidate>

                    <div class="form-group">
                        <label class="form-label" for="id_paciente">Paciente</label>
                        <select name="id_paciente" id="id_paciente" class="form-control" required>
                            <option value="">— Selecione o Paciente —</option>
                            <?php foreach ($pacientes as $p): ?>
                                <option value="<?= (int)$p['id_paciente'] ?>"
                                    <?= (isset($_POST['id_paciente']) && $_POST['id_paciente'] == $p['id_paciente']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="id_medico">Médico / Especialidade</label>
                        <select name="id_medico" id="id_medico" class="form-control" required>
                            <option value="">— Selecione o Médico —</option>
                            <?php foreach ($medicos as $m): ?>
                                <option value="<?= (int)$m['id_medico'] ?>"
                                    <?= (isset($_POST['id_medico']) && $_POST['id_medico'] == $m['id_medico']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($m['nome']) ?>
                                    <?= $m['especialidade'] ? ' — ' . htmlspecialchars($m['especialidade']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="data_consulta">Data e Hora da Consulta</label>
                        <input type="datetime-local"
                               name="data_consulta"
                               id="data_consulta"
                               class="form-control"
                               required
                               min="<?= date('Y-m-d\TH:i') ?>"
                               value="<?= htmlspecialchars($_POST['data_consulta'] ?? '') ?>">
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" id="btn-confirmar-agendamento">
                        📅 Confirmar Agendamento
                    </button>

                </form>
            </div>

        </div>

    </main>
</div>

</body>
</html>
