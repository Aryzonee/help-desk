-- =====================================================================
-- Help Desk - Schema MySQL 8
-- Modular Monolith
-- =====================================================================

CREATE DATABASE IF NOT EXISTS help_desk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE help_desk;

-- ---------------------------------------------------------------------
-- Usuários do sistema (admin, analista e cliente)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    name          VARCHAR(120)     NOT NULL,
    email         VARCHAR(190)     NOT NULL,
    password_hash VARCHAR(255)     NOT NULL,
    role          ENUM('admin','analyst','customer') NOT NULL DEFAULT 'analyst',
    is_active     TINYINT(1)       NOT NULL DEFAULT 1,
    created_at    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME         NULL     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Clientes (pessoas atendidas pelo help desk)
-- ---------------------------------------------------------------------
CREATE TABLE customers (
    id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED  NULL,
    name       VARCHAR(150)  NOT NULL,
    email      VARCHAR(190)  NOT NULL,
    document   VARCHAR(20)   NOT NULL,
    phone      VARCHAR(20)   NULL,
    is_active  TINYINT(1)    NOT NULL DEFAULT 1,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME      NULL     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customers_email (email),
    UNIQUE KEY uq_customers_document (document),
    UNIQUE KEY uq_customers_user (user_id),
    CONSTRAINT fk_customers_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Categorias de chamados (suporte a hierarquia pai/filho)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100)  NOT NULL,
    description VARCHAR(255)  NULL,
    parent_id   INT UNSIGNED  NULL,
    is_active   TINYINT(1)    NOT NULL DEFAULT 1,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Chamados
-- ---------------------------------------------------------------------
CREATE TABLE tickets (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    number      VARCHAR(20)   NOT NULL,
    subject     VARCHAR(200)  NOT NULL,
    description TEXT          NOT NULL,
    customer_id INT UNSIGNED  NOT NULL,
    category_id INT UNSIGNED  NULL,
    assigned_to INT UNSIGNED  NULL,
    created_by  INT UNSIGNED  NOT NULL,
    status      ENUM('open','in_progress','waiting_customer','resolved','closed') NOT NULL DEFAULT 'open',
    priority    ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
    due_at      DATETIME      NULL,
    closed_at   DATETIME      NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME      NULL     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tickets_number (number),
    KEY idx_tickets_status (status),
    KEY idx_tickets_customer (customer_id),
    KEY idx_tickets_assigned (assigned_to),
    KEY idx_tickets_created_at (created_at),
    CONSTRAINT fk_tickets_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
    CONSTRAINT fk_tickets_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
    CONSTRAINT fk_tickets_assignee FOREIGN KEY (assigned_to) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_tickets_creator  FOREIGN KEY (created_by)  REFERENCES users (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Histórico do chamado (toda alteração relevante vira uma linha)
-- ---------------------------------------------------------------------
CREATE TABLE ticket_history (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    ticket_id   INT UNSIGNED  NOT NULL,
    user_id     INT UNSIGNED  NULL,
    action      ENUM('created','updated','commented','status_changed','assigned','attachment_added') NOT NULL,
    description VARCHAR(1000) NOT NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_history_ticket (ticket_id),
    CONSTRAINT fk_history_ticket FOREIGN KEY (ticket_id) REFERENCES tickets (id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Anexos
-- ---------------------------------------------------------------------
CREATE TABLE attachments (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    ticket_id     INT UNSIGNED  NOT NULL,
    uploader_id   INT UNSIGNED  NOT NULL,
    original_name VARCHAR(255)  NOT NULL,
    storage_name  VARCHAR(255)  NOT NULL,
    mime_type     VARCHAR(100)  NOT NULL,
    size_bytes    INT UNSIGNED  NOT NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_attachments_ticket (ticket_id),
    CONSTRAINT fk_attachments_ticket FOREIGN KEY (ticket_id) REFERENCES tickets (id) ON DELETE CASCADE,
    CONSTRAINT fk_attachments_user   FOREIGN KEY (uploader_id) REFERENCES users (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Auditoria (logs de auditoria de ações relevantes)
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED    NULL,
    action      VARCHAR(60)     NOT NULL,
    resource    VARCHAR(60)     NOT NULL,
    resource_id VARCHAR(60)     NULL,
    details     JSON            NULL,
    ip_address  VARCHAR(45)     NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_user (user_id),
    KEY idx_audit_resource (resource, resource_id),
    KEY idx_audit_action_time (action, created_at)   -- limite de tentativas de login
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Sequências (numeração de chamados: HD-000001, HD-000002, ...)
-- ---------------------------------------------------------------------
CREATE TABLE sequences (
    name  VARCHAR(40)      PRIMARY KEY,
    value BIGINT UNSIGNED  NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO sequences (name, value) VALUES ('ticket_number', 0);
