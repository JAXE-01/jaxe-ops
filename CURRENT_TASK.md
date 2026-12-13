# Tâche actuelle

Exécution des lots UX 11 et 12 sur `codex/strax-v3.0-refonte-ux`.

## Objectif

Corriger les états d’accès attendus sur Mon équipe et Accès agence sans élargir les permissions; intégrer le mois de travail à l’en-tête et réduire les libellés contextuels. Recetter les rôles sur MySQL quand la base locale sera accessible.

## Travail réalisé

- Lot 4 : recherche projet par nom de projet ou de client, en complément des filtres existants; navigation Vue d’ensemble / Stratégie / Contenus / Calendrier / Résultats depuis la fiche projet, avec liens filtrés par permission.
- Les valeurs d’une idée stratégique synchronisée sont copiées au contenu et au snapshot `content_compositions`; la banque bloque la modification d’idées synchronisées. La fiche projet garde les paramètres client, projet et mois lors du lien vers la matrice.
- Lot 5 : ajout sur la fiche contenu d’un résumé de prochaine étape, responsable et échéance, avec lien si l’étape peut être ouverte. Les liens vers contenus gardent le retour au calendrier projet/mois; fichiers et historique d’invalidation restent dans la fiche.
- Lot 6 : revalidation de l’état de la tâche et du statut du brief juste avant décision groupée; la transaction annule l’ensemble si un état est devenu obsolète. Limite de 100 éléments par soumission; les succès nomment les éléments appliqués.
- Les permissions, protections CSRF, contrôles de tenant/grants et scopes `UserScope` restent appliqués côté serveur.
- Documentation actualisée dans `docs/ui-ux/fondations-et-navigation.md` et `PROJECT_CONTEXT.md`.
- Lot 7 : calendrier projet en vues Mois/Semaine/Liste, filtres type/réseau et distinction échéance/date de publication réelle. Les erreurs de transport qui peuvent masquer un envoi réussi et les traitements `Processing` abandonnés passent à « vérifier sur le réseau »; la relance de ces destinations est bloquée. Migration ajoutée pour l’état incertain.
- Lot 8 : filtre d’origine API/manuelle et période Date de publication/Date de collecte; tableaux par publication et par mois affichent origine et fraîcheur, séparent réseau/source, et gardent le dernier relevé manuel par contenu/réseau. Les valeurs nulles affichent « Indisponible », avec motif quand fourni par l’API; zéro reste une mesure nulle.
- Lot 9 : audit statique des invitations, rôles, suspension/réactivation, inscription et connexions OAuth. Les contrôles tenant/organisation et les validations de jeton OAuth existent déjà côté serveur; pas de changement métier supplémentaire requis par cet audit statique.
- Lot 10 : contrôle navigateur local en lecture seule d’Accueil et Mon travail aux largeurs 360, 768, 1024 et 1440 px, puis contrôle visuel à 200 % et vérification ponctuelle du focus clavier. Le bouton flottant « Installer Strax » recouvre du contenu à 360–1024 px.
- Tests isolés réussis : présentation des rapports, métriques Instagram, capacités des adaptateurs sociaux, demandes de validation avec SQLite/mails simulés, contexte de publication UI. Détails dans `docs/ui-ux/lot-10-recette-livraison.md`.
- Audit complémentaire des demandes du 13 décembre et plan des lots 11 à 27 ajoutés dans `docs/ui-ux/roadmap-v3.md`. Les constats sont distingués des hypothèses qui nécessitent MySQL, comptes multi-profils ou documentation fournisseur à jour.
- Lot 11 : les services d’équipe et d’accès agence ne lèvent plus une exception lors de l’absence d’organisation; les écrans montrent un état explicite. Accès agence affiche un état 403 clair pour un rôle non administrateur. Les contrôles de permission `users.view`, `users.manage` et Owner/Admin restent inchangés; les méthodes d’écriture d’équipe refusent toujours l’absence d’organisation.
- Lot 12 : le sélecteur du mois est intégré au côté droit de l’en-tête, avec conservation de l’URL et du contexte. Le champ contextuel « Type de livrable/visuel » est raccourci en « Type ». Les contrôles de chargement/sauvegarde existants sont conservés.

## Fichiers importants

- `app/models/CalendrierModel.php`
- `app/controllers/CalendrierController.php`, `app/controllers/MatrixController.php`
- `app/controllers/ReportingMetricController.php`, `app/models/ReportingMetricModel.php`, `app/helpers/ReportPresentation.php`
- `app/helpers/SocialPublisherService.php`, `app/helpers/NetworkPublisherService.php`, `app/models/SocialPublishingModel.php`
- `app/views/calendrier/publication-calendar.php`, `app/views/reporting-metric/index.php`, `app/views/reporting-metric/tables.php`, `app/views/social-publishing/index.php`
- `database/migrations/20261213_001_social_publication_uncertainty.sql`
- `app/views/calendrier/index.php`, `app/views/calendrier/projet.php`, `app/views/calendrier/projet_board.php`, `app/views/calendrier/contenu.php`
- `public/assets/project-calendar-compact.css`
- `app/views/validation-masse/index.php`, `public/assets/bulk-validation.js`
- `docs/ui-ux/fondations-et-navigation.md`, `PROJECT_CONTEXT.md`

## État actuel

Les lots 11 et 12 sont modifiés localement. La syntaxe PHP des fichiers concernés et `git diff --check` passent. Les tests MySQL et la recette navigateur des états par profil ne sont pas réalisés. Le lancement de `mysqld.exe` échoue car le compte d’exécution n’a pas les droits d’écriture sur `C:\xampp\mysql\data\ibdata1` et `aria_log_control`; le port 3306 reste fermé. Aucun changement de permission NTFS, migration ou modification de données n’a été effectué.

La base MySQL locale est inaccessible en écriture au processus MariaDB; l’erreur d’origine par profil ne peut pas être entièrement validée. Les écrans couvrent désormais les cas attendus sans organisation et rôle insuffisant, sous réserve de recette MySQL.

Les modes Liste, Kanban et Galerie sont ajoutés au calendrier projet et partagent le même ensemble de livrables; le mode choisi et le mois sont conservés lors du chargement d’un autre mois et au retour de la fiche contenu. Le mode Calendrier conserve le projet/mois. Il n’existe toujours pas de fil général de commentaires distinct de l’historique de validation.

## Problèmes rencontrés

- Les scénarios de permission, validation, refus, resoumission et conflit concurrent exigent une recette MySQL par profil.
- La base de recette est injoignable; `scripts/database_deploy.php` n’a pas pu lister les migrations et la migration `20261213_001_social_publication_uncertainty.sql` n’est pas confirmée appliquée.
- `scripts/reporting-workspace-ui-check.cjs` ne s’exécute pas : Playwright n’est pas installé dans l’environnement Node.

## Prochaine étape

Rétablir l’accès MySQL de recette avec les droits XAMPP appropriés, puis tester Mon équipe et Accès agence avec comptes sans organisation, membre, manager et administrateur; vérifier également les requêtes de lecture. Contrôler le responsive de l’en-tête mois à 360/768/1024/1440 px. Ensuite poursuivre les lots 13 à 27 selon `docs/ui-ux/roadmap-v3.md`. Aucun envoi social réel pendant les recettes.

## Tests et vérifications

- `C:\xampp\php\php.exe -l` sur `CalendrierModel.php`, `CalendrierController.php`, les vues calendrier projet/contenu/board et la vue validations groupées : **PASS**.
- `C:\xampp\php\php.exe -l` sur les contrôleurs/modèles de reporting et publication, `ReportPresentation.php`, le service d’envoi et les vues calendrier publication/rapports/studio : **PASS**.
- `node --check public/assets/bulk-validation.js` : **PASS**.
- `git diff --check` : **PASS**; avertissements de conversion LF/CRLF uniquement.
- Lot 10 : `test-report-presentation.php`, `instagram-metrics-unit-check.php`, `network-adapters-regression-check.php`, `validation_request_regression_check.php` et `social_context_ui_check.cjs` : **PASS**. `reporting-workspace-ui-check.cjs` : Playwright absent. Accueil/Mon travail observés aux quatre largeurs et à 200 %; focus clavier ponctuel visible. Détails et réserves dans `docs/ui-ux/lot-10-recette-livraison.md`.
- Recettes MySQL multi-rôle : **BLOQUÉES**; `127.0.0.1` ne répond pas. Les scripts s’arrêtent avant leurs assertions.
- Lot 11/12 : lint PHP sur contrôleurs, services, vues, layout et fiche tâche : **PASS**; `git diff --check` : **PASS**. Connexion MySQL : **BLOQUÉE**, `mysqld.exe` ne peut pas ouvrir en écriture `ibdata1`/`aria_log_control`; 3306 n’écoute pas.
- `scripts/database_deploy.php` en mode dry-run : **NON ABOUTI**; `127.0.0.1` ne répond pas et le bootstrap PHP a averti d’un refus d’accès au dossier de session. Aucun `--apply` n’a été passé.
- Aucune recette MySQL, test de publication ou suite de régression n’a été exécuté. Aucun envoi de publication réelle n’a été déclenché.
