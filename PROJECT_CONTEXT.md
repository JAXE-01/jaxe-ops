# Contexte du projet

Jaxe Ops centralise le travail éditorial des agences et équipes de communication. Le parcours relie clients, projets et campagnes aux calendriers mensuels, fiches contenu, briefs ou scripts, production, validation, publication et reporting.

L’application PHP MVC s’appuie sur MySQL ou MariaDB. Les fiches et briefs se gèrent depuis les livrables du calendrier projet. Le [README](README.md) décrit l’installation et les migrations.

L’échange éditorial utilise un classeur Excel à deux onglets ou un CSV à une ligne par livrable. Le modèle vise notamment les textes générés par IA. Les imports ciblent les livrables prévus dans le calendrier sélectionné et nécessitent une confirmation après aperçu. Les menus Import en masse et Validations en masse ouvrent les flux de traitement groupés depuis le menu latéral. L’import garde les règles de périmètre existantes; la validation groupée reprend les contrôles et synchronisations du workflow individuel.

La connexion persistante autorise un retour pendant 90 jours sur l’appareil. Cookie HttpOnly, jeton aléatoire avec empreinte en base, révocation à la déconnexion et contrôle du statut actif et du mot de passe lors de la restauration.

La publication sociale dispose d’une file de traitement et d’un historique. Instagram réutilise le conteneur média lors des relances. La tâche Publication se termine lorsque l’envoi est confirmé. L’écran Comptes sociaux permet de connecter LinkedIn et TikTok via OAuth. LinkedIn prend en charge la publication texte d’un profil avec `w_member_social`. TikTok permet de lier le profil et, avec `video.list`, de collecter ses vidéos. La publication TikTok nécessite un adaptateur et l’approbation de Content Posting API.
