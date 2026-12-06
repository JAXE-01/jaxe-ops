# Contexte du projet

Jaxe Ops centralise le travail éditorial des agences et équipes de communication. Le parcours relie clients, projets et campagnes aux calendriers mensuels, fiches contenu, briefs ou scripts, production, validation, publication et reporting.

L’application PHP MVC s’appuie sur MySQL ou MariaDB. Les fiches et briefs se gèrent depuis les livrables du calendrier projet. Le [README](README.md) décrit l’installation et les migrations.

L’échange éditorial utilise un classeur Excel à deux onglets ou un CSV à une ligne par livrable. Le modèle vise notamment les textes générés par IA. Les imports ciblent les livrables prévus dans le calendrier sélectionné et nécessitent une confirmation après aperçu. Les menus Import en masse et Validations en masse ouvrent les flux de traitement groupés depuis le menu latéral. Les consignes de chaque colonne du brief créatif sont intégrées au modèle Excel/CSV dans une ligne `INSTRUCTIONS` reconnue et ignorée par le parseur; les anciens fichiers restent valides. L’interface distingue les textes prêts à afficher, les recommandations internes au graphiste et la description prête à publier.

La connexion persistante autorise un retour pendant 90 jours sur l’appareil. Cookie HttpOnly, jeton aléatoire avec empreinte en base, révocation à la déconnexion et contrôle du statut actif et du mot de passe lors de la restauration.

Les champs généraux du mois (temps forts, contexte et objectif) sont partagés au niveau du calendrier mensuel et échangeables dans le modèle Excel/CSV. Le calendrier éditorial togolais préremplit les événements fixes et des rappels sans date précise pour les fêtes mobiles ou événements annuels à confirmer; il guide l’équipe sans imposer de contenu hors secteur du client.

Dans la fiche contenu, l’indicateur de complétion doit identifier les champs essentiels non renseignés et permettre d’y accéder directement, en ouvrant la bonne section. Le profil solo/équipe reste une évolution UX à concevoir au niveau du projet.

Les règles de validation configurent séparément l’approbation du brief/script, la validation interne et la validation client. Un import par un manager valide le brief et sa tâche de workflow; un import par un chargé de communication le laisse en attente si le projet exige une approbation, sinon il le termine automatiquement. Les briefs en attente se traitent aussi depuis Validations en masse. La progression du pipeline respecte les tâches parentes déjà terminées.

La publication sociale dispose d’une file de traitement et d’un historique. Instagram réutilise le conteneur média lors des relances. La tâche Publication se termine lorsque l’envoi est confirmé. L’écran Comptes sociaux permet de connecter LinkedIn et TikTok via OAuth. LinkedIn prend en charge la publication texte d’un profil avec `w_member_social`. TikTok permet de lier le profil et, avec `video.list`, de collecter ses vidéos. La publication TikTok nécessite un adaptateur et l’approbation de Content Posting API.
