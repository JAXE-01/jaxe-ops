# Lots 21 à 23 — recette et conception

**Branche :** `codex/strax-v3.0-refonte-ux`  
**État au 15 décembre 2026 :** contrôles statiques et isolés effectués; parcours MySQL multi-tenant non certifiés. Le service 3306 est arrêté. Une copie temporaire sur 3307 n’a pas chargé les tables système `mysql.plugin`/`mysql.servers`; elle a été arrêtée puis supprimée, sans démarrer ni modifier le datadir d’origine.

## Lot 21 — Utilisateurs, équipe, accès et réglages

### Modèle d’accès à préserver

| Niveau | Source observée | Portée |
|---|---|---|
| Compte global | `users` (identité, rôle métier, statut, mot de passe) | Compte de connexion partagé entre ses adhésions; ne pas supprimer depuis une entreprise. |
| Adhésion entreprise | `tenant_memberships` (`tenant_id`, `organization_id`, `membership_role`, `status`) | Activer, suspendre, réactiver ou retirer l’accès dans l’entreprise courante. Propriétaire protégé. |
| Correspondance Dolibarr | `dolibarr_user_mappings` | Les opérations d’adhésion ne la modifient pas. |
| Préférence personnelle | `UserPreferenceModel` | Valeurs propres à l’utilisateur, par exemple sa vue projet par défaut. |
| Réglages métier | `app_settings` et `role_permissions` | Schéma actuellement global, sans `tenant_id`; l’écran le signale. Ne pas les présenter comme isolés par agence. |
| Administration SaaS | Routes dédiées super-administrateur | Gestion de plateforme distincte des réglages d’entreprise. |

### Résultat de la vérification possible

`managed-user-scope-regression-check.php` utilise SQLite mémoire et vérifie les éditions simples/groupées, le compte partagé, le propriétaire et la conservation des lignes utilisateur/Dolibarr. Elle a été exécutée après le push : **9 assertions OK**. Cela ne remplace pas la recette MySQL à deux tenants.

La recette bloquée doit couvrir, sous deux tenants synthétiques : ajout/invitation, modification d’un compte non partagé, modification d’un compte partagé, suspension et réactivation de l’adhésion, retrait d’une adhésion suspendue, compte global inactif, rôle Owner, action groupée mixte, session active après révocation, et contrôle que `users` et `dolibarr_user_mappings` n’ont pas changé lors des opérations d’adhésion.

### Réglages — règle de présentation

- **Personnel :** préférences de l’utilisateur connecté.
- **Entreprise/agence :** réglages de tenant seulement lorsqu’ils existent réellement dans ce périmètre.
- **Intégrations globales :** connecteurs partagés, accès réservé aux rôles d’administration concernés et libellé indiquant leur portée.
- **SaaS :** configuration de plateforme uniquement pour les super-administrateurs.

Ne pas migrer `app_settings` ou `role_permissions` vers les tenants avant d’avoir choisi la valeur de reprise, les droits de gestion et la stratégie de conflits. La recette UI peut valider les libellés; elle ne certifie pas l’isolation inexistante dans le schéma.

## Lot 22 — Tâche de configuration des cibles client

### Parcours proposé

Créer une tâche de démarrage liée au **client**, et non une tâche de production répétée par projet. Elle sert à compléter ou actualiser les personnes cibles, leurs besoins, objections, critères de décision, messages validés, offres et canaux pertinents. Les personas existants restent les fiches de référence; la tâche est le suivi de complétion, pas un deuxième référentiel.

1. À la création d’un client, créer une tâche « Configurer les cibles » si aucun profil cible exploitable n’existe.
2. Affecter un responsable interne; définir une échéance et un état `À faire`, `En cours`, `Attente client`, `À valider`, `Terminé` ou `Suspendu`.
3. Enregistrer les champs complétés, la source et la date de validation. Un changement de données après validation rouvre la tâche uniquement sur action explicite.
4. Afficher la tâche dans Démarrage, Mon travail et la fiche client, avec un lien direct vers les champs incomplets.
5. Autoriser un import dédié après stabilisation des colonnes Persona et de leur dédoublonnage client.

### Relances et canaux réellement disponibles

- **E-mail :** `StraxMailTransport` fournit SMTP TLS/SSL; les invitations d’équipe et certaines notifications de workflow l’utilisent. L’envoi dépend de la configuration SMTP de l’instance.
- **Slack :** aucun transport/API Slack n’a été trouvé dans le code applicatif. Ne pas promettre ni simuler de relance Slack avant une intégration réelle.
- **SMS/WhatsApp :** consentements de contacts existent au schéma, mais aucun fournisseur d’envoi n’est intégré dans ce lot.
- **Fréquence proposée :** choix par entreprise parmi désactivée, hebdomadaire ou tous les 3 jours; maximum de 3 relances automatiques par tâche. Une relance manuelle reste possible par un gestionnaire.
- **Arrêt :** fermer, suspendre, changer le responsable/client, refuser le canal ou perdre le consentement arrête les prochains envois. Une clé d’idempotence unique par tâche et échéance évite les doublons de cron.
- **Échecs :** garder date, destinataire, canal, résultat et référence technique; afficher l’échec sans révéler les secrets SMTP; permettre une relance manuelle après correction.

Avant le schéma, décider le fuseau horaire de l’entreprise, le propriétaire du rappel, le comportement lorsque l’adresse manque, les règles de conservation et les droits de lecture du client externe. Les tests doivent remplacer SMTP par un transport simulé et vérifier clôture, suspension, retrait du consentement, échec, retry idempotent et échéance passée.

## Lot 23 — Centre d’import

### Catalogue livré

`/import-masse` présente maintenant un catalogue avec la famille éditoriale active et les domaines non disponibles explicitement désactivés. Les familles Clients/contacts, Cibles/personas, Matrices/idées, Projets et Médias seuls ne proposent pas de lien trompeur ni d’import partiel non supporté.

### Routage cible et contrat commun

Chaque famille activée aura son écran métier et conservera ses permissions. Le catalogue ne devient pas un importeur générique aveugle.

1. Choisir la famille, puis le périmètre requis (client, projet, mois).
2. Télécharger le modèle versionné et renseigner les identifiants stables ou une clé de rapprochement explicitement documentée.
3. Envoyer le fichier; mapper les colonnes inconnues sans écriture en base.
4. Afficher ajouts, mises à jour proposées, doublons, références absentes, champs ignorés et erreurs ligne par ligne.
5. Choisir explicitement `Ajouter` ou `Mettre à jour`; `Ajouter` est le choix par défaut. Aucun écrasement implicite.
6. Confirmer avec token CSRF et aperçu lié à l’utilisateur, au périmètre et au fichier; revalider les droits et les conflits côté serveur.
7. Afficher le rapport final par ligne avec l’identifiant créé/modifié et permettre l’export des erreurs.

Règles par domaine : éditorial par IDs livrable/calendrier; client par référence externe ou combinaison contrôlée nom/type/téléphone; contact par référence ou e-mail unique à l’intérieur du client; persona par référence ou libellé stable à l’intérieur du client; matrice/idée par ID client/matrice; projet par référence externe et client. Les médias seuls exigent un identifiant de livrable et des limites de fichier; ils ne sont pas assimilés à des contenus directs.

**Sécurité et intégrité :** taille/type de fichier contrôlés, CSRF, protection contre les formules CSV, cloisonnement tenant/grants, validation des références, limites par ligne et transaction des seules lignes confirmées. Les conflits interdisent une mise à jour tant qu’un choix déterministe n’est pas affiché. Les modèles de cibles restent désactivés jusqu’à la livraison du Lot 22.

### Vérifications restantes

MySQL de recette indisponible sur `127.0.0.1:3306`; la migration des contacts n’a pas été appliquée dans une base de recette ici. La copie isolée n’a pas pu démarrer complètement à cause de ses tables système MariaDB; ne pas appliquer une migration ou retenter sur le datadir original tant que ce démarrage n’est pas réparé. Aucun envoi SMTP/Slack réel ni aucune modification de données Dolibarr n’a été fait pendant cette passe.
