# Lot 10 — Recette et livraison

**État : partiel — 13 décembre 2026**
**Branche :** `codex/strax-v3.0-refonte-ux`

## Contrôles navigateur

Recette visuelle locale, en lecture seule, sur Accueil et Mon travail. Les largeurs ont été réglées dans le mode responsive de Chrome; la hauteur dépendait de la fenêtre disponible. Aucun formulaire d’écriture ni action de publication n’a été soumis. Les captures ne sont pas archivées : elles montrent des données clients locales.

| Viewport | Observation |
|---:|---|
| 360 px | Navigation inférieure présente, cartes empilées, navigation « Mon travail » accessible. Les descriptions de la file sont tronquées par ellipses; aucune barre horizontale visible dans l’aperçu. |
| 768 px | Cartes en deux colonnes et navigation compacte; la navigation inférieure reste affichée. |
| 1024 px | Barre latérale compacte et cartes en trois colonnes, avec la quatrième carte sur la ligne suivante. Le tableau de projets est dense à cette largeur. |
| 1440 px | Barre latérale complète; tableau de bord et panneaux d’échéances tiennent dans la vue. |
| Zoom 200 % | Contrôle visuel ponctuel après cinq incréments Chrome depuis 100 %; la navigation mobile apparaît et les actions principales restent présentes. Ce contrôle n’est pas une mesure automatisée d’overflow. |

Le bouton flottant « Installer Strax » recouvre une partie du contenu dans les vues 360, 768 et 1024 px. À 360 px, il se superpose notamment à la carte de la file de travail. À corriger ou à valider sur l’ensemble des pages.

Le contrôle clavier a montré un contour de focus visible sur le sélecteur « Mois de travail » après tabulation dans la page. Le parcours complet, y compris tous les liens, modales et états d’erreur, n’a pas été certifié : le navigateur conserve le focus dans la barre d’adresse ou les outils développeur après les changements de viewport.

## Tests exécutés

| Vérification | Résultat |
|---|---|
| `scripts/test-report-presentation.php` | PASS — formatage, liens et données manquantes. |
| `scripts/instagram-metrics-unit-check.php` | PASS — permissions, valeurs absentes/zéro et formats Instagram. Aucun envoi. |
| `scripts/network-adapters-regression-check.php` | PASS — gates LinkedIn/YouTube et collecte LinkedIn/YouTube/TikTok. Aucun envoi. |
| `scripts/validation_request_regression_check.php` | PASS — SQLite mémoire et transport mail simulé; aucun courriel réel. |
| `scripts/social_context_ui_check.cjs` | PASS — filtres client/projet, sélection obsolète et modes immédiat/programmée. |
| `scripts/reporting-workspace-ui-check.cjs` | NON EXÉCUTÉ — dépendance Node `playwright` absente. |
| `scripts/role_user_journey_check.php`, `scripts/access_ui_regression_check.php`, `scripts/dashboard_scope_regression_check.php` | BLOQUÉS — MySQL `127.0.0.1` ne répond pas; avertissement de permission sur le stockage des sessions PHP CLI. |

## Périmètre non certifié

- La recette complète direction, chef de projet, chargé de communication, création/vidéo, client interne et client externe nécessite des comptes de recette et une base MySQL joignable. L’affichage local conservé dans Chrome ne remplace pas ces scénarios; aucune capture contenant les données client n’est enregistrée.
- Les états d’erreur serveur, permissions GET/POST, conflits et actions groupées ne sont pas certifiés dans cette recette.
- Aucune publication réelle ou relance de la file n’a été déclenchée. L’état incertain reste dépendant de la migration `20261213_001_social_publication_uncertainty.sql`, dont l’application n’a pas été vérifiée.
- Les résultats ne certifient pas l’achèvement du lot 10. Reprendre la recette sur une base isolée avec données synthétiques et comptes dédiés, puis archiver des captures expurgées.
