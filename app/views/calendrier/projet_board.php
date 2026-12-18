<?php
$project = $calendar['project'];
$plans = $calendar['plans'];
$selectedMonth = $calendar['selectedMonth'] ?? null;
$selectedPlanId = (int) ($selectedPlanId ?? 0);
$readyDeliverablesForPublicValidation = is_array($readyDeliverablesForPublicValidation ?? null) ? $readyDeliverablesForPublicValidation : [];
$publicValidationLinks = is_array($publicValidationLinks ?? null) ? $publicValidationLinks : [];
$calendarStatsByPlan = is_array($calendarStatsByPlan ?? null) ? $calendarStatsByPlan : [];
$showAllPipelineStages = !empty($showAllPipelineStages);
$boardReassignmentOptions = is_array($boardReassignmentOptions ?? null) ? $boardReassignmentOptions : [];
$boardCanManageAsCC = !empty($boardCanManageAsCC);
$boardCurrentUserId = (int) ($boardCurrentUserId ?? 0);
$canViewProjectResults = !empty($canViewProjectResults);
$focusedDeliverableId = (int) ($_GET['focus_deliverable'] ?? 0);
$activeContentView = in_array((string) ($_GET['view'] ?? ''), ['list', 'kanban', 'gallery'], true) ? (string) $_GET['view'] : (in_array((string) ($activeProjectView ?? $defaultProjectView ?? ''), ['list', 'kanban', 'gallery'], true) ? (string) ($activeProjectView ?? $defaultProjectView) : 'kanban');
$currentReturn = route_url('/calendrier/projet/' . $project['id']) . '?' . http_build_query(array_filter([
    'month' => $selectedMonth,
    'view' => $activeContentView,
], static function ($value) { return $value !== null && $value !== ''; }));

if (!function_exists('calendrier_stage_columns')) {
    function calendrier_stage_columns($type, $deliveryOnly = false) {
        $finalStages=$deliveryOnly?['Livraison']:['Publication','Collecte KPI'];
        if ($type === 'Video') {
            return array_merge(['Script', 'Tournage', 'Montage', 'Validation interne', 'Validation client'], $finalStages);
        }

        return array_merge(['Brief', 'Production', 'Validation interne', 'Validation client'], $finalStages);
    }
}

if (!function_exists('calendrier_visible_stage_columns')) {
    function calendrier_visible_stage_columns($type, array $deliverables, $showAllPipelineStages, $deliveryOnly = false) {
        $allColumns = calendrier_stage_columns($type, $deliveryOnly);
        if ($showAllPipelineStages) {
            return $allColumns;
        }

        $visible = [];
        foreach ($deliverables as $deliverable) {
            foreach ((array) ($deliverable['tasks'] ?? []) as $task) {
                $taskType = (string) ($task['type_tache'] ?? '');
                if (in_array($taskType, $allColumns, true) && !in_array($taskType, $visible, true)) {
                    $visible[] = $taskType;
                }
            }
        }

        return $visible;
    }
}

if (!function_exists('calendrier_group_deliverables')) {
    function calendrier_group_deliverables(array $deliverables) {
        $grouped = ['Video' => [], 'Visuel' => []];
        foreach ($deliverables as $deliverable) {
            $grouped[$deliverable['type_livrable']][] = $deliverable;
        }
        return $grouped;
    }
}

if (!function_exists('calendrier_preview_label')) {
    function calendrier_preview_label($file) {
        $extension = strtoupper((string) ($file['extension'] ?? ''));
        return $extension !== '' ? $extension : 'FICHIER';
    }
}

if (!function_exists('calendrier_preview_role_label')) {
    function calendrier_preview_role_label($file) {
        return (string) ($file['role_label'] ?? 'EXPORT');
    }
}

if (!function_exists('calendrier_task_status_class')) {
    function calendrier_task_status_class(array $task) {
        $status = (string) ($task['statut'] ?? '');
        return strtolower(str_replace(' ', '-', $status));
    }
}

if (!function_exists('calendrier_task_status_label')) {
    function calendrier_task_status_label(array $task) {
        $status = (string) ($task['statut'] ?? '');
        if (in_array((string) ($task['type_tache'] ?? ''), ['Montage', 'Production', 'Brief', 'Script', 'Calendrier'], true)
            && $status === 'Annulee') {
            return 'Non valide';
        }
        return $status;
    }
}

if (!function_exists('calendrier_reassignment_options_for_task')) {
    function calendrier_reassignment_options_for_task($taskType, array $optionsByGroup) {
        $taskType = (string) $taskType;
        if (in_array($taskType, ['Brief', 'Script', 'Production'], true)) {
            return (array) ($optionsByGroup['creative'] ?? []);
        }
        if (in_array($taskType, ['Tournage', 'Montage'], true)) {
            return (array) ($optionsByGroup['video'] ?? []);
        }
        if (in_array($taskType, ['Validation client', 'Livraison'], true)) {
            return (array) ($optionsByGroup['validation_client'] ?? []);
        }
        if ($taskType === 'Validation interne') {
            return (array) ($optionsByGroup['validation_interne'] ?? []);
        }
        if (in_array($taskType, ['Publication', 'Interactions', 'Collecte KPI'], true)) {
            return (array) ($optionsByGroup['publication'] ?? []);
        }

        return (array) ($optionsByGroup['generic'] ?? []);
    }
}

if (!function_exists('calendrier_can_manage_task')) {
    function calendrier_can_manage_task(array $task, $currentUserId, $canManageAsCC) {
        return !empty($canManageAsCC);
    }
}

if (!function_exists('calendrier_can_manage_deliverable_date')) {
    function calendrier_can_manage_deliverable_date(array $deliverable, $currentUserId, $canManageAsCC) {
        return !empty($canManageAsCC);
    }
}
?>
<?php if ($selectedPlanId > 0): ?>
    <?php if ($boardCanManageAsCC): ?>
    <section class="panel internal-validation-batch-panel">
        <div class="panel-head"><div><h2>Validation interne du mois</h2><p class="panel-subtitle">Envoie en une fois aux validateurs configurés les contenus prêts, sans demande de correction encore ouverte. Les administrateurs peuvent aussi statuer depuis leur accès; ils ne reçoivent pas de notification.</p></div></div>
        <form method="post" action="<?= htmlspecialchars($currentReturn) ?>" onsubmit="return confirm('Envoyer les contenus prêts de ce mois aux validateurs internes configurés ?');">
            <input type="hidden" name="manager_action" value="send_internal_validation_batch">
            <input type="hidden" name="plan_id" value="<?= $selectedPlanId ?>">
            <button class="button" type="submit">Envoyer les contenus prêts en validation interne</button>
        </form>
    </section>
    <section class="panel client-validation-digest-panel">
        <div class="panel-head"><div><h2>Validation client</h2><p class="panel-subtitle">Regroupe les contenus qui attendent l’avis client. L’e-mail part 30 minutes après la dernière validation interne; les liens WhatsApp sont préparés dans le digest pour les contacts consentants. Aucun message WhatsApp n’est envoyé automatiquement.</p></div></div>
        <form method="post" action="<?= htmlspecialchars($currentReturn) ?>">
            <input type="hidden" name="manager_action" value="schedule_client_validation_digest">
            <input type="hidden" name="plan_id" value="<?= $selectedPlanId ?>">
            <button class="button secondary" type="submit">Préparer l’e-mail et les liens WhatsApp</button>
        </form>
    </section>
    <?php endif; ?>
    <section class="panel public-validation-panel">
        <div class="panel-head">
            <div>
                <h2>Lien public client</h2>
                <p class="panel-subtitle">Selectionne les livrables prets a valider et genere un lien externe partageable.</p>
            </div>
        </div>

        <form method="post" action="<?= htmlspecialchars(route_url('/calendrier/createPublicValidationLink')) ?>" class="form-grid">
            <h2 class="public-link-heading">Lien public client</h2><input type="hidden" name="plan_id" value="<?= htmlspecialchars((string) $selectedPlanId) ?>">
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentReturn) ?>">

            <label class="field">
                <span>Expiration · jours</span>
                <input type="number" min="1" max="365" name="expiry_days" value="45">
            </label>

            <div class="field">
                <span>Livrables prets a afficher</span>
                <?php if (!empty($readyDeliverablesForPublicValidation)): ?>
                    <div class="checkbox-grid">
                        <?php foreach ($readyDeliverablesForPublicValidation as $item): ?>
                            <label class="checkbox-pill">
                                <input type="checkbox" name="deliverable_ids[]" value="<?= htmlspecialchars((string) ($item['deliverable_id'] ?? 0)) ?>" checked>
                                <span><?= htmlspecialchars((string) ($item['titre'] ?? 'Livrable')) ?> · <?= htmlspecialchars((string) ($item['date_prevue'] ?? '')) ?> · <?= htmlspecialchars((string) ($item['canal'] ?? '')) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty-state">Aucun livrable pret a valider pour ce mois.</p>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button class="button" type="submit">Generer le lien public</button>
            </div>
        </form>

        <?php if (!empty($publicValidationLinks)): ?>
            <div class="table-wrap compact-table" style="margin-top:16px;">
                <table>
                    <thead>
                        <tr>
                            <th>Lien</th>
                            <th>Selection</th>
                            <th>Expiration</th>
                            <th>Etat</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($publicValidationLinks as $link): ?>
                            <?php
                            $publicUrl = route_url('/public-validation/index/' . (string) ($link['token'] ?? ''));
                            $isRevoked = !empty($link['revoked_at']);
                            $isExpired = !empty($link['expires_at']) && strtotime((string) $link['expires_at']) < time();
                            ?>
                            <tr>
                                <td><a class="link" target="_blank" rel="noopener noreferrer" href="<?= htmlspecialchars($publicUrl) ?>"><?= htmlspecialchars($publicUrl) ?></a></td>
                                <td><?= htmlspecialchars((string) ($link['selected_deliverables'] ?? 0)) ?> livrable(s)</td>
                                <td><?= htmlspecialchars((string) ($link['expires_at'] ?? '')) ?></td>
                                <td>
                                    <?php if ($isRevoked): ?>
                                        <span class="status-badge status-annulee">Revoque</span>
                                    <?php elseif ($isExpired): ?>
                                        <span class="status-badge status-annulee">Expire</span>
                                    <?php else: ?>
                                        <span class="status-badge status-terminee">Actif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$isRevoked): ?>
                                        <a class="button secondary" href="<?= htmlspecialchars(route_url('/calendrier/revokePublicValidationLink/' . (int) ($link['id'] ?? 0)) . '?return_to=' . urlencode($currentReturn)) ?>" onclick="return confirm('Revoquer ce lien public ?');">Revoquer</a>
                                        <button type="button" class="button secondary" data-copy-link="<?= htmlspecialchars($publicUrl) ?>">Copier le lien</button>
                                    <?php else: ?>
                                        <span class="mini-text">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php endif; ?>

<?php foreach ($plans as $plan): ?>
    <details class="panel month-panel collapsible-panel" <?= $selectedMonth ? 'open' : '' ?>>
        <summary class="collapsible-summary">
            <span>
                <strong>Mois <?= htmlspecialchars((string) $plan['index_mois']) ?> · <?= htmlspecialchars(date('F Y', strtotime($plan['periode_mois']))) ?></strong>
                <small><?= htmlspecialchars((string) $plan['livrables_prevus']) ?> livrable(s) prevu(s)</small>
            </span>
            <span class="collapsible-indicator">Afficher / masquer</span>
        </summary>
        <div class="panel-head">
            <div>
                <h2>Mois <?= htmlspecialchars((string) $plan['index_mois']) ?> · <?= htmlspecialchars(date('F Y', strtotime($plan['periode_mois']))) ?></h2>
                <p class="panel-subtitle">Prevu: <?= htmlspecialchars((string) $plan['livrables_prevus']) ?> livrable(s) au forfait · Livre: <?= htmlspecialchars((string) $plan['livrables_livres']) ?> · <span class="status-badge status-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $plan['statut']))) ?>"><?= htmlspecialchars($plan['statut']) ?></span></p>
            </div>
            <span class="workflow-note">Les livrables du mois sont generes automatiquement depuis les quotas du projet.</span>
        </div>
        <?php if (!empty($canAddDirectDeliverable)): ?>
            <?php $planMonthValue = substr((string) ($plan['periode_mois'] ?? ''), 0, 7); $planMonthStart = $planMonthValue . '-01'; $planMonthEnd = date('Y-m-t', strtotime($planMonthStart)); ?>
            <details class="panel direct-deliverable-panel">
                <summary>Ajouter un contenu déjà produit</summary>
                <p class="panel-subtitle">Aucun brief ni matrice requis. Ajoutez au moins un aperçu image (visuel) ou MP4/MOV (vidéo); les validations et la publication suivent toujours la politique du projet. Ce contenu est suivi hors quota du forfait.</p>
                <form method="post" enctype="multipart/form-data" action="<?= htmlspecialchars(route_url('/calendrier/projet/' . (int) $project['id']) . '?' . http_build_query(['month' => $planMonthValue, 'view' => $activeContentView])) ?>" class="form-grid">
                    <input type="hidden" name="manager_action" value="add_direct_deliverable">
                    <input type="hidden" name="plan_id" value="<?= (int) $plan['id'] ?>">
                    <input type="hidden" name="view" value="<?= htmlspecialchars($activeContentView) ?>">
                    <label class="field"><span>Titre du contenu</span><input name="direct_title" maxlength="190" required></label>
                    <label class="field"><span>Type</span><select name="direct_type" required><option value="Visuel">Visuel</option><option value="Video">Vidéo</option></select></label>
                    <label class="field"><span>Date prévue</span><input type="date" name="direct_date" min="<?= htmlspecialchars($planMonthStart) ?>" max="<?= htmlspecialchars($planMonthEnd) ?>" required></label>
                    <label class="field"><span>Réseau de publication</span><input name="direct_channel" maxlength="100" placeholder="Ex. Instagram" required></label>
                    <label class="field"><span>Fichier déjà produit</span><input type="file" name="direct_media[]" accept="image/*,video/mp4,video/quicktime,application/pdf,.psd,.psb" multiple required><small>Visuel : image, PDF ou PSD/PSB. Vidéo : MP4 ou MOV.</small></label>
                    <label class="field"><span>Description publication (facultative)</span><textarea name="direct_caption" rows="3"></textarea></label>
                    <div class="form-actions"><button type="submit" class="button primary">Ajouter au calendrier</button></div>
                </form>
            </details>
        <?php endif; ?>

        <?php $planStats = (array) ($calendarStatsByPlan[(int) ($plan['id'] ?? 0)] ?? []); ?>
        <div class="stats-grid">
            <article class="stat-card">
                <span class="stat-label">Retard moyen</span>
                <span class="stat-value"><?= htmlspecialchars((string) ($planStats['avg_delay_days'] ?? 0)) ?> j</span>
            </article>
            <article class="stat-card">
                <span class="stat-label">Validation client au 1er passage</span>
                <span class="stat-value"><?= htmlspecialchars((string) ($planStats['first_pass_validation_rate'] ?? 0)) ?>%</span>
            </article>
            <article class="stat-card">
                <span class="stat-label">Ratio invalidations</span>
                <span class="stat-value"><?= htmlspecialchars((string) ($planStats['invalidation_ratio'] ?? 0)) ?>%</span>
            </article>
        </div>

        <details class="monthly-tasks-extra"><summary>Suivi mensuel complémentaire</summary><div class="workflow-strip">
            <?php foreach ($plan['month_tasks'] as $task): ?>
                <?php $taskStatusClass = calendrier_task_status_class($task); ?>
                <?php $taskStatusLabel = calendrier_task_status_label($task); ?>
                <article class="workflow-card status-<?= htmlspecialchars($taskStatusClass) ?>">
                    <strong><?= htmlspecialchars($task['titre']) ?></strong>
                    <span><?= htmlspecialchars($task['type_tache']) ?></span>
                    <span><span class="status-badge status-<?= htmlspecialchars($taskStatusClass) ?>"><?= htmlspecialchars($taskStatusLabel) ?></span> · <?= htmlspecialchars($task['deadline'] ?: 'Sans deadline') ?></span>
                    <?php $canManageTask = calendrier_can_manage_task($task, $boardCurrentUserId, $boardCanManageAsCC); ?>
                    <?php if ($canManageTask): ?>
                        <?php $taskReassignmentOptions = calendrier_reassignment_options_for_task((string) ($task['type_tache'] ?? ''), $boardReassignmentOptions); ?>
                        <?php if (!empty($taskReassignmentOptions)): ?>
                            <details class="mini-reassign-panel">
                                <summary class="mini-reassign-trigger" title="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>" aria-label="Modifier le responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>">👤 <?= htmlspecialchars(explode(' ', trim($task['auteur_nom'] ?: 'Non assigné'))[0]) ?></summary>
                                <form method="post" class="mini-inline-form mini-reassign-ajax" data-ajax-url="<?= htmlspecialchars(route_url('/calendrier/reassignTask/' . (int) ($task['id'] ?? 0))) ?>">
                                    <select name="auteur_id" class="mini-select" aria-label="Reattribuer la tache">
                                        <?php foreach ($taskReassignmentOptions as $optionValue => $optionLabel): ?>
                                            <option value="<?= htmlspecialchars((string) $optionValue) ?>" <?= ((int) ($task['auteur_id'] ?? 0) === (int) $optionValue) ? 'selected' : '' ?>><?= htmlspecialchars((string) $optionLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="button secondary mini-submit" type="submit">OK</button>
                                </form>
                            </details>
                        <?php else: ?>
                            <span tabindex="0" title="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>" aria-label="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>">👤 <?= htmlspecialchars(explode(' ', trim($task['auteur_nom'] ?: 'Non assigné'))[0]) ?></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span tabindex="0" title="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>" aria-label="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>">👤 <?= htmlspecialchars(explode(' ', trim($task['auteur_nom'] ?: 'Non assigné'))[0]) ?></span>
                    <?php endif; ?>
                    <a class="icon-link" href="<?= htmlspecialchars(route_url('/calendrier/task/' . $task['id'])) ?>" aria-label="Ouvrir" title="Ouvrir">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16M13 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>

        </details>
        <?php $deliverableGroups = calendrier_group_deliverables($plan['deliverables']); ?>
        <div class="project-content-view-switch" role="group" aria-label="Affichage des contenus">
            <button type="button" data-project-view="list" aria-pressed="<?= $activeContentView === 'list' ? 'true' : 'false' ?>">Liste</button>
            <button type="button" data-project-view="kanban" aria-pressed="<?= $activeContentView === 'kanban' ? 'true' : 'false' ?>">Kanban</button>
            <button type="button" data-project-view="gallery" aria-pressed="<?= $activeContentView === 'gallery' ? 'true' : 'false' ?>">Galerie</button>
            <a href="<?= htmlspecialchars(route_url('/calendrier/publicationCalendar/' . (int) $project['id']) . '?' . http_build_query(['month' => substr((string) ($selectedMonth ?? ''), 0, 7), 'view' => 'month', 'board_view' => $activeContentView])) ?>" title="Calendrier de publication">Calendrier</a>
        </div>
        <div class="project-view-panel" data-project-view-panel="list" <?= $activeContentView !== 'list' ? 'hidden' : '' ?>>
        <?php foreach ($deliverableGroups as $deliverableType => $deliverables): ?>
            <?php $deliveryOnly=($project['mode_livraison']??'publication')==='fichiers'; $visibleStageColumns = calendrier_visible_stage_columns($deliverableType, $deliverables, $showAllPipelineStages, $deliveryOnly);
if ($deliverableType === 'Video') {
 $visibleStageColumns = array_values(array_unique(array_map(static fn($stage) => in_array($stage,['Tournage','Montage'],true) ? 'Production vidéo' : $stage,$visibleStageColumns)));
} ?>
            <div class="list-group">
                <div class="list-group-head">
                    <div>
                        <h3><?= htmlspecialchars($deliverableType === 'Video' ? 'Livrables video' : 'Livrables visuels') ?></h3>
                        <p><?= count($deliverables) ?> element<?= count($deliverables) > 1 ? 's' : '' ?></p>
                    </div>
                </div>
                <div class="table-wrap calendar-table-wrap">
                    <table class="calendar-table">
                        <thead>
                            <tr>
                                <th>Livrable</th>
                                <th>Type</th>
                                <th>Date prevue</th>
                                <th>Fiche contenu</th>
                                <th>Progression</th>
                                <th>Apercus</th>
                                <?php foreach ($visibleStageColumns as $column): ?>
                                    <th><?= htmlspecialchars($column) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($deliverables as $deliverable): ?>
                                <?php
                                $taskMap = [];
                                foreach ($deliverable['tasks'] as $task) {
                                    $taskMap[$task['type_tache']] = $task;
                                }
                                $nextWorkflowTask = null;
                                foreach ($deliverable['tasks'] as $workflowTask) {
                                    if ((string) ($workflowTask['statut'] ?? '') !== 'Terminee') {
                                        $nextWorkflowTask = $workflowTask;
                                        break;
                                    }
                                }
                                ?>
                                <tr id="deliverable-<?= htmlspecialchars((string) ($deliverable['id'] ?? 0)) ?>" class="<?= $focusedDeliverableId === (int) ($deliverable['id'] ?? 0) ? 'focus-deliverable-row' : '' ?>">
                                    <td data-label="Contenu">
                                        <strong><?= htmlspecialchars($deliverable['titre']) ?></strong>
                                        <?php if (($deliverable['origine'] ?? '') === 'direct'): ?><span class="status-badge">Direct</span><?php endif; ?>
                                        <div class="mini-text">Statut: <span class="status-badge status-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $deliverable['statut']))) ?>"><?= htmlspecialchars($deliverable['statut']) ?></span></div>
                                    </td>
                                    <td data-label="Format">
                                        <?= htmlspecialchars($deliverable['type_livrable']) ?><?= !empty($deliverable['sous_type']) ? ' · ' . htmlspecialchars($deliverable['sous_type']) : '' ?>
                                    </td>
                                    <td data-label="Date prévue">
                                        <?php $plannedDate = (string) ($deliverable['date_prevue'] ?? ''); ?>
                                        <?php $canManageDate = calendrier_can_manage_deliverable_date($deliverable, $boardCurrentUserId, $boardCanManageAsCC); ?>
                                        <span><?= htmlspecialchars($plannedDate !== '' ? $plannedDate : 'N/A') ?></span>
                                        <?php if ($canManageDate): ?>
                                            <details class="mini-reassign-panel deliverable-icon-action">
                                                <summary class="icon-link" title="Modifier la date prévue" aria-label="Modifier la date prévue">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 16.5-.7 4.2 4.2-.7L19 8.5 15.5 5 4 16.5ZM13.8 6.7l3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                </summary>
                                                <form method="post" action="<?= htmlspecialchars($currentReturn) ?>" class="mini-inline-form">
                                                    <input type="hidden" name="manager_action" value="move_publication_date">
                                                    <input type="hidden" name="deliverable_id" value="<?= htmlspecialchars((string) ($deliverable['id'] ?? 0)) ?>">
                                                    <input type="date" name="new_date_prevue" class="mini-select" value="<?= htmlspecialchars($plannedDate) ?>" required>
                                                    <button class="button secondary mini-submit" type="submit">OK</button>
                                                </form>
                                            </details>
                                            <form method="post" action="<?= htmlspecialchars(route_url('/livrable-item/delete/' . (int) ($deliverable['id'] ?? 0))) ?>" class="deliverable-icon-action" onsubmit="return confirm('Retirer ce contenu du calendrier ? Son historique sera conservé.');">
                                                <button class="icon-link icon-link-danger" type="submit" title="Retirer du calendrier" aria-label="Retirer du calendrier">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Fiche">
                                        <div class="task-cell status-<?= !empty($deliverable['content_ready']) ? 'terminee' : 'bloquee' ?>">
                                            <strong><span class="status-badge status-<?= !empty($deliverable['content_ready']) ? 'terminee' : 'bloquee' ?>"><?= !empty($deliverable['content_ready']) ? 'Pret' : 'A completer' ?></span></strong>
                                            <span><?= htmlspecialchars($deliverable['contenu_statut'] ?? 'Strategique defini') ?></span>
                                            <a class="icon-link" href="<?= htmlspecialchars(route_url('/calendrier/contenu/' . $deliverable['id'])) ?>" aria-label="Ouvrir la fiche contenu" title="Ouvrir la fiche contenu">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h10l6 6v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5Zm10 0v6h6M8 13h8M8 17h6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </a>
                                        </div>
                                    </td>
                                    <td data-label="Progression">
                                        <?php $missingAssets = $deliverable['missing_assets'] ?? ['count' => 0, 'items' => [], 'complete' => true]; ?>
                                        <?php $progress = $deliverable['progress'] ?? ['percent' => 0, 'done' => 0, 'total' => 0, 'current_stage' => null, 'blocked' => 0]; ?>
                                        <div class="deliverable-progress-card">
                                            <div class="deliverable-progress-head">
                                                <strong><?= htmlspecialchars((string) $progress['percent']) ?>%</strong>
                                                <span><?= htmlspecialchars((string) $progress['done']) ?>/<?= htmlspecialchars((string) $progress['total']) ?> etapes</span>
                                            </div>
                                            <div class="progress-track"><span class="progress-fill" style="width: <?= max(0, min(100, (int) $progress['percent'])) ?>%"></span></div>
                                            <div class="mini-text">
                                                <?= !empty($progress['current_stage']) ? 'En cours: ' . htmlspecialchars($progress['current_stage']) : 'Workflow termine ou en attente' ?>
                                                <?= !empty($progress['blocked']) ? ' · ' . htmlspecialchars((string) $progress['blocked']) . ' bloquee(s)' : '' ?>
                                            </div>
                                            <?php if ($nextWorkflowTask): ?>
                                                <a class="deliverable-next-action" href="<?= htmlspecialchars(route_url('/calendrier/task/' . (int) $nextWorkflowTask['id'])) ?>">
                                                    <?= (string) ($nextWorkflowTask['statut'] ?? '') === 'Bloquee' ? 'Bloqué · ' : 'Prochaine action · ' ?><?= htmlspecialchars((string) ($nextWorkflowTask['type_tache'] ?? 'Ouvrir l’étape')) ?> →
                                                </a>
                                                <?php $nextTaskDeadline = (string) ($nextWorkflowTask['date_echeance'] ?? $nextWorkflowTask['deadline'] ?? ''); ?>
                                                <div class="mini-text">Responsable : <?= htmlspecialchars((string) ($nextWorkflowTask['auteur_nom'] ?? 'Non assigné')) ?><?= $nextTaskDeadline !== '' ? ' · Échéance : ' . htmlspecialchars($nextTaskDeadline) : '' ?></div>
                                            <?php else: ?>
                                                <span class="deliverable-next-action is-complete">Workflow terminé</span>
                                            <?php endif; ?>
                                            <div class="mini-text <?= $missingAssets['complete'] ? 'asset-complete' : 'asset-missing' ?>" title="<?= htmlspecialchars(!empty($missingAssets['items']) ? implode(', ', $missingAssets['items']) : 'Pack complet') ?>">
                                                <?= $missingAssets['complete'] ? 'Pack complet' : htmlspecialchars((string) $missingAssets['count']) . ' fichier(s) manquant(s)' ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Aperçus">
                                        <?php $previewFiles = $deliverable['preview_files'] ?? []; ?>
                                        <?php if (!empty($previewFiles)): ?>
                                            <div class="preview-grid">
                                                <?php foreach ($previewFiles as $preview): ?>
                                                    <a class="preview-card preview-<?= htmlspecialchars($preview['kind']) ?> preview-role-<?= htmlspecialchars($preview['role'] ?? 'export') ?>" href="<?= htmlspecialchars(upload_url($preview['path'])) ?>" target="_blank" rel="noopener noreferrer" title="<?= htmlspecialchars($preview['name']) ?>" <?= in_array($preview['kind'], ['image', 'video'], true) ? 'data-preview-kind="' . htmlspecialchars($preview['kind']) . '" data-preview-src="' . htmlspecialchars(upload_url($preview['path'])) . '" data-preview-name="' . htmlspecialchars($preview['name']) . '"' : '' ?>>
                                                        <?php if ($preview['kind'] === 'image'): ?>
                                                            <img src="<?= htmlspecialchars(upload_url($preview['path'])) ?>" alt="<?= htmlspecialchars($preview['name']) ?>">
                                                        <?php elseif ($preview['kind'] === 'video'): ?>
                                                            <video preload="metadata" muted playsinline>
                                                                <source src="<?= htmlspecialchars(upload_url($preview['path'])) ?>">
                                                            </video>
                                                            <span class="preview-pill">VIDEO</span>
                                                        <?php else: ?>
                                                            <span class="preview-pill"><?= htmlspecialchars(calendrier_preview_label($preview)) ?></span>
                                                        <?php endif; ?>
                                                        <span class="preview-role-badge"><?= htmlspecialchars(calendrier_preview_role_label($preview) . (!empty($preview['carousel_page']) ? ' · PAGE ' . (int) $preview['carousel_page'] : '')) ?></span>
                                                    </a>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="mini-text">Aucun fichier</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php foreach ($visibleStageColumns as $column): ?>
                                        <td data-label="<?= htmlspecialchars($column) ?>">
                                        <?php if ($column === 'Production vidéo'): ?>
                                            <?php require __DIR__ . '/production-card.php'; ?>
                                        <?php else: ?>
                                        <?php foreach ([$column] as $substage): $task = $taskMap[$substage] ?? null; ?>
                                        <?php if ($column === 'Production vidéo'): ?><p class="production-substage"><?= htmlspecialchars($substage) ?></p><?php endif; ?>
                                            <?php if ($task): ?>
                                                <?php $taskStatusClass = calendrier_task_status_class($task); ?>
                                                <?php $taskStatusLabel = calendrier_task_status_label($task); ?>
                                                <?php $completed = ($task['statut'] ?? '') === 'Terminee'; if ($completed): ?><details class="pipeline-completed"><summary>✓ Terminée · détails</summary><?php endif; ?><div class="task-cell status-<?= htmlspecialchars($taskStatusClass) ?>">
                                                    <strong><span class="status-badge status-<?= htmlspecialchars($taskStatusClass) ?>"><?= htmlspecialchars($taskStatusLabel) ?></span></strong>
                                                    <span><?= htmlspecialchars($task['deadline'] ?: 'N/A') ?></span>
                                                    <?php $canManageTask = calendrier_can_manage_task($task, $boardCurrentUserId, $boardCanManageAsCC); ?>
                                                    <?php if ($canManageTask): ?>
                                                        <?php $taskReassignmentOptions = calendrier_reassignment_options_for_task((string) ($task['type_tache'] ?? ''), $boardReassignmentOptions); ?>
                                                        <?php if (!empty($taskReassignmentOptions)): ?>
                                                            <details class="mini-reassign-panel">
                                                                <summary class="mini-reassign-trigger" title="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>" aria-label="Modifier le responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>">👤 <?= htmlspecialchars(explode(' ', trim($task['auteur_nom'] ?: 'Non assigné'))[0]) ?></summary>
                                                                <form method="post" class="mini-inline-form mini-reassign-ajax" data-ajax-url="<?= htmlspecialchars(route_url('/calendrier/reassignTask/' . (int) ($task['id'] ?? 0))) ?>">
                                                                    <select name="auteur_id" class="mini-select" aria-label="Reattribuer la tache">
                                                                        <?php foreach ($taskReassignmentOptions as $optionValue => $optionLabel): ?>
                                                                            <option value="<?= htmlspecialchars((string) $optionValue) ?>" <?= ((int) ($task['auteur_id'] ?? 0) === (int) $optionValue) ? 'selected' : '' ?>><?= htmlspecialchars((string) $optionLabel) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                    <button class="button secondary mini-submit" type="submit">OK</button>
                                                                </form>
                                                            </details>
                                                        <?php else: ?>
                                                            <span tabindex="0" title="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>" aria-label="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>">👤 <?= htmlspecialchars(explode(' ', trim($task['auteur_nom'] ?: 'Non assigné'))[0]) ?></span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span tabindex="0" title="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>" aria-label="Responsable : <?= htmlspecialchars($task['auteur_nom'] ?: 'Non assigne') ?>">👤 <?= htmlspecialchars(explode(' ', trim($task['auteur_nom'] ?: 'Non assigné'))[0]) ?></span>
                                                    <?php endif; ?>
                                                    <?php
                                                    $targetHref = route_url('/calendrier/task/' . $task['id']);
                                                    ?>
                                                    <a class="icon-link" href="<?= htmlspecialchars($targetHref) ?>" aria-label="Voir" title="Voir">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>
                                                    </a>
                                                </div>
                                            <?php if ($completed): ?></details><?php endif; ?>
                                            <?php else: ?>
                                                <span class="mini-text">Non genere</span>
                                            <?php endif; ?>
                                        <?php endforeach; ?><?php endif; ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($deliverables)): ?>
                                <tr><td colspan="<?= 6 + count($visibleStageColumns) ?>">Aucun livrable <?= htmlspecialchars(strtolower($deliverableType)) ?> pour ce mois.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <?php
        $viewDeliverables = (array) ($plan['deliverables'] ?? []);
        $deliveryOnly = ($project['mode_livraison'] ?? 'publication') === 'fichiers';
        $kanbanStages = ['À démarrer' => [], 'Brief / script' => [], 'Production' => [], 'Validation' => []];
        if ($deliveryOnly) {
            $kanbanStages['Livraison'] = [];
            $kanbanStages['Terminé'] = [];
        } else {
            $kanbanStages['Programmé'] = [];
            $kanbanStages['Publication'] = [];
            $kanbanStages['Corrections'] = [];
            $kanbanStages['Publié'] = [];
        }
        foreach ($viewDeliverables as $viewDeliverable) {
            $tracking = (array) ($viewDeliverable['publication_tracking'] ?? []);
            $nextTask = null;
            foreach ((array) ($viewDeliverable['tasks'] ?? []) as $viewTask) {
                if ((string) ($viewTask['statut'] ?? '') !== 'Terminee') { $nextTask = $viewTask; break; }
            }
            if (!$deliveryOnly && ($tracking['state'] ?? '') === 'published') { $column = 'Publié'; }
            elseif (!$deliveryOnly && ($tracking['state'] ?? '') === 'scheduled') { $column = 'Programmé'; }
            elseif (!$nextTask) { $column = $deliveryOnly ? 'Terminé' : 'Publication'; }
            elseif ((string) ($nextTask['statut'] ?? '') === 'Annulee') { $column = 'Corrections'; }
            else {
                $nextType = (string) ($nextTask['type_tache'] ?? '');
                if (in_array($nextType, ['Brief', 'Script', 'Calendrier'], true)) $column = 'Brief / script';
                elseif (in_array($nextType, ['Production', 'Tournage', 'Montage'], true)) $column = 'Production';
                elseif (in_array($nextType, ['Validation interne', 'Validation client'], true)) $column = 'Validation';
                elseif ($nextType === 'Livraison') $column = 'Livraison';
                elseif (in_array($nextType, ['Publication', 'Collecte KPI'], true)) $column = 'Publication';
                else $column = 'À démarrer';
            }
            $kanbanStages[$column][] = ['deliverable' => $viewDeliverable, 'next_task' => $nextTask, 'tracking' => $tracking];
        }
        ?>
        <section class="project-view-panel project-kanban" data-project-view-panel="kanban" aria-label="Contenus par étape" <?= $activeContentView !== 'kanban' ? 'hidden' : '' ?>>
            <?php foreach ($kanbanStages as $column => $cards): ?>
                <?php $stageClass = ['À démarrer' => 'start', 'Brief / script' => 'brief', 'Production' => 'production', 'Validation' => 'validation', 'Livraison' => 'delivery', 'Publication' => 'publication', 'Programmé' => 'scheduled', 'Corrections' => 'correction', 'Publié' => 'published', 'Terminé' => 'done'][$column] ?? 'start'; ?>
                <section class="project-kanban-column stage-<?= htmlspecialchars($stageClass) ?>"><h3><?= htmlspecialchars($column) ?><span><?= count($cards) ?></span></h3>
                    <?php foreach ($cards as $card): $item = $card['deliverable']; $nextTask = $card['next_task']; $tracking = (array) ($card['tracking'] ?? []); $preview = null; foreach ((array) ($item['preview_files'] ?? []) as $previewFile) { if (($previewFile['kind'] ?? '') === 'image') { $preview = $previewFile; break; } } $cardTask = $nextTask; if (($tracking['state'] ?? '') === 'scheduled') { foreach ((array) ($item['tasks'] ?? []) as $candidateTask) { if (($candidateTask['type_tache'] ?? '') === 'Publication') { $cardTask = $candidateTask; break; } } } $cardUrl = ($tracking['state'] ?? '') === 'published' ? route_url('/calendrier/contenu/' . (int) $item['id']) : ($cardTask ? route_url('/calendrier/task/' . (int) $cardTask['id']) : route_url('/calendrier/contenu/' . (int) $item['id'])); ?>
                        <div class="kanban-card-shell">
                        <a class="project-content-card kanban-content-card" href="<?= htmlspecialchars($cardUrl) ?>" aria-label="Ouvrir <?= htmlspecialchars((string) ($cardTask['type_tache'] ?? 'la fiche')) ?> pour <?= htmlspecialchars((string) ($item['titre'] ?? 'Contenu')) ?>">
                            <?php if ($preview): ?><span class="kanban-card-preview"><img src="<?= htmlspecialchars(upload_url((string) $preview['path'])) ?>" alt="" loading="lazy"></span><?php else: ?><span class="kanban-card-preview kanban-card-placeholder" aria-hidden="true">▧</span><?php endif; ?>
                            <strong><?= htmlspecialchars((string) ($item['titre'] ?? 'Contenu')) ?></strong>
                            <span class="kanban-card-date"><?= htmlspecialchars(!empty($item['date_prevue']) ? date('d/m/Y', strtotime((string) $item['date_prevue'])) : 'Date à définir') ?></span>
                            <?php if (($tracking['state'] ?? '') === 'published'): ?><span class="kanban-card-state">Publié<?= !empty($tracking['published_at']) ? ' · ' . htmlspecialchars(date('d/m/Y', strtotime((string) $tracking['published_at']))) : '' ?></span><?php elseif (($tracking['state'] ?? '') === 'scheduled'): ?><span class="kanban-card-state">Programmé<?= !empty($tracking['scheduled_at']) ? ' · ' . htmlspecialchars(date('d/m/Y H:i', strtotime((string) $tracking['scheduled_at']))) : '' ?></span><?php elseif (($tracking['state'] ?? '') === 'partial'): ?><span class="kanban-card-state">Publication partielle · <?= (int) ($tracking['published_count'] ?? 0) ?>/<?= (int) ($tracking['target_count'] ?? 0) ?></span><?php elseif (($tracking['state'] ?? '') === 'failed'): ?><span class="kanban-card-state">Publication en échec · à vérifier</span><?php elseif ($nextTask && (string) ($nextTask['statut'] ?? '') === 'Bloquee'): ?><span class="kanban-card-state">Bloquée · <?= htmlspecialchars((string) ($nextTask['type_tache'] ?? 'Étape')) ?></span><?php elseif ($nextTask && (string) ($nextTask['statut'] ?? '') === 'Annulee'): ?><span class="kanban-card-state">Correction · <?= htmlspecialchars((string) ($nextTask['type_tache'] ?? 'Étape')) ?></span><?php elseif ($nextTask): ?><span class="kanban-card-state"><?= htmlspecialchars((string) ($nextTask['type_tache'] ?? 'Étape')) ?></span><?php else: ?><span class="kanban-card-state">Terminé</span><?php endif; ?>
                        </a>
                        <?php if (!$deliveryOnly && $canViewProjectResults && !empty($tracking['published_count'])): ?><button class="kanban-card-stats" type="button" data-publication-stats data-stats-url="<?= htmlspecialchars(route_url('/reporting-metric/publicationTimeline/' . (int) $item['id'])) ?>" data-title="<?= htmlspecialchars((string) ($item['titre'] ?? 'Publication')) ?>" aria-label="Voir les statistiques de <?= htmlspecialchars((string) ($item['titre'] ?? 'la publication')) ?>" title="Statistiques de la publication"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h17M8 15l4-4 3 2 5-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$cards): ?><p class="mini-text">Aucun contenu</p><?php endif; ?>
                </section>
            <?php endforeach; ?>
        </section>

        <section class="project-view-panel project-deliverable-gallery" data-project-view-panel="gallery" aria-label="Galerie des contenus" <?= $activeContentView !== 'gallery' ? 'hidden' : '' ?>>
            <?php foreach ($viewDeliverables as $item): ?>
                <?php $imagePreview = null; foreach ((array) ($item['preview_files'] ?? []) as $previewFile) { if (($previewFile['kind'] ?? '') === 'image') { $imagePreview = $previewFile; break; } } ?>
                <?php $nextTask = null; foreach ((array) ($item['tasks'] ?? []) as $viewTask) { if ((string) ($viewTask['statut'] ?? '') !== 'Terminee') { $nextTask = $viewTask; break; } } ?>
                <article class="project-content-card gallery-content-card">
                    <a class="gallery-content-preview" href="<?= htmlspecialchars(route_url('/calendrier/contenu/' . (int) $item['id']) . '?view=' . urlencode($activeContentView)) ?>" aria-label="Ouvrir <?= htmlspecialchars((string) ($item['titre'] ?? 'la fiche contenu')) ?>">
                        <?php if ($imagePreview): ?><img src="<?= htmlspecialchars(upload_url((string) $imagePreview['path'])) ?>" alt="Aperçu de <?= htmlspecialchars((string) ($item['titre'] ?? 'contenu')) ?>" loading="lazy"><?php else: ?><span>Aucun aperçu image</span><?php endif; ?>
                    </a>
                    <a href="<?= htmlspecialchars(route_url('/calendrier/contenu/' . (int) $item['id']) . '?view=' . urlencode($activeContentView)) ?>"><strong><?= htmlspecialchars((string) ($item['titre'] ?? 'Contenu')) ?></strong></a>
                    <?php if (($item['origine'] ?? '') === 'direct'): ?><span class="status-badge">Direct</span><?php endif; ?>
                    <span><?= htmlspecialchars((string) ($item['type_livrable'] ?? '')) ?><?= !empty($item['sous_type']) ? ' · ' . htmlspecialchars((string) $item['sous_type']) : '' ?> · <?= htmlspecialchars((string) ($item['date_prevue'] ?? 'Date à définir')) ?></span>
                    <small>Statut contenu : <?= htmlspecialchars((string) ($item['statut'] ?? 'Planifié')) ?></small>
                    <?php if ($nextTask): ?><small><?= (string) ($nextTask['statut'] ?? '') === 'Bloquee' ? 'Bloqué · ' : ((string) ($nextTask['statut'] ?? '') === 'Annulee' ? 'Correction demandée · ' : 'Prochaine étape : ') ?><?= htmlspecialchars((string) ($nextTask['type_tache'] ?? 'Workflow')) ?> · <?= htmlspecialchars((string) ($nextTask['auteur_nom'] ?? 'Non assigné')) ?><?= !empty($nextTask['deadline']) ? ' · ' . htmlspecialchars((string) $nextTask['deadline']) : '' ?></small><?php else: ?><small>Workflow terminé</small><?php endif; ?>
                </article>
            <?php endforeach; ?>
            <?php if (!$viewDeliverables): ?><p class="empty-state">Aucun contenu dans ce mois.</p><?php endif; ?>
        </section>
    </details>
<?php endforeach; ?>

<script>
(function () {
    document.addEventListener('submit', function (evt) {
        var form = evt.target;
        if (!form || !form.classList.contains('mini-reassign-ajax')) {
            return;
        }
        evt.preventDefault();

        var url = form.getAttribute('data-ajax-url');
        if (!url) { return; }

        var select = form.querySelector('select[name="auteur_id"]');
        var btn = form.querySelector('button[type="submit"]');
        var details = form.closest('details.mini-reassign-panel');
        var summary = details ? details.querySelector('.mini-reassign-trigger') : null;

        var authorLabel = '';
        if (select && select.selectedIndex >= 0) {
            authorLabel = (select.options[select.selectedIndex] || {}).text || '';
        }

        var originalBtnText = btn ? btn.textContent : 'OK';
        if (btn) { btn.disabled = true; btn.textContent = '...'; }

        var fd = new FormData(form);
        var controller = (typeof AbortController !== 'undefined') ? new AbortController() : null;
        var settled = false;
        var timeoutId = setTimeout(function () {
            if (settled) {
                return;
            }
            if (controller) {
                controller.abort();
                return;
            }
            settled = true;
            if (btn) { btn.disabled = false; btn.textContent = originalBtnText; }
            if (window.AppUI && window.AppUI.toast) {
                window.AppUI.toast('error', 'La reattribution prend trop de temps. Veuillez reessayer.');
            }
        }, 15000);

        fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: fd,
            signal: controller ? controller.signal : undefined
        }).then(function (r) {
            return r.json().then(function (json) { return { ok: r.ok, json: json }; });
        }).then(function (result) {
            settled = true;
            clearTimeout(timeoutId);
            if (btn) { btn.disabled = false; btn.textContent = originalBtnText; }
            if (result.ok && result.json && result.json.ok) {
                var name = authorLabel.split(' \u00b7 ')[0] || authorLabel;
                if (summary) { summary.textContent = '👤 ' + (name || 'Non assigné').split(' ')[0]; summary.title = 'Responsable : ' + (name || 'Non assigné'); summary.setAttribute('aria-label',summary.title); }
                if (details) { details.open = false; }
                if (window.AppUI && window.AppUI.toast) {
                    window.AppUI.toast('success', 'Responsable mis a jour.');
                }
            } else {
                var msg = (result.json && result.json.message) || 'Erreur de reattribution.';
                if (window.AppUI && window.AppUI.toast) {
                    window.AppUI.toast('error', msg);
                }
            }
        }).catch(function () {
            settled = true;
            clearTimeout(timeoutId);
            if (btn) { btn.disabled = false; btn.textContent = originalBtnText; }
            if (window.AppUI && window.AppUI.toast) {
                window.AppUI.toast('error', 'Erreur reseau. Veuillez reessayer.');
            }
        });
    });
})();
</script>
<script>
document.addEventListener('click', function (event) {
    var control = event.target.closest('[data-project-view]');
    if (!control) return;
    var month = control.closest('.month-panel');
    if (!month) return;
    var view = control.getAttribute('data-project-view');
    month.querySelectorAll('[data-project-view]').forEach(function (button) {
        button.setAttribute('aria-pressed', button === control ? 'true' : 'false');
    });
    month.querySelectorAll('[data-project-view-panel]').forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-project-view-panel') !== view;
    });
    var stateInput = document.querySelector('[data-project-view-state]');
    if (stateInput) stateInput.value = view;
    var url = new URL(window.location.href);
    if (url.searchParams.get('view') === view) return;
    url.searchParams.set('view', view);
    window.history.pushState({projectView: view}, '', url.toString());
});
window.addEventListener('popstate', function () {
    var url = new URL(window.location.href);
    var view = url.searchParams.get('view') || '<?= htmlspecialchars($activeContentView, ENT_QUOTES, 'UTF-8') ?>';
    if (!['list', 'kanban', 'gallery'].includes(view)) return;
    var month = document.querySelector('.month-panel');
    if (!month) return;
    month.querySelectorAll('[data-project-view]').forEach(function (button) { button.setAttribute('aria-pressed', button.getAttribute('data-project-view') === view ? 'true' : 'false'); });
    month.querySelectorAll('[data-project-view-panel]').forEach(function (panel) { panel.hidden = panel.getAttribute('data-project-view-panel') !== view; });
    var stateInput = document.querySelector('[data-project-view-state]');
    if (stateInput) stateInput.value = view;
});
</script>
