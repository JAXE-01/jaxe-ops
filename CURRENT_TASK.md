# Tâche actuelle

Créer les espaces d’import éditorial et de validation groupée accessibles depuis le menu latéral.

## Objectif

Permettre de télécharger le modèle ou l’export d’un calendrier, importer un classeur Excel ou CSV avec aperçu/confirmation, et traiter plusieurs validations internes ou client en une opération.

## Travail réalisé

- Ajout des routes `/import-masse` et `/validation-masse` vers le contrôleur Calendrier.
- Ajout des deux pages au menu latéral et au groupe Contenus & livrables.
- Page Import : choix projet/mois, téléchargements Excel et CSV (modèle et export), envoi Excel/CSV, aperçu des valeurs avant/après et confirmation; réutilise les validations d’accès et le flux d’import éditorial existant.
- Page Validations : liste des validations en attente, sélection groupée, décision et commentaire commun; recontrôle des droits, de l’état et des prérequis client, met à jour les tâches et synchronise le pipeline.
- Les formulaires POST héritent de la protection CSRF du contrôleur.

## Fichiers importants

- `app/core/Router.php`
- `app/controllers/CalendrierController.php`
- `app/views/layouts/main.php`
- `app/views/import-masse/index.php`
- `app/views/validation-masse/index.php`

## État actuel

Implémentation terminée et prête sur `main`. Vérification de syntaxe PHP 8.0 et `git diff --check` réussis. Pas de recette navigateur ni d’essai d’écriture MySQL effectué.

## Problèmes rencontrés

Aucun blocage détecté. Les comptes opérationnels restent limités aux tâches de leur périmètre via les méthodes de workspace existantes.

## Prochaine étape

Déployer puis réaliser une recette utilisateur de l’import et des validations en masse.

## Tests

- `C:/xampp/php/php.exe -l` sur Router, CalendrierController et les deux vues : réussi.
- `git diff --check` : réussi.
