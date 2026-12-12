# Tâche actuelle

Corrections UX 1 et 2 issues de la revue lot 0, sur `codex/strax-v3.0-refonte-ux`.

## Objectif

Corriger la déconnexion mobile GET refusée par le serveur et le bouton d’envoi en validation interne comprimé sur téléphone; conserver l’audit lot 0 et pousser les changements sur une branche dédiée.

## Travail réalisé

- Lu les règles du dépôt, le contexte, l’état courant, les fichiers de routes, vues, contrôleurs, permissions, rôles, services et scripts de régression pertinents.
- Cartographié les principaux parcours, les rôles et périmètres, les écarts P0/P1/P2 et les vérifications à compléter dans une instance authentifiée.
- Ajouté `docs/ui-ux/audit-lot-0.md` comme livrable de continuité, avec résultats code et navigateur.
- Vérifié en lecture seule l’accueil, le calendrier projet, la fiche, l’import, les validations, la publication et une tâche sur production, avec le profil Agency Owner en desktop et à 390 × 844 px.
- Confirmé le GET non autorisé sur la déconnexion mobile, un défaut de largeur sur l’action de tâche mobile et un échec Instagram réel dans la file.
- Constaté un écart de libellé entre la copie locale du studio et l’instance déployée; restauré la session du navigateur sans changement de données.
- Confirmé que les recommandations permanentes du document joint ne sont pas encore fusionnées dans `AGENTS.md`; elles devront être adaptées à Jaxe Ops lors du lot fondations.
- Créé la branche `codex/strax-v3.0-refonte-ux` à partir de `main`.
- Remplacé l’action Sortie du menu mobile par un formulaire POST, protégé automatiquement par le jeton CSRF du layout.
- Ajouté une disposition mobile verticale au bloc de transmission en validation; le formulaire et le bouton s’étendent à 100 % et la cible tactile mesure au moins 44 px.

## Fichiers importants

- `docs/ui-ux/audit-lot-0.md`
- `app/views/layouts/main.php`
- `app/views/calendrier/contenu.php`
- `app/views/calendrier/task.php`
- `app/views/import-masse/index.php`
- `app/views/validation-masse/index.php`
- `app/views/social-publishing/index.php`
- `app/models/PermissionModel.php`
- `app/helpers/UserScope.php`
- `app/core/AgencyAccessPolicy.php`
- `public/assets/project-calendar-compact.css`
- `public/assets/style.css`

## État actuel

Les deux défauts UX confirmés sont corrigés et poussés sur `origin/codex/strax-v3.0-refonte-ux` dans le commit `5f05281`. Le reste de l’audit est conservé comme référence. Les profils spécialisés restent non vérifiés en navigateur faute de comptes; l’échec Instagram et la divergence de version du studio sont hors de ces deux corrections.

## Problèmes rencontrés

- Pas de comptes de recette pour CC, CM, Designer/Vidéaste, Clientèle ou client externe.
- Les corrections n’ont pas encore été contrôlées dans un navigateur local/recette après modification.
- Le studio en production diffère au moins sur un libellé de la copie locale; synchronisation à vérifier avant modification de ce module.
- L’échec Instagram constaté reste à traiter dans un chantier publication séparé.

## Prochaine étape

Déployer cette branche dans un environnement de recette et refaire la vérification mobile de la sortie et du bouton de transmission. Traiter séparément l’échec Instagram; poursuivre ensuite le lot 1 UX après validation de cette livraison.

## Tests

- Navigation visuelle en production : Accueil, projet, fiche contenu, import, validation groupée, publication et tâche; Agency Owner uniquement.
- Viewport mobile 390 × 844 : fiche sans débordement horizontal mesuré; tâche avec largeur de document de 400 px et viewport de 390 px.
- GET mobile `/logout` : réponse « Méthode non autorisée » confirmée.
- Une cible Instagram de la file en échec réel : erreur de type média `9004/2207052`; aucune relance effectuée.
- `C:/xampp/php/php.exe -l app/views/layouts/main.php` : réussi.
- `C:/xampp/php/php.exe -l app/views/calendrier/task.php` : réussi.
- `git diff --check` : réussi; seuls avertissements CRLF attendus sur les fichiers de contexte.
