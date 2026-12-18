ALTER TABLE taches_pipeline
    MODIFY statut ENUM('Bloquee','A faire','En cours','Terminee','Annulee','Echouee') DEFAULT 'Bloquee';
