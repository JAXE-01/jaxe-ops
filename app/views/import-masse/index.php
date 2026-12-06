<?php
$projects = is_array($projects ?? null) ? $projects : [];
$month = (string) ($month ?? date('Y-m'));
$planId = (int) ($plan['id'] ?? 0);
$preview = is_array($preview ?? null) ? $preview : null;
?>
<section class="panel">
    <h2>Importer des contenus, briefs et scripts</h2>
    <p>Choisissez un projet et un mois. Le fichier modèle contient les fiches prévues pour ce calendrier. L’aperçu montre les changements avant leur enregistrement.</p>
    <?php if (!empty($error)): ?><div class="flash error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="get" action="<?= htmlspecialchars(route_url('/import-masse')) ?>" class="form-grid">
        <label>Projet<select name="project_id" required><?php foreach ($projects as $project): ?><option value="<?= (int) $project['id'] ?>" <?= (int) $project['id'] === (int) $projectId ? 'selected' : '' ?>><?= htmlspecialchars($project['nom'] ?? $project['projet_nom'] ?? ('Projet ' . $project['id'])) ?></option><?php endforeach; ?></select></label>
        <label>Mois<select name="month"><?php foreach ((array) ($calendar['availableMonths'] ?? []) as $available): ?><option value="<?= htmlspecialchars(substr((string) $available['value'], 0, 7)) ?>" <?= substr((string) $available['value'], 0, 7) === $month ? 'selected' : '' ?>><?= htmlspecialchars($available['label']) ?></option><?php endforeach; ?></select></label>
        <button class="button" type="submit">Afficher le calendrier</button>
    </form>
    <?php if ($planId): ?>
        <p><a class="button secondary" href="<?= htmlspecialchars(route_url('/import-masse?project_id=' . (int) $projectId . '&month=' . urlencode($month) . '&editorial_file=modele&format=xlsx')) ?>">Télécharger le modèle Excel</a>
        <a class="button secondary" href="<?= htmlspecialchars(route_url('/import-masse?project_id=' . (int) $projectId . '&month=' . urlencode($month) . '&editorial_file=modele&format=csv')) ?>">Modèle CSV</a>
        <a class="button secondary" href="<?= htmlspecialchars(route_url('/import-masse?project_id=' . (int) $projectId . '&month=' . urlencode($month) . '&editorial_file=export&format=xlsx')) ?>">Exporter Excel</a>
        <a class="button secondary" href="<?= htmlspecialchars(route_url('/import-masse?project_id=' . (int) $projectId . '&month=' . urlencode($month) . '&editorial_file=export&format=csv')) ?>">Exporter CSV</a></p>
        <?php if (!empty($canImport)): ?>
        <form method="post" enctype="multipart/form-data" action="<?= htmlspecialchars(route_url('/import-masse?project_id=' . (int) $projectId . '&month=' . urlencode($month))) ?>">
            <input type="hidden" name="editorial_action" value="preview">
            <label>Fichier Excel (.xlsx) ou CSV<input type="file" name="editorial_file" accept=".xlsx,.csv" required></label>
            <button class="button" type="submit">Préparer l’aperçu</button>
        </form>
        <?php endif; ?>
        <?php if ($preview): ?>
        <h3>Aperçu : <?= count($preview['changes'] ?? []) ?> livrable(s) à modifier</h3>
        <?php foreach ((array) ($preview['changes'] ?? []) as $change): ?>
            <article class="panel"><strong><?= htmlspecialchars($change['titre']) ?></strong>
                <?php foreach (['contenu' => 'Contenu', 'brief' => 'Brief / script'] as $section => $label): if (empty($change[$section])) continue; ?>
                    <h4><?= htmlspecialchars($label) ?></h4>
                    <?php foreach ($change[$section] as $field => $value): ?><details><summary><?= htmlspecialchars($field) ?></summary><p><b>Avant</b><br><?= nl2br(htmlspecialchars($change['avant'][$section][$field] ?? '')) ?></p><p><b>Après</b><br><?= nl2br(htmlspecialchars($value)) ?></p></details><?php endforeach; ?>
                <?php endforeach; ?>
            </article>
        <?php endforeach; ?>
        <form method="post" action="<?= htmlspecialchars(route_url('/import-masse?project_id=' . (int) $projectId . '&month=' . urlencode($month))) ?>">
            <input type="hidden" name="editorial_action" value="confirm"><input type="hidden" name="preview_token" value="<?= htmlspecialchars($preview['token']) ?>">
            <button class="button" type="submit" <?= !empty($preview['errors']) || empty($preview['changes']) ? 'disabled' : '' ?>>Confirmer l’import</button>
            <button class="button secondary" type="submit" name="editorial_action" value="cancel">Annuler</button>
        </form>
        <?php if (!empty($preview['errors'])): ?><h3>Erreurs à corriger</h3><ul><?php foreach ($preview['errors'] as $previewError): ?><li><?= htmlspecialchars($previewError) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php endif; ?>
    <?php else: ?><p>Aucun calendrier disponible pour ce projet et ce mois.</p><?php endif; ?>
</section>
