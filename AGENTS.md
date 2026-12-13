# Règles du projet

- Application PHP MVC sur Apache et MySQL ou MariaDB. Le poste XAMPP utilise PHP 8.0. Garder les changements compatibles avec cette version.
- Les contrôleurs, modèles et vues vivent dans `app/`. Les ressources web sont dans `public/assets`, les scripts de vérification dans `scripts` et les migrations dans `database/migrations`.
- Suivre le [README](README.md) pour configurer l’instance locale. L’application PHP est exécutée directement par Apache. Sous XAMPP, utiliser `C:/xampp/php/php.exe -l chemin.php` pour vérifier la syntaxe et lancer les scripts de régression pertinents.
- Respecter les contrôles d’accès existants et la protection CSRF pour les écritures. Ne jamais versionner les secrets ou les réglages d’une instance.
- Activer les extensions PHP Zip et SimpleXML sur les instances qui proposent les échanges Excel.
- Utiliser des migrations incrémentales. Une migration déjà appliquée est immuable. Vérifier les migrations avec `php scripts/database_deploy.php` avant toute application.
- Lire `PROJECT_CONTEXT.md`, `CURRENT_TASK.md` et l’état Git avant de modifier le projet. Mettre à jour le contexte durable et l’état du chantier dans les fichiers correspondants.

## Règles UI/UX

- Avant de créer un composant, rechercher son équivalent dans `app/views/layouts/main.php`, `public/assets/style.css`, `public/assets/sidebar.css` et `public/assets/app-experience.css`. Réutiliser le CSS et le HTML existants; ne pas introduire de framework front-end.
- Utiliser les propriétés personnalisées sémantiques de `style.css` (couleurs, surfaces, bordures, états, focus, dimensions) au lieu d’ajouter une valeur isolée lorsqu’un token équivalent existe. Une nouvelle règle durable doit être documentée dans `docs/ui-ux/fondations-et-navigation.md`.
- Tout lien et contrôle doit rester utilisable au clavier avec un focus visible. Nommer les régions (`nav`, `main`, formulaires), signaler l’élément courant avec `aria-current`, relier les champs à leur libellé et annoncer les erreurs près du champ concerné.
- Les formulaires ne doivent pas utiliser le placeholder comme seul libellé. Garder visibles les consignes, les erreurs et les états de sauvegarde; préserver les valeurs saisies après une erreur.
- Concevoir d’abord pour les largeurs mobiles et conserver des zones d’action d’au moins 44 px lorsque le composant le permet. Vérifier le repli des grilles et le défilement horizontal des tableaux/calendriers dans leur conteneur dédié.
- La navigation peut prioriser les entrées selon le profil, mais ne crée ni permission ni route : filtrer selon les contrôles existants et conserver les liens hors priorité dans « Plus ».
