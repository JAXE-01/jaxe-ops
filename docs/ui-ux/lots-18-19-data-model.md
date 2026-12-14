# Lots 18–19 — modèle client et historique de matrice

## Lot 18 — Répertoire client

La migration `20261214_003_client_directory_matrix_history.sql` ajoute `clients.type_client` (`Entreprise` par défaut) et des tables distinctes `client_contacts` et `client_documents`.

- Compatibilité : `clients.nom`, `entreprise`, `email`, `telephone` et `logo` sont conservés. Les anciens champs email/téléphone ne sont pas transformés automatiquement en contact : le rôle de la personne derrière ces coordonnées ne peut pas être déduit sans risque. Les anciens clients sont classés Entreprise par défaut et devront être vérifiés; aucune valeur historique n’est effacée.
- Identité : pour une entreprise, la liste utilise la raison sociale lorsqu’elle est renseignée; pour une personne, elle utilise son nom. Le logo reste prioritaire visuellement, sinon une icône distingue personne et entreprise.
- Contacts : un contact est rattaché à un client et au tenant, peut être principal, et porte une fonction, des coordonnées et des états de consentement distincts par canal. `Inconnu` est la valeur par défaut. Une autorisation `Accorde` exige une référence de preuve/saisie; chaque choix non inconnu crée un événement dans `client_contact_consent_history`.
- Documents : les nouveaux fichiers sont liés au tenant et au client; le fichier va sous `storage/client-documents/`, hors du répertoire public. La lecture passe par `/asset/client-document`, qui vérifie la session, la permission `clients.view`, le tenant et l’accès au client. Les anciennes entrées `documentation_files` s’affichent aussi sur la fiche; leurs téléchargements vérifient le client et Apache refuse l’accès statique sous `public/uploads/documentation/`. Les documents restent internes; aucune exposition au portail client n’est activée. Les FK empêchent de supprimer un client ayant des contacts/documents plutôt que d’effacer silencieusement ces données.
- Limite actuelle : l’ajout de contacts et documents est présent dans la fiche client; la modification/archivage d’un contact ou document, la reprise manuelle des contacts historiques et l’import ne sont pas encore proposés.

## Lot 19 — Matrice facultative et historique

- `matrix_ideas.projet_id` et `target_month` deviennent facultatifs pour permettre une idée de banque sans projet ou mois préaffecté.
- Une idée retirée de la banque passe à `Ecartee`; elle n’est plus affichée dans la liste active et n’est pas supprimée physiquement.
- `matrix_history_events` journalise les créations, modifications, validations, retraits, affectations, synchronisations et changements de configuration. Les événements gardent des snapshots JSON et un libellé d’acteur; ils ne dépendent pas d’une FK vers l’idée/projet/livrable pour survivre à leur suppression.
- Les compositions synchronisées gardent `matrix_id` et `matrix_idea_id`, en plus de leur snapshot existant dans `content_compositions`. La migration amorce l’historique par un état initial des matrices et une entrée pour chaque idée déjà synchronisée; elle ne prétend pas reconstituer les anciennes modifications.
- L’historique récent est visible dans l’espace Matrice pour une matrice active. Les matrices archivées restent masquées de cette vue; une page dédiée aux archives et leurs historiques est à prévoir.

## Recette requise

La migration et les flux ne sont pas validés sur MySQL local à ce stade. Avant production, vérifier l’inférence historique et les FK sur une sauvegarde de recette, les grants agence/client, les téléchargements privés, le consentement retiré, et la conservation de l’instantané après modification ou archivage de matrice.
