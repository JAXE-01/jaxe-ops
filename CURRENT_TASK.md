# Tâche actuelle

Activer la connexion persistante de Jaxe Ops.

## Objectif

Conserver l’accès pendant 90 jours sur l’appareil après fermeture du navigateur.

## Travail réalisé

Cookie HttpOnly et empreinte du jeton en base. Restauration avec statut et rôles courants. Déconnexion et connexion sans option révoquent le jeton. Un changement de mot de passe empêche sa réutilisation.

## Fichiers importants

RememberLogin.php, AuthController.php, Controller.php, auth/login.php, migration 20261119_001_remember_login.sql et scripts/remember-login-regression-check.php.

## État actuel

Implémentation et recette terminées. Durée fixe de 90 jours après connexion avec mot de passe. Migration appliquée dans une base MariaDB 10.4 jetable. Redirection racine Windows corrigée dans config/config.php.

## Problèmes rencontrés

Le schéma historique nécessite les contournements d’initialisation déjà documentés pour une base vierge. Aucun problème détecté dans la migration auth_remember_tokens.

## Prochaine étape

Déployer main puis appliquer les migrations selon la procédure habituelle.

## Tests

Syntaxe PHP et régression SQLite réussies. Recette Chrome avec MariaDB réussie pour connexion avec option, cookie HttpOnly et SameSite Lax de 90 jours, nouveau contexte navigateur conservant uniquement le cookie persistant, restauration, déconnexion, rejet du jeton révoqué et connexion sans option. Base et serveurs de recette arrêtés et supprimés.
