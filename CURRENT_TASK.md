# Tâche actuelle — Workflow de validation et vues projet (18 décembre 2026)

## Tâche actuelle

Corriger la validation interne multi-validateurs, la conservation des dates et le retour aux vues projet; rendre visibles les actions groupées de validation interne et client.

## Objectif

Configurer plusieurs validateurs CC par défaut ou par projet, notifier uniquement ces validateurs (jamais les Admin), préserver séparément date planifiée et date réelle, garder la vue sélectionnée après une modification, et rendre accessibles les actions de validation client différée.

## Travail réalisé

- La file « Mon travail » limite les tâches actives à l’horizon de 15 jours, garde les tâches du mois précédent pendant 7 jours, puis le script quotidien peut les passer en `Echouee` sans changer les tâches bloquées.
- Paramètres : navigation secondaire restaurée; les valeurs générales de validation et le responsable interne par défaut sont accessibles sous « Validation & workflow ». Les règles de chaque projet restent personnalisables.
- Import mensuel : tâche Calendrier renommée en tâche d’import éditorial, avec raccourci vers le projet et le mois concernés; les tâches individuelles Brief/Script restent générées.
- Tournage : confirmation de session multi-contenus du même projet/mois, stockage commun avec surcharge par tâche, vérification d’accès de chaque tâche et conservation de son état/métadonnées.
- Vidéo : les fichiers acceptent les rôles avec son, sans son et rush. Le Montage exige une vidéo avec son et, selon le réglage du projet, une sans son. La Publication depuis le workflow choisit uniquement l’export avec son.
- Le brief/script vidéo expose le texte final de publication. Les e-mails d’échéance restent regroupés par catégorie.
- YouTube utilise un upload reprenable par segments; la session est chiffrée en base et les durées distantes sont attachées au résultat de publication. LinkedIn reste texte seulement; TikTok reste désactivé. Aucun transport réel supplémentaire n’a été ajouté.
- Les dépôts de fichiers journalisent la durée et les octets côté serveur; le formulaire AJAX affiche le temps de transfert navigateur, serveur et total.
- Une validation interne positive ajoute ou repousse une ligne de file différée de 30 minutes. Le worker CLI envoie un digest par calendrier et par destinataire; pas de pause dans la requête Web.
- Les contacts client peuvent être autorisés séparément à valider. Le digest leur envoie un lien personnel aléatoire limité au lot de contenus et à une durée de sept jours. Les avis restent consultatifs; le chargé de clientèle tranche.
- Le lien WhatsApp est uniquement prérempli, avec consentement explicite; aucun message n’est envoyé automatiquement.
- Validation interne : les paramètres acceptent plusieurs chargés de clientèle; les Admin peuvent valider mais ne reçoivent pas de demande. Le bouton mensuel transmet les contenus prêts et exclut les décisions encore en correction. Une resoumission créative réarme la validation.
- Le calendrier global filtre et trie sur la date planifiée tout en gardant la date réelle dans son champ séparé. Les changements depuis la vue Liste/Kanban/Galerie conservent mois et vue.
- Le tableau projet expose la transmission groupée de validation interne et la préparation du digest client (e-mail différé, liens WhatsApp préremplis soumis au consentement).
- `OrganizationContext` accepte `Actif` et `Active` pour les adhésions et organisations, afin que l’équipe et l’accès agence utilisent les mêmes statuts que `TenantGuard`.

## Fichiers importants

- `app/controllers/SettingsController.php`, `app/views/settings/index.php`, `app/views/layouts/main.php`, `public/assets/sidebar.css`
- `app/controllers/CalendrierController.php`, `app/core/PipelineService.php`, `app/views/calendrier/task.php`
- `app/models/DashboardModel.php`, `app/views/mon-travail/index.php`, `app/views/home/index.php`
- `install.sql`, `database/migrations/20261218_001_expired_workflow_tasks.sql`, `database/migrations/20261218_002_monthly_import_and_filming_sessions.sql`
- `scripts/expire_monthly_work.php`, `docs/workflow/taches-video-et-validation-client.md`

## État actuel

- Correctifs PHP locaux; aucune migration nouvelle requise pour ces changements (les validateurs sont stockés dans `app_settings`). Les migrations `20261218_001` à `_003` restent requises pour les fonctionnalités de workflow associées.
- Vérification de reprise MySQL le 18 décembre : MariaDB 10.4.32 s’arrête avant démarrage car `C:\xampp\mysql\data\ibdata1` est jugé non inscriptible (`InnoDB: ... must be writable`); le port 3306 n’est pas à l’écoute. Les ACL lisibles ne montrent pas de refus explicite; aucune permission ni donnée n’a été modifiée.
- Le studio social autonome garde son propre sélecteur de média; seuls les envois démarrés depuis la tâche Publication utilisent l’export Montage classé avec son.
- Les uploads, le digest, les liens personnels et les avis ne sont pas encore vérifiés sur MySQL de recette. La délivrabilité dépend des réglages SMTP de l’instance.

## Problèmes rencontrés

- MySQL local sur `127.0.0.1:3306` ne répond pas; les migrations, les statistiques multi-tenant et la session groupée ne peuvent pas être testées.
- Les scripts de régression initialisés par `config.php` rencontrent aussi un refus d’accès sur `C:\xampp\tmp` pour les fichiers de session.
- La cause exacte des adhésions vides doit être confirmée sur MySQL : la correction prend en charge les deux valeurs de statut, mais la base locale ne répond pas.
- Les migrations et les parcours base ne peuvent pas être certifiés avant réparation du droit d’écriture de MariaDB/XAMPP ou restauration validée de la base de recette.
- Aucun envoi réel d’e-mail ni aucune publication sociale n’a été exécuté.
- La file de digest nécessite un cron toutes les cinq minutes après migration; la recette doit valider la déduplication, l’expiration, la révocation, les contacts suspendus et les erreurs SMTP incertaines.

## Tests

- `php -l` sur les contrôleurs, modèles, services, helpers et vues modifiés : OK.
- `git diff --check` : OK; avertissements LF/CRLF sans erreur de whitespace.
- Tests nécessitant la configuration/MySQL : bloqués par l’indisponibilité MySQL et l’accès aux sessions XAMPP.

## Prochaine étape

1. Restaurer MySQL de recette et appliquer les migrations `20261218_001`, `_002` et `_003`.
2. Vérifier par profil les validateurs, les statuts d’organisation, les dates planifiées/réelles, le digest e-mail et les URL WhatsApp avec transport simulé.
3. Confirmer que les formulaires gardent la vue projet après édition et que les demandes non valides sont réarmées uniquement après resoumission.
4. Recetter la reprise YouTube et les avis client; ne pas envoyer de publication réelle pendant la recette.
