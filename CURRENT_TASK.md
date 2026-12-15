# Tâche actuelle

## Objectif

Corriger le refus d’accès observé en production sur l’aperçu d’import éditorial des livrables 667–670 (projet 12, calendrier décembre 2026).

## Travail réalisé

- Correctif d’import éditorial poussé sur `codex/strax-v3.0-refonte-ux`, commit `8233d7e`.
- Lot 21 : test isolé de portée utilisateur exécuté (9 assertions OK); matrice des niveaux de compte, adhésion, Dolibarr et réglages documentée. La recette MySQL multi-tenant reste bloquée : aucun service n’écoute sur 3306; une copie isolée lancée sur 3307 n’a pas chargé les tables système MariaDB. Le datadir original n’a pas été démarré ni modifié; la copie temporaire a été arrêtée et supprimée.
- Lot 22 : parcours de tâche de configuration des cibles et politique de relances documentés. SMTP existe; aucun transport Slack/SMS/WhatsApp opérationnel trouvé. Aucun rappel automatique ni envoi réel ajouté.
- Lot 23 : catalogue d’import ajouté à `/import-masse`. Seul l’import éditorial est activé; les autres familles sont affichées comme à préparer avec leur dépendance, sans route d’import trompeuse.
- La capture de production montre `[Permissions]` pour chaque livrable. Cause probable confirmée dans le code : `AgencyAccessPolicy` a besoin du tenant/organisation client sur le workspace, mais `getDeliverableWorkspace()` ne sélectionnait pas ces colonnes. Ajout local de ces métadonnées pour rendre le contrôle tenant/grant cohérent avec celui du projet.

## Fichiers importants

- `app/views/import-masse/index.php`
- `public/assets/editorial-import.css`
- `docs/ui-ux/lots-21-23-conception.md`
- `docs/ui-ux/roadmap-v3.md`
- `docs/ui-ux/lots-16-23-audit.md`

## État et limites

- Le catalogue et la documentation lots 21–23 sont poussés dans le commit `401bacf`.
- Le correctif de métadonnées du workspace pour le contrôle d’accès est local et non poussé.
- La recette MySQL des comptes, adhésions et migrations contacts/cibles reste bloquée : `127.0.0.1:3306` ne répond pas dans l’environnement.
- Le centre d’import est un catalogue/routage UX, pas encore un moteur multi-domaines. Les familles Client/Contact, Cibles, Matrices/Idées, Projets et Médias restent désactivées.
- Le Lot 22 est au stade conception; tâche, schéma, cron et transport simulé restent à développer après décision des champs/règles et disponibilité MySQL.

## Prochaine étape

Vérifier la syntaxe et le diff, puis confirmer en recette que l’import du calendrier 79 voit le tenant/organisation de chaque livrable. Si les erreurs persistent, contrôler le grant `content` du client externe; ne pas remplacer ce contrôle par un accès général fondé sur `projects`.

## Tests

- `C:/xampp/php/php.exe scripts/managed-user-scope-regression-check.php` : **OK, 9 assertions sur SQLite mémoire; aucune donnée applicative touchée**.
- Tentative MySQL isolée : le service original était arrêté; la copie de données a échoué au chargement des tables `mysql.plugin`/`mysql.servers`; processus isolé arrêté, copie supprimée. Données d’origine intactes.
- `git diff --check` : **OK**, avertissements Git LF/CRLF seulement.
- Recette MySQL et navigateur : **non effectuées**.
