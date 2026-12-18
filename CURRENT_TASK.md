# Tâche actuelle — Paramètres et validations projet (18 décembre 2026)

## Objectif

Clarifier les réglages de validation : responsable interne configurable, règles interne/client au niveau projet avec valeurs par défaut dépendant du type d’organisation, navigation des sous-sections Paramètres, audit UX documenté. Pousser les changements sur `codex/strax-v3.0-refonte-ux`.

## Travail réalisé

- Agence hérite des validations interne et client; ClientCompany hérite de la validation interne uniquement. Les projets peuvent personnaliser leurs deux règles; le réglage de validation du brief reste distinct.
- Responsable interne par défaut et surcharge projet ajoutés. Sélection limitée aux comptes Admin/CC actifs de l’entreprise et refus d’adresse e-mail syntaxiquement invalide.
- Les tâches de validation interne héritées sont réassignées lors d’un changement de rôle/responsable, sans synchronisation du calendrier ni modification des états/dates. Les affectations manuelles restent préservées selon le mécanisme existant.
- Sous-menus de Paramètres ajoutés à la barre latérale desktop et au menu mobile « Plus ». Menu secondaire redondant supprimé de l’écran Paramètres.
- Audit détaillé ajouté dans `docs/ui-ux/audit-parametres-2026-12-18.md`; règle de navigation ajoutée à `docs/ui-ux/fondations-et-navigation.md` et contexte projet actualisé.

## Fichiers importants

- `app/core/ValidationPolicy.php`
- `app/core/PipelineService.php`
- `app/models/ProjectModel.php`
- `app/controllers/ProjetController.php`
- `app/controllers/SettingsController.php`
- `app/views/crud/validation-policy.php`
- `app/views/settings/validation-policy.php`
- `app/views/settings/index.php`
- `app/views/layouts/main.php`
- `public/assets/sidebar.css`
- `docs/ui-ux/audit-parametres-2026-12-18.md`

## État actuel

- Contrôles d’accès, CSRF et isolation tenant conservés; aucun schéma SQL modifié.
- Les préférences historiques de validation globale interne/client sont ignorées pour les nouveaux snapshots; les contenus dont la règle est déjà enregistrée conservent leurs décisions.
- Le workflow a un seul champ responsable (`auteur_id`) par tâche de validation. Un quorum multi-approbateur n’est pas représenté par le modèle actuel.
- Les étapes et dépendances de pipeline sont majoritairement codées dans `PipelineService`; seules quelques options comme le second export vidéo sont paramétrables. L’audit recommande une matrice versionnée avant d’ouvrir leur configuration.
- Le code SMTP a refusé un destinataire avec HTTP 550 dans la capture. Le formulaire empêche désormais les adresses mal formées, mais le refus du serveur distant requiert la vérification de l’adresse et des logs SMTP hébergeur.

## Problèmes et limites

- MySQL sur `127.0.0.1:3306` est indisponible. Le script existant `scripts/validation_policy_regression_check.php` n’a pas pu démarrer après plusieurs tentatives de connexion; aucune donnée n’a été modifiée.
- Pas de recette authentifiée navigateur par profil dans cette tâche. Aucun envoi de courriel ou publication n’a été déclenché.

## Tests et contrôles

- Lint PHP des fichiers modifiés : **OK**.
- `git diff --check` : **OK**.
- Régression validation MySQL : **bloquée**, serveur local injoignable.

## Prochaine étape

Appliquer la recette MySQL isolée des valeurs Agency/ClientCompany, des overrides projet et de la réaffectation des validateurs; vérifier ensuite le destinataire et le code 550 côté SMTP hébergeur. Puis faire une revue visuelle desktop/mobile de la barre latérale Paramètres.
