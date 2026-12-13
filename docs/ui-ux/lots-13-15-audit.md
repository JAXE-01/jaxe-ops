# Audit des lots UX 13 à 15

Date : 13 décembre 2026 · Branche : `codex/strax-v3.0-refonte-ux`

## Lot 13 — Espace projet et préférences de vue

| Élément | État observé avant lot | Route / état | Permission observée |
|---|---|---|---|
| Vue d’ensemble et contenus | Même fiche projet; contenus sous Liste/Kanban/Galerie | `/calendrier/projet/{id}?month=…&view=…` | `calendar.view`; contenu limité par `UserScope` et grants |
| Préférence de vue | Absente; Liste par défaut | — | — |
| Historique navigateur | Le sélecteur modifiait l’URL avec `replaceState`; Retour/Avancer ne restaurait pas la vue | query `view` | — |
| Calendrier publication | Route dédiée, vues Mois/Semaine/Liste, chrome applicatif commun | `/calendrier/publicationCalendar/{id}?month=…&view=…` | `calendar.view` |
| Stratégie | Ouvre la matrice avec contexte client/projet/mois | `/matrix?...` | `content.view` |
| Résultats | Ouvre les rapports filtrés par projet | `/reporting-metric?project_id=…` | `reporting.view` |
| Sections projet | Navigation commune vers les sections; Stratégie, Calendrier et Résultats sont toujours des routes dédiées, pas des panneaux embarqués dans la même page | URLs partageables | Contrôles de permission existants |

Changements réalisés : Kanban devient le défaut; Paramètres > Apparence enregistre le défaut individuel en base. Liste/Kanban/Galerie/Calendrier sont visibles depuis le tableau et le calendrier de publication. `view` reste dans l’URL; les sélections Liste/Kanban/Galerie utilisent l’historique navigateur et le gestionnaire `popstate`. Le retour depuis le calendrier conserve le mois et la vue du tableau. La préférence utilise `user_preferences` (migration `20261213_002_user_preferences.sql`).

Limite : une vraie intégration de la matrice Stratégie et des rapports Résultats comme panneaux dans la fiche projet demanderait d’extraire leurs vues et services. Elles gardent ici leurs routes dédiées, leurs filtres et permissions. Aucun chargement HTML arbitraire n’est injecté dans la page.

## Lot 14 — Matrice de la fiche de tâche

| Étape | Capacité contrôlée à l’ouverture/écriture | Rôles usuels de réaffectation | Prérequis métier visible |
|---|---|---|---|
| Brief / Script / Production / Tournage / Montage | `content` + accès au type de tâche et au projet | Admin, CC, Createur/Designer ou Cadreur/Videaste selon l’étape | Brief complet puis statut validé; médias attendus; stockage des rushes pour Tournage |
| Validation interne / client | `validation` | Admin/CC; Clientele pour validation client | Décision explicite et commentaire si correction |
| Publication | `publishing` | Admin/CC/CM | Réseau, date/heure ou mode immédiat; état par destination |
| Collecte KPI | `analytics` | Admin/CC/CM | Mesure réellement disponible, source et date de collecte |
| Calendrier / Stratégie | `content` ou capability projet selon l’étape | Admin/CC et rôles créatifs/configurés | Brouillon possible; validation finale explicite |

Le contrôleur applique `AgencyAccessPolicy::assertRecordCapability` en lecture/écriture, limite les tâches opérationnelles assignées via `UserScope`, et vérifie les transitions métier côté serveur. Les gestionnaires d’actions globales sont Admin, CC, permission `calendar.manage`, ou responsable équipe. Le titre de l’en-tête reprend le contenu; l’en-tête expose client, projet, étape, statut, responsable et échéance. Les libellés d’action ont été raccourcis sans changer les transitions.

Matrice de test restante : propriétaire de tâche, non assigné, profil création, vidéo, client interne et client externe; statuts À faire, En cours, attente de validation, bloquée, terminée, correction demandée et destination partiellement publiée. Elle exige des comptes et données MySQL de recette.

## Lot 15 — Calendrier, indicateurs et événements

### Définitions vérifiées dans le code

| Indicateur global | Périmètre et formule constatés |
|---|---|
| Plans mensuels | Plans accessibles tous mois confondus, `COUNT(DISTINCT pm.id)` |
| Calendriers terminés / total | Tâches dont `type_tache='Calendrier'`, statut Terminee / toutes les tâches Calendrier |
| Taux de complétion | Calendriers terminés ÷ tâches Calendrier; 0 % si aucun dénominateur |
| Invalides | Tâches Calendrier au statut Annulee |
| Retard moyen | Moyenne en jours des tâches actives de tous types dont l’échéance est passée |
| Validation client au premier passage | Décision chronologiquement première par tâche; décisions Valide ÷ premières décisions |
| Ratio mensuel d’invalidation | Décisions Non valide ÷ décisions, par mois, six derniers mois |

Le résumé par projet utilisait auparavant toutes les tâches pour un taux appelé « complétion calendrier ». La jointure est maintenant limitée aux tâches `Calendrier`. La réconciliation avec les lignes réelles de la base reste à faire dès que MySQL est accessible.

Le calendrier global et le calendrier de publication distinguent maintenant : repère éditorial Togo non programmé (ambre), publication planifiée (bleu existant), publication confirmée (vert existant). Une publication partielle ou avec une destination échouée a son état ambre propre et son compte de destinations publiées/total; elle n’est plus présentée comme entièrement publiée. Une date de publication confirmée continue de remplacer la date de planification pour le placement du contenu, tandis que les deux dates restent visibles dans le détail.

Les rappels fixes et mensuels sont datés du pays `TG`, portent leur source interne et sont marqués comme repères à confirmer. Les événements mobiles sans date fiable restent des rappels de mois. Ils ne créent pas de publication ni de programmation. La date du 27 avril est confirmée comme fériée en 2026 dans l’annonce officielle togolaise; les prochaines années et événements mobiles doivent être confirmés avant de traiter un repère comme une date officielle.

## Limites de recette

- MySQL local indisponible : le lancement MariaDB échoue en écriture sur `C:\xampp\mysql\data\ibdata1` et `aria_log_control`; aucun test de requête, migration ou données de recette n’a pu être fait.
- Pas de recette navigateur cette passe; les chemins responsive/clavier sont à vérifier avec une base et des comptes de test.
- Migration ajoutée mais non appliquée. Jusqu’à son application, le défaut Kanban est utilisé et les préférences personnelles ne sont pas persistées.
- Aucune publication réelle déclenchée.
