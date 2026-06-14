-- ============================================================================
-- SISTEMA HOSPITALAR - MÓDULO DE BASE DE DADOS
-- Ficheiro: database/rotinas.sql
-- Descrição: Trigger e Stored Procedure (MySQL)
--
-- ORDEM DE EXECUÇÃO OBRIGATÓRIA:
--   1. estrutura.sql  (cria as tabelas)
--   2. sementes.sql   (insere dados de teste com datas passadas)
--   3. rotinas.sql    (este ficheiro — cria triggers e procedures)
-- ============================================================================

DELIMITER $$

-- ============================================================================
-- DROP preventivo (evita erro "already exists" ao re-executar)
-- ============================================================================
DROP TRIGGER IF EXISTS trg_prevent_past_consulta_insert$$
DROP TRIGGER IF EXISTS trg_prevent_past_consulta_update$$
DROP PROCEDURE IF EXISTS marcar_consulta$$

-- ============================================================================
-- TRIGGER A.1 — Impede INSERT de consultas com data no passado
-- ============================================================================
CREATE TRIGGER trg_prevent_past_consulta_insert
BEFORE INSERT ON consulta
FOR EACH ROW
BEGIN
    IF NEW.data_hora < NOW() THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Erro de Agendamento: Não é possível marcar consultas para datas passadas.';
    END IF;
END$$

-- ============================================================================
-- TRIGGER A.2 — Impede UPDATE de consultas para uma data no passado
-- ============================================================================
CREATE TRIGGER trg_prevent_past_consulta_update
BEFORE UPDATE ON consulta
FOR EACH ROW
BEGIN
    IF NEW.data_hora < NOW() THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Erro de Agendamento: Não é possível alterar consultas para datas passadas.';
    END IF;
END$$

-- ============================================================================
-- STORED PROCEDURE: marcar_consulta
-- Encapsula a lógica de validação e inserção de novas consultas.
-- Chamada pela view agendamento.php através de: CALL marcar_consulta(...)
-- ============================================================================
CREATE PROCEDURE marcar_consulta(
    IN p_id_paciente INT,
    IN p_id_medico   INT,
    IN p_data_hora   DATETIME
)
BEGIN
    -- 1. Validar se o paciente existe
    IF NOT EXISTS (
        SELECT 1 FROM paciente WHERE id_paciente = p_id_paciente
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Erro de Validação: Paciente não encontrado na base de dados.';
    END IF;

    -- 2. Validar se o médico existe
    IF NOT EXISTS (
        SELECT 1 FROM medico WHERE id_medico = p_id_medico
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Erro de Validação: Médico não encontrado na base de dados.';
    END IF;

    -- 3. Inserir a consulta
    -- O trigger trg_prevent_past_consulta_insert valida automaticamente
    -- que p_data_hora não está no passado antes de efetivar o INSERT.
    INSERT INTO consulta (id_paciente, id_medico, data_hora, status)
    VALUES (p_id_paciente, p_id_medico, p_data_hora, 'Agendada');

    -- 4. Retornar o ID da nova consulta para confirmação
    SELECT LAST_INSERT_ID() AS id_consulta_criada;
END$$

DELIMITER ;
