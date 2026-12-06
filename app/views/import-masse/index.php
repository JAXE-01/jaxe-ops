<?php
$projects = is_array($projects ?? null) ? $projects : [];
$month = (string) ($month ?? date('Y-m'));
$planId = (int) ($plan['id'] ?? 0);
$preview = is_array($preview ?? null) ? $preview : null;
$selectedMonthQuery = (string) ($selectedMonthQuery ?? '');
$transferUrl = route_url('/import-masse') . ($selectedMonthQuery !== '' ? '?' . $selectedMonthQuery : '');
?>
<section class="panel">
    <h2>Importer des contenus, briefs et scripts</h2>
    <p>Choisissez un projet et un mois. Le modèle Excel comprend un onglet Pages carrousel avec une ligne par sous-visuel; la description publication reste commune. L’aperçu montre les changements avant leur enregistrement.</p>
    <?php if (!empty($error)): ?><div class="flash error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="get" action="<?= htmlspecialchars(route_url('/import-masse')) ?>" class="form-grid">
        <label>Projet<select name="project_id" required><?php foreach ($projects as $project): ?><option value="<?= (int) $project['id'] ?>" <?= (int) $project['id'] === (int) $projectId ? 'selected' : '' ?>><?= htmlspecialchars($project['nom'] ?? $project['projet_nom'] ?? ('Projet ' . $project['id'])) ?></option><?php endforeach; ?></select></label>
        <label>Mois du calendrier <select name="months[]" multiple size="<?= min(8, max(3, count((array) ($monthOptions ?? [])))) ?>" required>
            <?php foreach ((array) ($monthOptions ?? []) as $monthValue => $monthLabel): ?><option value="<?= htmlspecialchars($monthValue) ?>" <?= in_array($monthValue, (array) ($selectedMonths ?? []), true) ? 'selected' : '' ?>><?= htmlspecialchars($monthLabel) ?></option><?php endforeach; ?>
        </select><small class="field-help">Vous pouvez sélectionner un ou plusieurs mois avec Ctrl (Windows) ou Cmd (Mac).</small></label>
        <button class="button" type="submit">Préparer la sélection</button>
    </form>
    <?php if ($planId): ?>
        <p>Calendrier(s) sélectionné(s) : <?= htmlspecialchars(implode(', ', array_map(static function ($selectedMonth) use ($monthOptions) { return $monthOptions[$selectedMonth] ?? $selectedMonth; }, (array) ($selectedMonths ?? [])))) ?></p>
        <p><a class="button secondary" href="<?= htmlspecialchars($transferUrl . '&editorial_file=modele&format=xlsx') ?>">Télécharger le modèle Excel</a>
        <a class="button secondary" href="<?= htmlspecialchars($transferUrl . '&editorial_file=modele&format=csv') ?>">Modèle CSV</a>
        <a class="button secondary" href="<?= htmlspecialchars($transferUrl . '&editorial_file=export&format=xlsx') ?>">Exporter Excel</a>
        <a class="button secondary" href="<?= htmlspecialchars($transferUrl . '&editorial_file=export&format=csv') ?>">Exporter CSV</a></p>
        <?php if (!empty($canImport)): ?>
        <form method="post" enctype="multipart/form-data" action="<?= htmlspecialchars($transferUrl) ?>">
            <input type="hidden" name="editorial_action" value="preview">
            <label>Fichier Excel (.xlsx) ou CSV<input type="file" name="editorial_file" accept=".xlsx,.csv" required></label>
            <button class="button" type="submit">Préparer l’aperçu</button>
        </form>
        <?php endif; ?>
        <?php if ($preview): ?>
        <h3>Aperçu : <?= count($preview['changes'] ?? []) ?> livrable(s) à modifier</h3>
        <?php $shownMonthChanges = []; foreach ((array) ($preview['changes'] ?? []) as $change): $monthSection = $change['mois'] ?? []; $monthPlanId = (int) ($change['plan_id'] ?? 0); if (isset($shownMonthChanges[$monthPlanId])) $monthSection = []; elseif ($monthSection) $shownMonthChanges[$monthPlanId] = true; ?>
            <article class="panel"><strong><?= htmlspecialchars($change['titre']) ?></strong>
                <?php foreach (['mois' => 'Informations générales du mois', 'contenu' => 'Contenu', 'brief' => 'Brief / script'] as $section => $label): $sectionChanges = $section === 'mois' ? $monthSection : ($change[$section] ?? []); if (empty($sectionChanges)) continue; ?>
                    <h4><?= htmlspecialchars($label) ?></h4>
                    <?php foreach ($sectionChanges as $field => $value): $beforeValue = $change['avant'][$section][$field] ?? ''; $beforeValue = is_array($beforeValue) ? json_encode($beforeValue, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : (string) $beforeValue; $displayValue = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : (string) $value; ?><details><summary><?= htmlspecialchars($field) ?></summary><p><b>Avant</b><br><?= nl2br(htmlspecialchars($beforeValue)) ?></p><p><b>Après</b><br><?= nl2br(htmlspecialchars($displayValue)) ?></p></details><?php endforeach; ?>
                <?php endforeach; ?>
            </article>
        <?php endforeach; ?>
        <form method="post" action="<?= htmlspecialchars($transferUrl) ?>">
            <input type="hidden" name="editorial_action" value="confirm"><input type="hidden" name="preview_token" value="<?= htmlspecialchars($preview['token']) ?>">
            <button class="button" type="submit" <?= !empty($preview['errors']) || empty($preview['changes']) ? 'disabled' : '' ?>>Confirmer l’import</button>
            <button class="button secondary" type="submit" name="editorial_action" value="cancel">Annuler</button>
        </form>
        <?php if (!empty($preview['errors'])): ?><h3>Erreurs à corriger</h3><ul><?php foreach ($preview['errors'] as $previewError): ?><li><?= htmlspecialchars($previewError) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php endif; ?>
    <?php else: ?><p>Aucun calendrier disponible pour ce projet et ce mois.</p><?php endif; ?>
</section>
