-- ============================================================================
-- SISTEMA HOSPITALAR - MÓDULO DE BASE DE DADOS
-- Ficheiro: database/estrutura.sql
-- Descrição: Criação de todas as tabelas e chaves (DDL - MySQL)
-- ============================================================================

-- Desabilitar verificação de FKs para drops limpos
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS receita_medicamento;
DROP TABLE IF EXISTS medicamento;
DROP TABLE IF EXISTS receita;
DROP TABLE IF EXISTS consulta;
DROP TABLE IF EXISTS paciente;
DROP TABLE IF EXISTS medico;
DROP TABLE IF EXISTS especialidade;
DROP TABLE IF EXISTS usuario;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- TABELA 0: USUARIO (Autenticação do sistema)
-- ============================================================================
CREATE TABLE usuario (
    id_usuario    INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    senha         VARCHAR(255) NOT NULL,        -- Hash bcrypt
    nome          VARCHAR(100) NOT NULL,
    perfil        VARCHAR(20)  NOT NULL DEFAULT 'Atendente',
    CONSTRAINT chk_perfil CHECK (perfil IN ('Administrador', 'Medico', 'Atendente'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Utilizadores com acesso ao sistema hospitalar';

-- ============================================================================
-- TABELA 1: ESPECIALIDADE
-- ============================================================================
CREATE TABLE especialidade (
    id_especialidade INT AUTO_INCREMENT PRIMARY KEY,
    nome             VARCHAR(100) NOT NULL UNIQUE,
    descricao        TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Especialidades médicas disponíveis na clínica';

-- ============================================================================
-- TABELA 2: MEDICO
-- ============================================================================
CREATE TABLE medico (
    id_medico        INT AUTO_INCREMENT PRIMARY KEY,
    nome             VARCHAR(150) NOT NULL,
    n_ordem          VARCHAR(20)  NOT NULL UNIQUE COMMENT 'Nº de Ordem ORMED (ex: ORMED-12345)',
    id_especialidade INT          NOT NULL,
    telefone         VARCHAR(20),
    email            VARCHAR(100),
    CONSTRAINT fk_medico_especialidade
        FOREIGN KEY (id_especialidade)
        REFERENCES especialidade (id_especialidade)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Corpo clínico da clínica';

-- ============================================================================
-- TABELA 3: PACIENTE
-- ============================================================================
CREATE TABLE paciente (
    id_paciente     INT AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(150) NOT NULL,
    bi              VARCHAR(20)  NOT NULL UNIQUE COMMENT 'B.I. angolano (ex: 001234567LA048)',
    data_nascimento DATE         NOT NULL,
    telefone        VARCHAR(20),
    email           VARCHAR(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Pacientes registados no sistema';

-- ============================================================================
-- TABELA 4: CONSULTA
-- ============================================================================
CREATE TABLE consulta (
    id_consulta INT      AUTO_INCREMENT PRIMARY KEY,
    id_paciente INT      NOT NULL,
    id_medico   INT      NOT NULL,
    data_hora   DATETIME NOT NULL,
    status      VARCHAR(20) NOT NULL DEFAULT 'Agendada',
    CONSTRAINT chk_status_consulta
        CHECK (status IN ('Agendada', 'Realizada', 'Cancelada')),
    CONSTRAINT fk_consulta_paciente
        FOREIGN KEY (id_paciente)
        REFERENCES paciente (id_paciente)
        ON DELETE CASCADE,
    CONSTRAINT fk_consulta_medico
        FOREIGN KEY (id_medico)
        REFERENCES medico (id_medico)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Registo de todas as consultas (agendadas, realizadas, canceladas)';

-- ============================================================================
-- TABELA 5: RECEITA (Relação 1:1 com Consulta)
-- ============================================================================
CREATE TABLE receita (
    id_receita   INT  AUTO_INCREMENT PRIMARY KEY,
    id_consulta  INT  NOT NULL UNIQUE,
    data_emissao DATE NOT NULL,
    instrucoes   TEXT,
    CONSTRAINT fk_receita_consulta
        FOREIGN KEY (id_consulta)
        REFERENCES consulta (id_consulta)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Receita médica emitida numa consulta';

-- ============================================================================
-- TABELA 6: MEDICAMENTO
-- ============================================================================
CREATE TABLE medicamento (
    id_medicamento   INT AUTO_INCREMENT PRIMARY KEY,
    nome             VARCHAR(100) NOT NULL UNIQUE,
    substancia_ativa VARCHAR(100) NOT NULL,
    laboratorio      VARCHAR(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Catálogo de medicamentos disponíveis para prescrição';

-- ============================================================================
-- TABELA 7: RECEITA_MEDICAMENTO (Relação N:N entre Receita e Medicamento)
-- ============================================================================
CREATE TABLE receita_medicamento (
    id_receita     INT          NOT NULL,
    id_medicamento INT          NOT NULL,
    dosagem        VARCHAR(150) NOT NULL,
    PRIMARY KEY (id_receita, id_medicamento),
    CONSTRAINT fk_rm_receita
        FOREIGN KEY (id_receita)
        REFERENCES receita (id_receita)
        ON DELETE CASCADE,
    CONSTRAINT fk_rm_medicamento
        FOREIGN KEY (id_medicamento)
        REFERENCES medicamento (id_medicamento)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tabela de associação entre receitas e medicamentos (N:N)';
