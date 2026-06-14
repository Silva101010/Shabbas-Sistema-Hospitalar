-- ============================================================================
-- SISTEMA HOSPITALAR - MÓDULO DE BASE DE DADOS
-- Ficheiro: database/sementes.sql
-- Descrição: Dados de teste — médicos, pacientes, consultas, receitas
--
-- ORDEM DE EXECUÇÃO OBRIGATÓRIA:
--   1. estrutura.sql  (cria as tabelas)
--   2. sementes.sql   (este ficheiro — insere dados de teste COM datas passadas)
--   3. rotinas.sql    (cria triggers e procedures — DEPOIS dos dados de semente)
--
-- ATENÇÃO: Os triggers em rotinas.sql bloqueiam INSERTs com datas passadas.
--          Por isso, as sementes com datas históricas devem ser inseridas ANTES.
-- ============================================================================

-- Desabilitar FKs para truncar sem erros de dependência
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE receita_medicamento;
TRUNCATE TABLE medicamento;
TRUNCATE TABLE receita;
TRUNCATE TABLE consulta;
TRUNCATE TABLE paciente;
TRUNCATE TABLE medico;
TRUNCATE TABLE especialidade;
TRUNCATE TABLE usuario;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 0. UTILIZADORES DO SISTEMA
-- Senhas em bcrypt:
--   admin    -> 'admin123'
--   recepcao -> 'recepcao123'
-- ============================================================================
INSERT INTO usuario (id_usuario, username, senha, nome, perfil) VALUES
(1, 'admin',    '$2y$10$/fgW3v4oq5fsS4qYb0FbcKu7xPfaTG1sJ9y6.14PRYU0iGge3i7NfK', 'Administrador Geral',   'Administrador'),
(2, 'recepcao', '$2y$10$lIuhZkRCK/k2yKDM/h7e/.Mzb8.G8FUHepRXS7graaHi4MZNuMGLa', 'Secretaria Hospitalar', 'Atendente');

-- ============================================================================
-- 1. ESPECIALIDADES MÉDICAS
-- ============================================================================
INSERT INTO especialidade (id_especialidade, nome, descricao) VALUES
(1, 'Cardiologia',   'Especialidade médica que cuida do coração e do sistema circulatório.'),
(2, 'Pediatria',     'Especialidade médica dedicada à saúde de crianças e adolescentes.'),
(3, 'Ortopedia',     'Especialidade médica focada em ossos, articulações e músculos.'),
(4, 'Dermatologia',  'Especialidade médica focada no diagnóstico e tratamento de doenças da pele.'),
(5, 'Clínica Geral', 'Especialidade responsável pela visão geral da saúde do paciente adulto.'),
(6, 'Neurologia',    'Especialidade médica dedicada ao diagnóstico e tratamento do sistema nervoso.'),
(7, 'Ginecologia',   'Especialidade médica dedicada à saúde do sistema reprodutor feminino.');

-- ============================================================================
-- 2. MÉDICOS (Corpo Clínico)
-- Nº de Ordem conforme formato ORMED angolano
-- Telefones com formato angolano (9xx xxx xxx)
-- ============================================================================
INSERT INTO medico (id_medico, nome, n_ordem, id_especialidade, telefone, email) VALUES
(1, 'Dr. Carlos Eduardo Lima',      'ORMED-12345', 1, '923 111 222', 'carlos.lima@hospital.ao'),
(2, 'Dra. Mariana Abreu Costa',     'ORMED-67890', 2, '931 222 333', 'mariana.costa@hospital.ao'),
(3, 'Dr. Roberto de Souza Rocha',   'ORMED-54321', 3, '941 333 444', 'roberto.rocha@hospital.ao'),
(4, 'Dra. Beatriz Santos Silveira', 'ORMED-98765', 4, '912 444 555', 'beatriz.silveira@hospital.ao'),
(5, 'Dr. André Pinheiro Fontes',    'ORMED-24680', 5, '925 555 666', 'andre.fontes@hospital.ao');

-- ============================================================================
-- 3. PACIENTES
-- B.I. no formato angolano: 9 dígitos + 2 letras + 3 dígitos (ex: 001234567LA048)
-- Telefones com formato angolano
-- ============================================================================
INSERT INTO paciente (id_paciente, nome, bi, data_nascimento, telefone, email) VALUES
(1, 'João da Silva Santos',    '001234567LA048', '1985-04-12', '923 777 101', 'joao.silva@email.com'),
(2, 'Maria Oliveira Souza',    '002345678BE031', '1990-09-22', '931 777 202', 'maria.souza@email.com'),
(3, 'Lucas Pereira Lima',      '003456789HU012', '2015-05-30', '942 777 303', 'lucas.lima@email.com'),   -- Criança (Pediatria)
(4, 'Fernanda Costa Ribeiro',  '004567890CA055', '1978-11-05', '915 777 404', 'fernanda.costa@email.com'),
(5, 'Ricardo Martins Santos',  '005678901BA077', '1962-07-15', '926 777 505', 'ricardo.martins@email.com'),
(6, 'Juliana Mendes Rocha',    '006789012UI099', '1995-02-28', '937 777 606', 'juliana.mendes@email.com'),
(7, 'Patrícia Alencar Borges', '007890123ZA101', '1988-12-01', '948 777 707', 'patricia.borges@email.com'); -- Sem consultas

-- ============================================================================
-- 4. CONSULTAS
-- (Inseridas ANTES dos triggers para permitir datas passadas nos dados de teste)
-- Status: Realizada | Cancelada | Agendada
-- ============================================================================
INSERT INTO consulta (id_consulta, id_paciente, id_medico, data_hora, status) VALUES
-- Consultas realizadas (passado)
(1,  1, 1, '2026-05-10 10:00:00', 'Realizada'),  -- João       c/ Cardiologista
(2,  2, 3, '2026-05-15 14:00:00', 'Realizada'),  -- Maria      c/ Ortopedista
(3,  3, 2, '2026-05-20 09:30:00', 'Realizada'),  -- Lucas      c/ Pediatra
(4,  4, 4, '2026-06-01 16:00:00', 'Realizada'),  -- Fernanda   c/ Dermatologista
(5,  5, 5, '2026-06-05 11:00:00', 'Realizada'),  -- Ricardo    c/ Clínico Geral
(6,  1, 5, '2026-06-08 08:00:00', 'Realizada'),  -- João       c/ Clínico Geral (2ª consulta)
(7,  6, 1, '2026-06-10 15:00:00', 'Cancelada'),  -- Juliana    c/ Cardiologista (cancelada)
-- Consultas futuras (agendadas)
(8,  2, 1, '2026-06-20 10:00:00', 'Agendada'),   -- Maria      c/ Cardiologista
(9,  6, 4, '2026-06-22 14:30:00', 'Agendada'),   -- Juliana    c/ Dermatologista
(10, 4, 3, '2026-07-02 09:00:00', 'Agendada');   -- Fernanda   c/ Ortopedista

-- ============================================================================
-- 5. RECEITAS MÉDICAS
-- ============================================================================
INSERT INTO receita (id_receita, id_consulta, data_emissao, instrucoes) VALUES
(1, 1, '2026-05-10', 'Tomar o medicamento para hipertensão diariamente pela manhã em jejum.'),
(2, 2, '2026-05-15', 'Repouso de 3 dias e aplicar a pomada anti-inflamatória no local da dor.'),
(3, 3, '2026-05-20', 'Tomar o xarope em caso de tosse persistente. Manter hidratação.'),
(4, 4, '2026-06-01', 'Aplicar protetor solar de 4 em 4 horas e o creme dermatológico à noite.'),
(5, 6, '2026-06-08', 'Tomar o analgésico apenas se houver dor de cabeça persistente.');

-- ============================================================================
-- 6. MEDICAMENTOS
-- ============================================================================
INSERT INTO medicamento (id_medicamento, nome, substancia_ativa, laboratorio) VALUES
(1, 'Atenolol 50mg',               'Atenolol',                  'Medley'),
(2, 'Diclofenaco Gel',             'Diclofenaco Dietilamônio',  'Neo Química'),
(3, 'Xarope Infantil Pediatril',   'Ambroxol',                  'Bayer'),
(4, 'Epidrat Protetor FPS30',      'Filtros solares UVA/UVB',   'Mantecorp'),
(5, 'Dipirona Monoidratada 500mg', 'Dipirona',                  'EMS'),
(6, 'Paracetamol 750mg',           'Paracetamol',               'Eurofarma');

-- ============================================================================
-- 7. ASSOCIAÇÃO RECEITA ↔ MEDICAMENTO (N:N)
-- ============================================================================
INSERT INTO receita_medicamento (id_receita, id_medicamento, dosagem) VALUES
(1, 1, '1 comprimido via oral às 08:00, diariamente.'),
(1, 5, '1 comprimido via oral em caso de dor, de 6h em 6h.'),
(2, 2, 'Aplicar na região lombar massageando suavemente de 8h em 8h.'),
(3, 3, '5 ml via oral de 12h em 12h, durante 5 dias.'),
(4, 4, 'Aplicar na face pela manhã e reaplicar à tarde.'),
(5, 6, '1 comprimido via oral de 8h em 8h, se houver dor ou febre.');
