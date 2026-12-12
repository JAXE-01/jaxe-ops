# Contexte du projet

Jaxe Ops centralise le travail éditorial des agences et équipes de communication. Le parcours relie clients, projets et campagnes aux calendriers mensuels, fiches contenu, briefs ou scripts, production, validation, publication et reporting.

L’application PHP MVC s’appuie sur MySQL ou MariaDB. Les fiches et briefs se gèrent depuis les livrables du calendrier projet. Le [README](README.md) décrit l’installation et les migrations.

L’échange éditorial utilise un classeur Excel avec les onglets Contenus, Briefs et Scripts, et Pages carrousel, ou un CSV. Les pages sont des sous-visuels du livrable, chacune avec ses textes et consignes; la description publication reste commune. Les imports ciblent les livrables prévus dans le calendrier sélectionné et nécessitent une confirmation après aperçu. Les menus Import en masse et Validations en masse ouvrent les flux groupés depuis le menu latéral. Les anciens fichiers Excel à deux onglets et briefs à message simple par page restent acceptés.

La connexion persistante autorise un retour pendant 90 jours sur l’appareil. Cookie HttpOnly, jeton aléatoire avec empreinte en base, révocation à la déconnexion et contrôle du statut actif et du mot de passe lors de la restauration.

Les champs généraux du mois (temps forts, contexte et objectif) sont partagés au niveau du calendrier mensuel et échangeables dans le modèle Excel/CSV. Le calendrier éditorial togolais préremplit les événements fixes et des rappels sans date précise pour les fêtes mobiles ou événements annuels à confirmer; il guide l’équipe sans imposer de contenu hors secteur du client.

Dans la fiche contenu, l’indicateur de complétion doit identifier les champs essentiels non renseignés et permettre d’y accéder directement, en ouvrant la bonne section. Le profil solo/équipe reste une évolution UX à concevoir au niveau du projet.

Les règles de validation configurent séparément l’approbation du brief/script, la validation interne et la validation client. Un import par un manager valide le brief et sa tâche de workflow; un import par un chargé de communication le laisse en attente si le projet exige une approbation, sinon il le termine automatiquement. Les briefs en attente se traitent aussi depuis Validations en masse. La progression du pipeline respecte les tâches parentes déjà terminées.

Les fichiers éditoriaux PSD/PSB expirent après 30 jours. Les images des contenus publiés sont réduites à des vignettes au bout de 60 jours et gardent leurs liens de publication; les fichiers des contenus non publiés sont conservés. Le nettoyage est exécuté par le script CLI `scripts/maintain_editorial_assets.php`, configuré dans le cron de l’hébergement.

La publication sociale dispose d’une file de traitement et d’un historique. Instagram réutilise le conteneur média lors des relances. La tâche Publication se termine lorsque l’envoi est confirmé. L’écran Comptes sociaux permet de connecter LinkedIn et TikTok via OAuth. LinkedIn prend en charge la publication texte d’un profil avec `w_member_social`. TikTok permet de lier le profil et, avec `video.list`, de collecter ses vidéos. La publication TikTok nécessite un adaptateur et l’approbation de Content Posting API.

Un audit UI/UX du cahier STRAX (décembre 2026) est consigné dans `docs/ui-ux/audit-lot-0.md`. L’application dispose déjà d’une navigation responsive, de permissions par rôle et utilisateur, de rôles secondaires, de périmètres agence-client et de parcours spécifiques aux tâches assignées. La prochaine évolution UX doit prioriser l’accès au travail personnel, l’ordre mobile des destinations, l’orientation entre fiche contenu et tâche, puis la revue des capacités réelles de publication. L’audit code seul ne remplace pas la recette navigateur authentifiée par profil.

Sur la branche UX `codex/strax-v3.0-refonte-ux`, le tableau projet relie maintenant chaque livrable à sa première tâche de workflow non terminée et affiche le responsable et l’échéance. La fiche conserve son panneau de complétion avec accès direct aux sections/champs manquants. Les validations groupées présentent un décompte et un récapitulatif par élément avant soumission; leur réponse atomique affiche les éléments réellement traités. Ces changements de lots 3 et 4 gardent les contrôles d’accès et transitions métier côté serveur; leur recette responsive et par profils reste requise.

La revue navigateur de décembre 2026 a confirmé trois sujets opérationnels : le lien de sortie mobile en GET (corrigé sur la branche UX en formulaire POST avec CSRF), le bouton d’action d’une tâche comprimé sur mobile (corrigé sur la branche UX par une disposition empilée) et une cible Instagram en production en échec avec une erreur de type média (à diagnostiquer séparément). La copie locale du studio de publication a un libellé différent de l’instance déployée; comparer la version avant modification. Les autres profils n’ont pas été vérifiés en navigateur, faute de comptes de recette.
