# Audit UI/UX des paramètres — 18 décembre 2026

## Périmètre et méthode

Revue des routes servies par `SettingsController`, de la navigation du layout, des formulaires actifs et des points d’entrée du workflow projet. Les captures utilisateur ont servi à repérer la densité et l’absence de responsable de validation interne. L’audit statique ne certifie pas le rendu dans tous les profils : MySQL local et une session navigateur de recette restent nécessaires.

## Décisions et corrections intégrées

- Les validations **interne** et **client** sont désormais déterminées au niveau du projet. L’héritage applique les valeurs de départ de l’organisation : Agence = interne + client; Entreprise = interne uniquement. Les organisations historiques dont le type ne peut pas être reconnu gardent le défaut prudent Agence.
- Le panneau Paramètres ne présente plus les validations interne/client comme des interrupteurs globaux. Les projets héritent des valeurs, ou peuvent les personnaliser.
- Le responsable interne est choisi parmi les comptes Admin/CC actifs de l’entreprise. Une adresse e-mail syntaxiquement invalide est refusée. Le défaut entreprise peut être remplacé pour chaque projet; si aucun choix n’est fait, le système utilise le défaut puis le chargé de communication du projet.
- Lors d’un changement de responsable, les tâches de validation encore assignées à l’ancien responsable hérité sont réattribuées sans toucher à leurs dates, états ou réaffectations manuelles. Les étapes et décisions déjà créées pour un contenu sont conservées.
- Les sections de réglages sont accessibles comme sous-menus de Paramètres dans la barre latérale desktop et dans le menu « Plus » sur mobile. Le second menu de sections dans la page Paramètres a été retiré; l’accueil garde les cartes de navigation.
- Les clés de validation restent dans `app_settings` avec le tenant dans leur nom. Aucune migration n’est requise. Les champs globaux historiques `internal` et `client` sont ignorés pour les nouveaux contenus afin qu’ils ne contournent pas les règles du projet; le réglage historique du brief reste pris en charge.

## Revue des écrans/sections

| Section | Usage et portée observés | Constat UX / workflow | Suite recommandée |
| --- | --- | --- | --- |
| Vue d’ensemble | Cartes d’accès, compteurs et résumé des rôles | Les cartes donnent plusieurs entrées vers des rubriques, alors que la page active avait aussi un panneau secondaire répétant la navigation. Menu secondaire retiré; conserver les cartes comme point de départ. | Vérifier les cartes selon les droits de chaque profil. |
| Rôles projet et identité | Rôles par défaut, nom/logo de navigation | Les valeurs de rôles sont dans des clés d’application sans portée tenant claire; ne pas les présenter comme réglages propres à une entreprise. | Décider du scope entreprise et de la reprise des valeurs avant migration. |
| Validations par défaut | Règle d’approbation du brief et responsable de validation interne | Les anciennes options client/interne étaient globales, incompatibles avec la règle par projet. Elles sont retirées de ce formulaire. Responsable par défaut ajouté; les règles d’approbation restent modifiables dans le projet. | La table actuelle représente une tâche et un responsable. Le multi-approbateur avec quorum nécessite un modèle de décision séparé. |
| Types & workflow vidéo | Types de projet/abonnement, objectifs, option du second export vidéo | Un seul paramètre technique du pipeline vidéo est dynamique; la plupart des étapes et dépendances sont codées dans `PipelineService`. La juxtaposition types, objectifs et workflow rend la rubrique peu prévisible. | Séparer à terme « Référentiels » de « Workflow » et inventorier les étapes avant de les rendre configurables. |
| Réseaux & KPI | Configuration JSON des réseaux et indicateurs | Un éditeur JSON brut est difficile à utiliser et les clés sont globales. Une erreur de format peut affecter les rapports. | Prévoir un formulaire structuré avec validation de schéma et portée affichée. |
| Apparence & préférences | Palette, vue projet personnelle | Deux portées différentes sont réunies : préférence personnelle et apparence partagée. | Séparer « Mes préférences » de « Apparence de l’espace ». |
| Contraste WCAG | Vérification des couleurs | Outil orienté administration, distinct des préférences courantes. | Le garder dans Accessibilité/Administration, avec recommandations exportables. |
| Permissions et exceptions | Matrice globale de rôles et exceptions individuelles | Fort impact métier; la portée globale est peu évidente et ces actions ne sont pas des préférences ordinaires. | Regrouper sous « Accès », réserver aux gestionnaires et journaliser les changements. |
| Dolibarr | Connexion, mappings et synchronisation | Opérations d’intégration réunies; portée globale historique non visible au premier regard. | Afficher organisation connectée et état du dernier test/synchronisation; secrets masqués. |
| Réseaux sociaux & API | Secrets OAuth/webhooks/API | Les secrets masqués et leur conservation à champ vide sont déjà en place; une connexion de compte social se gère aussi dans Comptes sociaux, ce qui peut sembler redondant. | Distinguer clairement paramètres développeur (clés) et connexions de comptes (Comptes sociaux). |
| Notifications de validation | Envoi récapitulatif au responsable désigné | La capture indique un refus SMTP du destinataire principal, code 550. Le code regroupe les résultats et expose le statut d’échec, mais le serveur peut refuser une adresse valide pour une politique de boîte/domaine. Le formulaire empêche maintenant les adresses mal formées, sans prétendre garantir l’acceptation SMTP. | Après déploiement, contrôler l’adresse choisie, puis le journal SMTP côté hébergeur; aucun envoi de test n’a été déclenché. |

## Paramètres de workflow identifiés

- **Déjà pilotables par projet :** cadence et créneaux, quotas et type, mode Publication/Livraison, validations Brief/Script et interne/client, responsable client, assignations de rôles, réseaux sociaux ciblés.
- **Désormais pilotable :** responsable interne par défaut et surcharge au niveau du projet.
- **Encore codés dans le pipeline :** ordre/dépendances et intitulés des étapes, délais relatifs par étape, assignee de certaines étapes, règles de transition et collecte. L’option « second export vidéo » est l’exception configurable.
- **Canal de notification :** le transport SMTP est utilisé; la destination dépend de l’adresse du responsable de tâche. Le code 550 observé est un refus du serveur destinataire, distinct d’un refus d’autorisation de Strax.
- **Portée partagée :** plusieurs réglages métier, permissions et connecteurs s’appuient sur `app_settings`/`role_permissions` sans `tenant_id`. Cette limite est connue et la correction présente ne change pas leur portée ni les autorisations.

## Recommandations classées

1. **P1 — Recette validations :** tester organisation Agency et ClientCompany, héritage, personnalisation projet, responsable valide/inactif, changement de responsable et conservation des assignations manuelles sur MySQL isolé.
2. **P1 — Échec SMTP :** vérifier le courriel réel sélectionné puis le log du fournisseur; fournir au support une référence d’échec sans exposer de secrets.
3. **P2 — Architecture navigation :** les entrées sont désormais dans la barre latérale; regrouper ensuite Réglages métier, Interface, Accès et Connecteurs par audience, avec leur portée visible.
4. **P2 — Workflow configurable :** avant toute interface d’édition des étapes, produire une matrice étape × type de projet × mode de livraison × statut × permission; stocker les définitions par version pour protéger les pipelines existants.
5. **P2 — Formulaires KPI et réseau :** remplacer les blocs JSON par des formulaires validés et expliciter l’état de connexion.

## Limites de la vérification

Pas de migration ni d’envoi externe requis par ces changements. Le lint PHP et le contrôle du diff sont exécutés avant livraison. L’application en navigateur et la validation transactionnelle MySQL restent à faire; l’état local antérieur indique que MySQL sur `127.0.0.1:3306` était indisponible.
