# Lots UX 24 à 27 — aide, GRC, administration SaaS et recette

État établi le 15 décembre 2026. La base MySQL locale n’étant pas disponible, toute migration et recette multi-tenant décrite ci-dessous reste à exécuter sur une base isolée avant activation en production.

## Lot 24 — Centre d’aide et de demandes

Le point d’entrée « Aide & demandes » permet de créer une question, un blocage, un bug ou une suggestion, avec urgence, titre, description, page courante capturée automatiquement, et fichier facultatif. Les demandes sont liées à un tenant. Le demandeur retrouve son suivi; Owner/Admin peut voir le suivi de l’espace. L’écran support SaaS montre les demandes multi-tenant uniquement aux comptes Admin d’une organisation `Platform`. Les réponses publiques sont visibles par le demandeur; les notes internes restent au support. Les mises à jour de statut et l’assignation à soi-même sont journalisées par l’auteur des messages et l’historique des demandes.

Les fichiers PNG/JPEG/PDF/TXT sont limités à 10 Mo et servis par une route authentifiée depuis `storage/support-tickets`, hors webroot. Les chemins sont générés côté serveur et vérifiés par motif strict avant lecture/suppression. Les tickets résolus/clos sont conservés 12 mois puis supprimés par le script CLI `scripts/maintain_support_tickets.php`; son mode par défaut est une simulation, `--apply` effectue la purge. Aucun e-mail, Slack ou autre envoi externe n’est déclenché. Ne pas inclure de secrets, mots de passe ni données sensibles dans les pièces jointes.

Avant déploiement : appliquer `20261215_001_support_center.sql`, vérifier l’isolation entre deux tenants, les rôles simples et Owner/Admin, l’accès aux fichiers internes/publics, les statuts, l’assignation, la taille/MIME des fichiers, la suppression après rétention et les permissions superadmin. Le nettoyage doit être planifié uniquement après une simulation contrôlée.

## Lot 25 — GRC et échanges client (conception, pas d’envoi activé)

La GRC est une timeline rattachée au client et à ses contacts : notes de suivi, demandes, réunions, livrables/rapports partagés et messages. Les modèles sont versionnés et typés par canal, langue, audience, variables autorisées et statut de validation. Un message programmé conserve un snapshot du modèle et du destinataire afin qu’une modification ultérieure ne change pas une campagne déjà validée.

Avant tout envoi : consentement positif et horodaté par contact/canal, preuve de source, opt-out respecté, timezone du contact/client, fenêtre d’envoi, validation du contenu, coût estimé, fournisseur configuré et état de livraison. Les campagnes sont idempotentes par destinataire/canal/planification; les reprises ne renvoient pas les succès. Les tests utilisent un transport simulé. SMS et WhatsApp restent désactivés tant que fournisseur, coûts, webhook signé, consentements et désinscription ne sont pas configurés. Les e-mails client ne doivent pas détourner le transport SMTP transactionnel existant.

Dépendances : consentements et contacts du Lot 18, tâche cibles du Lot 22, demandes du Lot 24. Première tranche conseillée : timeline interne et modèles en brouillon, sans connecteur sortant.

## Lot 26 — Administration SaaS (conception, mise en place limitée)

Les domaines à couvrir sont : organisations/tenants/memberships; plans, quotas et usage; santé de service; connecteurs globaux; migrations et maintenance; demandes support; audit et comptes superadmin. L’interface doit séparer l’administration des tâches de l’agence et du client. La file support livrée au Lot 24 est accessible seulement au compte `Admin` d’une organisation `Platform` et n’accorde aucune impersonation.

Avant d’ajouter des écritures SaaS, créer des permissions SaaS dédiées indépendantes des rôles d’agence, des journaux append-only, et une procédure d’accès temporaire au tenant avec demande, motif, cible, durée, bannière visible et expiration automatique. Ne pas donner à un opérateur support un accès silencieux à la production client. Les états/quotas affichés doivent distinguer valeurs configurées et consommées. Le modèle historique actuel d’`isPlatformAdmin` inclut certains Owner/Admin de l’agence historique pour compatibilité; ne pas réutiliser cette règle pour les nouvelles opérations multi-tenant.

## Lot 27 — Recette finale

| Parcours | Profils attendus | Cas de recette |
|---|---|---|
| Demande d’aide | Direction, chef de projet, CC, création/vidéo, client interne/externe | création, erreur de formulaire, capture valide/invalide, page capturée, suivi, réponse et clôture |
| Confidentialité | membre, Owner/Admin, support Platform | autre demande du même tenant, autre tenant, note interne, pièce jointe directe, URL inventée |
| GRC | contact avec/sans consentement | aperçu, opt-out, fuseau, doublon idempotent, transport simulé, erreur partielle; aucun envoi externe |
| Administration SaaS | Platform support/admin et agence | accès minimum, refus des opérations non autorisées, journalisation, aucune usurpation |
| Responsive et clavier | tous profils | 360, 768, 1024, 1440 px; zoom 200 %; tabulation, focus, erreurs accessibles |

État de recette : `git diff --check` et lint PHP sont à exécuter; MySQL, contrôles navigateur, plusieurs tenants et comptes synthétiques sont requis avant de déclarer les lots certifiés. Aucune publication sociale ni aucun message externe ne fait partie des tests.
