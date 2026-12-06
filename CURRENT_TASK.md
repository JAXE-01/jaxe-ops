# Tâche actuelle

Finaliser le modèle d’import dynamique avec les informations générales et les temps forts des mois sélectionnés.

## Objectif

Permettre d’importer et d’exporter en masse plusieurs mois d’un projet, avec une section mensuelle partagée, des repères événementiels togolais préremplis et le contexte propre au client pour aider l’équipe et les outils IA.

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

## Fichiers importants

- `app/views/calendrier/task.php`
- `app/helpers/EditorialSpreadsheet.php`
- `app/controllers/CalendrierController.php`
- `app/helpers/TogoleseEditorialCalendar.php`
- `app/models/CalendrierModel.php`
- `app/views/import-masse/index.php`
- `app/views/calendrier/contenu.php`

## État actuel

Développement et vérifications ciblées terminés localement. Le classeur joint (plan 62) contient des colonnes TPACK vides, sans donnée d’un autre client; il reste importable. Les modèles excluent les colonnes TPACK quand les calendriers sélectionnés n’en contiennent pas. Les changements de cette tâche restent à committer/pousser.

## Problèmes rencontrés

Aucun blocage connu. Les journées religieuses et fêtes traditionnelles à date variable sont des rappels, pas des dates officielles; elles doivent être confirmées localement avant publication. Le calendrier scolaire togolais récent place la rentrée en septembre; la rentrée universitaire dépend de l’établissement.

## Prochaine étape

Après validation du diff, committer/pousser les changements puis télécharger un modèle réel de plusieurs mois pour vérifier les champs et événements affichés.

## Tests

- Syntaxe PHP 8.0 des fichiers PHP touchés : réussie.
- `git diff --check` : réussi.
- Aller-retour générer/lire Excel et CSV sur deux calendriers : réussi; informations mensuelles, restriction de portée, gras et tabulations préservés.
- Vérification des suggestions : Saint-Valentin, rentrée scolaire de septembre et Aïd el-Fitr affichés dans leurs mois de rappel.
- Classeur joint lu par le parseur courant : 14 lignes, aucune erreur.
- Pas de recette complète d’interface ni de test MySQL effectué.
