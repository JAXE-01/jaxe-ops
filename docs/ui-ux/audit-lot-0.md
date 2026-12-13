# Audit UI/UX — Lot 0

> **Note de statut (13 décembre 2026) :** ce document conserve les constats de la première passe et de la recette précédente. Plusieurs constats UX ont été corrigés depuis; ne pas les traiter comme l’état actuel. La cartographie courante routes/rôles/actions/permissions/états/tests et ses limites est dans [lot-0-cartographie.md](lot-0-cartographie.md).

Date : 12 décembre 2026

Périmètre : application Jaxe Ops, dépôt local `main` au commit `869f471`.
Source de comparaison : `STRAX_Cahier_des_charges_UI_UX.md` (version 1.0 du 11 décembre 2026) et règles UI/UX jointes.

## Résumé

Jaxe Ops possède déjà une partie importante du socle fonctionnel décrit : navigation responsive, permissions cumulables, périmètres agence-client, tableau de bord filtré selon les tâches, fiche contenu avec progression, import Excel/CSV en aperçu, validations groupées, calendrier, studio de publication, historique et connexions sociales. La refonte doit s’appuyer sur ces chemins existants et les consolider plutôt que les remplacer.

Les écarts UX les plus visibles dans le code sont la navigation très longue et orientée modules, l’absence d’un accès clairement nommé « Mon travail », la navigation mobile qui choisit ses quatre premiers liens selon l’ordre global plutôt que le profil, et la coexistence d’une fiche contenu et d’écrans de tâches techniques qui peuvent donner plusieurs points d’entrée au même livrable.

Le cahier ne doit pas être appliqué comme une spécification littérale sans arbitrage. Il est écrit pour « Strax », alors que le dépôt et sa configuration de marque servent Jaxe Ops; il propose aussi des écrans et capacités qui sont déjà partiellement implémentés ou dont le support externe est limité. Les droits, états métier et données sont la source de vérité.

## Architecture constatée

- Application PHP MVC sans SPA dédiée. `Router` dérive la plupart des routes depuis les segments URL; les routes d’import et validation groupés sont routées vers `CalendrierController`.
- Le layout authentifié est `app/views/layouts/main.php`; le CSS partagé est réparti entre `style.css`, `sidebar.css` et `app-experience.css`, complété par des feuilles de style de modules.
- Les contenus et briefs reposent sur les livrables mensuels et le pipeline de tâches. La fiche contenu (`calendrier/contenu`) expose le contexte mensuel, les informations du contenu, le brief/script et un indicateur des champs manquants. L’écran de tâche (`calendrier/task`) garde les actions spécifiques à chaque étape, les fichiers, validations et résultats.
- Les principales zones navigables sont tableau de bord, démarrage, reporting, calendrier global, pilotage, import groupé, validations groupées, clients, projets, matrice, publication sociale, comptes sociaux, boîte de réception, documentation, réalisations, export, équipe, paramètres, organisation et administration SaaS.
- Les vues publiques et authentifiées partagent certains assets, mais disposent d’une feuille `public-site.css` distincte. Le cahier a raison de préserver cette distinction de marque et de parcours.

## Matrice écran / profil / constat

| Zone | Profils concernés | État constaté | Écart ou question UX |
|---|---|---|---|
| Accueil / tableau de bord | Tous les utilisateurs internes avec `dashboard.view` | Les rôles opérationnels ont un tableau ciblé sur projets, échéances, retards et corrections; les profils de pilotage disposent d’indicateurs et de plans. | Ce n’est pas encore une liste de travail priorisée avec filtres Aujourd’hui / En retard / À venir / Terminé et accès systématique à la prochaine action. Vérifier le contenu réel par rôle et si chaque compteur mène à une liste filtrée. |
| Navigation principale | Tous selon permissions | Navigation latérale desktop, regroupements, rail compact et barre basse mobile avec tiroir « Plus ». Les quatre premiers liens de la liste globale remplissent la navigation mobile primaire. | « Démarrage », « Statistiques » et « Calendrier global » peuvent occuper les accès mobiles avant « Pilotage » ou les validations. Les menus dépassent la capacité du rail mobile. Le profil rôle inscrit dans `data-role-profile` n’est pas, dans les vues consultées, une stratégie complète de navigation par profil. |
| Projets / calendrier | CC, CM et autres rôles avec accès calendrier/projet | Vue pilotage projet, calendrier par projet, calendrier global, tableau/board et liens d’ouverture. Les utilisateurs opérationnels sont filtrés selon leurs tâches assignées et types autorisés. | Les appellations « Calendrier global », « Pilotage » et les vues projet/calendrier se recouvrent fonctionnellement. Clarifier le choix de départ sans retirer de vue ni changer ce que signifie le mois consulté. |
| Fiche contenu | CC, CM, client et opérationnels selon droits | Fiche unique avec progression cliquable, navigation des sections et liens vers le brief. Les champs existants sont riches, notamment les informations mensuelles et pages de carrousel. | Distinguer visuellement « contenu », « brief/script », « fichiers » et « prochaine étape » sans cacher le contexte nécessaire. Les raccourcis/icônes sans texte et la densité du formulaire méritent une revue clavier/mobile. |
| Tâches de production | Créateur, Designer, Cadreur, Vidéaste, CC selon rôles et assignation | `UserScope` limite les rôles opérationnels à certains types de tâches; l’écran technique adapte son contenu au Brief, Script, Production, Tournage, Montage, Validation ou Publication. | Le modèle tâche est essentiel à l’équipe, mais la personne peut percevoir « tâche » et « fiche contenu » comme deux fiches concurrentes. Tester l’accès depuis l’accueil, la liste projet, les notifications et la fiche. |
| Import en masse | Utilisateurs autorisés à préparer le contenu | Sélection de projet et plusieurs mois, modèles Excel/CSV, aperçu des changements et erreurs avant confirmation. Les carrousels ont leur onglet de pages. | Le sélecteur multi-mois dépend de Ctrl/Cmd; à remplacer ou compléter par un contrôle plus explicite. La matrice de permissions d’import est à tester avec profils réels, notamment chargé de contenu vs manager. |
| Validations en masse | Managers/responsables et validateurs selon capability | Liste de validations internes, client et briefs en attente; décision groupée, commentaire commun et contrôle serveur. | Le commentaire commun et l’effet uniforme sur plusieurs éléments peuvent induire une erreur. Rendre visibles sélection, décision, statut avant/après, exclusions et résultat par item. |
| Client / validation externe | Clientèle et décideurs externes | Rôle `Clientele` limité aux tâches « Validation client »; liens de validation publique et historique existent. | Vérifier le parcours client sur un lien réel, l’expiration/révocation, la lisibilité du média et le retour après décision. Pas de constat visuel réalisé dans cet audit. |
| Publication sociale | CM/CC avec permissions publishing; approbateurs | Composer, envoyer en validation, programmer ou exécuter, suivi par destination, relance, historique et collecte KPI. | Le formulaire de création du studio affiche « Composer pour Meta », malgré des fournisseurs LinkedIn, TikTok, YouTube et X dans le modèle. Les destinations réellement publiables varient : Instagram impose un JPEG public; LinkedIn est limité au texte; TikTok est bloqué en publication tant que Content Posting API n’est pas approuvée. Il faut présenter ces capacités par destination avant de promettre un workflow uniforme. |
| Comptes sociaux / intégrations | Gestionnaires publishing | Connexions, OAuth, état des comptes et actions groupées présentes. | Le cahier regroupe comptes, intégrations et associations projet/client; vérifier si l’état, les permissions, le dernier succès et l’action de reconnexion sont immédiatement visibles pour chaque compte. |
| Performances | Rôles disposant de `reporting.view` | Reporting métrique, vues de résultats, import/collecte et historique présents. | Le périmètre temporel, la disponibilité des métriques et la distinction entre zéro, donnée indisponible et KPI manuel doivent rester explicites. |
| Onboarding / équipe / paramètres | Propriétaires, admins et membres selon droits | Onboarding, espace équipe, organisation, réglages entreprise et rôles existent. | Onboarding actuel demande plusieurs jalons (matrice, cinq idées, invitation) sans preuve que tous soient nécessaires pour commencer en solo. Revoir la progression et les étapes facultatives. |

## Permissions et rôles constatés

Le système ne repose pas uniquement sur des intitulés de rôle : `PermissionModel` définit des permissions de module, le rôle secondaire est pris en compte, l’utilisateur peut avoir des surcharges, et `AgencyAccessPolicy` contrôle les capacités partagées entre agence et entreprise cliente. Le serveur applique les contrôles dans les contrôleurs et aux enregistrements. Toute navigation cible doit respecter ce modèle et ne jamais confondre visibilité d’un lien avec autorisation.

Rôles applicatifs repérés : Admin, Chargé de communication (`CC`), Chargé de clientèle (`Clientele`), Community manager (`CM`), Créateur, Cadreur, Designer et Vidéaste. Les fonctions opérationnelles sont en partie déterminées par le type de tâche assignée, pas uniquement par l’intitulé du rôle. Les utilisateurs peuvent porter plusieurs rôles.

Une différence notable avec le persona du cahier : la validation client peut être effectuée par un membre `Clientele` ou via un lien public; cela ne correspond pas nécessairement à un compte client complet dans l’application. La matrice d’audit doit donc distinguer ces deux parcours.

## Parcours métier cartographié

1. Références et stratégie : organisation/client → projet → matrice et idées.
2. Planification : calendrier mensuel → livrables et informations générales du mois.
3. Préparation : fiche contenu → brief visuel ou script; import Excel/CSV possible avec aperçu.
4. Production : tâche de brief/script → production ou tournage/montage → fichiers et sous-visuels de carrousel.
5. Décision : validations internes et client, individuellement ou en masse; politique projet/entreprise détermine les validations de brief.
6. Diffusion : tâche Publication ou studio social → destinations, programmation et résultat individuel; collecte de KPI ensuite.

Les liens entre étapes sont portés par le pipeline et les relations parent/enfant. Les états de workflow sont persistés et ne doivent pas être remplacés par de simples étiquettes de présentation.

## Écarts prioritaires du cahier

### P0 — à résoudre avant une refonte visuelle

- **Navigation mobile par ordre global** : les quatre premiers éléments sont tirés de `$allowedMainNavItems` sans priorité propre au rôle. Le « prochain travail » et les validations peuvent être enfouis dans « Plus ».
- **Point d’entrée travail personnel** : aucun item « Mon travail » explicite n’apparaît dans le menu. Le tableau de bord contient des échéances/corrections, mais ce n’est pas un espace autonome clairement orienté action.
- **Double niveau fiche/tâche** : la fiche est centrale pour préparer le contenu, tandis que l’exécution quotidienne passe par les pages de tâche. Les URL, retours, étapes et actions principales doivent être cartographiés précisément avant d’aplanir ou fusionner des écrans.
- **Promesse de publication** : l’intitulé de composition Meta et les capacités différentes des fournisseurs doivent concorder avec les destinations visibles et leurs limitations réelles.

### P1 — lot UX initial

- Hiérarchie et vocabulaire de la sidebar (trop d’entrées distinctes pour un utilisateur qui veut avancer un contenu).
- Vue « Mon travail » ou équivalent, avec tâches assignées, retards, demandes de correction, validations et échéances, sans masquer tâches non assignées aux responsables autorisés.
- En-tête de la fiche : prochaine action, responsable attendu, échéance, blocage et retour à la liste avec filtres conservés.
- Réduire la densité de la fiche et améliorer le focus sur brief/script; expliciter les états sauvegardé, enregistrement en cours et erreur.
- Revoir import et validation groupés avec conséquences et bilan détaillé par élément.

### P2 — après validation des parcours principaux

- Catalogue des composants et source unique de tokens sémantiques.
- Vues synchronisées liste/Kanban/galerie/calendrier du Hub Contenus si l’inventaire confirme leur absence.
- Réorganisation projet/stratégie, performances, organisation et onboarding.
- Audit responsive/accessibilité complet à 360, 768, 1024, 1440 px, clavier et zoom 200 %.

## Points à vérifier avant le lot 1

1. Faire une capture authentifiée des vues Accueil, sidebar ouverte/repliée, fiche contenu, tâche designer, écran client/public de validation, import, validation groupée et studio de publication, en desktop et mobile.
2. Répéter ces parcours avec données de recette pour Admin, CC, CM, Designer/Vidéaste, Clientèle et compte client externe, en séparant rôle principal, rôles secondaires, surcharges et grant agence-client.
3. Relever pour chaque route : accès GET/POST, capability, périmètre tenant/agence, action autorisée, retour/filtre, état vide/erreur et nombre de clics.
4. Vérifier les liens directs, retour arrière, sessions expirées, erreurs de réseau, statut après autosauvegarde et lecture au clavier.
5. Relever les tokens CSS effectivement utilisés et les contrastes calculés; les valeurs du cahier sont seulement des propositions, pas une validation WCAG.
6. Obtenir les résultats d’exécution des scripts existants dans une base de recette. Des scripts de parcours et régression existent, mais ce lot d’audit les a inventoriés sans les exécuter.

## Limites de cet audit

- La première passe était un audit du code et de la documentation; la vérification authentifiée réalisée ensuite est détaillée dans la section navigateur ci-dessous.
- Aucun script de test ni aucune publication n’a été exécuté durant ce lot.
- La présence d’une route/vue ne démontre pas que le parcours est fluide, accessible ou utilisable sur les données réelles.
- Les profils réels et règles de grant d’une instance de production ne sont pas déductibles complètement du dépôt seul.

## Vérification navigateur complémentaire — 12 décembre 2026

Instance consultée : `https://strax.jaxecommunication.com`, compte déjà connecté avec le profil d’espace « Agency · Owner ». Vérification en lecture seule sur les pages Accueil, Calendrier projet, Fiche contenu, Import éditorial en masse, Validations en masse, Publication multiréseau et Tâche de production. Captures observées au viewport initial desktop (environ 1920 × 900) et en mobile 390 × 844. La session a été restaurée à son URL initiale et le viewport remis à sa valeur par défaut. Aucune donnée métier n’a été enregistrée ni aucune publication déclenchée.

### Résultats observés

| Parcours | Résultat navigateur | Suite UX / anomalie |
|---|---|---|
| Accueil mobile | Les indicateurs et les sections projet, échéances et retards sont présents. Le menu primaire mobile contient Dashboard, Démarrage, Statistiques et Calendrier global; Pilotage et Validations sont dans « Plus ». | Confirme que l’ordre du menu n’est pas adapté aux tâches fréquentes. L’accueil reste surtout un tableau de pilotage; aucun filtre personnel Aujourd’hui / En retard / À venir / Terminé n’a été observé. |
| Fiche contenu mobile | Le contexte, les onglets Mois/Contenu/Brief et le compteur sont accessibles. Le bouton Script vidéo a bien ouvert le brief intégré. Aucun débordement horizontal du document n’a été mesuré sur cette page (375 px de document pour 390 px de viewport). | Le résumé du contenu est compact et tronqué sur mobile. L’indicateur 7/7 et son libellé se chevauchent légèrement en desktop à l’échelle observée. Poursuivre avec labels, focus et autosauvegarde en recette. |
| Import mobile | Le modèle Excel/CSV, le projet et les mois sont visibles. Le sélecteur multi-mois affiche une longue liste et son aide demande Ctrl/Cmd. | Contrôle clavier inadapté au téléphone; remplacer par cases à cocher/choix tactiles ou une interface multi-sélection adaptée. Le bouton de préparation se trouve au voisinage de la barre mobile fixe et demande un contrôle de dégagement en bas de page. |
| Validations groupées mobile | Le filtre projet/mois et le message d’état vide sont lisibles. Le projet/mois préselectionné ne contenait aucune validation en attente. | Le rendu vide fonctionne. Impossible de vérifier la décision groupée sur un élément réel sans données en attente; ne pas déclencher de décision en production pour le test. |
| Tâche de production mobile | Le résumé d’étape, le progrès guidé, la navigation des vues et les prérequis apparaissent. Le bouton « Transmettre en validation interne » est comprimé à une largeur très faible avec texte cassé/coupé; la navigation des vues déborde dans une rangée à défilement. Le document mesurait 400 px pour 390 px de viewport. | Défaut responsive P1 : redimensionner/repositionner l’action principale, vérifier l’absence de débordement de page et préserver un accès clair aux vues sur mobile. |
| Publication multiréseau | Le studio affiche une composition multi-réseaux. Le choix client/projet filtre effectivement les comptes; un projet vérifié exposait Facebook et Instagram. LinkedIn et TikTok apparaissaient inéligibles à la collecte faute de permission. | Le déploiement observé a des libellés plus récents que la copie locale; le fichier local consulté précédemment dit « Composer pour Meta ». Aligner la branche de travail et le déploiement avant toute modification UX. |
| File de publication | Une destination Instagram réelle était en échec après trois tentatives avec le retour Meta `Only photo or video can be accepted as media type. [code 9004/2207052]`, alors que la destination Facebook associée était publiée. | Anomalie de publication Instagram à traiter séparément du lot UX. À diagnostiquer en rapprochant média réellement transmis, type MIME/URL, payload de la cible et journal du worker; ne pas relancer depuis l’audit. La publication correspondante n’a pas été modifiée. |
| Déconnexion mobile | Le lien « Sortie » du tiroir mobile appelle `/index.php/logout` en GET; la page répond « Méthode non autorisée ». Le contrôleur routeur n’accepte que POST pour logout; la version desktop rend un formulaire POST. | Défaut fonctionnel P1 confirmé. Remplacer le lien mobile par un formulaire POST avec jeton CSRF, comme la version desktop, puis vérifier la déconnexion et la révocation de session en environnement de recette. |

### Profils et permissions

Le seul profil réellement disponible dans la session navigateur était le propriétaire de l’espace agence. La navigation de ce profil, l’accès aux parcours ci-dessus et les destinations effectivement visibles ont été contrôlés. Les rôles CM, CC, Designer/Vidéaste, Clientèle et client externe n’ont pas été simulés : aucun compte de recette/sessions correspondants n’était disponible. Leurs règles restent examinées uniquement dans le code (`PermissionModel`, `UserScope`, `AgencyAccessPolicy`, contrôleurs et scripts existants). Le rapport ne prétend donc pas certifier les écrans ou refus d’accès de ces profils.

### État du déploiement

Le texte observé en production (« Composer pour plusieurs réseaux ») diffère du texte présent dans la copie locale auditée (« Composer pour Meta »). Cela indique une divergence de version ou une modification non synchronisée; le code déployé doit être comparé au commit local avant de planifier une refonte du studio. La page déployée expose également LinkedIn/TikTok pour l’état de connexion/collecte, mais ne les rend pas publiables lorsque leurs permissions/capacités effectives manquent.

### Vérifications non réalisées

- Pas d’accès navigateur avec les profils internes spécialisés ou compte client externe; les autorisations de ces profils ne sont donc pas testées en session.
- Pas de validation sur plusieurs tailles intermédiaires (360, 768, 1024, 1440 px); la tentative de réglage de viewport au-delà de 390 px n’a pas modifié la taille effective de cette session.
- Aucun envoi, annulation, relance, décision de validation, import confirmé ou modification d’enregistrement n’a été exécuté.
- Aucun scénario test ou script de régression du dépôt n’a été lancé.

## Proposition de suite

Avant le lot 1, compléter la recette avec des comptes de chaque famille de profil et une base de test pour les décisions groupées. Corriger d’abord les défauts confirmés de déconnexion mobile et de disposition de l’action de tâche, puis diagnostiquer l’échec Instagram dans un chantier publication séparé. Comparer le code déployé au dépôt local. Préparer ensuite le premier lot UX centré sur **Mon travail + navigation mobile + accès direct au brief depuis la fiche**, avec conservation des routes, capacités et transitions métier.

## Lots UX 3 et 4 — changements intégrés

Sur `codex/strax-v3.0-refonte-ux`, le tableau projet affiche désormais un lien vers la première tâche du workflow qui n’est pas terminée, avec responsable et échéance. Il complète les accès existants à la fiche contenu et aux tâches. Le panneau d’étapes manquantes de la fiche reste le point d’accès direct à la section et au champ concernés.

L’écran de validations groupées permet de sélectionner ou désélectionner l’ensemble, affiche le nombre sélectionné et récapitule chaque élément et la décision avant l’envoi. Après une opération réussie, le message de résultat énumère les éléments traités et leur décision. Le serveur garde le traitement atomique et revalide l’accès, le périmètre et l’éligibilité de chaque tâche; une erreur annule le groupe entier.

Vérifications locales : syntaxe PHP du contrôleur et des vues concernés, plus `git diff --check`, réussis. Le rendu responsive et les parcours par profil restent à vérifier en recette; aucune décision réelle n’a été envoyée.

## Lots UX 5 et 6 — changements intégrés

Le studio de publication indique les capacités vérifiées dans le code : Facebook et Instagram, LinkedIn pour le texte, YouTube pour les vidéos MP4; TikTok reste non publiable tant que Content Posting API n’est pas disponible, et X n’a pas d’adaptateur. Le mode immédiat ou programmé s’exécute après approbation. Le bouton d’approbation, la date de demande/date prévue, les horodatages réels par destination et les publications partielles sont maintenant distingués. L’action de reprise signale qu’elle ouvre une nouvelle série de tentatives, tandis que l’historique conserve les événements précédents.

Le calendrier global explique qu’un contenu publié apparaît à sa date réelle et un contenu à venir à sa date prévue; une carte expose les deux si elles diffèrent. Dans la fiche, un lien ouvre la matrice stratégique en conservant client, projet et mois. Le rapport précise que ses données peuvent provenir de collectes ou de saisies manuelles, que Du/Au filtrent la date de publication et que le relevé individuel conserve la date de collecte. Les synthèses publication/mois utilisent le dernier relevé par destination selon le modèle.

Syntaxes PHP des vues touchées et `git diff --check` vérifiés. Aucune publication ni collecte réelle n’a été lancée. La validation navigateur, responsive et par profil reste à réaliser.

## Lot UX 7 — changements intégrés

Le démarrage guidé porte maintenant sur les étapes essentielles et une seule première idée. L’invitation d’un collègue est facultative, afin que l’onboarding puisse se terminer pour un utilisateur seul. La progression utilise `role=progressbar`, expose sa valeur et marque l’étape essentielle suivante.

Le formulaire d’inscription transmet l’acceptation des conditions et de la politique, contrôlée aussi côté serveur. Le formulaire des intégrations API n’injecte plus les secrets déjà enregistrés dans le HTML; laisser le champ vide les conserve, tandis qu’une case permet de les effacer. Le layout fournit un lien d’évitement clavier, les messages flash sont annoncés par lecteur d’écran, le bouton du mot de passe de connexion expose son état, et les pages secondaires ne créent plus de landmarks `<main>` imbriqués.

Syntaxe PHP des fichiers touchés et `git diff --check` vérifiés. Les parcours responsive et par profil restent à contrôler dans un navigateur avec des comptes de recette. L’acceptation n’est pas horodatée en base et le stockage existant des secrets `app_settings` reste à chiffrer dans un chantier séparé.

## Complément de référence locale — 13 décembre 2026

La cartographie page/rôle/action/permission/état/test et l’inventaire des modules sont maintenant regroupés dans [`lot-0-cartographie.md`](lot-0-cartographie.md). En lecture seule, le tableau de bord a été contrôlé à 390 × 844 et le calendrier global à 1440 × 900; les captures sont visibles dans la session de travail mais n’ont pas été enregistrées dans le dépôt. Les résultats sont postérieurs aux modifications UX et ne remplacent pas une baseline « avant ».

Le lien « Accès agences » échoue dans le navigateur local. Le journal Apache montre une exception `Aucune organisation active` dans `AgencyConnectionService` lors de l’ouverture de `AgencyAccessController`. Il faut vérifier la membership/organisation du compte de recette et améliorer l’état d’erreur avant de considérer ce parcours comme validé.

`validation_request_regression_check.php` passe sur SQLite en mémoire avec un transport mail simulé. Les scripts `role_user_journey_check.php`, `access_ui_regression_check.php` et `dashboard_scope_regression_check.php` ont été inspectés, mais n’ont pas atteint leurs assertions : le client PHP CLI ne peut pas joindre MySQL sur `127.0.0.1`. Le lot 0 est donc terminé côté audit et documentation; la recette multi-profil, les captures archivées et le contrôle des permissions en base restent à reprendre après rétablissement d’une base locale de recette et des comptes adaptés.
