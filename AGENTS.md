# Règles du projet

- Application PHP MVC sur Apache et MySQL ou MariaDB. Le poste XAMPP utilise PHP 8.0. Garder les changements compatibles avec cette version.
- Les contrôleurs, modèles et vues vivent dans `app/`. Les ressources web sont dans `public/assets`, les scripts de vérification dans `scripts` et les migrations dans `database/migrations`.
- Suivre le [README](README.md) pour configurer l’instance locale. L’application PHP est exécutée directement par Apache. Sous XAMPP, utiliser `C:/xampp/php/php.exe -l chemin.php` pour vérifier la syntaxe et lancer les scripts de régression pertinents.
- Respecter les contrôles d’accès existants et la protection CSRF pour les écritures. Ne jamais versionner les secrets ou les réglages d’une instance.
- Activer les extensions PHP Zip et SimpleXML sur les instances qui proposent les échanges Excel.
- Utiliser des migrations incrémentales. Une migration déjà appliquée est immuable. Vérifier les migrations avec `php scripts/database_deploy.php` avant toute application.
- Lire `PROJECT_CONTEXT.md`, `CURRENT_TASK.md` et l’état Git avant de modifier le projet. Mettre à jour le contexte durable et l’état du chantier dans les fichiers correspondants.
