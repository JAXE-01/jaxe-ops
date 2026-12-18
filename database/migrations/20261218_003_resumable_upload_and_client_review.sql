ALTER TABLE social_publication_targets
    ADD COLUMN IF NOT EXISTS youtube_upload_session_encrypted TEXT NULL AFTER external_container_id,
    ADD COLUMN IF NOT EXISTS youtube_upload_offset BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER youtube_upload_session_encrypted;

ALTER TABLE client_contacts
    ADD COLUMN IF NOT EXISTS can_validate TINYINT(1) NOT NULL DEFAULT 0 AFTER is_primary;

CREATE TABLE IF NOT EXISTS validation_client_digest_queue (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    project_id INT NOT NULL,
    plan_mensuel_id INT NOT NULL,
    batch_no INT UNSIGNED NOT NULL,
    last_internal_task_id INT NULL,
    public_link_id INT NULL,
    run_after DATETIME NOT NULL,
    status ENUM('Pending','Processing','Sent','Failed','Needs review') NOT NULL DEFAULT 'Pending',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    last_error TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    sent_at DATETIME NULL,
    UNIQUE KEY uq_validation_digest_batch (tenant_id, plan_mensuel_id, batch_no),
    KEY idx_validation_digest_due (status, run_after),
    CONSTRAINT fk_validation_digest_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_validation_digest_project FOREIGN KEY (project_id) REFERENCES projets(id) ON DELETE CASCADE,
    CONSTRAINT fk_validation_digest_plan FOREIGN KEY (plan_mensuel_id) REFERENCES plans_mensuels(id) ON DELETE CASCADE,
    CONSTRAINT fk_validation_digest_internal_task FOREIGN KEY (last_internal_task_id) REFERENCES taches_pipeline(id) ON DELETE SET NULL,
    CONSTRAINT fk_validation_digest_link FOREIGN KEY (public_link_id) REFERENCES public_validation_links(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS validation_client_digest_recipients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    queue_id BIGINT UNSIGNED NOT NULL,
    recipient_email VARCHAR(190) NOT NULL,
    recipient_kind ENUM('Client contact','Charge clientele') NOT NULL,
    client_contact_id INT NULL,
    reviewer_token_hash CHAR(64) NULL,
    status ENUM('Pending','Sending','Sent','Failed','Needs review') NOT NULL DEFAULT 'Pending',
    error_message VARCHAR(500) NULL,
    sent_at DATETIME NULL,
    UNIQUE KEY uq_validation_digest_recipient (queue_id, recipient_email),
    KEY idx_validation_digest_recipient (tenant_id, status),
    CONSTRAINT fk_validation_digest_recipient_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_validation_digest_recipient_queue FOREIGN KEY (queue_id) REFERENCES validation_client_digest_queue(id) ON DELETE CASCADE,
    CONSTRAINT fk_validation_digest_recipient_contact FOREIGN KEY (client_contact_id) REFERENCES client_contacts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS public_validation_opinions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    link_id INT NOT NULL,
    client_id INT NOT NULL,
    contact_id INT NOT NULL,
    task_id INT NOT NULL,
    deliverable_item_id INT NOT NULL,
    reviewer_name VARCHAR(150) NOT NULL,
    reviewer_email VARCHAR(190) NOT NULL,
    decision ENUM('Valide','Non valide') NOT NULL,
    score TINYINT NULL,
    comment TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_validation_opinion_contact_item (link_id, deliverable_item_id, contact_id),
    KEY idx_validation_opinion_review (tenant_id, task_id, created_at),
    CONSTRAINT fk_validation_opinion_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_validation_opinion_link FOREIGN KEY (link_id) REFERENCES public_validation_links(id) ON DELETE CASCADE,
    CONSTRAINT fk_validation_opinion_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    CONSTRAINT fk_validation_opinion_contact FOREIGN KEY (contact_id) REFERENCES client_contacts(id) ON DELETE RESTRICT,
    CONSTRAINT fk_validation_opinion_task FOREIGN KEY (task_id) REFERENCES taches_pipeline(id) ON DELETE CASCADE,
    CONSTRAINT fk_validation_opinion_deliverable FOREIGN KEY (deliverable_item_id) REFERENCES livrable_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
