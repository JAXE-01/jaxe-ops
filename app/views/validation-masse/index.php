<?php $projects = is_array($projects ?? null) ? $projects : []; $pending = is_array($pending ?? null) ? $pending : []; ?>
<section class="panel">
    <h2>Traiter plusieurs validations</h2>
    <p>Choisissez les éléments qui partagent la même décision. Chaque ligne sélectionnée sera listée dans le récapitulatif avant envoi.</p>
    <?php if (!empty($message)): ?><div class="flash error"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <form method="get" action="<?= htmlspecialchars(route_url('/validation-masse')) ?>" class="form-grid">
        <label>Projet<select name="project_id" required><?php foreach ($projects as $project): ?><option value="<?= (int) $project['id'] ?>" <?= (int) $project['id'] === (int) $projectId ? 'selected' : '' ?>><?= htmlspecialchars($project['nom'] ?? $project['projet_nom'] ?? ('Projet ' . $project['id'])) ?></option><?php endforeach; ?></select></label>
        <label>Mois<select name="month"><?php foreach ((array) ($calendar['availableMonths'] ?? []) as $available): ?><option value="<?= htmlspecialchars(substr((string) $available['value'], 0, 7)) ?>" <?= substr((string) $available['value'], 0, 7) === $month ? 'selected' : '' ?>><?= htmlspecialchars($available['label']) ?></option><?php endforeach; ?></select></label>
        <button class="button" type="submit">Afficher les validations</button>
    </form>
    <?php if ($pending): ?>
    <form method="post" action="<?= htmlspecialchars(route_url('/validation-masse?project_id=' . (int) $projectId . '&month=' . urlencode($month))) ?>" data-bulk-validation-form>
        <input type="hidden" name="bulk_action" value="apply">
        <div class="bulk-selection-toolbar">
            <label><input type="checkbox" data-select-all> Tout sélectionner (100 max)</label>
            <span data-selection-count aria-live="polite">0 élément sélectionné</span>
            <button type="button" class="button secondary" data-clear-selection disabled>Effacer la sélection</button>
        </div>
        <div class="table-wrap"><table><thead><tr><th scope="col">Sélection</th><th scope="col">Étape</th><th scope="col">Livrable</th><th scope="col">Échéance</th><th scope="col">Responsable</th></tr></thead><tbody>
        <?php foreach ($pending as $task): ?><tr><td><input type="checkbox" name="task_ids[]" value="<?= (int) $task['id'] ?>" data-validation-item data-label="<?= htmlspecialchars((string) (($task['livrable_titre'] ?? $task['titre'] ?? 'Livrable') . ' · ' . ($task['type_tache'] ?? 'Validation')), ENT_QUOTES) ?>" aria-label="Sélectionner <?= htmlspecialchars((string) ($task['livrable_titre'] ?? $task['titre'] ?? 'ce livrable')) ?> — <?= htmlspecialchars((string) ($task['type_tache'] ?? 'validation')) ?>"></td><td><?= htmlspecialchars($task['type_tache']) ?></td><td><?= htmlspecialchars($task['livrable_titre'] ?? $task['titre'] ?? 'Validation du calendrier') ?></td><td><?= htmlspecialchars($task['date_echeance'] ?? $task['date_prevue'] ?? '') ?></td><td><?= htmlspecialchars($task['auteur_nom'] ?? 'Non assigné') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <div class="bulk-decision-fields"><label>Décision<select name="decision" required><option value="">Choisir…</option><option value="Valide">Valider</option><option value="Non valide">Refuser / demander une correction</option></select></label>
        <label>Commentaire commun<textarea name="comment" rows="3" maxlength="2000"></textarea><small>Ce commentaire sera ajouté à chaque élément sélectionné.</small></label></div>
        <section class="bulk-validation-review" data-selection-review aria-live="polite"><strong>Avant d’appliquer</strong><p>Sélectionnez des éléments et une décision pour voir le récapitulatif.</p></section>
        <button class="button" type="submit" data-bulk-submit>Appliquer la décision</button>
    </form>
    <script src="<?= htmlspecialchars(app_url('/public/assets/bulk-validation.js?v=' . (string) @filemtime(dirname(__DIR__, 3) . '/public/assets/bulk-validation.js'))) ?>" defer></script>
    <?php else: ?><p>Aucune validation en attente pour ce calendrier.</p><?php endif; ?>
</section>
