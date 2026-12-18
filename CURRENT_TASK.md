# Tâche actuelle — Réglages de workflow et lots vidéo (18 décembre 2026)

## Tâche actuelle

Compléter les lots de publication, validation client différée, avis de contacts et communications e-mail/WhatsApp.

## Objectif

Mesurer les uploads, permettre la reprise YouTube, regrouper les demandes d’avis client 30 minutes après la dernière validation interne et garantir des retours attribués aux contacts autorisés, sans leur céder la décision finale.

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

## Fichiers importants

- `app/controllers/SettingsController.php`, `app/views/settings/index.php`, `app/views/layouts/main.php`, `public/assets/sidebar.css`
- `app/controllers/CalendrierController.php`, `app/core/PipelineService.php`, `app/views/calendrier/task.php`
- `app/models/DashboardModel.php`, `app/views/mon-travail/index.php`, `app/views/home/index.php`
- `install.sql`, `database/migrations/20261218_001_expired_workflow_tasks.sql`, `database/migrations/20261218_002_monthly_import_and_filming_sessions.sql`
- `scripts/expire_monthly_work.php`, `docs/workflow/taches-video-et-validation-client.md`

## État actuel

- Modifications de code et documentation locales; aucune migration appliquée.
- Le studio social autonome garde son propre sélecteur de média; seuls les envois démarrés depuis la tâche Publication utilisent l’export Montage classé avec son.
- Les uploads, le digest, les liens personnels et les avis ne sont pas encore vérifiés sur MySQL de recette. La délivrabilité dépend des réglages SMTP de l’instance.

## Problèmes rencontrés

- MySQL local sur `127.0.0.1:3306` ne répond pas; les migrations, les statistiques multi-tenant et la session groupée ne peuvent pas être testées.
- Les scripts de régression initialisés par `config.php` rencontrent aussi un refus d’accès sur `C:\xampp\tmp` pour les fichiers de session.
- Aucun envoi réel d’e-mail ni aucune publication sociale n’a été exécuté.
- La file de digest nécessite un cron toutes les cinq minutes après migration; la recette doit valider la déduplication, l’expiration, la révocation, les contacts suspendus et les erreurs SMTP incertaines.

## Tests

- `php -l` sur contrôleurs, vues PHP et services modifiés : OK.
- `git diff --check` : OK; avertissements LF/CRLF sans erreur de whitespace.
- Tests nécessitant la configuration/MySQL : bloqués par l’indisponibilité MySQL et l’accès aux sessions XAMPP.

## Prochaine étape

1. Restaurer une base MySQL de recette et appliquer les migrations `20261218_001`, `20261218_002` et `20261218_003`.
2. Vérifier par profil et tenant les compteurs, la frontière mois +6/+7/+8 et les tâches bloquées; activer les crons seulement après recette.
3. Tester en navigateur l’import mensuel, le tournage groupé, les profils vidéo, l’upload YouTube reprenable et l’affichage des avis client.
4. Recetter le worker et les e-mails avec transport simulé, puis configurer les vraies notifications seulement sur une instance approuvée. Ne pas envoyer de publication réelle pendant la recette.
