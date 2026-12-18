# Tâches, vidéos et validations client — décembre 2026

## Changements codés

- La file active « Mon travail » ne compte plus les tâches bloquées, à faire ou en cours dont l’échéance est à plus de 15 jours. Elles deviennent visibles à l’approche de leur échéance. Les tâches sans date restent visibles pour éviter de les perdre.
- Après la fin d’un mois éditorial et 7 jours de grâce, un passage quotidien peut marquer `Echouee` les tâches `A faire` ou `En cours` des mois précédents. Les tâches `Bloquee` ne sont pas imputées à l’agent. Les lignes et fichiers restent en base et le filtre « Non réalisées » permet de les retrouver.
- Le brief/script vidéo contient maintenant le texte final de publication, sauvegardé dans le champ `description_publication` commun.
- Le projet possède un réglage d’exports vidéo : un export avec son par défaut ou deux exports (avec et sans son). Le réglage global historique n’est plus présenté dans Paramètres.
- Les réglages de validation sont regroupés sous « Paramètres → Validation & workflow »; les règles générales servent de valeurs par défaut et chaque projet conserve ses propres règles et responsable.
- La tâche mensuelle Calendrier devient « Importer le calendrier et les briefs/scripts du mois » et contient un lien préfiltré vers le Centre d’import. Les tâches Brief/Script individuelles sont conservées.
- Une tâche Tournage peut confirmer une session pour plusieurs contenus du même projet et du même mois. Le disque et dossier communs peuvent être remplacés par contenu; chaque tâche conserve les métadonnées de stockage et passe au statut terminé.
- Les fichiers vidéo acceptent les rôles `video_with_sound`, `video_without_sound` et `video_rush`. L’export « avec son » est le seul fichier vidéo sélectionné par le workflow de publication StraX. Un projet configuré avec deux exports exige aussi un fichier classé « sans son ».
- Les e-mails de rappel d’échéances regroupent les tâches par domaine (calendrier/contenus, production visuelle, tournage/montage, validation, publication/résultats) et utilisent le gabarit HTML Strax existant.
- L’upload YouTube utilise une session reprenable par segments de 8 Mio; l’URI de session est chiffrée en base et la progression peut reprendre après interruption. Les événements de publication conservent les durées d’initialisation et de transfert distant.
- Les uploads de fichiers journalisent le nombre d’octets, le nombre de fichiers et la durée côté serveur. Le formulaire AJAX affiche le temps navigateur, la mesure serveur et le temps total.
- Après une validation interne positive, une file regroupe les contenus prêts du calendrier et repousse son échéance à 30 minutes après la validation interne la plus récente. Un worker CLI traite cette file; les destinataires et résultats sont conservés par adresse.
- Les contacts doivent être explicitement autorisés à valider et avoir consenti aux e-mails. Chaque contact reçoit une URL personnelle avec preuve non réversible stockée en base; elle est limitée aux livrables du digest et devient invalide si le lien est révoqué, expire, ou si le contact est désactivé.
- Les avis clients enregistrent le contact, la décision, le commentaire et l’horodatage sans changer l’état du workflow. Le chargé de clientèle reste responsable de la décision finale.
- Un lien WhatsApp prérempli est proposé uniquement avec consentement explicite et n’envoie rien automatiquement. Aucun transport de publication LinkedIn/TikTok n’est ajouté au parcours réel; LinkedIn demeure limité au texte existant et TikTok reste bloqué tant que ses habilitations et la recette du transport ne sont pas établies. Le transport de recette isolé est `scripts/fixtures/SocialProviderTestTransport.php`; il ne fait aucun appel réseau et exige `w_member_social` pour LinkedIn ainsi que l’activation produit et `video.publish` pour TikTok.

## Activation / recette requise

- Appliquer `database/migrations/20261218_001_expired_workflow_tasks.sql` avant d’exécuter le script d’expiration.
- Appliquer `database/migrations/20261218_002_monthly_import_and_filming_sessions.sql` avant d’utiliser la confirmation groupée d’un tournage. Cette migration renomme les tâches mensuelles existantes et crée les tables de session.
- Configurer le cron quotidien documenté dans README pour `scripts/expire_monthly_work.php`. La grâce retenue est de 7 jours, au milieu de la fourchette 5–10 demandée.
- Après la migration `20261218_003_resumable_upload_and_client_review.sql`, configurer le cron toutes les cinq minutes pour `scripts/send_validation_client_digests.php`.
- La migration `20261218_003_resumable_upload_and_client_review.sql`, le worker et les liens personnels doivent encore être vérifiés sur une base MySQL de recette; la base MySQL locale est indisponible.
- Aucun courriel ou post social réel n’a été émis pendant cette intervention.

## Capacités de publication vidéo observées

- Le studio actuel permet un dépôt MP4 vers YouTube. Son adaptateur lit entièrement le fichier en mémoire et utilise l’envoi multipart; les grandes vidéos peuvent donc paraître lentes ou échouer avec une pression mémoire. Une mesure réelle des temps de transfert reste à faire; l’envoi reprenable YouTube est à implémenter.
- LinkedIn est publié en texte seulement dans l’adaptateur actuel; l’API LinkedIn propose des vidéos, mais elles ne sont pas raccordées ici.
- TikTok est connectable/collectable, mais la publication est bloquée par le code en attendant l’approbation Content Posting API et un adaptateur.
- Le workflow depuis la tâche Publication prend l’export Montage classé « avec son ». Le studio social autonome garde son propre sélecteur de média et n’hérite pas encore de cette sélection.
- Instagram permet côté API les vidéos, Reels et carrousels mixtes, mais le studio StraX actuel n’accepte pour Instagram qu’une image JPEG. L’API Meta exige un média accessible publiquement et distingue la création du conteneur, l’envoi éventuel et la publication; son upload reprenable des grandes vidéos n’est pas raccordé dans l’adaptateur présent.

## Prochains lots

1. Recetter les compteurs par rôle/tenant et les bornes mois +6/+7/+8 sur une base MySQL isolée; configurer le cron après application des migrations.
2. Recetter le Centre d’import depuis la tâche mensuelle, avec conservation des tâches détaillées par livrable.
3. Appliquer la migration de sessions et vérifier sur MySQL permissions, sélection multi-contenu et surcharges de stockage.
4. Vérifier en navigateur la classification des exports et la sélection exclusive de la vidéo avec son; le studio social autonome reste à raccorder.
5–8. **Recette requise :** vérifier les temps d’upload navigateur/serveur, reprendre un upload YouTube interrompu sur sandbox, tester le worker après 30 minutes sur MySQL, valider l’accès par lien de contact sur plusieurs contacts, révoquer/expirer des liens, contrôler les états SMTP incertains et valider les liens WhatsApp avec consentement. Aucun e-mail ou post réel ne doit être envoyé pendant les tests.

## Références fournisseurs

- TikTok Content Posting API : https://developers.tiktok.com/docs/en/content-posting-api-overview
- TikTok Direct Post : https://developers.tiktok.com/docs/en/content-posting-api-get-started
- Instagram Content Publishing : https://developers.facebook.com/documentation/instagram-platform/content-publishing
- LinkedIn Posts API : https://learn.microsoft.com/en-us/linkedin/marketing/community-management/shares/posts-api?view=li-lms-2026-11
- LinkedIn Videos API : https://learn.microsoft.com/en-us/linkedin/marketing/community-management/shares/videos-api?view=li-lms-2026-09
- YouTube `videos.insert` : https://developers.google.com/youtube/v3/docs/videos/insert
- YouTube resumable upload : https://developers.google.com/youtube/v3/guides/using_resumable_upload_protocol
