# Tâche actuelle

Fiabiliser le statut des briefs importés, permettre leur validation groupée et garder à jour le compteur de complétion pendant l’autosauvegarde.

## Objectif

Après import, synchroniser le statut du brief et sa tâche de workflow selon le rôle de l’importateur et la règle d’approbation du projet. Proposer l’approbation groupée des briefs. Maintenir l’indicateur de complétion à jour après autosauvegarde.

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

## État actuel

Les règles de statut et de validation des briefs sont réalisées localement. L’indicateur de complétion interactif est également présent et actualise le compteur avec la réponse d’autosauvegarde. Les changements ne sont pas encore poussés.

## Problèmes rencontrés

Aucune recette MySQL ni vérification navigateur effectuée pour ce changement.

## Prochaine étape

Pousser les changements sur `main`; ensuite, vérifier sur l’instance MySQL les imports par chargé de communication et manager, le réglage d’approbation et le traitement groupé des briefs.

## Tests

- Syntaxe PHP 8.0 des fichiers PHP touchés : réussie.
- `git diff --check` : réussi (avertissements de conversion CRLF sans erreur de whitespace).
- Pas de recette de workflow MySQL ni de vérification navigateur effectuée.
