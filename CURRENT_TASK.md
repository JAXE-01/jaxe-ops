# Tâche actuelle

Correction de la présentation Kanban sur `codex/strax-v3.0-refonte-ux` : taille de l’aperçu, hiérarchie typographique et invalidation du cache CSS.

## Objectif

Garder les aperçus dans leurs cartes, rendre le titre visuellement prioritaire sur la date/l’étape et s’assurer que le navigateur récupère la feuille CSS modifiée.

## Travail réalisé

- Lots 13 à 15 poussés dans `ace70dc`; état détaillé dans `docs/ui-ux/lots-13-15-audit.md`.
- Audit statique des lots 16 à 23 consigné dans `docs/ui-ux/lots-16-23-audit.md`.
- Lot 16 : formulaire projet explicite sur les effets du forfait, des rôles et des validations. Toute modification structurelle ciblée sur un projet avec pipeline exige une confirmation côté serveur avant la synchronisation. Pas de changement des transitions ni des règles d’accès.
- Ajustement Lot 16 : la confirmation serveur et la synchronisation du calendrier ne se déclenchent que si les dates, le type, les quotas ou la cadence changent effectivement. Les révisions de cadence inchangées sont ignorées; l’interface n’affiche leurs confirmations que lorsqu’une règle de rythme est modifiée. Un changement de rôle ne resynchronise pas les dates : seules les tâches héritant encore de l’ancienne assignation sont réaffectées, sans modifier leur date ou leur statut.
- Mode projet après production : ajout de `mode_livraison` (publication ou livraison de fichiers). Les projets fichiers terminent chaque livrable par une tâche Livraison avec pièce jointe, et l’état final devient `Livre`; la bascule remplace uniquement les étapes finales et conserve les dates. La liste Projets filtre Actif/Suspendu/Tous et s’ouvre sur Actif.
- Lot 18 : migration de `type_client`, contacts avec consentement explicite par canal et documents liés. Le formulaire client distingue les personnes des entreprises; la fiche liste contacts/documents. Les fichiers sont stockés sous `storage` hors webroot et téléchargés par un endpoint vérifiant permission, tenant et grant. Les coordonnées historiques restent en place et ne sont pas automatiquement attribuées à un contact.
- Lot 19 : `projet_id` et mois deviennent facultatifs pour les idées; les retraits passent par l’état Écartée. Le journal `matrix_history_events` garde les snapshots des changements, validations, retraits et synchronisations, et les compositions conservent les références matrice/idée. L’historique récent s’affiche sur l’espace Matrice.
- Lot 19 : l’écran Matrice ouvre maintenant sur la bibliothèque client, sans présélectionner la première matrice; Créer reste une action explicite et la matrice est facultative.
- Utilisateurs : le statut du compte global reste visible, mais la colonne redondante de statut d’adhésion est retirée. Une adhésion suspendue affiche l’état et propose Réactiver (seulement si le compte global est actif) ou Supprimer l’adhésion. La réactivation n’agit que sur `tenant_memberships`; la suppression ne touche ni le compte global ni les données/mappings Dolibarr. Le propriétaire reste protégé.
- Correction en cours : le vrai chevauchement vient du caractère sticky de l’en-tête global et de la barre d’étapes, qui recouvrent le premier panneau quand le navigateur conserve une position de défilement. Les deux sont remis dans le flux normal du document.
- File de travail : les tâches des calendriers mensuels antérieurs au mois courant sont exclues des filtres actifs et proposées dans « Mois précédents »; les enregistrements restent intacts. Les tâches sans plan mensuel conservent leur comportement.
- Kanban : les cartes sont allégées et montrent aperçu (si disponible), titre, date et étape; elles ouvrent la tâche non terminée du livrable, ou la fiche contenu une fois le workflow terminé.
- Centre Fiabilité : besoin cadré dans `docs/ui-ux/roadmap-v3.md`; l’agrégation et l’écran dédiés restent à concevoir après confirmation des sources pour résultat par réseau et événement férié.
- Lot 20 : OAuth de LinkedIn/YouTube/TikTok simulé (75 contrôles passants). Le contrôle capacités couvre Facebook/Instagram/LinkedIn/YouTube et garde TikTok sans publication; la destination partage la porte `SocialPublishingCapability` avec le compositeur et montre les jetons expirés.
- Lot 20 : les capacités réelles au code sont Facebook texte/photo, Instagram une image JPEG publique HTTPS, LinkedIn texte seulement, YouTube vidéo MP4; TikTok est connexion/collecte, sans publication. Aucun envoi réel.
- Lot 21 : l’audit statique confirme les chemins suspension/réactivation/retrait d’adhésion protégés par permission et tenant; le propriétaire et le compte courant sont protégés, et le compte global/mappings Dolibarr ne sont pas supprimés. Les essais MySQL par profil sont bloqués.
- Lot 21 : Paramètres sépare visuellement les réglages métier partagés, préférences personnelles/interface et espace SaaS. `app_settings` et `role_permissions` sont globaux dans le schéma; une isolation par tenant nécessite décision/migration.
- Lot 21 : correction d’une faille d’action groupée : les rôles/statuts globaux de comptes multi-tenant sont désormais protégés; actions sensibles du propriétaire refusées. Ajout de `scripts/managed-user-scope-regression-check.php`, 9 assertions isolées passantes avec mappings Dolibarr inchangés.
- Kanban : aperçu limité à 82 px, titre à 14 px et date/étape à 11 px; la page projet ajoute `filemtime` à l’URL CSS pour éviter de garder l’ancienne mise en page en cache.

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
- Lot 13 : Kanban est le défaut; préférence personnelle ajoutée à Paramètres > Apparence via `user_preferences`. Le sélecteur Liste/Kanban/Galerie/Calendrier est partagé entre les pages tableau et calendrier. Les vues du tableau sont encodées dans `view`, supportent Retour/Avancer et le retour du calendrier conserve mois/vue. Une navigation des sections projet est partagée sur tableau et calendrier avec liens et permissions existants; stratégie/résultats restent sur leurs routes dédiées.
- Lot 14 : le titre du contenu et le contexte client/projet/étape/statut/responsable/échéance sont regroupés dans l’en-tête de la fiche; les actions principales sont libellées directement sans modifier leurs transitions. L’audit des capacités et rôles est dans `docs/ui-ux/lots-13-15-audit.md`.
- Lot 15 : les rappels TG datés et mensuels s’affichent sur calendrier global et calendrier publication en couleur de repère non programmé, avec provenance et consigne de confirmation. Les publications partielles/échouées ont une couleur et un état propres; la métrique de complétion par projet est filtrée sur les tâches Calendrier.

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
- `app/models/ManagedUserModel.php`, `app/views/social-publishing/destinations.php`, `app/views/settings/index.php`
- `scripts/network-adapters-regression-check.php`, `scripts/managed-user-scope-regression-check.php`
- `docs/ui-ux/fondations-et-navigation.md`, `PROJECT_CONTEXT.md`

## État actuel

Les lots 18–19, la séparation historique/Kanban et les corrections des lots 20–21 sont poussés sur `codex/strax-v3.0-refonte-ux` (`1ff8c13`, `00f3c19`, `9521efb`). Le présent ajustement Kanban est local, pas encore commit/push. La recette visuelle locale dépend de MySQL, actuellement indisponible; le changement invalide toutefois le cache navigateur via `filemtime`.

La base MySQL locale est inaccessible en écriture au processus MariaDB; l’erreur d’origine par profil ne peut pas être entièrement validée. Les écrans couvrent désormais les cas attendus sans organisation et rôle insuffisant, sous réserve de recette MySQL.

Les modes Liste, Kanban et Galerie sont ajoutés au calendrier projet et partagent le même ensemble de livrables; le mode choisi et le mois sont conservés lors du chargement d’un autre mois et au retour de la fiche contenu. Le mode Calendrier conserve le projet/mois. Il n’existe toujours pas de fil général de commentaires distinct de l’historique de validation.

Lots 16–17 : l’édition projet demande une confirmation uniquement pour les changements réels de planification; les rôles peuvent réaffecter les tâches héritées sans déplacer les dates, et les autres réglages ne relancent pas le calendrier. Le mode livraison fichiers ajoute une étape finale Livraison et remplace les tâches non commencées Publication/Collecte sans changer les dates; chaque livraison requiert une pièce jointe. La liste Projets filtre par statut et Actif est le défaut. Le calendrier expose aussi une création directe avec fichier, titre, type, date, réseau et description facultative; les étapes créatives sont closes, les validations projet restent exigées, et l’origine directe est protégée des quotas/révisions. Les migrations `20261214_001_direct_deliverables.sql` et `20261214_002_project_delivery_mode.sql` ne sont pas confirmées appliquées. L’import de ces créations directes n’est pas encore intégré.

## Problèmes rencontrés

- Les scénarios de permission, validation, refus, resoumission et conflit concurrent exigent une recette MySQL par profil.
- La base de recette est injoignable; `scripts/database_deploy.php` n’a pas pu lister les migrations et la migration `20261213_001_social_publication_uncertainty.sql` n’est pas confirmée appliquée.
- `scripts/reporting-workspace-ui-check.cjs` ne s’exécute pas : Playwright n’est pas installé dans l’environnement Node.

## Prochaine étape

Rétablir une base MySQL de recette pour les tests de publication simulés et les parcours utilisateurs multi-tenant. Définir si `app_settings`/`role_permissions` doivent rester des réglages SaaS globaux ou devenir configurables par entreprise avant migration. Aucun envoi social réel pendant les recettes.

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
- Lots 13 à 15 : lint PHP des modèles, contrôleurs, helper et vues modifiés : **PASS**; `git diff --check` : **PASS**; helper calendrier confirme les événements fixes et rappels mensuels de décembre 2026 : **PASS**. Migration et recettes MySQL/navigateur : **NON EXÉCUTÉES**, base locale indisponible.
- Gestion utilisateurs : lint PHP contrôleur/modèle/registre/vue : **PASS**; `git diff --check` : **PASS**. La recette MySQL sur les adhésions réelles reste à faire.
- Lots 16 à 23 : lint PHP des contrôleurs/vues concernés à exécuter avant livraison; aucune recette MySQL/browser réalisée pour cette tranche.
- Lots 16–17 : lint PHP des contrôleurs, services workflow, modèle calendrier, helper cadence et vue calendrier : **PASS**; `git diff --check` : **PASS**. Recette MySQL/navigateur non exécutée, MySQL local indisponible. Migration `20261214_001_direct_deliverables.sql` en attente; import Excel/CSV des contenus directs non implémenté.
- Correctif d’édition projet : lint PHP des contrôleurs, modèles, helper et vues concernés : **PASS**; `node --check` des scripts cadence/confirmation : **PASS**; `git diff --check` : **PASS**. Recette MySQL et contrôle navigateur non exécutés, car MySQL local reste indisponible.
- Mode de livraison projet et filtre de statut : lint PHP sur pipeline, modèles, contrôleurs, scopes, vues et registre : **PASS**; `git diff --check` : **PASS**. Les migrations et la recette MySQL/browser restent à faire, base locale toujours indisponible.
- Lots 18–19 : `php -l` des contrôleurs client/actifs/matrice, helper historique et vues touchées : **PASS**; `git diff --check` : **PASS**. Migration et recette MySQL/navigateur non exécutées, base locale indisponible.
- File/kanban fiabilité : lint PHP sur modèle, contrôleur et vues modifiés : **PASS**; `git diff --check` : **PASS**. Recette MySQL et navigateur non exécutée; centre Fiabilité dédié non encore développé.
- Lots 20–21 : `test-network-oauth.php` **PASS (75 assertions simulées)**; `network-adapters-regression-check.php` **PASS**; `managed-user-scope-regression-check.php` **PASS (9 assertions sur SQLite mémoire)**; lint PHP des vues, modèle, contrôleur et scripts **PASS**; `git diff --check` **PASS**. Test OAuth stockage **NON EXÉCUTÉ** (DSN MySQL isolée absente); test de publication Instagram **BLOQUÉ** au bootstrap (3306 indisponible). Aucun post réel envoyé.
- Ajustement Kanban : lint de la vue projet et `git diff --check` à effectuer avant livraison; contrôle navigateur non fait car MySQL local reste indisponible.
- Fiche contenu / Compte : la capture utilisateur confirme le chevauchement. Contrôle visuel via navigateur non abouti (outil de navigation expiré); correction CSS à recetter manuellement après rechargement.
