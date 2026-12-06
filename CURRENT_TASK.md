# Tâche actuelle

Clarifier les briefs créatifs et intégrer les règles de rédaction dans les modèles d’import.

## Objectif

Permettre à l’équipe et aux IA qui reçoivent le modèle Excel/CSV de distinguer les textes destinés au visuel, les consignes internes au graphiste et la légende prête à publier, sans inclure de champs TPACK vides sans rapport avec le calendrier.

## Travail réalisé

- Clarification des libellés du formulaire : type de visuel séparé du format dimensionnel.
- Ajout d’aides contextuelles sur les champs de brief et de script, avec exemples et distinction public/interne.
- Ajout du champ dimensions du visuel au modèle d’échange existant via `brief.format`.
- Ajout d’une ligne `INSTRUCTIONS` aux deux onglets Excel et au CSV, avec recommandations propres à chaque colonne.
- Mise à jour du parseur pour ignorer cette ligne et préserver les anciens fichiers sans consigne.
- Champs TPACK gardés dans les imports acceptés, mais retirés des modèles générés lorsque le calendrier ne contient aucune donnée TPACK.
- Hausse de la limite de lecture d’une ligne pour tenir compte de l’en-tête et des instructions avec un maximum de 1 000 livrables.

## Fichiers importants

- `app/views/calendrier/task.php`
- `app/helpers/EditorialSpreadsheet.php`
- `app/controllers/CalendrierController.php`

## État actuel

Audit et corrections terminés. Le classeur joint (plan 62) contient des colonnes TPACK vides, sans donnée d’un autre client; il reste importable. Le modèle généré masquera ces colonnes pour un calendrier sans données TPACK. Modifications prêtes à pousser sur `main`.

## Problèmes rencontrés

Aucun blocage connu.

## Prochaine étape

Déployer et télécharger un nouveau modèle pour confirmer les colonnes visibles pour le calendrier concerné.

## Tests

- Syntaxe PHP 8.0 pour EditorialSpreadsheet, CalendrierController et la vue task : réussie.
- `git diff --check` : réussi.
- Aller-retour générer/lire Excel et CSV : réussi; les instructions sont ignorées par le parseur et le gras/tabulations sont préservés.
- Classeur joint lu par le parseur courant : 14 lignes, aucune erreur.
- Pas de recette d’interface ni de test MySQL effectué.
