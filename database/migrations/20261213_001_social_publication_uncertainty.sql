ALTER TABLE social_publication_targets
    ADD COLUMN outcome_uncertain TINYINT(1) NOT NULL DEFAULT 0 AFTER external_post_id;
