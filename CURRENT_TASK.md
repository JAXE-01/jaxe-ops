# Tâche actuelle

Lot UX 10 — Recette et livraison, branche `codex/strax-v3.0-refonte-ux`. Les changements locaux non commités des lots 1 à 9 sont toujours présents dans l’arbre de travail.

## Objectif

Recetter les changements UX à 360, 768, 1024 et 1440 px, à 200 % et au clavier; consigner les tests exécutés et les limites de la recette multi-profils, sans envoyer de publication réelle.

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

Les changements de code pour ces parcours sont en place. La syntaxe PHP et `git diff --check` passent avec des avertissements Git de conversion LF/CRLF. La migration de l’état incertain doit être appliquée avant d’utiliser le worker mis à jour. La recette avec données MySQL, comptes par rôle et conflits concurrents n’est pas réalisée. Les contrôles responsives du lot 10 sont ponctuels et n’achèvent pas les tests clavier, erreurs, profils ou publication.

La base MySQL locale reste indisponible (constat du lot 0); `/agency-access` affiche toujours « Aucune organisation active ». Ces points restent reportés selon la consigne jusqu’à ce qu’ils bloquent la suite.

Les modes Liste, Kanban et Galerie sont ajoutés au calendrier projet et partagent le même ensemble de livrables; le mode choisi et le mois sont conservés lors du chargement d’un autre mois et au retour de la fiche contenu. Le mode Calendrier conserve le projet/mois. Il n’existe toujours pas de fil général de commentaires distinct de l’historique de validation.

## Problèmes rencontrés

- Les scénarios de permission, validation, refus, resoumission et conflit concurrent exigent une recette MySQL par profil.
- La base de recette est injoignable; `scripts/database_deploy.php` n’a pas pu lister les migrations et la migration `20261213_001_social_publication_uncertainty.sql` n’est pas confirmée appliquée.
- `scripts/reporting-workspace-ui-check.cjs` ne s’exécute pas : Playwright n’est pas installé dans l’environnement Node.

## Prochaine étape

Rétablir MySQL sur une base de recette isolée, corriger le chemin de session PHP CLI si nécessaire, puis rejouer les tests bloqués avec les six profils du cahier. Corriger le recouvrement du bouton « Installer Strax », installer/configurer Playwright dans l’environnement prévu ou exécuter son contrôle, compléter les états d’erreur et la navigation clavier, puis archiver des captures expurgées. Vérifier les migrations sans déclencher de publication. Les lots 1 à 10 ne sont pas encore certifiés livrés; revenir au lot 0 à la fin comme demandé.

## Tests et vérifications

- `C:\xampp\php\php.exe -l` sur `CalendrierModel.php`, `CalendrierController.php`, les vues calendrier projet/contenu/board et la vue validations groupées : **PASS**.
- `C:\xampp\php\php.exe -l` sur les contrôleurs/modèles de reporting et publication, `ReportPresentation.php`, le service d’envoi et les vues calendrier publication/rapports/studio : **PASS**.
- `node --check public/assets/bulk-validation.js` : **PASS**.
- `git diff --check` : **PASS**; avertissements de conversion LF/CRLF uniquement.
- Lot 10 : `test-report-presentation.php`, `instagram-metrics-unit-check.php`, `network-adapters-regression-check.php`, `validation_request_regression_check.php` et `social_context_ui_check.cjs` : **PASS**. `reporting-workspace-ui-check.cjs` : Playwright absent. Accueil/Mon travail observés aux quatre largeurs et à 200 %; focus clavier ponctuel visible. Détails et réserves dans `docs/ui-ux/lot-10-recette-livraison.md`.
- Recettes MySQL multi-rôle : **BLOQUÉES**; `127.0.0.1` ne répond pas. Les scripts s’arrêtent avant leurs assertions.
- `scripts/database_deploy.php` en mode dry-run : **NON ABOUTI**; `127.0.0.1` ne répond pas et le bootstrap PHP a averti d’un refus d’accès au dossier de session. Aucun `--apply` n’a été passé.
- Aucune recette MySQL, test de publication ou suite de régression n’a été exécuté. Aucun envoi de publication réelle n’a été déclenché.
