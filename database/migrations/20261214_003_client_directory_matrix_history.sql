ALTER TABLE clients
    ADD COLUMN type_client ENUM('Personne','Entreprise') NOT NULL DEFAULT 'Entreprise' AFTER id;

-- Legacy name/company fields are ambiguous; default historical rows to Entreprise and
-- preserve both strings. Users can reclassify records after reviewing them.

CREATE TABLE IF NOT EXISTS client_contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    client_id INT NOT NULL,
    nom VARCHAR(150) NOT NULL,
    fonction VARCHAR(120) NULL,
    email VARCHAR(190) NULL,
    telephone VARCHAR(40) NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    consent_email ENUM('Inconnu','Accorde','Refuse','Retire') NOT NULL DEFAULT 'Inconnu',
    consent_sms ENUM('Inconnu','Accorde','Refuse','Retire') NOT NULL DEFAULT 'Inconnu',
    consent_whatsapp ENUM('Inconnu','Accorde','Refuse','Retire') NOT NULL DEFAULT 'Inconnu',
    consent_updated_at DATETIME NULL,
    consent_source VARCHAR(255) NULL,
    notes TEXT NULL,
    status ENUM('Actif','Inactif') NOT NULL DEFAULT 'Actif',
    created_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_client_contacts_scope (tenant_id, client_id, status),
    CONSTRAINT fk_client_contacts_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_client_contacts_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    CONSTRAINT fk_client_contacts_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_contact_consent_history (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    client_id INT NOT NULL,
    contact_id INT NOT NULL,
    channel ENUM('email','sms','whatsapp') NOT NULL,
    decision ENUM('Accorde','Refuse','Retire') NOT NULL,
    source VARCHAR(255) NULL,
    recorded_by INT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_contact_consent_scope (tenant_id,client_id,contact_id,recorded_at),
    CONSTRAINT fk_contact_consent_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_contact_consent_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    CONSTRAINT fk_contact_consent_contact FOREIGN KEY (contact_id) REFERENCES client_contacts(id) ON DELETE RESTRICT,
    CONSTRAINT fk_contact_consent_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    client_id INT NOT NULL,
    title VARCHAR(190) NOT NULL,
    category VARCHAR(80) NOT NULL DEFAULT 'Autre',
    storage_key VARCHAR(500) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(150) NULL,
    file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('Actif','Archive') NOT NULL DEFAULT 'Actif',
    deleted_at DATETIME NULL,
    uploaded_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_client_documents_scope (tenant_id, client_id, created_at),
    CONSTRAINT fk_client_documents_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_client_documents_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    CONSTRAINT fk_client_documents_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE matrix_ideas
    MODIFY projet_id INT NULL,
    MODIFY target_month DATE NULL;

ALTER TABLE content_compositions
    ADD COLUMN matrix_id INT NULL AFTER client_id,
    ADD COLUMN matrix_idea_id INT NULL AFTER matrix_id;

UPDATE content_compositions cc
JOIN matrix_ideas mi ON mi.synced_deliverable_id = cc.livrable_item_id
SET cc.matrix_id = mi.matrix_id, cc.matrix_idea_id = mi.id
WHERE cc.method = 'MATRIX';

CREATE TABLE matrix_history_events (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    client_id INT NULL,
    matrix_id INT NULL,
    idea_id INT NULL,
    project_id INT NULL,
    deliverable_id INT NULL,
    event_type VARCHAR(50) NOT NULL,
    actor_id INT NULL,
    actor_label VARCHAR(150) NULL,
    before_snapshot LONGTEXT NULL,
    after_snapshot LONGTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_matrix_history_scope (tenant_id, client_id, matrix_id, created_at),
    KEY idx_matrix_history_idea (tenant_id, idea_id, created_at),
    KEY idx_matrix_history_project (tenant_id, project_id, created_at),
    CONSTRAINT fk_matrix_history_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO matrix_history_events (tenant_id,client_id,matrix_id,event_type,actor_label,after_snapshot,created_at)
SELECT tenant_id,client_id,id,'matrix.baseline','État initial à l’activation de l’historique',
       JSON_OBJECT('name',name,'description',description,'target_options',target_options,'objective_options',objective_options,
                   'problem_options',problem_options,'product_options',product_options,'format_options',format_options,
                   'cta_options',cta_options,'platform_options',platform_options,'default_deliverable_type',default_deliverable_type,
                   'default_format',default_format,'status',status),created_at
FROM content_matrices;

INSERT INTO matrix_history_events (tenant_id,client_id,matrix_id,idea_id,project_id,deliverable_id,event_type,actor_id,actor_label,after_snapshot,created_at)
SELECT mi.tenant_id,mi.client_id,mi.matrix_id,mi.id,mi.projet_id,mi.synced_deliverable_id,'idea.synchronized',mi.created_by,
       'État initial à l’activation de l’historique',
       JSON_OBJECT('hook_idea',mi.hook_idea,'generated_brief',mi.generated_brief,'status',mi.status,
                   'target_month',mi.target_month,'deliverable_id',mi.synced_deliverable_id),mi.updated_at
FROM matrix_ideas mi
WHERE mi.status='Synchronisee' AND mi.synced_deliverable_id IS NOT NULL;
