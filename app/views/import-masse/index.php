<?php
$projects = is_array($projects ?? null) ? $projects : [];
$month = (string) ($month ?? date('Y-m'));
$planId = (int) ($plan['id'] ?? 0);
$preview = is_array($preview ?? null) ? $preview : null;
$selectedMonthQuery = (string) ($selectedMonthQuery ?? '');
$transferUrl = route_url('/import-masse') . ($selectedMonthQuery !== '' ? '?' . $selectedMonthQuery : '');
?>
<link rel="stylesheet" href="<?= htmlspecialchars(app_url('/public/assets/editorial-import.css')) ?>">
<section class="panel import-center" aria-labelledby="import-center-title">
    <h2 id="import-center-title">Centre d’import</h2>
    <p>Choisissez une famille. Chaque import disponible conserve son propre modèle, son aperçu et ses contrôles d’accès.</p>
    <div class="import-center-grid">
        <a class="import-center-card is-ready" href="#import-editorial">
            <span class="import-center-state">Disponible</span>
            <strong>Contenus, briefs et scripts</strong>
            <span>Excel ou CSV · calendrier existant · aperçu avant confirmation</span>
            <span class="button secondary">Ouvrir l’import éditorial</span>
        </a>
        <article class="import-center-card" aria-disabled="true">
            <span class="import-center-state">À préparer</span>
            <strong>Clients et contacts</strong>
            <span>Le modèle client/contact existe; le mapping, les doublons et l’aperçu d’import restent à définir.</span>
        </article>
        <article class="import-center-card" aria-disabled="true">
            <span class="import-center-state">À préparer</span>
            <strong>Cibles et personas</strong>
            <span>Le modèle de configuration des cibles du Lot 22 doit être défini avant son import.</span>
        </article>
        <article class="import-center-card" aria-disabled="true">
            <span class="import-center-state">À préparer</span>
            <strong>Matrices et idées</strong>
            <span>Règles de rapprochement, historique et détection des doublons à cadrer.</span>
        </article>
        <article class="import-center-card" aria-disabled="true">
            <span class="import-center-state">À préparer</span>
            <strong>Projets</strong>
            <span>Import désactivé tant que les règles de création du calendrier et du pipeline ne sont pas spécifiées.</span>
        </article>
        <article class="import-center-card" aria-disabled="true">
            <span class="import-center-state">À préparer</span>
            <strong>Médias seuls</strong>
            <span>L’import de fichiers sans création de livrable n’est pas encore proposé.</span>
        </article>
    </div>
</section>
<section class="panel">
    <h2 id="import-editorial">Importer des contenus, briefs et scripts</h2>
    <p>Choisissez un projet et un mois. Le modèle Excel comprend un onglet Pages carrousel avec une ligne par sous-visuel; la description publication reste commune. L’aperçu montre les changements avant leur enregistrement.</p>
    <?php if (!empty($error)): ?><div class="flash error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="get" action="<?= htmlspecialchars(route_url('/import-masse')) ?>" class="form-grid" data-import-month-form novalidate>
        <label>Projet<select name="project_id" required><?php foreach ($projects as $project): ?><option value="<?= (int) $project['id'] ?>" <?= (int) $project['id'] === (int) $projectId ? 'selected' : '' ?>><?= htmlspecialchars($project['nom'] ?? $project['projet_nom'] ?? ('Projet ' . $project['id'])) ?></option><?php endforeach; ?></select></label>
        <fieldset class="import-month-fieldset" aria-describedby="import-month-help import-month-error">
            <legend>Mois du calendrier</legend>
            <div class="import-month-toolbar"><label class="import-month-select-all"><input type="checkbox" data-select-all-months> Tout sélectionner</label><span data-month-count aria-live="polite"></span></div>
            <div class="import-month-options">
                <?php foreach ((array) ($monthOptions ?? []) as $monthValue => $monthLabel): ?><label class="import-month-option"><input type="checkbox" name="months[]" value="<?= htmlspecialchars($monthValue) ?>" <?= in_array($monthValue, (array) ($selectedMonths ?? []), true) ? 'checked' : '' ?>><span><?= htmlspecialchars($monthLabel) ?></span></label><?php endforeach; ?>
            </div>
            <small class="field-help" id="import-month-help">Choisissez un ou plusieurs mois. Touchez une case pour l’ajouter ou la retirer.</small>
            <small class="import-month-error" id="import-month-error" data-month-error role="alert" hidden>Choisissez au moins un mois pour continuer.</small>
        </fieldset>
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
        <?php if (!empty($preview['errors']) && !empty($preview['changes'])): ?><div class="flash info" role="status">Import partiel possible : seuls les champs et livrables affichés dans l’aperçu seront enregistrés. Les lignes ou champs en erreur seront ignorés.</div><?php endif; ?>
        <?php if (!empty($preview['warnings'])): ?><h3>Points de workflow à signaler</h3><ul><?php foreach ($preview['warnings'] as $previewWarning): ?><li><?= htmlspecialchars($previewWarning) ?></li><?php endforeach; ?></ul><?php endif; ?>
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
            <button class="button" type="submit" <?= empty($preview['changes']) ? 'disabled' : '' ?>><?= !empty($preview['errors']) ? 'Confirmer les éléments valides' : 'Confirmer l’import' ?></button>
            <button class="button secondary" type="submit" name="editorial_action" value="cancel">Annuler</button>
        </form>
        <?php if (!empty($preview['errors'])): ?><h3>Éléments ignorés ou à corriger</h3><ul><?php foreach ($preview['errors'] as $previewError): ?><li><?= htmlspecialchars($previewError) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php endif; ?>
    <?php else: ?><p>Aucun calendrier disponible pour ce projet et ce mois.</p><?php endif; ?>
</section>
<script src="<?= htmlspecialchars(app_url('/public/assets/editorial-import.js')) ?>" defer></script>
