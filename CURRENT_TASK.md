# Tâche actuelle

Réduire la rétention des fichiers éditoriaux et revoir le workflow des carrousels comme un ensemble de sous-visuels.

## Objectif

Supprimer les fichiers source PSD/PSB après 30 jours, réduire les images des contenus publiés en vignettes après 60 jours, et donner à chaque page de carrousel son propre brief et son export associé.

## Travail réalisé

- Clarification des libellés du formulaire : type de visuel séparé du format dimensionnel.
- Ajout d’aides contextuelles sur les champs de brief et de script, avec exemples et distinction public/interne.
- Ajout du champ dimensions du visuel au modèle d’échange existant via `brief.format`.
- Ajout d’une ligne `INSTRUCTIONS` aux deux onglets Excel et au CSV, avec recommandations propres à chaque colonne.
- Mise à jour du parseur pour ignorer cette ligne et préserver les anciens fichiers sans consigne.
- Champs TPACK gardés dans les imports acceptés, mais retirés des modèles générés lorsque le calendrier ne contient aucune donnée TPACK.
- Hausse de la limite de lecture d’une ligne pour tenir compte de l’en-tête et des instructions avec un maximum de 1 000 livrables.
- Ajout d’une section « Informations générales du mois » dans les deux onglets du modèle, enregistrée une fois par calendrier mensuel.
- Ajout de la sélection de plusieurs mois dans Import en masse, avec contexte client/projet/campagne/canal sur chaque ligne et restriction d’import aux calendriers sélectionnés.
- Ajout de suggestions d’événements togolais dans les modèles selon le mois et l’année, y compris Saint-Valentin, fêtes nationales, journées internationales, fêtes chrétiennes mobiles et rappels de fêtes musulmanes/traditionnelles à confirmer.
- Préremplissage des temps forts sur la fiche de contenu lorsqu’ils sont encore vides.
- Rendu du compteur de complétion cliquable avec panneau listant les éléments manquants et ceux déjà renseignés.
- Clic sur un élément manquant : ouverture de la section « Mois » ou « Contenu », puis focus sur le champ associé; pour la cible, le champ libre sert de solution de repli si le persona n’est pas disponible.
- Correction du calcul : le sujet du livrable ne remplace plus un sujet éditorial; une campagne liée ne remplace plus l’objectif du mois.
- Mise en forme du panneau pour mobile et cache-busting des ressources JS/CSS actualisées.
- Ajout d’une règle de validation de brief/script, au niveau entreprise et projet; les anciens contenus conservent une validation requise par défaut.
- À l’import, le manager valide le brief et termine la tâche; le chargé de communication laisse le brief en attente si la règle l’exige, ou le termine automatiquement si aucune approbation n’est requise.
- Ajout des briefs en attente à l’écran Validations en masse; validation/refus synchronise le statut du brief et de sa tâche.
- La libération des tâches enfants respecte désormais l’état du parent et traverse les étapes déjà terminées.
- L’autosauvegarde renvoie les exigences recalculées depuis les données relues en base; le panneau met à jour compteur et progression sans rechargement.
- Ajout du service de rétention `EditorialAssetRetentionService` et de sa commande CLI; le mode par défaut est aperçu. `--apply` purge les PSD/PSB de plus de 30 jours et remplace les images publiées de plus de 60 jours par une vignette 480 px, conservant les liens des publications. Les images de contenus non publiés restent intactes.
- Mise à jour des références de fichiers en base pendant la rétention; les chemins hors du dossier éditorial calendrier ne sont pas traités.
- Refonte des pages de carrousel en sous-visuels avec format, titre, détails, CTA, informations complémentaires et recommandations design par page; la légende reste commune.
- Ajout de l’onglet Excel Pages carrousel et de l’échange CSV des pages en JSON; les classeurs Excel historiques à deux onglets et les anciens champs `message` de page restent lisibles.
- Ajout d’exports de production associés à un numéro de page; les contrôles de production et validation vérifient une image par page.

## Fichiers importants

- `app/views/calendrier/task.php`
- `app/helpers/EditorialSpreadsheet.php`
- `app/controllers/CalendrierController.php`
- `app/helpers/TogoleseEditorialCalendar.php`
- `app/models/CalendrierModel.php`
- `app/views/import-masse/index.php`
- `app/views/calendrier/contenu.php`
- `app/views/calendrier/content-overview.php`
- `app/helpers/ContentCompletion.php`
- `public/assets/content-completion.js`
- `public/assets/content-completion.css`
- `app/core/ValidationPolicy.php`
- `app/core/PipelineService.php`
- `app/views/settings/validation-policy.php`
- `app/views/crud/validation-policy.php`
- `app/views/validation-masse/index.php`
- `app/services/EditorialAssetRetentionService.php`
- `scripts/maintain_editorial_assets.php`
- `app/helpers/EditorialSpreadsheet.php`
- `README.md` (commande cron)

## État actuel

Les précédentes règles de validation des briefs et l’indicateur de complétion sont poussés sur `main`. Le nouveau travail de rétention et de carrousel est local et non commité. Le script de rétention est en aperçu par défaut; la planification cron doit être configurée sur l’hébergement avant l’application automatique. PHP GD est requis pour les vignettes. Les PSD/PSB expirent également pour les contenus non publiés; leurs images restent conservées avant publication.

## Problèmes rencontrés

Syntaxe PHP vérifiée; aucune recette MySQL, import réel, génération réelle de classeur ni vérification navigateur effectuée. Le cron d’hébergement n’est pas configuré depuis le dépôt.

## Prochaine étape

Exécuter d’abord la commande de rétention sans `--apply` sur l’hébergement et examiner son rapport; ensuite programmer la commande quotidienne avec `--apply`. Vérifier sur une copie MySQL les imports Excel/CSV de carrousel, les pages et la production associée.

## Tests

- Syntaxe PHP 8.0 des fichiers PHP touchés : réussie.
- `git diff --check` : réussi (avertissements de conversion CRLF sans erreur de whitespace).
- Syntaxe PHP 8.0 des fichiers modifiés : réussie.
- `git diff --check` : réussi (avertissements CRLF uniquement).
- Pas de recette MySQL, de test complet d’import ni de vérification navigateur effectuée.
