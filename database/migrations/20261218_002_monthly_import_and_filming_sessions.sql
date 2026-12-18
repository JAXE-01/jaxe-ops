-- One monthly editorial import task and shared filming sessions.
UPDATE taches_pipeline
SET titre = REPLACE(titre, 'Calendrier du mois ', 'Importer le calendrier et les briefs/scripts du mois '),
    notes = 'Tache mensuelle unique pour importer ou mettre a jour le calendrier, les fiches contenu et les briefs/scripts. Les taches individuelles restent disponibles pour le travail detaille.'
WHERE type_tache = 'Calendrier' AND titre LIKE 'Calendrier du mois %';

CREATE TABLE IF NOT EXISTS tournage_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    projet_id INT NOT NULL,
    plan_mensuel_id INT NOT NULL,
    titre VARCHAR(190) NOT NULL,
    date_tournage DATETIME NULL,
    disque_stockage VARCHAR(190) NOT NULL,
    dossier_stockage VARCHAR(500) NOT NULL,
    notes TEXT NULL,
    statut ENUM('Confirme','Annule') NOT NULL DEFAULT 'Confirme',
    cree_par INT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_tournage_tenant_plan (tenant_id, plan_mensuel_id),
    KEY idx_tournage_project (projet_id),
    CONSTRAINT fk_tournage_session_project FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE CASCADE,
    CONSTRAINT fk_tournage_session_plan FOREIGN KEY (plan_mensuel_id) REFERENCES plans_mensuels(id) ON DELETE CASCADE,
    CONSTRAINT fk_tournage_session_user FOREIGN KEY (cree_par) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS tournage_session_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    session_id BIGINT UNSIGNED NOT NULL,
    task_id INT NOT NULL,
    disque_stockage VARCHAR(190) NULL,
    dossier_stockage VARCHAR(500) NULL,
    date_confirmation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tournage_session_task (session_id, task_id),
    KEY idx_tournage_item_task (task_id),
    CONSTRAINT fk_tournage_item_session FOREIGN KEY (session_id) REFERENCES tournage_sessions(id) ON DELETE CASCADE,
    CONSTRAINT fk_tournage_item_task FOREIGN KEY (task_id) REFERENCES taches_pipeline(id) ON DELETE CASCADE
);
