<?php
$h = static function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
$queryUrl = static function ($nextBucket, $nextScope, $nextSort) {
    return route_url('/mon-travail') . '?' . http_build_query([
        'bucket' => $nextBucket,
        'scope' => $nextScope,
        'sort' => $nextSort,
    ]);
};
$bucketLabels = [
    'today' => 'Aujourd’hui',
    'overdue' => 'En retard',
    'upcoming' => 'À venir',
    'done' => 'Terminées',
    'failed' => 'Non réalisées',
    'todo' => 'À faire et en cours',
    'corrections' => 'Corrections demandées',
    'approvals' => 'Validations attendues',
    'blocked' => 'Bloquées',
    'unassigned' => 'À attribuer',
    'history' => 'Mois précédents',
];
$counts = $work['counts'] ?? [];
$tabs = ['today', 'overdue', 'upcoming', 'done', 'failed', 'corrections', 'approvals', 'blocked', 'history'];
if ($canTeamScope) $tabs[] = 'unassigned';
$title = $bucketLabels[$bucket] ?? 'Aujourd’hui';
$statusLabel = static function ($status) {
    $labels = ['A faire' => 'À faire', 'En cours' => 'En cours', 'Terminee' => 'Terminée', 'Echouee' => 'Non réalisée', 'Bloquee' => 'Bloquée', 'Annulee' => 'En correction'];
    return $labels[$status] ?? (string) $status;
};
?>
<link rel="stylesheet" href="<?= $h(app_url('/public/assets/mon-travail.css?v=' . (string) @filemtime(dirname(__DIR__, 3) . '/public/assets/mon-travail.css'))) ?>">

<section class="page-intro-card work-intro">
    <div>
        <span class="eyebrow">VOTRE FILE DE TRAVAIL</span>
        <p>Retrouvez les actions, corrections et validations qui demandent votre attention.</p>
        <p class="work-date-note">Les tâches apparaissent à l’approche de leur échéance. Le mois terminé reste dans la file pendant 7 jours; ensuite, les tâches restées à faire passent en « Non réalisées ». Tout reste consultable dans « Mois précédents ».</p>
    </div>
    <a class="button secondary" href="<?= $h(route_url('/')) ?>">Accueil</a>
</section>

<?php if ($canTeamScope): ?>
    <nav class="work-scope-switch" aria-label="Choisir le périmètre du travail">
        <a class="<?= $scope === 'personal' ? 'active' : '' ?>" href="<?= $h($queryUrl($bucket, 'personal', $sort)) ?>" aria-current="<?= $scope === 'personal' ? 'page' : 'false' ?>">Mes tâches</a>
        <a class="<?= $scope === 'team' ? 'active' : '' ?>" href="<?= $h($queryUrl($bucket, 'team', $sort)) ?>" aria-current="<?= $scope === 'team' ? 'page' : 'false' ?>">Équipe et tâches non attribuées</a>
    </nav>
<?php endif; ?>

<nav class="work-filter-grid" aria-label="Filtrer mes actions">
    <?php foreach ($tabs as $tab): ?>
        <a class="work-filter-card <?= $tab === 'overdue' ? 'is-danger' : '' ?> <?= $tab === 'corrections' || $tab === 'approvals' ? 'is-attention' : '' ?> <?= $bucket === $tab ? 'active' : '' ?>"
           href="<?= $h($queryUrl($tab, $scope, $sort)) ?>" aria-current="<?= $bucket === $tab ? 'page' : 'false' ?>">
            <span><?= $h($bucketLabels[$tab]) ?></span>
            <strong><?= $h($counts[$tab] ?? 0) ?></strong>
        </a>
    <?php endforeach; ?>
</nav>

<section class="panel work-list-panel" aria-labelledby="work-list-title">
    <div class="panel-head work-list-head">
        <div>
            <h2 id="work-list-title"><?= $h($title) ?></h2>
            <p class="panel-subtitle">
                <?= $scope === 'team' ? 'Éléments visibles pour les projets que vous pouvez gérer, y compris ceux sans responsable.' : 'Éléments qui vous sont attribués et que votre rôle peut consulter.' ?>
            </p>
        </div>
        <form method="get" action="<?= $h(route_url('/mon-travail')) ?>" class="work-sort-form">
            <input type="hidden" name="bucket" value="<?= $h($bucket) ?>">
            <input type="hidden" name="scope" value="<?= $h($scope) ?>">
            <label for="work-sort">Trier par</label>
            <select id="work-sort" name="sort">
                <option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Priorité et échéance</option>
                <option value="deadline" <?= $sort === 'deadline' ? 'selected' : '' ?>>Échéance</option>
            </select>
            <button class="button secondary button-small" type="submit">Appliquer</button>
        </form>
    </div>

    <?php if (!empty($work['tasks'])): ?>
        <div class="work-task-list">
            <?php foreach ($work['tasks'] as $task): ?>
                <?php
                $blocked = (string) ($task['statut'] ?? '') === 'Bloquee';
                $due = !empty($task['deadline']) ? date('d/m/Y', strtotime((string) $task['deadline'])) : 'Sans échéance';
                $owner = !empty($task['auteur']) ? (string) $task['auteur'] : 'À attribuer';
                $taskLabel = trim((string) ($task['titre'] ?? 'Tâche'));
                ?>
                <?php if ($blocked): ?>
                    <article class="work-task is-blocked">
                        <div class="work-task-main">
                            <strong><?= $h($taskLabel) ?></strong>
                            <span><?= $h($task['entreprise'] ?? '') ?> · <?= $h($task['projet_nom'] ?? '') ?></span>
                            <span>En attente<?= !empty($task['parent_task_title']) ? ' de « ' . $h($task['parent_task_title']) . ' »' : ' d’une étape précédente' ?></span>
                        </div>
                        <div class="work-task-meta">
                            <span class="status-badge status-bloquee">Bloquée</span>
                            <span>Responsable : <?= $h($owner) ?></span>
                            <span>Échéance : <?= $h($due) ?></span>
                            <a class="work-open-label" href="<?= $h(route_url('/calendrier/task/' . (int) $task['id'])) ?>" aria-label="Voir le motif de blocage pour <?= $h($taskLabel) ?>">Voir le blocage <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                <?php else: ?>
                    <a class="work-task" href="<?= $h(route_url('/calendrier/task/' . (int) $task['id'])) ?>" aria-label="Ouvrir <?= $h($taskLabel) ?>, <?= $h($statusLabel((string) ($task['statut'] ?? ''))) ?>, échéance <?= $h($due) ?>">
                        <span class="work-task-main">
                            <strong><?= $h($taskLabel) ?></strong>
                            <span><?= $h($task['entreprise'] ?? '') ?> · <?= $h($task['projet_nom'] ?? '') ?></span>
                            <span><?= $h($task['type_tache'] ?? '') ?><?= $scope === 'team' ? ' · ' . $h($owner) : '' ?></span>
                            <?php if (!empty($task['correction_commentaire'])): ?><span class="work-correction-note">Retour : <?= $h($task['correction_commentaire']) ?></span><?php endif; ?>
                        </span>
                        <span class="work-task-meta">
                            <span class="status-badge status-<?= $h(strtolower(str_replace(' ', '-', (string) ($task['statut'] ?? '')))) ?>"><?= $h($statusLabel((string) ($task['statut'] ?? ''))) ?></span>
                            <span>Échéance : <?= $h($due) ?></span>
                            <span class="work-open-label">Ouvrir <span aria-hidden="true">→</span></span>
                        </span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if (count($work['tasks']) >= 100): ?><p class="work-list-note">Les compteurs incluent tous les éléments; cette liste affiche au plus les 100 premiers.</p><?php endif; ?>
    <?php else: ?>
        <div class="empty-state work-empty-state">
            <strong>Aucune action dans « <?= $h($title) ?> »</strong>
            <span>Les autres échéances, corrections et validations sont accessibles avec les filtres ci-dessus.</span>
            <?php if ($bucket !== 'today'): ?><a class="button secondary button-small" href="<?= $h($queryUrl('today', $scope, $sort)) ?>">Voir aujourd’hui</a><?php endif; ?>
        </div>
    <?php endif; ?>
</section>
