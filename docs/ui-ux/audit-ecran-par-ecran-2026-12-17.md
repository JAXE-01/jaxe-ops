# Audit UX écran par écran — 17 décembre 2026

## Portée et niveau de preuve

- Observation navigateur locale après rechargement : accueil public et formulaire de connexion (`http://localhost/jaxe-ops/` et `/index.php/login`). Les deux pages s’ouvrent.
- Les écrans derrière connexion ont été examinés dans leurs routes, vues et règles de navigation. Ils n’ont pas pu être parcourus visuellement dans cette session, faute de session de recette active.
- Les captures envoyées antérieurement servent de signal complémentaire pour l’en-tête de la fiche contenu, le Kanban et le centre d’import. Leur rendu actuel reste à revalider.
- Aucun envoi externe, changement de données métier ou publication n’a été réalisé.

## Résumé des constats

| Priorité | Écran / zone | Constat | Recommandation |
|---|---|---|---|
| P0 | Import éditorial | La capture d’import présente les livrables 667–670 comme « accès refusé pour cet espace », alors que le fichier a un aperçu. Le message ne permet pas de savoir si le projet, le calendrier ou chaque livrable est hors périmètre. | Distinguer erreur d’identifiant, de calendrier, d’espace/droit et de prérequis; afficher la cause par ligne et le nombre réellement importable avant confirmation. Vérifier l’accès sur le même livrable que l’édition manuelle. |
| P1 | En-tête fiche contenu / tâche | Les captures antérieures montrent l’en-tête fixe empiétant sur les onglets/étapes et compressant la zone de travail. Les règles sticky du workspace ont été retirées afin de garder l’en-tête dans le flux normal. | Revalider en navigateur le titre, les étapes et la première section, y compris au zoom 200 %. |
| P1 | Projet — sections | Les cinq intitulés Vue d’ensemble, Stratégie, Contenus, Calendrier, Résultats ne sont pas cinq panneaux d’une même fiche : Stratégie ouvre `/matrix`, Calendrier ouvre le calendrier de publication et Résultats le reporting. | Unifier ces sections dans le contexte du projet; préserver mois, vue, filtres et retour arrière avec des URL partageables. |
| P1 | Mon travail | Les tâches bloquées restent des cartes informatives, avec une action dédiée vers leur fiche pour consulter le motif détaillé. | Vérifier que les motifs et liens restent cohérents avec les droits de chaque profil; garder les tâches passées dans leur filtre d’historique. |
| P1 | Clients — liste | La vue CRUD réellement utilisée a déjà une recherche et affiche le logo, ou une icône personne/organisation; le nom affiché respecte `type_client`. La vue legacy `clients/list.php` ne reflète donc pas l’écran courant. | Conserver la recherche, les filtres CRUD et l’identité visuelle dans la vue active; supprimer ou remettre à jour la vue legacy lors d’un chantier dédié. |
| P1 | Kanban projet | Le regroupement par livrable et les colonnes Programmé/Publié sont présents. La vignette est réduite à 58 px pour mieux faire ressortir le titre; les sous-informations restent typographiquement secondaires. | Contrôler en navigateur la lisibilité des cartes et le lien publié → fiche/statistiques sur petit écran. |
| P1 | Navigation globale | Accueil et Mon travail coexistent. Les sections et liens sont filtrés par permission, mais la navigation desktop comporte beaucoup d’entrées; sur mobile, seule une partie est dans la barre inférieure et le reste est dans « Plus ». | Expliquer la différence : Accueil = portefeuille/pilotage; Mon travail = actions à faire. Regrouper les entrées par tâche, signaler les compteurs qui ouvrent leur liste et tester la découverte du menu « Plus ». |
| P1 | Fiche tâche | L’écran varie selon type de tâche et statut; il regroupe action, aperçu, historique de publication, résultats et fichiers. Cela peut repousser l’action principale sous un long contexte. | En-tête compact client/projet/contenu/étape/responsable/échéance; une action primaire selon état; contexte en sections repliables; correction et blocage proches de l’action. |
| P1 | Calendrier global / projet | La vue globale possède déjà une légende des couleurs d’étapes et des rappels; le calendrier de publication distingue rappel, programmé et confirmé. Les totaux n’ont pas été réconciliés visuellement avec les contenus et destinations dans cette session. | Garder les deux légendes visibles et réconcilier période, périmètre et source des indicateurs lors de la recette. |
| P1 | Publication / comptes sociaux | L’application sépare calendrier, comptes, file et résultats; la capacité dépend du réseau. Le parcours réel n’a pas été exécuté dans un navigateur de recette. | Afficher par destination le compte, la capacité supportée, l’état, l’erreur et la prochaine action; après publication, ouvrir les statistiques sans confondre programmation, confirmation et collecte. |
| P2 | Matrice de création | L’écran de travail réunit contexte client/projet/mois, idée, brief/script, sélection multiple et affectation au calendrier. La charge peut être élevée pour un utilisateur qui veut seulement retrouver ou créer une matrice. | Séparer l’entrée « Bibliothèque » de « Créer une matrice »; conserver la matrice facultative et rendre l’affectation au calendrier explicite. |
| P2 | Statistiques & rapports | La page réunit métriques individuelles, agrégats, comparaisons client et tendances multi-clients. Le risque principal est de comparer des métriques de disponibilité et de périodes différentes. | Pour chaque graphique : période, réseau, date/source de collecte, nombre d’échantillons et distinction « zéro »/« indisponible »; ouvrir la publication d’origine depuis le point analysé. |
| P2 | Démarrage / onboarding | Le parcours existe, mais l’état de chaque tâche doit préciser responsable, échéance et prochaine action. Les relances et leur arrêt n’ont pas été vérifiés dans l’interface. | Présenter une checklist par client avec progression, propriétaire, date et action directe; rendre les rappels réglables et montrer leur état. |
| P2 | Équipe, utilisateurs, accès agence | Les écrans portent sur des notions proches mais différentes : compte global, adhésion à l’entreprise, rôle, invitation et accès agence suspendu. Les erreurs 500 signalées antérieurement ne sont pas revalidées. | Séparer visuellement « Compte » et « Accès à cet espace »; rendre réactivation/suspension/suppression d’adhésion compréhensibles; expliquer les limites du rôle et afficher une erreur contextualisée. |
| P2 | Paramètres, espace et profil | Réglages personnels, entreprise, agence et SaaS sont susceptibles d’être perçus comme un seul ensemble, alors que leur portée diffère. | Grouper par audience et afficher la portée avant l’enregistrement; éviter les réglages globaux dans un écran utilisateur. |
| P2 | Aide & demandes | Le centre permet la création et le suivi d’une demande; la file SaaS offre statut, attribution, réponse publique et note interne. Il faut rendre les deux visibilités immédiatement reconnaissables. | Distinguer réponse visible du client et note interne par un libellé et une couleur non ambigus; afficher l’état, l’assigné et la prochaine réponse attendue. |
| P2 | Corbeille, réalisations, documents, pages légales | Ces écrans sont secondaires et n’ont pas été vérifiés visuellement. Leur retour vers le contexte d’origine et leurs états vides/erreur sont à contrôler. | Vérifier le fil d’Ariane, l’état vide, la récupération/suppression, la visibilité par rôle et le retour vers le client/projet concerné. |

## Revue par parcours

### 1. Arrivée, connexion et récupération de compte

L’accueil public et la connexion chargent localement. Les CTA « Connexion », « Créer un compte » et « Tarifs » sont repérables; le formulaire expose le libellé de l’e-mail, du mot de passe et l’option « Rester connecté pendant 90 jours ». Les parcours inscription, vérification d’adresse et mot de passe oublié existent, mais restent à vérifier avec erreurs et succès réels.

**À améliorer :** conserver la page demandée après connexion, différencier clairement erreur de mot de passe et compte non activé sans révéler l’existence d’un compte, et vérifier les champs clavier/lecteur d’écran.

### 2. Accueil et Mon travail

L’accueil affiche échéances proches, retards, plans et pilotage projet : il sert au suivi global. Mon travail propose Aujourd’hui, En retard, À venir, Terminées, Corrections, Validations, Bloquées, Mois précédents et, pour les rôles concernés, À attribuer. La séparation des anciens mois et le tri par priorité/échéance sont de bons repères.

**À améliorer :** les compteurs doivent reprendre exactement le filtre et le périmètre de la liste. Une tâche bloquée doit mener à son prérequis; les états vides doivent proposer la prochaine destination utile plutôt que répéter les filtres.

### 3. Clients, projets et stratégie

La fiche client contient des contacts, documents et comptes sociaux selon le rôle, mais la liste n’offre pas encore une vraie recherche rapide et l’identité visuelle est réduite à une initiale. La fiche projet s’appuie sur des écrans de liste/formulaire génériques et une barre de sections; plusieurs sections changent de route, contrairement au besoin d’un espace projet intégré.

**À améliorer :** liste client orientée portefeuille; détail client en onglets Identité, Contacts, Documents, Projets et Activité; projet en Vue d’ensemble, Stratégie, Contenus, Calendrier et Résultats, sans perdre le filtre courant.

### 4. Contenus, briefs et tâches

La fiche contenu distingue informations du mois, informations propres au contenu et brief/script. La tâche de production est une page d’action spécialisée et la fiche reste le point de référence. Les captures antérieures montrent le risque de superposition du sticky header; le Kanban suit les contenus d’une étape à l’autre.

**À améliorer :** afficher dès le haut la prochaine action et le motif de blocage; faire pointer chaque compteur « incomplet » vers le champ concerné; garder les médias en aperçu compact; conserver l’historique sans le mettre avant l’action courante.

### 5. Calendrier, import, validation et publication

Le centre d’import distingue Excel/CSV, choix de projet et de mois, modèles, aperçu et confirmation. La capture fournie atteste un cas où les livrables ciblés sont refusés avant confirmation. Le calendrier projet permet liste, Kanban, galerie et calendrier de publication. Les étapes Programmé et Publié existent dans le regroupement Kanban.

**À améliorer :** identifier le droit qui bloque l’import et proposer la correction avant confirmation; ajouter une légende des couleurs; faire apparaître résultat par réseau, échec partiel et relance sans ambiguïté; ne jamais traiter une programmation comme une publication confirmée.

### 6. Matrices, analyses et rapports

La matrice rassemble idées, briefs/scripts et distribution; elle doit rester facultative et conserver ses historiques. Les rapports individuels et comparatifs existent en code, avec des fenêtres d’analyse et des repères inter-clients.

**À améliorer :** rendre l’entrée bibliothèque indépendante de la génération; afficher le volume d’échantillons et la fraîcheur avant toute comparaison; signaler clairement que les tendances communes sont descriptives et non causales.

### 7. Comptes, réglages, support et administration

Les comptes sociaux, l’équipe, les accès agence, le compte utilisateur, les réglages, le support et l’administration SaaS sont des destinations séparées. Leurs écrans doivent distinguer permission d’espace, statut du compte et statut d’accès, sans donner à croire qu’une suspension d’adhésion supprime le compte global.

**À améliorer :** regrouper par audience; afficher la portée et les effets d’une action avant validation; maintenir dans le support une distinction visuelle constante entre note interne et réponse client.

## Conditions de recette visuelle finale

Les constats de code ne remplacent pas la recette navigateur. Pour clore l’audit complet, il reste à parcourir les espaces authentifiés avec des comptes de recette Direction/Manager, Chef de projet/CC, Création/Vidéo, Client interne et Client externe, puis vérifier 360, 768, 1024 et 1440 px, zoom 200 %, clavier, états vides/erreur, chargements, permissions et retours arrière. Les écrans sensibles (publication, imports avec écriture, suppression) doivent rester en données de recette.

## Ordre recommandé des corrections

1. P0 : vérifier les droits de contenu de l’organisation cliente quand un import renvoie une erreur de permission; le message indique maintenant le droit attendu.
2. P1 : recette navigateur de l’en-tête sans sticky, des liens depuis les tâches bloquées, du Kanban compact, et intégration des sections projet.
3. P1 : réconcilier les indicateurs calendaires et rendre le parcours par réseau visible jusqu’au résultat.
4. P2 : séparer bibliothèque et création de matrice; guider les comparaisons et les réglages selon leur portée.
5. Recette multi-profils et responsive avant livraison.
