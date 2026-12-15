# Tâche actuelle

Lots Analyse 1 et 2 : état de publication Kanban/calendrier et courbes de statistiques individuelles par publication.

## Objectif

Après une publication confirmée, rendre les relevés quotidiens consultables depuis le Kanban et le calendrier, avec une courbe sélectionnable par destination et indicateur. Distinguer clairement les contenus programmés, partiellement publiés, en échec et publiés.

## Travail réalisé

- Le Kanban de publication contient les étapes « Programmé », « Publication » pour les cas partiels/à reprendre, puis « Publié » en dernière étape. Le mode livraison de fichiers garde ses colonnes propres.
- Les contenus publiés affichent une action statistiques, conditionnée par le droit `reporting.view`; elle ouvre une fenêtre avec la destination, le KPI, les dernières valeurs et une courbe SVG en valeur cumulée ou en variation depuis le relevé précédent.
- La fenêtre est accessible depuis les cartes Kanban et les éléments publiés du calendrier (vues liste et jour). Le calendrier différencie les journées programmées et publiées.
- L’endpoint vérifie le droit analytics, le tenant et le grant organisationnel, et ne renvoie que les relevés à partir de la date de publication.
- Le collecteur quotidien ignore les destinations déjà relevées le jour même et traite en priorité les publications dont la dernière tentative est la plus ancienne. Les échecs sont journalisés pour éviter qu’un contenu en erreur monopolise le début de chaque lot.

## Fichiers importants

- `app/models/CalendrierModel.php`, `app/views/calendrier/projet_board.php`
- `app/controllers/ReportingMetricController.php`, `app/models/ReportingMetricModel.php`
- `app/helpers/SocialMetricsCollectorService.php`
- `app/views/calendrier/publication-calendar.php`, `app/views/calendrier/publication-stats-modal.php`
- `public/assets/publication-analytics.css`, `public/assets/publication-analytics.js`, `public/assets/project-calendar-compact.css`

## État actuel

Les changements sont locaux sur `codex/strax-v3.0-refonte-ux` et ne sont pas commités. Le script de collecte existant prend les destinations publiées par lots; il garde un seul relevé API par publication/réseau/jour. La présentation considère les snapshots disponibles et ne transforme pas une donnée absente en zéro.

## Problèmes rencontrés

La recette MySQL et le contrôle visuel navigateur ne sont pas disponibles dans cet environnement à ce stade. Il faut confirmer les résultats du nouveau endpoint et les migrations sociales sur une base de recette. Aucun envoi social réel n’a été déclenché.

## Prochaine étape

Vérifier l’état du service MySQL local, puis recetter les statuts multi-destinations, les permissions analytics et la courbe dans le Kanban et le calendrier. Contrôler qu’une exécution répétée du cron ne crée pas plusieurs relevés le même jour.

## Tests et vérifications

- PHP lint des modèles, contrôleur et vues modifiés : **PASS**.
- `node --check public/assets/publication-analytics.js` : **PASS**.
- `git diff --check` : **PASS** (avertissements LF/CRLF sans erreur).
- MySQL, navigateur et connecteurs sociaux : **NON RECETTÉS**; aucun post réel envoyé.
