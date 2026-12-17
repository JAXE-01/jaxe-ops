CREATE TABLE IF NOT EXISTS support_tickets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    requester_id INT NOT NULL,
    assigned_to INT NULL,
    category ENUM('Question','Blocage','Bug','Suggestion') NOT NULL,
    title VARCHAR(180) NOT NULL,
    page_path VARCHAR(500) NULL,
    urgency ENUM('Normale','Urgente') NOT NULL DEFAULT 'Normale',
    status ENUM('Nouveau','En cours','En attente','Résolu','Clos') NOT NULL DEFAULT 'Nouveau',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    closed_at DATETIME NULL,
    retention_until DATETIME NULL,
    KEY idx_support_tenant_status_updated (tenant_id,status,updated_at),
    KEY idx_support_requester (tenant_id,requester_id,created_at),
    KEY idx_support_assignee (assigned_to,status,updated_at),
    UNIQUE KEY uq_support_ticket_tenant_id (tenant_id,id),
    CONSTRAINT fk_support_ticket_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_support_ticket_requester FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_support_ticket_assignee FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_ticket_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    ticket_id BIGINT UNSIGNED NOT NULL,
    author_id INT NOT NULL,
    author_type ENUM('Requester','Support') NOT NULL,
    visibility ENUM('Public','Internal') NOT NULL DEFAULT 'Public',
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_support_message_ticket (tenant_id,ticket_id,created_at),
    UNIQUE KEY uq_support_message_tenant_id (tenant_id,id),
    CONSTRAINT fk_support_message_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_support_message_ticket_tenant FOREIGN KEY (tenant_id,ticket_id) REFERENCES support_tickets(tenant_id,id) ON DELETE CASCADE,
    CONSTRAINT fk_support_message_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_ticket_attachments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    ticket_id BIGINT UNSIGNED NOT NULL,
    message_id BIGINT UNSIGNED NOT NULL,
    storage_key VARCHAR(500) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_support_attachment_ticket (tenant_id,ticket_id,message_id),
    CONSTRAINT fk_support_attachment_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_support_attachment_ticket_tenant FOREIGN KEY (tenant_id,ticket_id) REFERENCES support_tickets(tenant_id,id) ON DELETE CASCADE,
    CONSTRAINT fk_support_attachment_message_tenant FOREIGN KEY (tenant_id,message_id) REFERENCES support_ticket_messages(tenant_id,id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
