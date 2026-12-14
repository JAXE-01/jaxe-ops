ALTER TABLE livrable_items
    ADD COLUMN origine ENUM('forfait','direct') NOT NULL DEFAULT 'forfait' AFTER numero_ordre;
