# Fondations UI/UX et navigation

## Portée

Ces règles consolident le socle visuel existant de Jaxe Ops/Strax sans ajouter de framework ni remplacer les parcours métier. Elles complètent `AGENTS.md` et s’appliquent aux pages authentifiées comme publiques, en respectant leurs différences de marque et d’accès.

## Inventaire des ressources communes

| Ressource | Rôle actuel | Réutilisation attendue |
| --- | --- | --- |
| `app/views/layouts/main.php` | Layout, barre latérale desktop, navigation mobile, identité et régions principales | Une seule navigation partagée; liens filtrés par les permissions existantes; état de page active exposé avec `aria-current`. |
| `public/assets/style.css` | Typographie, palette, composants courants, formulaires, focus et responsive général | Source des tokens et styles communs (`.panel`, `.stat-card`, `.button`, `.field`, `.flash`, `.status-badge`, `.task-item`). |
| `public/assets/sidebar.css` | Barre latérale, rail desktop compact, regroupements de navigation et styles partagés de modules | Ajouter les adaptations de navigation ici plutôt que dupliquer un menu par page. |
| `public/assets/app-experience.css` | Ajustements d’expérience mobile et de l’espace authentifié | Compléter le comportement mobile commun; préserver les règles spécifiques aux vues. |
| `public/assets/live-refresh.js` | Actualisation partielle des pages et état actif de navigation | Garder les classes visuelles et l’état accessible du lien courant synchronisés après navigation AJAX. |
| Feuilles de style de module | Composants propres à un parcours (calendrier, publication, reporting, etc.) | N’y placer que les styles qui ne sont pas réutilisables ailleurs. |

Dans l’espace Paramètres, les sous-sections sont accessibles sous le lien Paramètres de la barre latérale desktop et dans « Plus » sur mobile. La page d’accueil Paramètres conserve les cartes de découverte; les menus en double dans son contenu sont évités. Les sous-liens n’apparaissent que sur les routes Paramètres et sont filtrés par les permissions existantes.

Les composants partagés déjà repérés sont les panneaux, cartes de statistiques, introductions de page, champs `.field`, boutons, messages flash, badges d’état, lignes de tâche et contrôles de navigation. Avant d’en créer un nouveau, vérifier ces classes et les feuilles chargées par le layout.

## Tokens

`style.css` garde ses noms historiques (`--ink`, `--accent`, `--line`, etc.) pour éviter une migration visuelle générale. Les alias sémantiques ci-dessous servent aux nouveaux composants et aux évolutions ciblées :

| Usage | Tokens |
| --- | --- |
| Fond et surfaces | `--surface-canvas`, `--surface-raised`, `--surface-muted` |
| Texte | `--text-primary`, `--text-secondary`, `--text-muted` |
| Bordures et états | `--border-default`, `--border-strong`, `--state-info`, `--state-success`, `--state-warning`, `--state-danger` |
| Clavier et contrôles | `--focus-color`, `--focus-ring`, `--focus-offset`, `--control-min-height`, `--radius-control`, `--radius-card` |

Les polices (`--font-body`, `--font-heading`), accents, surfaces, ombres et couleurs historiques restent la palette de référence. Ne pas ajouter de valeur de couleur isolée si un token équivalent existe. Les contrastes doivent être mesurés au moment de la recette; la présence de tokens ne constitue pas une certification WCAG.

## États accessibles et formulaires

- Tout élément actionnable doit avoir un libellé compréhensible et un focus clavier visible. L’état actif de navigation est aussi transmis par `aria-current="page"`.
- Les champs gardent un libellé visible relié à l’entrée; le placeholder peut donner un exemple mais ne remplace pas le libellé. Les consignes et erreurs restent visibles à proximité du champ.
- Une erreur de soumission doit identifier l’action à corriger et conserver les saisies valides. Les états « en cours », « enregistré » et « échec » sont distincts et annoncés lorsque le contenu change sans rechargement.
- Les boutons distinguent action principale, secondaire et destructive; les écritures conservent les permissions serveur et la protection CSRF.
- Les confirmations groupées précisent le périmètre, la décision et le résultat par élément avant et après l’action.

## Responsive

- Le layout utilise le bureau à partir de 981 px; le rail desktop compact s’applique jusqu’à 1366 px. La navigation devient une barre basse et un panneau « Plus » sous 980 px. D’autres feuilles ont des seuils à 760/720 px; les ajustements de module ne doivent pas contredire ces règles communes.
- Les grilles et formulaires passent à une colonne lorsque leur contenu ne tient plus. Les tableaux et calendriers peuvent défiler dans leur conteneur dédié, sans élargir la page entière.
- Garder les contrôles tactiles proches de 44 px de haut et respecter les zones sûres des appareils mobiles. Les libellés de la barre basse peuvent revenir à la ligne.
- Vérifier au minimum 360/390 px, 768 px, 1024 px et 1440 px, clavier et zoom 200 %. Consigner les profils testés; ne pas déduire les permissions d’un rôle affiché.
- Pour les sélections multiples destinées au tactile, préférer des cases à cocher visibles avec une action « Tout sélectionner », un état de sélection annoncé et une erreur liée au groupe. Réserver les listes multi-sélection nécessitant Ctrl/Cmd aux usages desktop spécialisés.
- Les panneaux fixes mobiles ne doivent pas être contenus par un parent qui crée un contexte de positionnement (par exemple `backdrop-filter`); les vérifier ouverts, avec le menu bas et les zones sûres visibles.

## Navigation et accès au travail

La navigation conserve toutes les routes et le filtre d’accès du layout. Les libellés courts exposent le parcours sans changer les droits :

| Entrée | Destination existante | Intention |
| --- | --- | --- |
| Accueil | `/` | Tableau de bord et pilotage selon le profil. |
| Mon travail | `/mon-travail` | File de travail filtrée et prochaine action. |
| Contenus | `/calendrier` | Accès aux projets et au pilotage des contenus. |
| Calendrier | `/calendrier-global` | Vue de calendrier transversale. |
| Importer | `/import-masse` | Import groupé de contenus, briefs et scripts. |
| À valider | `/validation-masse` | Revue groupée des décisions accessibles à l’utilisateur. |

Les quatre liens les plus utiles sont placés dans la barre mobile selon le profil (`CC`, `Clientèle`, production ou profil général). Les autres liens restent accessibles via « Plus ». Le profil ne donne jamais accès à une route : le menu ne fait que présenter les entrées déjà autorisées par le serveur.

## Catalogue des composants partagés

La cascade des feuilles est volontaire : `style.css` pose les tokens et composants de base, `sidebar.css` applique le thème authentifié et ses variantes de navigation, `app-experience.css` porte les ajustements d’expérience partagés, puis une feuille de module peut préciser un parcours. Les nouvelles règles doivent rejoindre la couche qui possède déjà le composant; éviter de redéclarer une seconde variante globale.

| Composant | Variantes existantes | États à conserver | Règle clavier / lecteur d’écran |
|---|---|---|---|
| Bouton / lien d’action | `.button`, `.button.secondary`, `.button.primary`, `.button-small`; lien ou bouton selon navigation/action | Survol, focus visible, désactivé, chargement | `<a>` pour naviguer; `<button>` pour agir. Le focus reste visible même sur un panneau ou une barre fixe. |
| Actions compactes | `.icon-actions`, `.icon-link`, `.icon-action-form` | Survol, focus visible, désactivé, action destructive confirmée | Les icônes portent un `aria-label` et un `title`; une écriture utilise un formulaire POST protégé CSRF, même depuis une ligne de tableau. |
| Panneau et introduction | `.panel`, `.page-intro-card`, variantes `tone-info`, `tone-danger`, panneau compact | Normal, survol si interactif, formulaire modifié, contenu masqué | Un panneau statique reste une région; ne pas rendre tout le panneau cliquable s’il contient plusieurs actions. |
| Indicateur | `.stat-card`, `.stat-card.emphasis`, `.warning-card` | Valeur nulle, valeur positive, risque | Si l’indicateur ouvre une liste, le composant entier est un lien avec libellé précis, focus et destination filtrée cohérente. |
| Champ | `.field`, `.field-help`, `.field-error`, case à cocher et contrôles natifs | Requis, invalide, désactivé, envoi, sauvegardé | Libellé visible associé; erreur liée au champ; Tab et les touches natives conservent leur comportement. |
| Message | `.flash.success`, `.flash.error`, `.toast-*` | Succès, erreur, information, disparition si temporaire | Erreur assertive; confirmation/information polie; le texte ne repose pas uniquement sur une couleur. |
| État vide | `.empty-state` | Aucun résultat, premier usage, absence d’accès ou contenu en chargement | Expliquer pourquoi la liste est vide et proposer une action autorisée quand elle existe. |
| Statut | `.status-badge` et classes `status-*` | À faire, en cours, bloqué, terminé, publié, annulé | Le texte reste présent avec l’indicateur visuel; une pastille de couleur seule n’est pas suffisante. |
| Navigation et onglets | `.nav-pill`, `.mobile-nav-item`, `.mobile-more-link`, `.subnav-link` | Courant, survol, focus, panneau « Plus » ouvert/fermé | Liens natifs, `aria-current="page"`; bouton du panneau avec `aria-expanded` et `aria-controls`. |
| Ligne de tâche | `.task-item`, `.task-item.slim`, liens de prochaine action | En retard, assigné, non attribué, terminé, bloqué | Une vraie destination utilise un lien. Une tâche bloquée que le rôle ne peut pas ouvrir ne doit pas paraître cliquable. |

Les vues peuvent omettre une variante si le parcours ne l’utilise pas. Les couleurs d’erreur/avertissement/succès gardent aussi un libellé textuel. Les états dynamiques annoncés sans rechargement utilisent `role="status"` ou `aria-live` au niveau du message, pas sur toute la page.

## Contraste contrôlé

Ratios calculés à partir des couleurs opaques présentes dans les styles partagés; le calcul porte sur le texte courant et les surfaces indiquées. Cela ne remplace pas une recette sur les surfaces translucides, états de survol, images ou thèmes personnalisés.

| Paire contrôlée | Ratio | Résultat / action |
|---|---:|---|
| Texte `#172b45` sur canvas `#f7f9fc` | 13,56:1 | Conforme AA/AAA pour du texte courant. |
| Texte secondaire `#5a6f84` sur blanc | 5,20:1 | Conforme AA pour du texte courant. |
| Focus `#0284c7` sur blanc / sidebar `#0b1728` | 4,10:1 / 4,39:1 | Dépasse 3:1 pour un indicateur de focus non textuel. |
| Texte bouton `#f8fbff` sur l’accent `#346d9b` | 5,32:1 | Conforme AA; l’ancien sommet de dégradé `#4b83b2` était à 3,90:1 et a été remplacé. |
| Aide de champ `#8292a4`, introduction `#687d94`, état vide `#75879a`, sous-texte `#6b7f92` sur blanc | 3,18 / 4,24 / 3,69 / 4,14:1 | Trop faibles pour du texte courant; ces quatre styles partagés utilisent désormais `--text-muted` (`#5a6f84`, 5,20:1). |

## Décisions du lot 2 — accès et navigation

| Sujet | Décision intégrée | Limite assumée |
|---|---|---|
| Accueil / Mon travail | `/` reste l’accueil de synthèse et l’entrée publique. `/mon-travail` devient une file d’actions personnelle, protégée par `dashboard.view` et `calendar.view`. Aucun parcours existant ne change de route. | La vue équipe avec non-attribués n’apparaît qu’aux profils non restreints par `UserScope` avec `projects.manage`. |
| Sélecteur d’espace | Le contexte d’organisation reste visible dans l’en-tête. Le sélecteur existant est explicitement nommé Administration SaaS / Espace agence et annonce l’espace courant. | Il bascule entre les modes SaaS et Agence pour un administrateur plateforme; il ne change pas l’organisation client courante et ne crée pas de nouveau droit. |
| Aide | « Documentation » est libellée « Aide & documentation » et conserve sa route `/documentation`. | L’accès garde la permission déjà appliquée au lien. |
| Recherche | La recherche reste propre à certaines listes. | Pas de recherche globale tant qu’un index commun et des filtres tenant/permission équivalents à ceux des pages ne sont pas disponibles. |
| Notifications | Les échéances et alertes existantes restent dans les parcours actuels; certains rappels passent par e-mail. | Pas de cloche sans centre de notifications, périmètre par destinataire, état lu/non lu et politique de rétention. |
| Création globale | Les actions de création restent contextualisées dans le module qui connaît le client, le projet et la permission. Le lien « Nouveau projet » n’est rendu qu’avec `projects.manage`. | Pas de menu générique « Créer » qui proposerait des actions sans contexte ou liens non autorisés. |

## Lot 3 — distinction accueil et travail

L’accueil garde ses indicateurs et le pilotage projet. Les indicateurs « À faire » et « En retard » ouvrent la liste correspondante dans Mon travail. La nouvelle file offre les vues Aujourd’hui, En retard, À venir, Terminées, Corrections demandées, Validations attendues et Bloquées; les responsables autorisés peuvent aussi consulter l’équipe et les tâches non attribuées. Les filtres d’échéance utilisent la date du jour, indépendamment du mois sélectionné pour le calendrier. L’ordre « Priorité et échéance » place les retards puis la date la plus proche; un tri simple par échéance reste disponible.

Les tâches opérationnelles restent limitées par `UserScope`, au type et à la personne assignée. Les profils pouvant gérer les projets gardent une vue séparée de l’équipe, dans le périmètre tenant/grant déjà appliqué. Le décompte « À attribuer » et son filtre ne sont pas rendus aux rôles restreints. Une tâche bloquée apparaît comme état d’attente sans lien d’action qui échouerait; les autres lignes vont vers la tâche autorisée.

L’en-tête de page et la barre d’étapes d’une fiche restent dans le flux normal du document. Ne pas les rendre sticky sans conteneur et décalage testés ensemble : l’en-tête peut alors recouvrir le titre ou le premier panneau quand le navigateur restaure la position de défilement.

## Lots 4 à 6 — Projets, contenus et workflow

- La liste des projets accepte une recherche sur le nom du projet ou du client, en plus des filtres déjà présents. Le modèle SQL garde le tenant/grant et `UserScope` avant le résultat.
- La fiche projet expose Vue d’ensemble, Stratégie, Contenus, Calendrier et Résultats comme accès aux routes/sections existantes. Les entrées Stratégie et Résultats ne sont montrées que si l’utilisateur possède les permissions déjà requises par ces modules.
- L’affectation d’une idée de matrice copie ses valeurs dans le contenu et `content_compositions`; une idée déjà synchronisée ne peut plus être modifiée depuis la banque de matrice (`synced_deliverable_id IS NULL`). Cela évite une réécriture rétroactive par la stratégie. Le lien vers la matrice conserve client, projet et mois.
- La fiche contenu affiche désormais son étape suivante (responsable et échéance) avec un lien direct quand l’étape est ouvrable. Les médias, fichiers, validations et commentaires d’invalidation restent accessibles depuis les panneaux existants; la fiche revient à son calendrier projet/mois.
- Les modes Liste, Kanban et Galerie parcourent les mêmes livrables du mois sélectionné dans le calendrier projet; le mode Calendrier ouvre la vue calendrier du même projet/mois. Le mode choisi est conservé lors du changement de mois et au retour de la fiche contenu, avec le mois du projet.
- Une action groupée de validation reste atomique : si une tâche a changé d’état, l’ensemble est annulé; la réponse de succès nomme les éléments traités. La limite est de 100 sélections et les contrôles d’accès, de capacité, de décision et de prérequis sont rejoués côté serveur, avec CSRF.

Limites de recette : la base MySQL locale étant indisponible, les rôles, les conflits concurrents et le rendu des vues avec données ne sont pas certifiés. La fiche conserve l’historique des invalidations et les commentaires associés, mais il n’existe pas encore de fil général de commentaires.

## Lots 7 à 9 — Calendrier, rapports et parcours de compte

- Le calendrier de publication projet propose Mois, Semaine et Liste, des filtres par type de contenu et réseau, et une navigation limitée aux mois planifiés du projet. Il distingue l’échéance de production de la date réelle confirmée, sans assimiler une date prévue à une diffusion réalisée.
- Le studio suit chaque destination et conserve les destinations publiées lorsqu’une autre échoue. Si une requête a pu être acceptée par le réseau sans réponse confirmée, la cible devient « à vérifier » et n’est pas relancée. Un traitement resté bloqué plus de 30 minutes est mis dans le même état de vérification; le responsable doit contrôler le réseau avant une nouvelle publication.
- Les rapports peuvent filtrer par origine (API ou saisie manuelle) et par période de publication ou de collecte. Les vues agrégées retiennent le dernier relevé manuel d’un contenu/réseau, distinguent les origines et réseaux, et affichent origine et fraîcheur. Une valeur mesurée nulle est distincte d’une métrique indisponible; le motif est consultable dans la cellule.
- L’audit statique confirme que l’inscription exige l’acceptation des conditions côté serveur, les invitations sont liées à un rôle et une organisation, les suspensions/révocations vérifient l’organisation active, et OAuth vérifie l’état, le tenant, l’utilisateur et la destination avant d’enregistrer les jetons. La recette navigateur et multi-profils reste nécessaire.

Limites de recette : la base MySQL locale ne répond pas. La nouvelle migration `20261213_001_social_publication_uncertainty.sql` n’est donc ni appliquée ni vérifiée en base. Les tests de publication avec transport simulé n’ont pas été exécutés; aucun envoi réel n’a été déclenché.
# Paramètres — navigation des rubriques

Les rubriques de Paramètres doivent rester visibles dans une navigation latérale dédiée, indépendante des cartes de synthèse et des panneaux de formulaire. La recherche filtre ces rubriques; les résultats vides sont annoncés et la rubrique active expose `aria-current`. Les groupes se replient sans masquer la navigation par défaut. Sur mobile, la navigation passe au-dessus du contenu.
