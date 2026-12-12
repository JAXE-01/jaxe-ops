# Tâche actuelle

Lots UX 5 et 6 — Publication et calendrier; projets, stratégie et pilotage, sur `codex/strax-v3.0-refonte-ux`.

## Objectif

Clarifier la programmation et les résultats de diffusion, rendre visibles les capacités réelles des réseaux, et mieux expliquer la provenance et le périmètre des indicateurs sans modifier les règles de publication ou le calcul des métriques.

## Travail réalisé

- Le studio précise les capacités actuelles : Facebook, Instagram, LinkedIn texte, YouTube vidéo; TikTok n’est pas activé en publication et X n’a pas d’adaptateur.
- Le mode programmé ou immédiat explicite que l’envoi intervient après approbation; le bouton d’approbation distingue l’envoi immédiat du maintien d’une programmation.
- Les cartes séparent date prévue/demande de la date réelle par destination, signalent une publication partielle et nomment l’action de reprise comme nouvelle série de tentatives.
- Le calendrier global affiche date réelle et date prévue, et explique laquelle place les contenus publiés ou à venir.
- La fiche contient un accès direct vers la stratégie/matrice du même client, projet et mois; le sélecteur de matrice existant reste disponible.
- Les rapports précisent qu’ils mêlent données collectées et saisies, que les filtres de dates s’appliquent à la date de publication, et que les vues individuelles exposent la date de collecte.

## Fichiers importants

- `app/views/social-publishing/index.php`
- `public/assets/social-publishing.css`
- `app/views/calendrier/index.php`
- `public/assets/style.css`
- `app/views/calendrier/matrix-selector.php`
- `app/views/reporting-metric/index.php`
- `PROJECT_CONTEXT.md`
- `docs/ui-ux/audit-lot-0.md`

## État actuel

Les changements sont réalisés sur la branche `codex/strax-v3.0-refonte-ux`, pas encore commités ni poussés. Les syntaxes PHP des vues concernées passent et `git diff --check` ne rapporte aucune erreur; les avertissements restants concernent la conversion CRLF de fichiers existants. Aucun appel aux réseaux sociaux, changement de publication, modification de collecte ni migration n’a été effectué. La revue visuelle navigateur et par profil reste nécessaire.

## Problèmes rencontrés

- Les permissions et comptes de recette n’ont pas été vérifiés dans le navigateur pour chaque rôle.
- La capacité TikTok d’envoi reste bloquée au niveau produit Content Posting API; ce chantier rend cette limite explicite sans activer l’envoi.
- Le hub stratégique réutilise déjà les références de matrice dans la fiche; la génération et synchronisation des idées existantes n’ont pas été refondues.

## Prochaine étape

Committer et pousser les lots 5 et 6 sur la branche dédiée, puis faire une recette navigateur du calendrier global, du studio et des rapports avec un jeu de données de test.

## Vérifications

- `C:/xampp/php/php.exe -l app/views/social-publishing/index.php` : réussi.
- `C:/xampp/php/php.exe -l app/views/calendrier/index.php` : réussi.
- `C:/xampp/php/php.exe -l app/views/calendrier/matrix-selector.php` : réussi.
- `C:/xampp/php/php.exe -l app/views/reporting-metric/index.php` : réussi.
- `git diff --check` : réussi; seuls avertissements de conversion LF/CRLF signalés.
- Pas de migration ni de test de publication exécutés.
