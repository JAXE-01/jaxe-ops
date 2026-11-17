# Publication Meta — procédure de production

## Configuration requise

- Domaine de l’app Meta : `strax.jaxecommunication.com`
- URI OAuth exacte : `https://strax.jaxecommunication.com/index.php/social-oauth/callback`
- Permissions demandées : `pages_show_list`, `pages_read_engagement`, `pages_manage_posts`, `instagram_basic`, `instagram_content_publish`
- La personne qui connecte une Page doit disposer de la tâche Facebook `CREATE_CONTENT`.
- Instagram doit être un compte professionnel lié à la Page Facebook sélectionnée.

Les utilisateurs ayant un rôle dans l’application Meta peuvent tester avant l’obtention de l’accès avancé. L’ouverture à tous les clients exige ensuite le Contrôle app et l’approbation des permissions par Meta.

## Déploiement

1. Déployer le code et conserver le `.env` de production hors de Git.
2. Exécuter `php scripts/database_deploy.php` puis vérifier qu’aucune migration n’est en attente.
3. Exécuter `php scripts/meta_readiness_check.php`.
4. Reconnecter les anciennes destinations : seules celles dont les permissions ont réellement été relues par Meta sont publiables.

## File programmée

Configurer dans cPanel une tâche cron chaque minute. Vérifier d’abord le chemin PHP avec `which php`, puis utiliser :

```cron
* * * * * /CHEMIN/VERS/php /home/c2268453c/public_html/strax/scripts/process_social_queue.php 20 >> /home/c2268453c/public_html/strax/storage/logs/social-queue.log 2>&1
```

Ce worker réalise maintenant les deux opérations liées :

1. il publie toutes les destinations approuvées dont l’échéance est atteinte ;
2. après chaque publication confirmée, il lance immédiatement la première collecte KPI.

Le cron doit être actif toutes les minutes. Une destination approuvée qui reste dans
le statut `Queued` après son heure prévue indique que cette commande n’est pas exécutée.
Vérifier alors le chemin PHP, le chemin absolu du projet et le fichier
`storage/logs/social-queue.log` dans cPanel.

Pour rafraîchir ensuite les statistiques des publications déjà diffusées, conserver
également une collecte périodique (par exemple toutes les six heures) :

```cron
17 */6 * * * /CHEMIN/VERS/php /home/c2268453c/public_html/strax/scripts/collect_social_metrics.php 50 >> /home/c2268453c/public_html/strax/storage/logs/social-metrics.log 2>&1
```

## Recette sans risque

1. Créer une connexion Meta pour le client de test.
2. Dans l’écran OAuth, cocher uniquement la Page de test et son Instagram lié.
3. Créer une publication immédiate avec une image JPEG publique en HTTPS.
4. Envoyer en validation puis approuver.
5. Vérifier le lien distant, l’identifiant externe et l’historique d’exécution.
6. Pour Facebook, utiliser l’action de suppression distante si le test doit être retiré. Pour Instagram, supprimer manuellement depuis Instagram tant que l’API ne fournit pas cette opération dans le flux retenu.

## Diagnostic

- `scripts/meta_readiness_check.php` : configuration et volumes, sans afficher les secrets.
- `scripts/meta_publication_regression_check.php` : transitions de file en base, sans appel Meta.
- Instagram conserve l’identifiant du conteneur pendant les relances. Il attend le statut `FINISHED`. Pour `ERROR` ou `EXPIRED`, vérifier le fichier et son URL avant de recréer la publication. Pour `PUBLISHED` sans identifiant de publication local, vérifier le compte Instagram avant de lancer un nouvel envoi.
- Une tâche Publication planifiée reste en cours jusqu’à la confirmation de toutes les destinations de son envoi. La confirmation termine la tâche et débloque les étapes suivantes.
- Une erreur Meta est conservée avec son code, sous-code et caractère temporaire pour rendre les reprises explicites.

## Connexions LinkedIn et TikTok

Dans **Comptes sociaux**, sélectionner le réseau et le client, préparer la connexion puis ouvrir **Connecter** sur la destination. L’autorisation s’effectue avec le compte à associer au client.

- LinkedIn requiert `LINKEDIN_CLIENT_ID` et `LINKEDIN_CLIENT_SECRET`. Activer Sign In with LinkedIn using OpenID Connect. Pour autoriser la publication texte d’un profil personnel, activer aussi Share on LinkedIn et accorder `w_member_social`. Enregistrer l’URI HTTPS configurée dans `LINKEDIN_REDIRECT_URI`.
- TikTok requiert `TIKTOK_CLIENT_KEY` et `TIKTOK_CLIENT_SECRET`. Activer Login Kit et enregistrer l’URI HTTPS configurée dans `TIKTOK_REDIRECT_URI`. La liaison du profil utilise `user.info.basic`. La collecte vidéo utilise `video.list` lorsqu’il est accordé. La publication TikTok dépend du produit Content Posting API et d’un adaptateur de publication.
- `php scripts/social-connectors-readiness.php` vérifie la présence des réglages sans afficher les secrets.
