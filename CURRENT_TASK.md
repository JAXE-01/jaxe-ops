# Tâche actuelle

Échange groupé des fiches contenu et des briefs ou scripts, puis vérification du workflow de publication.

## Objectif

Remplir les textes éditoriaux en lot depuis un fichier modèle exploitable par une IA et conserver la mise en forme des descriptifs dans l’application.

## Travail réalisé

- Depuis une fiche contenu, téléchargement du modèle et export des textes du mois en Excel ou CSV. Le classeur contient les onglets « Contenus » et « Briefs et Scripts ».
- Le chargement affiche les champs modifiés et les erreurs. L’écriture est transactionnelle après confirmation. Une cellule vide conserve le champ et `[EFFACER]` l’efface.
- Le descriptif conserve les tabulations et le gras. Excel utilise le gras natif dans la cellule à l’export et le CSV utilise `**texte**`. Les légendes transmises aux réseaux sont en texte brut.
- Instagram conserve son conteneur et attend qu’il soit prêt avant publication. L’envoi immédiat et les reprises utilisent l’horloge SQL. La tâche planifiée reste ouverte jusqu’à la confirmation des destinations de l’envoi.
- L’écran Comptes sociaux permet de préparer et d’autoriser LinkedIn et TikTok. Une autorisation de profil peut aboutir si les permissions complémentaires sont refusées. Le parcours réel requiert la configuration et le consentement du compte.

## Fichiers importants

- `app/controllers/CalendrierController.php` et `app/views/calendrier/contenu.php` pour l’aperçu et la confirmation.
- `app/helpers/EditorialSpreadsheet.php` pour la lecture et l’écriture Excel et CSV.
- `app/helpers/EditorialDescription.php` et `app/views/calendrier/task.php` pour les descriptifs.
- `app/models/SocialPublishingModel.php` pour la synchronisation des légendes planifiées.
- `app/helpers/SocialPublisherService.php` pour la file de publication et `docs/META_PUBLICATION_RUNBOOK.md` pour la configuration des réseaux.

## État actuel

Les changements sont locaux. Les imports ont été vérifiés par HTTP sur une MariaDB 10.4 jetable. Les transitions Instagram ont été vérifiées sur cette base avec une API simulée. Les portails réels n’ont reçu aucun envoi de test.

## Problèmes rencontrés

- Aucun identifiant OAuth LinkedIn ni TikTok n’est configuré localement.
- Le chargement à blanc du schéma historique rencontre des dépendances de clés étrangères hors ordre, une donnée de démonstration incompatible avec le mode SQL strict et des migrations de colonnes déjà présentes. Ces points ont été contournés uniquement à l’initialisation de la base jetable.

## Prochaine étape

Configurer les applications OAuth et leurs redirections HTTPS, puis autoriser des comptes de test depuis Comptes sociaux. Exécuter une publication JPEG sur un compte Instagram de recette et comparer le résultat aux erreurs rencontrées en production. La publication TikTok reste un chantier distinct de la liaison du compte.

## Tests

- Syntaxe PHP 8.0 vérifiée sur les fichiers PHP modifiés ou créés.
- Aller-retour Excel et CSV vérifié avec un descriptif gras, tabulé et multiligne, un champ ressemblant à une formule et un identifiant de calendrier invalide. Le classeur a aussi été relu avec openpyxl.
- Vérification du gras, des tabulations et de l’échappement HTML réussie.
- `scripts/editorial-mysql-regression-check.php` réussi en HTTP sur MariaDB 10.4. Modèle et export, aperçu sans écriture, mauvais calendrier refusé et confirmation avec persistance du descriptif dans les deux formats.
- Régressions Meta, relance Instagram et fin de tâche réussies avec des réponses simulées.
- 75 vérifications OAuth simulées et 16 vérifications de stockage sur MariaDB réussies.
