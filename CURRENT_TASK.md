# Tâche actuelle

## Objectif

Réaliser les Lots UX 24 à 27 : mettre en place le centre d’aide et de demandes, cadrer la GRC et l’administration SaaS, et exécuter la recette finale possible.

## Travail réalisé

- Centre d’aide `/support` : création de demandes question/blocage/bug/suggestion, urgence, description, page courante, pièces jointes et suivi d’état.
- Visibilité tenant : demandeur et responsables Owner/Admin, avec isolation tenant dans les requêtes.
- File SaaS pour les comptes Admin d’une organisation Platform : changement de statut, attribution à soi, réponses publiques et notes internes consignées dans le fil.
- Pièces jointes privées hors webroot; restriction PNG/JPEG/PDF/TXT, 10 Mo, accès authentifié et chemins vérifiés.
- Rétention prévue à 12 mois après clôture; script `scripts/maintain_support_tickets.php` en simulation par défaut et option `--apply`.
- Migration `database/migrations/20261215_001_support_center.sql` avec relations tenant/ticket/message cohérentes.
- Conception GRC et espace SaaS/administration dans `docs/ui-ux/lots-24-27-conception-et-recette.md`; roadmap et contexte projet actualisés.
- Aucun courriel, SMS, WhatsApp, message Slack ou post social envoyé.

## Fichiers importants

- `app/controllers/SupportController.php`
- `app/models/SupportTicketModel.php`
- `app/controllers/PlatformController.php`
- `app/views/support/` et `app/views/platform/ticket.php`
- `database/migrations/20261215_001_support_center.sql`
- `scripts/maintain_support_tickets.php`
- `docs/ui-ux/lots-24-27-conception-et-recette.md`
- `docs/ui-ux/roadmap-v3.md`
- `PROJECT_CONTEXT.md`

## État actuel

- Lot 24 codé localement mais non activable avant application de la migration et recette MySQL.
- Lot 25 au stade conception; timeline GRC et connecteurs sortants restent à implémenter.
- Lot 26 partiel : file support sécurisée et périmètre conçu; gestion des plans, quotas, usage, audit SaaS et accès temporaire restent à faire. L’ancien helper de compatibilité `isPlatformAdmin` ne doit pas être utilisé pour ces nouvelles opérations.
- Lot 27 partiel : lint et vérification Git effectués; recette multi-tenant, navigateur et profils non terminée.

## Problèmes rencontrés

- MySQL local sur 127.0.0.1:3306 était indisponible lors des vérifications précédentes. La migration n’a pas été appliquée.
- Pas de comptes synthétiques couvrant tous les profils; le contrôle d’interface en navigateur n’a pas été fait.
- L’implémentation du support n’a pas été poussée et aucun test par navigateur n’a été exécuté.

## Prochaine étape

Rétablir une base MySQL de recette isolée, appliquer la migration, vérifier les permissions et fichiers entre deux tenants, puis faire la recette responsive/clavier par profils. Ensuite compléter les fonctions GRC et administration SaaS dédiées avant la recette finale.

## Mise à jour — Audit UX écran par écran (17 décembre 2026)

- Audit consigné dans `docs/ui-ux/audit-ecran-par-ecran-2026-12-17.md`.
- Accueil public et formulaire de connexion rechargés dans le navigateur local; ils s’ouvrent.
- Les pages authentifiées ont été inventoriées et examinées dans les vues/contrôleurs. Leur rendu navigateur multi-profils, les points de rupture responsive et les erreurs/états vides restent à confirmer avec des comptes de recette.
- Priorités ressorties : message d’accès refusé dans l’import (livrables 667–670 selon la capture), superposition de l’en-tête à revalider, sections projet qui naviguent entre routes, tâches bloquées sans lien vers leur prérequis, densité du Kanban et répertoire client.
- Aucun changement métier ni publication n’a été effectué pendant l’audit.

## Mise à jour — Correctifs ciblés de l’audit (17 décembre 2026)

- L’en-tête compact de la fiche contenu reste dans le flux normal : retrait du sticky qui pouvait recouvrir les onglets et la première section.
- Les tâches bloquées dans Mon travail ont une action « Voir le blocage » vers leur fiche accessible, où le parent et le contexte sont visibles.
- Les vignettes Kanban sont plafonnées à 58 px pour réduire leur poids visuel.
- Les refus d’import liés au partage inter-organisation indiquent maintenant que le droit « contenus » doit être autorisé; les contrôles d’accès ne sont pas contournés.
- Relecture de l’audit : la vue CRUD client active dispose déjà d’une recherche et affiche le logo ou l’icône de type; la légende des calendriers est déjà présente. La vue legacy `clients/list.php` ne doit pas être prise pour la vue active.
- Restent à traiter : navigation intégrée des sections projet, simplification détaillée des tâches, validation des indicateurs, parcours par réseau et recette visuelle connectée multi-profils.
- Ces correctifs n’ont pas encore reçu de recette navigateur authentifiée.

## Tests

- Lint PHP des contrôleurs, modèle, vues, layout et script de maintenance : **OK**.
- `git diff --check` : **OK**.
- MySQL/migration : **non exécuté** (serveur local indisponible lors des contrôles précédents).
- Browser 360/768/1024/1440, zoom 200 %, clavier et multi-profils : **non exécutés**.
- Envois externes et publication sociale : **aucun**.
