ALTER TABLE projets
    ADD COLUMN mode_livraison ENUM('publication','fichiers') NOT NULL DEFAULT 'publication' AFTER type_projet;

ALTER TABLE livrable_items
    MODIFY statut ENUM('Planifie','En production','Pret','Publie','Livre','Annule','Exclu') DEFAULT 'Planifie';

ALTER TABLE taches_pipeline
    MODIFY type_tache ENUM('Onboarding','Strategie','Calendrier','Brief','Script','Production','Tournage','Montage','Validation interne','Validation client','Publication','Livraison','Interactions','Collecte KPI','Reporting','Optimisation') NOT NULL;
