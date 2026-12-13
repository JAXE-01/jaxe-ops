# STRAX V3 — Audit complémentaire et lots à exécuter

**État :** audit de code préliminaire; les parcours MySQL et multi-profils restent à recetter.
**Branche :** `codex/strax-v3.0-refonte-ux`
**Référence :** demandes UX/produit du 13 décembre 2026 et inspection des contrôleurs, modèles, vues, permissions et routes locales.

Ce document transforme les demandes en lots ordonnés. Il ne certifie pas les comportements qui exigent MySQL, des comptes par rôle ou les accès des fournisseurs sociaux. Les fonctionnalités existantes ne doivent pas être considérées comme validées en production.

## Constats vérifiables dans le code

| Domaine | État repéré | Conséquence / vérification à faire |
|---|---|---|
| Contexte du mois | `month-context-bar.php` est inclus par le layout avant le contenu de page; il forme une barre autonome. | Déplacer le sélecteur dans l’en-tête de page, à droite du titre, sans perdre le contexte client/projet/mois, les retours ni la disposition mobile. |
| Projet et vues | Le tableau contenu démarre en `list` si aucune vue n’est passée. Il a Liste/Kanban/Galerie; le calendrier de publication est une route distincte avec Mois/Semaine/Liste et son propre panneau. | Préférence par utilisateur/espace à concevoir; afficher le sélecteur de vue de façon constante. La vue Calendrier ne doit pas faire disparaître les autres commandes du projet. |
| Onglets projet | Vue d’ensemble et Contenus sont des ancres locales; Stratégie mène à la matrice et Résultats au reporting; Calendrier ouvre une autre route. | Les cinq sections ne sont donc pas encore cinq panneaux d’une même fiche. Préserver liens profonds, permissions, historique du navigateur et rechargement direct avant de décider entre navigation partielle et rendu serveur d’onglets. |
| Clients | `ModuleRegistry` expose nom, entreprise, logo, secteur, téléphone, e-mail, statut et relation; la liste montre à la fois nom et entreprise. `ClientModel` écrit une partie limitée de ces champs. Aucune relation multi-contact n’apparaît dans le modèle inspecté. | Ajouter un type Personne/Entreprise demande un vrai modèle de données, règles de migration, validation et adaptation des projets, documents et comptes liés. Ne pas assimiler automatiquement nom et entreprise. |
| Calendrier et jours fériés | Les fiches et exports éditoriaux stockent des temps forts mensuels. Les vues globales calculent des états prévu/réel; aucune source ou entité dédiée aux jours fériés n’a été repérée dans le parcours calendrier inspecté. | Distinguer le rappel éditorial d’un événement daté, une publication programmée et une publication réellement confirmée par destination. Définir pays, date fixe/mobile, confiance et provenance de l’événement. |
| Réseaux sociaux | L’écran indique Facebook/Instagram, LinkedIn texte et YouTube vidéo publiables; TikTok/X n’ont pas d’envoi disponible. Le code de collecte prend en charge LinkedIn, YouTube et TikTok. | Connecter un compte n’équivaut pas à pouvoir publier. Vérifier scopes approuvés, formats, limites et état de chaque destination avec des adaptateurs simulés; aucune publication réelle dans la recette. |
| Matrice | Il existe une banque de matrices et d’idées liées au client, avec affectation au projet/calendrier. Les fiches éditoriales peuvent également être travaillées sans cette synchronisation. | La matrice doit rester une aide stratégique facultative et ne pas devenir un prérequis de création directe. Vérifier l’ordre d’arrivée et l’historique avant de changer l’écran d’accueil. |
| Équipe et accès agence | `TeamController` délègue invitations/accès à `TeamInvitationService`; `AgencyAccessController` délègue l’organisation et les grants à `AgencyConnectionService`. La route peut échouer lorsqu’aucune organisation active n’est résolue (erreur déjà consignée dans l’audit). | Reproduire les 500 sur une base saine par profil; distinguer absence de rattachement, refus d’accès et erreur serveur, sans masquer le lien à un profil autorisé. |
| Administration SaaS | Le contrôleur SaaS autorise le superadmin et affiche les tenants et memberships, en lecture. Le commutateur d’espace et le filtrage de menu existent. | Il s’agit d’un socle d’observation, pas encore d’un centre complet de gestion SaaS. Garder le périmètre SaaS distinct des réglages d’agence et des réglages de l’espace client. |
| Import et aide | L’import éditorial et la validation en masse existent; aucun centre d’import commun à plusieurs types d’entités ni centre de demandes général n’a été identifié. | Ajouter ces hubs sans fusionner les formats, validations ou permissions métier de chaque module. |

## Ordre proposé

## Suivi d’exécution — 13 décembre 2026

| Lot | État | Livré / restant |
|---|---|---|
| 13 — Espace projet et préférences de vue | Partiel | Défaut Kanban, préférence personnelle et sélecteurs de vues partageables ajoutés. Stratégie et Résultats gardent leurs routes dédiées; leur intégration en sections embarquées reste à faire. Migration non appliquée et navigation à recetter en navigateur. |
| 14 — Fiche de tâche simplifiée | Partiel | Contexte de tâche remonté dans l’en-tête et libellés d’action raccourcis. La matrice rôle/statut complète et les contrôles clavier/responsive restent à recetter avec plusieurs profils. |
| 15 — Calendrier, indicateurs et jours fériés | Partiel | Définitions KPI documentées, jointure de complétion calendrier corrigée, rappels TG séparés des publications planifiées/confirmées et état partiel ajouté. Réconciliation SQL et recette des destinations restent bloquées par MySQL local indisponible. |

Les changements de code et leurs limites sont détaillés dans `docs/ui-ux/lots-13-15-audit.md`.

## Suivi d’exécution — lots 16 à 23

| Lot | État | Livré / restant |
|---|---|---|
| 16 — Création et modification de projet | Partiel | Audit des effets de synchronisation; explications du formulaire renforcées et confirmation serveur exigée pour les changements structurels d’un projet avec pipeline. Recette brouillon/actif/changement client et vérification des tâches après synchronisation restent à faire. |
| 17 — Contenu direct sans brief préalable | Audité | Création bloquée par le modèle actuel attaché aux quotas et plans. Définir origine directe, quota, validation et publication avant implémentation. |
| 18 — Répertoire client et contacts | Audité | Le modèle client ne porte pas encore de type Personne/Entreprise ni de contacts métier séparés. Établir la reprise des données et les règles de documents/consentement avant migration. |
| 19 — Matrice facultative et historique | Partiel | La bibliothèque client est maintenant l’écran d’accueil, sans sélection automatique. L’affectation reste facultative et les snapshots `content_compositions` existants doivent être recettés avec MySQL. |
| 20 — Comptes sociaux et capacités réelles | Audité statiquement | Capacités déclarées dans l’état projet; avant tout connecteur, vérifier documentation officielle, sandbox et idempotence. |
| 21 — Utilisateurs, équipe et accès | Audité statiquement | Rôles et permissions séparés partiellement; matrice complète multi-tenant/revocation requiert profils et base de recette. |
| 22 — Démarrage et cibles client | Audité | Onboarding projet présent, tâche cibles/relances fiables dépend des contacts, consentements et fournisseur. |
| 23 — Centre d’import | Audité | Import éditorial avec aperçu déjà présent; catalogue multi-domaines dépend des schémas stables et de règles de dédoublonnage par type. |

Le détail factuel et les garde-fous sont dans `docs/ui-ux/lots-16-23-audit.md`. Les audits ne valent pas recette fonctionnelle; les extensions de schéma restent suspendues à la base MySQL de recette.

Chaque lot comprend d’abord l’audit et les critères d’acceptation, puis les changements ciblés et la recette. Les lots marqués **bloqués par MySQL** nécessitent une base de recette isolée et des utilisateurs synthétiques avant certification.

| Lot | Priorité | Périmètre et proposition | Dépendances / sortie attendue |
|---|---|---|---|
| **11 — Erreurs d’accès critiques** | P0 | Diagnostiquer les erreurs 500 de Mon équipe et Accès agence; vérifier rôles, rattachements organisationnels, comptes sans organisation et droits de lecture/gestion. Remplacer les cas fonctionnels attendus par des états explicites. | MySQL local/récette indispensable. Aucun changement de permission par simple correction d’écran. Résultat par profil, sans 500 non expliqué. |
| **12 — En-tête et densité** | P1 | Intégrer le mois de travail à droite du titre; conserver retour/mois/contexte. Remplacer les actions purement redondantes par des icônes avec libellé accessible, tooltip et focus; raccourcir les commandes contextuelles (« Type » si le contexte rend le sens évident). Ajouter petits indicateurs de chargement uniquement aux chargements asynchrones, sauvegardes et transitions qui prennent du temps. | Réutiliser les tokens et contrôles existants. Aucun bouton ne devient ambigu ou inaccessible. |
| **13 — Espace projet et préférences de vue** | P1 | Définir Kanban par défaut, avec préférence utilisateur modifiable dans Paramètres. Maintenir un sélecteur Liste/Kanban/Galerie/Calendrier visible et cohérent; organiser Vue d’ensemble, Stratégie, Contenus, Calendrier et Résultats comme sections d’une même fiche, en gardant des URL partageables et les permissions actuelles. | Commencer par cartographier navigation, back/forward, liens profonds et chargements. Calendrier garde ses vues Mois/Semaine/Liste sans changement brutal de chrome. |
| **14 — Fiche de tâche simplifiée** | P1 | Auditer Brief/Script, Production, Tournage, Montage, validations, Publication et KPI. Réorganiser l’en-tête (client, projet, contenu, étape, responsable, échéance), une prochaine action principale, le contexte utile, médias/commentaires/historique et les erreurs/prérequis. Réduire les actions visibles selon l’étape. | Matrice étape × statut × rôle × permission avant design. Ne pas modifier implicitement les transitions métier; vérification clavier et navigation retour. |
| **15 — Calendrier, indicateurs et jours fériés** | P1 | Documenter la source, période et définition de chaque indicateur; vérifier les agrégations et destinations partielles. Ajouter les événements fériés/temps forts comme couche de calendrier distincte avec couleur « rappel non programmé », couleur « publication programmée » et couleur « publiée/confirmée ». Distinguer une date mobile estimée d’une date confirmée et garder la provenance/pays. | Base et rapports isolés pour réconcilier les totaux. Recette événements fixes/mobiles, dates répétées, jours sans contenu, plusieurs destinations et échec partiel. Aucune publication réelle. |
| **16 — Création et modification de projet** | P1 | Auditer le formulaire de création puis édition : client, type, dates, forfait/quotas, réseaux, rôles, calendrier et politique de validation. Expliquer les champs conditionnels, validations et valeurs conservées. En édition, prévenir les changements qui reconfigureraient rétroactivement les tâches existantes. | Définir les règles métier avant retouche visuelle; recettes brouillon, invalides, doublon, projet en cours et changement de client. |
| **17 — Contenu direct sans brief préalable** | P1 | Permettre d’ajouter au calendrier un visuel/vidéo déjà produit sans matrice ni brief, avec minimum de titre, type, date, réseau et fichier/aperçu. Tracer l’origine « direct », garder l’historique et proposer un brief facultatif sans bloquer la programmation. | Décider quelles étapes restent obligatoires selon la politique du projet; l’import en masse doit pouvoir créer ce même type de livrable. Ne pas contourner les validations applicables. |
| **18 — Répertoire client et contacts** | P2 | Introduire `type_client` Personne/Entreprise; afficher le logo quand il existe, sinon une icône personne/organisation. Pour une personne, utiliser son nom comme identité principale; pour une entreprise, montrer la raison sociale et les contacts associés sans doublon. Enrichir la fiche, contacts avec fonctions/préférences, documents, activités et historique. | Migration avec valeurs historiques et règle de compatibilité; contact séparé du client; contrôle tenant/grants, consentement et accès aux documents. |
| **19 — Matrice facultative et historique** | P2 | Arrivée sur la liste des matrices, filtres/recherche et historique des idées, usages et synchronisations; action « Créer » explicite. Garder un mode stratégie facultatif et expliquer les contenus qui n’en proviennent pas. | Le Lot 17 permet les contenus directs; préciser les relations et snapshots pour ne pas réécrire les contenus déjà créés. |
| **20 — Comptes sociaux et capacités réelles** | P1 | Faire une matrice par réseau : connexion, renouvellement, permissions, publication texte/image/vidéo/carrousel, statistiques, limites, erreurs, réessai et retrait. Diagnostiquer Instagram, puis combler LinkedIn/TikTok/YouTube uniquement sur les capacités approuvées et supportées. Montrer les capacités au moment du choix de destination. | MySQL + sandbox/fixtures fournisseurs. Vérifier la documentation officielle à jour avant codage des connecteurs. Recette transport simulé, idempotence et erreurs partielles; aucun post réel. |
| **21 — Utilisateurs, équipe, accès et réglages** | P1 | Recetter création, modification, suspension/révocation et suppression logique des comptes; séparer rôle d’espace, rôle métier, accès client/agence et rôle superadmin. Regrouper Paramètres par audience (personnel, espace, agence, SaaS) et réduire la densité sans changer les droits. | Après le Lot 11; matrice de permissions serveur par profil et tenant. Distinguer désactivation, révocation de membership et suppression avec historique. |
| **22 — Démarrage et cibles client** | P2 | Ajouter pour chaque client une tâche de configuration des cibles (audience/personas, besoins, validation) avec responsable, échéance, import, état et relances planifiées. Rendre les rappels réglables et arrêter les relances dès que la tâche est close. | S’appuyer sur contacts et droits des Lots 18/21. Auditer e-mail/Slack disponibles, fréquence, erreurs, fuseau horaire et arrêt; éviter les messages réels dans les tests. |
| **23 — Centre d’import** | P2 | Remplacer le point d’entrée unique par un catalogue guidé : contenus/briefs/scripts/médias, clients/contacts, cibles, matrices et projets si leurs schémas sont prêts. Chaque type a son modèle, mapping, aperçu, erreurs par ligne, mode ajout/mise à jour, dédoublonnage et rapport de résultat. | Les imports s’activent au fil des lots de données correspondants; commencer par le routage UX et réutiliser l’import éditorial, sans « écrasement » implicite. |
| **24 — Centre d’aide et de demandes** | P2 | Permettre de déclarer une question, un blocage, un bug ou une suggestion avec page concernée, description, capture/pièce jointe, urgence et suivi d’état; donner au support une file avec attribution et réponse. | Définir confidentialité, visibilité par tenant, rétention et destination support avant d’ajouter des envois externes. |
| **25 — GRC et échanges client** | P3 | Construire une timeline client, contacts multiples, modèles e-mail/WhatsApp/SMS, demandes et rapports client; programmer les messages et campagnes utiles (notamment fêtes) avec état de livraison et relance sûre. | Dépend des Lots 18, 22 et 24. D’abord préférences et consentements par canal, opt-out, fuseau horaire, validation du modèle, prestataires/coûts, limites et journal d’audit. SMS/WhatsApp ne sont pas activés sans fournisseur et consentement configurés. |
| **26 — Espace Administration SaaS** | P3 | Concevoir un espace séparé : tenants/organisations/memberships, plans et abonnements, limites/usage, états de service, connecteurs globaux, demandes support, opérations de migration/maintenance, journaux d’audit et gestion des comptes superadmin. | Rôles SaaS dédiés et moindre privilège. Accès support aux tenants limité, temporaire et audité; pas d’impersonation silencieuse. Ce lot ne change pas les menus agence/client. |
| **27 — Recette finale et livraison** | P0 après lots | Rejouer les parcours par profil et tenant, formulaires, erreurs, clavier, 360/768/1024/1440 px et zoom 200 %. Produire captures expurgées, liste des défauts ouverts et preuves des tests. | Base MySQL isolée, comptes direction/chef de projet/CC/création-vidéo/client interne/client externe et environnements de fournisseurs simulés. |

## Séquence recommandée

1. Rétablir une base MySQL de recette isolée et résoudre le Lot 11; la base locale ne répond pas actuellement.
2. Livrer les changements visuels transverses du Lot 12, puis l’espace projet du Lot 13 et la fiche de tâche du Lot 14.
3. Traiter ensemble calendrier/jours fériés (Lot 15), projet CRUD (Lot 16) et contenu direct (Lot 17), afin de garder un seul modèle d’état éditorial.
4. Poser le modèle client/contact (Lot 18), puis matrice (Lot 19), onboarding (Lot 22) et imports correspondants (Lot 23).
5. Auditer les intégrations sociales (Lot 20) en environnement sans publication réelle; traiter équipe/réglages (Lot 21) en parallèle selon accès MySQL.
6. Créer l’aide (Lot 24), puis construire la GRC (Lot 25) et l’espace SaaS (Lot 26) avec sécurité, consentements et journaux établis.
7. Achever la recette globale au Lot 27. Le Lot 10 précédent demeure partiel jusqu’à cette recette et à la correction des défauts identifiés.

## Risques et choix à trancher pendant les lots

## Avancement des lots 11 et 12 — 13 décembre 2026

- **Lot 11, code :** les pages gèrent explicitement l’absence d’organisation; Accès agence renvoie un état 403 explicite pour les rôles sans droit de gestion. Les permissions existantes (`users.view`, `users.manage`, Owner/Admin) sont conservées. Les opérations d’équipe exigent toujours une organisation.
- **Lot 11, recette :** non terminée. MySQL reste indisponible : MariaDB ne peut pas écrire `C:\xampp\mysql\data\ibdata1` et `aria_log_control`; le port 3306 est fermé. Ne pas modifier les ACL ni restaurer des fichiers de données dans le cadre de cette correction.
- **Lot 12, code :** mois de travail intégré à droite du titre, contexte de navigation conservé, champ contextuel raccourci à « Type ». Les indicateurs asynchrones et de sauvegarde déjà présents sont conservés.
- **Lot 12, recette :** PHP lint et `git diff --check` passent. Recette navigateur responsive, profils et interactions clavier à refaire lorsque le serveur local est démarrable.

- Ne pas traiter l’existence d’un calendrier éditorial comme une obligation d’avoir une matrice ou un brief.
- Une publication n’est « publiée » que si la destination confirme son résultat; plusieurs destinations d’un même contenu peuvent avoir des états différents.
- Les fêtes mobiles ou événements récurrents ne doivent pas recevoir une date certaine sans source et année vérifiées; le rappel peut être visible avant confirmation.
- Éviter des relances client illimitées : cadence configurable, propriétaire, suspension et arrêt automatiques requis.
- La création des demandes client et l’automatisation marketing GRC sont des modules distincts; le centre d’aide ne doit pas exposer des échanges confidentiels à tous les membres.
- Toute administration SaaS et consultation client doit être auditée au niveau serveur et isolée par tenant.
