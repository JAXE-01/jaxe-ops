# Tâche actuelle — Réglages de workflow et lots vidéo (18 décembre 2026)

## Tâche actuelle

Rendre les réglages de validation interne faciles à retrouver et compléter les lots Horizon, import mensuel, sessions de tournage groupées et profils de fichiers vidéo.

## Objectif

Conserver un pipeline lisible par contenu, offrir un seul point de travail pour l’import du mois, relier une session de tournage à plusieurs livrables et garantir que le workflow StraX publie l’export vidéo avec son.

## Travail réalisé

- La file « Mon travail » limite les tâches actives à l’horizon de 15 jours, garde les tâches du mois précédent pendant 7 jours, puis le script quotidien peut les passer en `Echouee` sans changer les tâches bloquées.
- Paramètres : navigation secondaire restaurée; les valeurs générales de validation et le responsable interne par défaut sont accessibles sous « Validation & workflow ». Les règles de chaque projet restent personnalisables.
- Import mensuel : tâche Calendrier renommée en tâche d’import éditorial, avec raccourci vers le projet et le mois concernés; les tâches individuelles Brief/Script restent générées.
- Tournage : confirmation de session multi-contenus du même projet/mois, stockage commun avec surcharge par tâche, vérification d’accès de chaque tâche et conservation de son état/métadonnées.
- Vidéo : les fichiers acceptent les rôles avec son, sans son et rush. Le Montage exige une vidéo avec son et, selon le réglage du projet, une sans son. La Publication depuis le workflow choisit uniquement l’export avec son.
- Le brief/script vidéo expose le texte final de publication. Les e-mails d’échéance restent regroupés par catégorie.

## Fichiers importants

- `app/controllers/SettingsController.php`, `app/views/settings/index.php`, `app/views/layouts/main.php`, `public/assets/sidebar.css`
- `app/controllers/CalendrierController.php`, `app/core/PipelineService.php`, `app/views/calendrier/task.php`
- `app/models/DashboardModel.php`, `app/views/mon-travail/index.php`, `app/views/home/index.php`
- `install.sql`, `database/migrations/20261218_001_expired_workflow_tasks.sql`, `database/migrations/20261218_002_monthly_import_and_filming_sessions.sql`
- `scripts/expire_monthly_work.php`, `docs/workflow/taches-video-et-validation-client.md`

## État actuel

- Modifications de code et documentation locales; aucun changement de base appliqué.
- Le studio social autonome garde son propre sélecteur de média; seuls les envois démarrés depuis la tâche Publication utilisent l’export Montage classé avec son.
- Les avis multiples, la décision finale du chargé clientèle et le digest client groupé 30 minutes après la dernière validation interne restent à implémenter.

## Problèmes rencontrés

- MySQL local sur `127.0.0.1:3306` ne répond pas; les migrations, les statistiques multi-tenant et la session groupée ne peuvent pas être testées.
- Les scripts de régression initialisés par `config.php` rencontrent aussi un refus d’accès sur `C:\xampp\tmp` pour les fichiers de session.
- Aucun envoi réel d’e-mail ni aucune publication sociale n’a été exécuté.

## Tests

- `php -l` sur contrôleurs, vues PHP et services modifiés : OK.
- `git diff --check` : OK; avertissements LF/CRLF sans erreur de whitespace.
- Tests nécessitant la configuration/MySQL : bloqués par l’indisponibilité MySQL et l’accès aux sessions XAMPP.

## Prochaine étape

1. Restaurer une base MySQL de recette et appliquer les migrations `20261218_001` et `20261218_002`.
2. Vérifier par profil et tenant les compteurs, la frontière mois +6/+7/+8 et les tâches bloquées; activer le cron uniquement après recette.
3. Tester en navigateur l’import mensuel, la confirmation de tournage groupé et les rôles de fichiers vidéo.
4. Implémenter le digest client différé idempotent; aucun post social réel pendant la recette.
