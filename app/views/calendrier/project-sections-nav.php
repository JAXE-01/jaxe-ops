<?php
$navProject = is_array($project ?? null) ? $project : [];
$navProjectId = (int) ($navProject['id'] ?? 0);
$navClientId = (int) ($navProject['client_id'] ?? 0);
$navMonth = substr((string) ($selectedMonth ?? $navPlan['periode_mois'] ?? ''), 0, 7);
$navView = (string) ($activeProjectView ?? $defaultProjectView ?? 'kanban');
if (!in_array($navView, ['list', 'kanban', 'gallery'], true)) { $navView = 'kanban'; }
$navProjectUrl = route_url('/calendrier/projet/' . $navProjectId) . '?' . http_build_query(['month' => $navMonth, 'view' => $navView]);
$navCalendarUrl = route_url('/calendrier/publicationCalendar/' . $navProjectId) . '?' . http_build_query(['month' => $navMonth, 'view' => 'month', 'board_view' => $navView]);
$navStrategyUrl = route_url('/matrix') . '?' . http_build_query(['client_id' => $navClientId, 'project_id' => $navProjectId, 'month' => $navMonth]);
$navResultsUrl = route_url('/reporting-metric') . '?' . http_build_query(['project_id' => $navProjectId]);
$navSection = (string) ($activeProjectSection ?? 'contents');
?>
<nav class="project-sections-nav" aria-label="Sections du projet">
    <a href="<?= htmlspecialchars($navProjectUrl . '#project-overview') ?>" <?= $navSection === 'overview' ? 'aria-current="page"' : '' ?>>Vue d’ensemble</a>
    <?php if (!empty($canViewStrategy)): ?><a href="<?= htmlspecialchars($navStrategyUrl) ?>" <?= $navSection === 'strategy' ? 'aria-current="page"' : '' ?>>Stratégie</a><?php endif; ?>
    <a href="<?= htmlspecialchars($navProjectUrl . '#project-contents') ?>" <?= $navSection === 'contents' ? 'aria-current="page"' : '' ?>>Contenus</a>
    <a href="<?= htmlspecialchars($navCalendarUrl) ?>" <?= $navSection === 'calendar' ? 'aria-current="page"' : '' ?>>Calendrier</a>
    <?php if (!empty($canViewProjectResults)): ?><a href="<?= htmlspecialchars($navResultsUrl) ?>" <?= $navSection === 'results' ? 'aria-current="page"' : '' ?>>Résultats</a><?php endif; ?>
</nav>
