<?php
$items = $workspace['items'] ?? [];
$flash = $this->getFlash();
$reviewer = $workspace['reviewers'][0] ?? null;
?>
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Validation client</h2>
            <p class="panel-subtitle"><?= htmlspecialchars((string) ($workspace['client_nom'] ?? 'Client')) ?> · <?= htmlspecialchars((string) ($workspace['projet_nom'] ?? 'Projet')) ?> · <?= htmlspecialchars(date('F Y', strtotime((string) ($workspace['periode_mois'] ?? date('Y-m-01'))))) ?></p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="flash <?= htmlspecialchars((string) ($flash['type'] ?? 'success')) ?>"><?= htmlspecialchars((string) ($flash['message'] ?? '')) ?></div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <p class="empty-state">Aucun livrable disponible sur ce mois.</p>
    <?php endif; ?>
    <?php if (!$reviewer): ?><div class="info-banner">Ce lien permet de consulter les contenus. Pour transmettre un avis, utilisez le lien personnel reçu par e-mail. Le chargé de clientèle prend et enregistre la décision finale.</div><?php else: ?><div class="info-banner">Avis transmis en tant que <?= htmlspecialchars((string)$reviewer['nom']) ?> (<?= htmlspecialchars((string)$reviewer['email']) ?>). Vos réponses ne changent pas le statut du contenu : le chargé de clientèle prend et enregistre la décision finale.</div><?php endif; ?>

    <?php foreach ($items as $item): ?>
        <div class="panel inset-panel">
            <div class="panel-head">
                <div>
                    <h3><?= htmlspecialchars((string) ($item['titre'] ?? 'Livrable')) ?></h3>
                    <p class="panel-subtitle"><?= htmlspecialchars((string) ($item['type_livrable'] ?? '')) ?> · <?= htmlspecialchars((string) ($item['date_prevue'] ?? '')) ?></p>
                </div>
            </div>

            <?php if (!empty($item['files'])): ?>
                <div class="file-list">
                    <?php foreach ($item['files'] as $file): ?>
                        <div class="file-item-row">
                            <a class="file-link" href="<?= htmlspecialchars(route_url('/asset/download') . '?path=' . urlencode((string) ($file['path'] ?? '')) . '&name=' . urlencode((string) ($item['titre'] ?? 'contenu'))) ?>"><?= htmlspecialchars((string) ($file['name'] ?? 'Fichier')) ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($item['opinions'])): ?><section class="panel inset-panel"><h4>Avis déjà transmis</h4><ul><?php foreach ($item['opinions'] as $opinion): ?><li><strong><?= htmlspecialchars((string)$opinion['reviewer_name']) ?></strong> · <?= htmlspecialchars((string)$opinion['decision']) ?> · <?= htmlspecialchars((string)$opinion['created_at']) ?><?php if (!empty($opinion['comment'])): ?><br><?= nl2br(htmlspecialchars((string)$opinion['comment'])) ?><?php endif; ?></li><?php endforeach; ?></ul></section><?php endif; ?>

            <?php if (!empty($item['task_id'])): ?>
                <?php if ($reviewer && preg_match('/^[a-f0-9]{64}$/', (string)($reviewerProof ?? ''))): ?><form method="post" class="form-grid">
                    <input type="hidden" name="reviewer_proof" value="<?= htmlspecialchars((string)$reviewerProof) ?>">
                    <input type="hidden" name="task_id" value="<?= htmlspecialchars((string) ($item['task_id'] ?? '')) ?>">
                    <label class="field">
                        <span>Decision</span>
                        <select name="decision">
                            <option value="Valide" <?= (($item['validation_decision'] ?? '') === 'Valide') ? 'selected' : '' ?>>Valide</option>
                            <option value="Non valide" <?= (($item['validation_decision'] ?? '') === 'Non valide') ? 'selected' : '' ?>>Non valide</option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Note sur 10</span>
                        <input type="number" name="note_sur_10" min="0" max="10" step="1" value="<?= htmlspecialchars((string) ($item['note_sur_10'] ?? '')) ?>" placeholder="Ex: 8">
                    </label>
                    <label class="field">
                        <span>Commentaire</span>
                        <textarea name="comment"><?= htmlspecialchars((string) ($item['validation_commentaire'] ?? '')) ?></textarea>
                    </label>
                    <div class="form-actions">
                        <button class="button" type="submit">Transmettre mon avis</button>
                    </div>
                </form><?php endif; ?>
            <?php else: ?>
                <p class="empty-state">Tache de validation client introuvable pour ce livrable.</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
