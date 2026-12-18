<?php
 $clientSocialAccounts = is_array($clientSocialAccounts ?? null) ? $clientSocialAccounts : [];
 $editingSocialAccount = is_array($editingSocialAccount ?? null) ? $editingSocialAccount : null;

function crud_show_value(array $record, string $field, array $module, array $options) {
    $meta = $module['formFields'][$field] ?? [];
    $value = $record[$field] ?? null;

    if (($meta['type'] ?? null) === 'relation') {
        return $options[$field][$value] ?? $value ?? '—';
    }

    if (($meta['type'] ?? null) === 'select') {
        return $meta['options'][$value] ?? $value ?? '—';
    }

    if (($meta['type'] ?? null) === 'multiselect') {
        $selectedValues = UserRoles::normalizeList($value);
        if (empty($selectedValues)) {
            return '—';
        }

        $labels = [];
        foreach ($selectedValues as $selectedValue) {
            $labels[] = $meta['options'][$selectedValue] ?? $selectedValue;
        }
        return implode(', ', $labels);
    }

    if (($meta['type'] ?? null) === 'checkbox') {
        return !empty($value) ? 'Oui' : 'Non';
    }

    if (in_array(($meta['type'] ?? null), ['file', 'files'], true)) {
        return $value;
    }

    if ($value === null || $value === '') {
        return '—';
    }

    return is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
}

function crud_decode_files($value) {
    if (empty($value)) {
        return [];
    }

    if (is_array($value)) {
        return $value;
    }

    if (is_string($value)) {
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }

    return [];
}
?>
<section class="panel">
    <div class="panel-head">
        <div>
            <h2><?= htmlspecialchars($module['label']) ?></h2>
            <p class="panel-subtitle">Detail de l'element selectionne.</p>
        </div>
        <div class="form-actions">
            <a class="button secondary" href="<?= htmlspecialchars($returnTo ?? route_url('/' . $module['route'])) ?>"><?= htmlspecialchars($backLabel ?? 'Retour a la liste') ?></a>
            <a class="button" href="<?= htmlspecialchars(route_url('/' . $module['route'] . '/edit/' . $record[$module['primaryKey']]) . (!empty($returnTo) ? '?return_to=' . urlencode($returnTo) : '')) ?>">Modifier</a>
        </div>
    </div>

    <div class="detail-grid">
        <?php foreach (($module['detailFields'] ?? array_keys($module['formFields'])) as $field): ?>
            <?php $meta = $module['formFields'][$field] ?? null; ?>
            <?php if ($meta === null || ($meta['type'] ?? null) === 'password') { continue; } ?>
            <?php if (($module['route'] ?? '') === 'client' && $field === 'entreprise' && ($record['type_client'] ?? 'Entreprise') === 'Personne') { continue; } ?>
            <?php if (($meta['type'] ?? null) === 'password') { continue; } ?>
            <article class="detail-card">
                <span class="detail-label"><?= htmlspecialchars($meta['label']) ?></span>
                <?php if (in_array(($meta['type'] ?? null), ['file', 'files'], true)): ?>
                    <?php $files = crud_decode_files(crud_show_value($record, $field, $module, $options)); ?>
                    <?php if (!empty($files)): ?>
                        <div class="file-list">
                            <?php foreach ($files as $file): ?>
                                <?php $fileUrl=upload_url($file['path']??''); ?>
                                <?php if(($module['route']??'')==='client'&&$field==='logo'): ?><img class="client-logo-preview" src="<?= htmlspecialchars($fileUrl) ?>" alt="Logo <?= htmlspecialchars((string)($record['entreprise']??$record['nom']??'client')) ?>"><?php endif ?>
                                <a class="file-link" href="<?= htmlspecialchars($fileUrl) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($file['name'] ?? 'Fichier') ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="detail-value">—</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="detail-value"><?= nl2br(htmlspecialchars(crud_show_value($record, $field, $module, $options))) ?></div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php if (($module['route'] ?? '') === 'client'): ?>
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Comptes sociaux du client</h2>
            <p class="panel-subtitle">Comptes récupérés directement depuis le module Comptes sociaux.</p>
        </div>
        <a class="button secondary" href="<?= htmlspecialchars(route_url('/social-connection')) ?>">Gérer les comptes</a>
    </div>
    <div class="table-wrap compact-table">
        <table>
            <thead>
                <tr>
                    <th>Reseau</th>
                    <th>Libelle</th>
                    <th>Type</th>
                    <th>Identifiant réseau</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clientSocialAccounts as $account): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) ucfirst((string) ($account['provider'] ?? ''))) ?></td>
                        <td><strong><?= htmlspecialchars((string) ($account['account_label'] ?? '')) ?></strong></td>
                        <td><?= htmlspecialchars((string) ($account['account_type'] ?? 'Compte')) ?></td>
                        <td><?= htmlspecialchars((string) ($account['external_account_id'] ?? '—')) ?></td>
                        <td><span class="status-badge"><?= htmlspecialchars((string) ($account['status'] ?? '')) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($clientSocialAccounts)): ?>
                    <tr><td colspan="5">Aucun compte social relié à ce client dans le module Comptes sociaux.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if (($module['route'] ?? '') === 'client'): ?>
<section class="panel client-directory-panel">
    <div class="panel-head"><div><h2>Contacts</h2><p class="panel-subtitle">Les personnes sont distinctes de la fiche entreprise. Les autorisations de contact restent propres à chaque canal.</p></div></div>
    <?php if (!empty($clientContacts)): ?><div class="table-wrap compact-table"><table><thead><tr><th>Contact</th><th>Fonction</th><th>Coordonnées</th><th>Canaux autorisés</th><th>Validation</th></tr></thead><tbody>
        <?php foreach ($clientContacts as $contact): ?><tr><td><strong><?= htmlspecialchars($contact['nom']) ?></strong><?= !empty($contact['is_primary']) ? ' · Principal' : '' ?></td><td><?= htmlspecialchars($contact['fonction'] ?: '—') ?></td><td><?= htmlspecialchars($contact['email'] ?: '—') ?><br><small><?= htmlspecialchars($contact['telephone'] ?: '—') ?></small></td><td><?php $allowedChannels=[]; foreach (['email'=>'E-mail','sms'=>'SMS','whatsapp'=>'WhatsApp'] as $key=>$label) if (($contact['consent_'.$key] ?? '') === 'Accorde') $allowedChannels[]=$label; ?><?= htmlspecialchars($allowedChannels ? implode(', ', $allowedChannels) : 'Aucun consentement enregistré') ?></td><td><?= !empty($contact['can_validate']) && ($contact['consent_email'] ?? '') === 'Accorde' ? 'Validateur autorisé' : 'Non autorisé' ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php else: ?><p class="empty-state">Aucun contact distinct n’est enregistré.</p><?php endif; ?>
    <?php if (!empty($canManageClientDirectory)): ?><details class="client-inline-editor"><summary>Ajouter un contact</summary><form method="post" action="<?= htmlspecialchars(route_url('/client/save-contact/' . (int) $record['id'])) ?>" class="form-grid two-columns">
        <label class="field"><span>Nom complet</span><input name="nom" required maxlength="150"></label><label class="field"><span>Fonction</span><input name="fonction" maxlength="120"></label>
        <label class="field"><span>E-mail</span><input type="email" name="email" maxlength="190"></label><label class="field"><span>Téléphone</span><input name="telephone" maxlength="40"></label>
        <label class="field"><span>Consentement e-mail</span><select name="consent_email"><option>Inconnu</option><option>Accorde</option><option>Refuse</option><option>Retire</option></select></label>
        <label class="field"><span>Consentement SMS</span><select name="consent_sms"><option>Inconnu</option><option>Accorde</option><option>Refuse</option><option>Retire</option></select></label>
        <label class="field"><span>Consentement WhatsApp</span><select name="consent_whatsapp"><option>Inconnu</option><option>Accorde</option><option>Refuse</option><option>Retire</option></select></label>
        <label class="field"><span>Source ou preuve du consentement</span><input name="consent_source" maxlength="255" placeholder="Date, formulaire, échange ou référence"></label>
        <label class="field"><input type="checkbox" name="can_validate" value="1"> Autoriser cette personne à donner un avis de validation client (e-mail consenti requis)</label>
        <label class="field field-wide"><span>Notes</span><textarea name="notes" rows="3"></textarea></label><label class="field"><input type="checkbox" name="is_primary" value="1"> Définir comme contact principal</label>
        <div class="form-actions"><button class="button primary" type="submit">Enregistrer le contact</button></div>
    </form></details><?php endif; ?>
</section>

<section class="panel client-directory-panel">
    <div class="panel-head"><div><h2>Documents du client</h2><p class="panel-subtitle">Documents internes accessibles aux membres autorisés du tenant; ils ne sont pas exposés aux liens publics.</p></div></div>
    <?php if (!empty($clientDocuments)): ?><div class="table-wrap compact-table"><table><thead><tr><th>Document</th><th>Catégorie</th><th>Ajouté le</th><th>Fichier</th></tr></thead><tbody>
        <?php foreach ($clientDocuments as $document): ?><tr><td><strong><?= htmlspecialchars($document['title']) ?></strong></td><td><?= htmlspecialchars($document['category']) ?></td><td><?= htmlspecialchars(substr((string) $document['created_at'], 0, 10)) ?></td><td><a class="file-link" href="<?= htmlspecialchars(route_url('/asset/client-document') . '?id=' . (int) $document['id']) ?>"><?= htmlspecialchars($document['original_name']) ?></a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php elseif (empty($legacyClientDocuments)): ?><p class="empty-state">Aucun document n’est associé à ce client.</p><?php endif; ?>
    <?php if (!empty($legacyClientDocuments)): ?><h3>Documents déjà déposés</h3><div class="table-wrap compact-table"><table><thead><tr><th>Document</th><th>Catégorie</th><th>Date du document</th><th>Fichier</th></tr></thead><tbody>
        <?php foreach ($legacyClientDocuments as $document): ?><tr><td><strong><?= htmlspecialchars($document['titre']) ?></strong></td><td><?= htmlspecialchars($document['categorie'] ?: 'Autre') ?></td><td><?= htmlspecialchars($document['date_document'] ?: '—') ?></td><td><a class="file-link" href="<?= htmlspecialchars(route_url('/asset/download') . '?path=' . urlencode((string) $document['fichier_path']) . '&name=' . urlencode((string) $document['fichier_nom'])) ?>"><?= htmlspecialchars($document['fichier_nom']) ?></a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
    <?php if (!empty($canManageClientDirectory)): ?><details class="client-inline-editor"><summary>Ajouter un document</summary><form method="post" enctype="multipart/form-data" action="<?= htmlspecialchars(route_url('/client/upload-document/' . (int) $record['id'])) ?>" class="form-grid two-columns">
        <label class="field"><span>Nom du document</span><input name="title" maxlength="190"></label><label class="field"><span>Catégorie</span><select name="category"><?php foreach (['Contrat','Identité','Brief','Stratégie','Facturation','Autre'] as $category): ?><option><?= htmlspecialchars($category) ?></option><?php endforeach; ?></select></label>
        <label class="field field-wide"><span>Fichier</span><input type="file" name="client_document" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.txt,.zip" required><small class="field-help">PDF, Office, image, TXT ou ZIP · 25 Mo maximum.</small></label>
        <div class="form-actions"><button class="button primary" type="submit">Déposer le document</button></div>
    </form></details><?php endif; ?>
</section>
<?php endif; ?>
