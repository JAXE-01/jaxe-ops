<?php $projects = is_array($projects ?? null) ? $projects : []; $pending = is_array($pending ?? null) ? $pending : []; ?>
<section class="panel">
    <h2>Traiter plusieurs validations</h2>
    <p>Les validations client restent soumises aux mêmes exigences de fichiers que dans chaque livrable. La décision et le commentaire seront appliqués à toutes les tâches sélectionnées.</p>
    <?php if (!empty($message)): ?><div class="flash error"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <form method="get" action="<?= htmlspecialchars(route_url('/validation-masse')) ?>" class="form-grid">
        <label>Projet<select name="project_id" required><?php foreach ($projects as $project): ?><option value="<?= (int) $project['id'] ?>" <?= (int) $project['id'] === (int) $projectId ? 'selected' : '' ?>><?= htmlspecialchars($project['nom'] ?? $project['projet_nom'] ?? ('Projet ' . $project['id'])) ?></option><?php endforeach; ?></select></label>
        <label>Mois<select name="month"><?php foreach ((array) ($calendar['availableMonths'] ?? []) as $available): ?><option value="<?= htmlspecialchars(substr((string) $available['value'], 0, 7)) ?>" <?= substr((string) $available['value'], 0, 7) === $month ? 'selected' : '' ?>><?= htmlspecialchars($available['label']) ?></option><?php endforeach; ?></select></label>
        <button class="button" type="submit">Afficher les validations</button>
    </form>
    <?php if ($pending): ?>
    <form method="post" action="<?= htmlspecialchars(route_url('/validation-masse?project_id=' . (int) $projectId . '&month=' . urlencode($month))) ?>">
        <input type="hidden" name="bulk_action" value="apply">
        <div class="table-wrap"><table><thead><tr><th><input type="checkbox" data-select-all aria-label="Tout sélectionner"></th><th>Étape</th><th>Livrable</th><th>Échéance</th><th>Responsable</th></tr></thead><tbody>
        <?php foreach ($pending as $task): ?><tr><td><input type="checkbox" name="task_ids[]" value="<?= (int) $task['id'] ?>"></td><td><?= htmlspecialchars($task['type_tache']) ?></td><td><?= htmlspecialchars($task['livrable_titre'] ?? $task['titre'] ?? 'Validation du calendrier') ?></td><td><?= htmlspecialchars($task['date_echeance'] ?? $task['date_prevue'] ?? '') ?></td><td><?= htmlspecialchars($task['auteur_nom'] ?? '') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <label>Décision<select name="decision" required><option value="">Choisir…</option><option value="Valide">Valider</option><option value="Non valide">Refuser / demander une correction</option></select></label>
        <label>Commentaire commun<textarea name="comment" rows="3" maxlength="2000"></textarea></label>
        <button class="button" type="submit">Appliquer à la sélection</button>
    </form>
    <script>document.querySelector('[data-select-all]')?.addEventListener('change',function(){document.querySelectorAll('input[name="task_ids[]"]').forEach(function(box){box.checked=this.checked;},this);});</script>
    <?php else: ?><p>Aucune validation en attente pour ce calendrier.</p><?php endif; ?>
</section>
