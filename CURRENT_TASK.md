# Tâche actuelle

Lots Analyse 1 à 6 : statistiques individuelles, tendances par client, repères multi-clients et pistes d’expérimentation.

## Objectif

Livrer une première boucle analytique qui permet d’observer les publications individuellement, de comparer des cohortes à âge égal et de transformer les tendances en hypothèses à vérifier.

## Travail réalisé

- Les lots Analyse 1 et 2 sont sur la branche `codex/strax-v3.0-refonte-ux`, commit `a2bf446 Add publication status analytics and daily trends`.
- Les lots 3 à 5 ajoutent au reporting la sélection du KPI et de la fenêtre J+7/J+30, avec un relevé comparable à ±1 jour.
- Les comparaisons client couvrent format, réseau, jour, heure réelle connue, mois et objectif. Les tableaux affichent médiane, moyenne et taille d’échantillon.
- Les repères transversaux n’exposent aucun client et segmentent par réseau. Un groupe est masqué s’il n’a pas au moins 10 publications issues d’au moins 3 clients.
- Le filtrage client couvre maintenant les métriques rattachées aux publications sociales, campagnes, projets ou comptes de destination.
- Le calcul se limite aux 5 000 relevés les plus récents du périmètre filtré; cette limite est signalée dans l’interface.
- Le lot 6 affiche jusqu’à trois pistes client et multi-clients si un segment dépasse d’au moins 20 % la médiane de référence de son réseau, avec effectif et proposition de test à âge égal.
- Les recommandations sont explicitement présentées comme des hypothèses exploratoires; aucune conclusion causale ni score universel n’est produit.
- La feuille de route et le contexte projet sont synchronisés.

## Fichiers importants

- `app/models/ReportingMetricModel.php`
- `app/controllers/ReportingMetricController.php`
- `app/views/reporting-metric/index.php`
- `docs/ui-ux/roadmap-v3.md`
- `docs/analytics-connectors-roadmap.md`
- `PROJECT_CONTEXT.md`

## État actuel

Les lots 3 à 5 sont poussés sur `codex/strax-v3.0-refonte-ux`, commit `7a9f801 Add client and cross-client publication patterns`, après le commit `a2bf446` des lots 1–2. Le lot 6 est poussé en `567f633 Add exploratory publication recommendations`. Aucun schéma ou migration de base n’a été ajouté.

## Problèmes rencontrés

La recette des requêtes sur MySQL et le rendu dans le navigateur ne sont pas encore réalisés. Les repères analytiques sont calculés sur les 5 000 relevés les plus récents; les périmètres plus volumineux peuvent nécessiter une agrégation SQL dédiée.

## Prochaine étape

Effectuer une recette MySQL et navigateur avec plusieurs clients et profils autorisés. Contrôler fenêtres J+7/J+30, groupes sous-seuil et hypothèses de recommandation; aucun post réel.

## Tests et vérifications

- `php -l` sur le modèle, le contrôleur et la vue : **PASS** après le lot 6.
- `git diff --check` : **PASS** (avertissements de conversion LF/CRLF uniquement).
- MySQL et navigateur : **NON RECETTÉS**.
- Aucun envoi de publication réelle effectué.
