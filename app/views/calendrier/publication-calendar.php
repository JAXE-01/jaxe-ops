<?php
$eventsByDate = is_array($eventsByDate ?? null) ? $eventsByDate : [];
$itemsByDate = is_array($itemsByDate ?? null) ? $itemsByDate : [];
$calendarRemindersByDate = is_array($calendarRemindersByDate ?? null) ? $calendarRemindersByDate : [];
$monthEditorialReminders = is_array($monthEditorialReminders ?? null) ? $monthEditorialReminders : [];
$calendarDates = array_values(array_unique(array_merge(array_keys($itemsByDate), array_keys($calendarRemindersByDate))));
sort($calendarDates);
$canManageCalendar = !empty($canManageCalendar);
$availableMonths = (array) ($availableMonths ?? []);
$requestedCalendarView = in_array((string) ($_GET['view'] ?? ''), ['month', 'week', 'list'], true) ? (string) $_GET['view'] : 'month';
$projectBoardUrl = (string) ($projectBoardUrl ?? route_url('/calendrier'));
$publicationCalendarAction = route_url('/calendrier/publicationCalendar/' . (int) ($project['id'] ?? 0))
    . '?' . http_build_query(['month' => substr((string) ($plan['periode_mois'] ?? ''), 0, 7), 'view' => $requestedCalendarView] + ($requestedCalendarView === 'week' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['week_start'] ?? '')) ? ['week_start' => (string) $_GET['week_start']] : []));

$monthStart = new DateTime(date('Y-m-01', strtotime((string) ($plan['periode_mois'] ?? date('Y-m-01')))));
$monthEnd = new DateTime(date('Y-m-t', strtotime((string) ($plan['periode_mois'] ?? date('Y-m-01')))));
$calendarStart = clone $monthStart;
$calendarStart->modify('monday this week');
$calendarEnd = clone $monthEnd;
$calendarEnd->modify('sunday this week');
$monthGridStart = clone $calendarStart;
$monthGridEnd = clone $calendarEnd;
$calendarView = $requestedCalendarView;
$weekStart = clone $calendarStart;
$requestedWeek = DateTime::createFromFormat('!Y-m-d', (string) ($_GET['week_start'] ?? ''));
if ($requestedWeek && $requestedWeek->format('Y-m-d') >= $monthGridStart->format('Y-m-d') && $requestedWeek->format('Y-m-d') <= $monthGridEnd->format('Y-m-d')) {
    $weekStart = clone $requestedWeek;
    $weekStart->modify('monday this week');
}
if ($calendarView === 'week') {
    $calendarStart = clone $weekStart;
    $calendarEnd = (clone $calendarStart)->modify('+6 days');
}
$monthQuery = $monthStart->format('Y-m');
$monthValues = array_values(array_map(static fn($month) => substr((string) ($month['value'] ?? ''), 0, 7), $availableMonths));
$monthIndex = array_search($monthQuery, $monthValues, true);
$previousMonthUrl = $monthIndex !== false && $monthIndex > 0 ? route_url('/calendrier/publicationCalendar/' . (int) ($project['id'] ?? 0)) . '?' . http_build_query(['month' => $monthValues[$monthIndex - 1], 'view' => $calendarView]) : '';
$nextMonthUrl = $monthIndex !== false && $monthIndex < count($monthValues) - 1 ? route_url('/calendrier/publicationCalendar/' . (int) ($project['id'] ?? 0)) . '?' . http_build_query(['month' => $monthValues[$monthIndex + 1], 'view' => $calendarView]) : '';
$weekPrevious = (clone $weekStart)->modify('-7 days');
$weekNext = (clone $weekStart)->modify('+7 days');
$weekPreviousUrl = route_url('/calendrier/publicationCalendar/' . (int) ($project['id'] ?? 0)) . '?' . http_build_query(['month' => $monthQuery, 'view' => 'week', 'week_start' => $weekPrevious->format('Y-m-d')]);
$weekNextUrl = route_url('/calendrier/publicationCalendar/' . (int) ($project['id'] ?? 0)) . '?' . http_build_query(['month' => $monthQuery, 'view' => 'week', 'week_start' => $weekNext->format('Y-m-d')]);

$weekdayLabels = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

function publication_board_row_url($baseUrl, $deliverableId) {
    $separator = strpos($baseUrl, '?') === false ? '?' : '&';
    return $baseUrl . $separator . 'focus_deliverable=' . (int) $deliverableId . '#deliverable-' . (int) $deliverableId;
}
?>

<?php $navPlan = $plan; $selectedMonth = substr((string) ($plan['periode_mois'] ?? ''), 0, 7); $activeProjectSection = 'calendar'; require __DIR__ . '/project-sections-nav.php'; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Calendrier publication · <?= htmlspecialchars((string) ($project['nom'] ?? 'Projet')) ?></h2>
            <p class="panel-subtitle">Mois de travail : <?= htmlspecialchars(date('F Y', strtotime((string) ($plan['periode_mois'] ?? date('Y-m-01'))))) ?>. Les contenus publiés indiquent aussi leur date réelle.</p>
        </div>
        <a class="button secondary" href="<?= htmlspecialchars((string) ($returnTo ?? route_url('/calendrier'))) ?>">Retour au projet</a>
    </div>

    <div class="project-content-view-switch" role="group" aria-label="Affichage du projet">
        <?php foreach (['list' => 'Liste', 'kanban' => 'Kanban', 'gallery' => 'Galerie'] as $boardViewKey => $boardViewLabel): ?>
            <?php $boardViewUrl = route_url('/calendrier/projet/' . (int) ($project['id'] ?? 0)) . '?' . http_build_query(['month' => $monthQuery, 'view' => $boardViewKey]); ?>
            <a href="<?= htmlspecialchars($boardViewUrl) ?>" class="<?= ($activeProjectView ?? '') === $boardViewKey ? 'is-active' : '' ?>" <?= ($activeProjectView ?? '') === $boardViewKey ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($boardViewLabel) ?></a>
        <?php endforeach; ?>
        <a class="is-active" aria-current="page" href="<?= htmlspecialchars($publicationCalendarAction) ?>">Calendrier</a>
    </div>

    <nav class="publication-calendar-controls" aria-label="Affichage du calendrier">
        <div class="publication-calendar-views" role="group" aria-label="Choisir une vue">
            <?php foreach (['month' => 'Mois', 'week' => 'Semaine', 'list' => 'Liste'] as $viewKey => $viewLabel): ?>
                <?php $viewQuery = ['month' => $monthQuery, 'view' => $viewKey]; if ($viewKey === 'week') $viewQuery['week_start'] = $weekStart->format('Y-m-d'); ?>
                <a class="button <?= $calendarView === $viewKey ? 'primary' : 'secondary' ?>" href="<?= htmlspecialchars(route_url('/calendrier/publicationCalendar/' . (int) ($project['id'] ?? 0)) . '?' . http_build_query($viewQuery)) ?>" <?= $calendarView === $viewKey ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($viewLabel) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="publication-calendar-views">
            <?php if ($calendarView === 'week' && $weekStart > $monthGridStart): ?><a class="button secondary" href="<?= htmlspecialchars($weekPreviousUrl) ?>" aria-label="Semaine précédente">← Semaine</a><?php endif; ?>
            <?php if ($calendarView === 'week' && (clone $weekStart)->modify('+6 days') < $monthGridEnd): ?><a class="button secondary" href="<?= htmlspecialchars($weekNextUrl) ?>" aria-label="Semaine suivante">Semaine →</a><?php endif; ?>
            <?php if ($previousMonthUrl !== ''): ?><a class="button secondary" href="<?= htmlspecialchars($previousMonthUrl) ?>" aria-label="Mois précédent">← Mois</a><?php endif; ?><?php if ($nextMonthUrl !== ''): ?><a class="button secondary" href="<?= htmlspecialchars($nextMonthUrl) ?>" aria-label="Mois suivant">Mois →</a><?php endif; ?>
        </div>
    </nav>

    <div class="calendar-event-legend" aria-label="Légende du calendrier">
        <span><i class="calendar-event-swatch reminder"></i>Repère éditorial · non programmé</span>
        <span><i class="calendar-event-swatch scheduled"></i>Publication programmée</span>
        <span><i class="calendar-event-swatch published"></i>Publication confirmée</span>
    </div>
    <?php if (!empty($monthEditorialReminders)): ?>
        <aside class="calendar-month-reminders" aria-labelledby="calendar-month-reminders-title">
            <h3 id="calendar-month-reminders-title">Temps forts du mois à confirmer · Togo</h3>
            <ul><?php foreach ($monthEditorialReminders as $reminder): ?><li title="<?= htmlspecialchars((string) ($reminder['source'] ?? 'Calendrier éditorial')) ?>"><?= htmlspecialchars((string) ($reminder['label'] ?? 'Temps fort')) ?></li><?php endforeach; ?></ul>
            <small>Ces repères ne créent ni publication ni date planifiée. Confirmez l’événement et sa date auprès d’une source locale avant de programmer.</small>
        </aside>
    <?php endif; ?>

    <div class="publication-calendar-filters">
        <label class="field"><span>Type de contenu</span><select data-publication-filter="type"><option value="">Tous les types</option><?php foreach (['Visuel', 'Video'] as $type): ?><option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($type === 'Video' ? 'Vidéo' : $type) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>Réseau</span><select data-publication-filter="channel"><option value="">Tous les réseaux</option><?php $channels = []; foreach ($itemsByDate as $datedItems) foreach ((array) $datedItems as $datedItem) $channels[(string) ($datedItem['canal'] ?? 'Non défini')] = true; ksort($channels); foreach (array_keys($channels) as $channel): ?><option value="<?= htmlspecialchars($channel) ?>"><?= htmlspecialchars($channel) ?></option><?php endforeach; ?></select></label>
    </div>

    <?php if ($calendarView !== 'list'): ?><div class="publication-weekdays">
        <?php foreach ($weekdayLabels as $weekday): ?>
            <div><?= htmlspecialchars($weekday) ?></div>
        <?php endforeach; ?>
    </div>

    <div class="publication-month-grid<?= $calendarView === 'week' ? ' is-week-view' : '' ?>">
        <?php
        $cursor = clone $calendarStart;
        while ($cursor <= $calendarEnd):
            $dateKey = $cursor->format('Y-m-d');
            $event = $eventsByDate[$dateKey] ?? null;
            $inCurrentMonth = $cursor->format('Y-m') === $monthStart->format('Y-m');
            $dayItems = (array) ($itemsByDate[$dateKey] ?? []);
            $dayReminders = (array) ($calendarRemindersByDate[$dateKey] ?? []);
            $dayStates = array_map(static function ($item) { return (string) (($item['publication_tracking']['state'] ?? '')); }, $dayItems);
            $hasPublishedItems = in_array('published', $dayStates, true);
            $hasScheduledItems = in_array('scheduled', $dayStates, true);
            $dayTypes = array_values(array_unique(array_map(static fn($item) => (string) ($item['type_livrable'] ?? ''), $dayItems)));
            $dayChannels = array_values(array_unique(array_map(static fn($item) => (string) ($item['canal'] ?? ''), $dayItems)));
        ?>
            <button type="button" class="publication-day-card<?= $inCurrentMonth ? '' : ' is-outside-month' ?><?= $dayReminders ? ' has-calendar-reminder' : '' ?><?= $hasPublishedItems ? ' has-publication-published' : '' ?><?= $hasScheduledItems ? ' has-publication-scheduled' : '' ?>" data-day-open="<?= htmlspecialchars($dateKey) ?>" data-has-reminder="<?= $dayReminders ? '1' : '0' ?>" data-items="<?= htmlspecialchars((string) json_encode(array_map(static fn($item) => ['type' => (string) ($item['type_livrable'] ?? ''), 'channel' => (string) ($item['canal'] ?? '')], $dayItems), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
                <span class="detail-label"><?= htmlspecialchars($cursor->format('d/m/Y')) ?></span>
                <?php foreach ($dayReminders as $reminder): ?><span class="publication-calendar-reminder" title="<?= htmlspecialchars((string) ($reminder['source'] ?? 'Repère éditorial')) ?>"><i class="calendar-event-swatch reminder"></i><?= htmlspecialchars((string) ($reminder['label'] ?? 'Temps fort')) ?></span><?php endforeach; ?>
                <?php if ($event): ?>
                    <span class="status-badge status-en-cours" data-day-count><?= htmlspecialchars((string) ($event['total'] ?? 0)) ?> contenu(x)</span>
                    <span class="chips-row">
                        <?php foreach (($event['channels'] ?? []) as $channel => $count): ?>
                            <span class="chip"><?= htmlspecialchars((string) $channel) ?> · <?= htmlspecialchars((string) $count) ?></span>
                        <?php endforeach; ?>
                    </span>
                <?php else: ?>
                    <span class="mini-text">Aucun contenu planifie</span>
                <?php endif; ?>
            </button>
        <?php
            $cursor->modify('+1 day');
        endwhile;
        ?>
    </div>
    <?php else: ?>
    <div class="publication-calendar-list" data-publication-list>
        <?php foreach ($calendarDates as $dateKey): $dayItems = (array) ($itemsByDate[$dateKey] ?? []); $dayReminders = (array) ($calendarRemindersByDate[$dateKey] ?? []); ?>
            <section class="publication-calendar-list-day" data-has-reminder="<?= $dayReminders ? '1' : '0' ?>"><h3><?= htmlspecialchars(date('l d/m/Y', strtotime((string) $dateKey))) ?></h3>
            <?php foreach ($dayReminders as $reminder): ?><p class="publication-calendar-reminder"><i class="calendar-event-swatch reminder"></i><?= htmlspecialchars((string) ($reminder['label'] ?? 'Temps fort')) ?> · repère non programmé</p><?php endforeach; ?>
            <div class="file-list">
                <?php foreach ($dayItems as $item): $tracking = (array) ($item['publication_tracking'] ?? []); ?><article class="detail-card publication-calendar-item status-<?= htmlspecialchars((string) ($tracking['state'] ?? 'planned')) ?>" data-publication-item data-type="<?= htmlspecialchars((string) ($item['type_livrable'] ?? '')) ?>" data-channel="<?= htmlspecialchars((string) ($item['canal'] ?? '')) ?>">
                    <span class="detail-label"><?= htmlspecialchars((string) ($item['type_livrable'] ?? 'Contenu')) ?> · <?= htmlspecialchars((string) ($item['canal'] ?? 'Canal')) ?></span><div class="detail-value"><?= htmlspecialchars((string) ($item['titre'] ?? 'Contenu')) ?></div>
                    <p class="mini-text">Échéance de production : <?= htmlspecialchars((string) ($item['echeance_production'] ?? 'Non définie')) ?> · Date prévue : <?= htmlspecialchars((string) ($item['date_prevue'] ?? '')) ?> · État : <?= htmlspecialchars(['scheduled'=>'Programmé','published'=>'Publié','partial'=>'Partiel','failed'=>'Échec'][$tracking['state'] ?? ''] ?? 'À publier') ?><?php if (!empty($item['date_publication_reelle'])): ?> · Date réelle : <?= htmlspecialchars((string) $item['date_publication_reelle']) ?><?php else: ?> · Date réelle : en attente<?php endif; ?></p>
                    <?php if ($canViewProjectResults && !empty($tracking['published_count'])): ?><button class="publication-stats-trigger" type="button" data-publication-stats data-stats-url="<?= htmlspecialchars(route_url('/reporting-metric/publicationTimeline/' . (int) ($item['deliverable_id'] ?? 0))) ?>" data-title="<?= htmlspecialchars((string) ($item['titre'] ?? 'Publication')) ?>" aria-label="Voir les statistiques de <?= htmlspecialchars((string) ($item['titre'] ?? 'la publication')) ?>">Statistiques <span aria-hidden="true">↗</span></button><?php endif; ?>
                    <a class="button secondary" href="<?= htmlspecialchars(publication_board_row_url($projectBoardUrl, (int) ($item['deliverable_id'] ?? 0))) ?>">Ouvrir le contenu</a>
                </article><?php endforeach; ?>
            </div></section>
        <?php endforeach; ?>
        <?php if (!$calendarDates): ?><p class="empty-state">Aucun contenu planifié ni repère daté pour ce mois.</p><?php endif; ?>
    </div>
    <?php endif; ?>
</section>

<div id="publication-day-modal" class="publication-day-modal" hidden>
    <div class="publication-day-backdrop" data-day-close="1"></div>
    <div class="publication-day-dialog" role="dialog" aria-modal="true" aria-labelledby="publication-day-title">
        <button type="button" class="publication-day-close" data-day-close="1" aria-label="Fermer">×</button>
        <h3 id="publication-day-title">Contenus du jour</h3>
        <div id="publication-day-content"></div>
    </div>
</div>

<template id="publication-day-empty-template">
    <p class="mini-text">Aucun contenu planifie sur cette date.</p>
</template>
<?php require __DIR__ . '/publication-stats-modal.php'; ?>

<?php
$cursor = clone $calendarStart;
while ($cursor <= $calendarEnd):
    $dateKey = $cursor->format('Y-m-d');
    $items = (array) ($itemsByDate[$dateKey] ?? []);
?>
    <template id="publication-day-template-<?= htmlspecialchars($dateKey) ?>">
        <div class="panel inset-panel">
            <div class="panel-head">
                <div>
                    <h3><?= htmlspecialchars($cursor->format('d/m/Y')) ?></h3>
                    <p class="panel-subtitle"><?= htmlspecialchars((string) count($items)) ?> contenu(x)</p>
                </div>
            </div>
            <?php if (empty($items)): ?>
                <p class="mini-text">Aucun contenu planifie sur cette date.</p>
            <?php else: ?>
                <div class="file-list">
                    <?php foreach ($items as $item): $tracking = (array) ($item['publication_tracking'] ?? []); ?>
                        <article class="detail-card publication-calendar-item status-<?= htmlspecialchars((string) ($tracking['state'] ?? 'planned')) ?>">
                            <span class="detail-label"><?= htmlspecialchars((string) ($item['type_livrable'] ?? 'Contenu')) ?> · <?= htmlspecialchars((string) ($item['canal'] ?? 'Canal')) ?></span>
                            <div class="detail-value"><?= htmlspecialchars((string) ($item['titre'] ?? 'Contenu')) ?></div>
                            <p class="mini-text">Échéance de production : <?= htmlspecialchars((string) ($item['echeance_production'] ?? 'Non définie')) ?> · Date prévue : <?= htmlspecialchars((string) ($item['date_prevue'] ?? '')) ?> · État : <?= htmlspecialchars(['scheduled'=>'Programmé','published'=>'Publié','partial'=>'Partiel','failed'=>'Échec'][$tracking['state'] ?? ''] ?? 'À publier') ?><?php if (!empty($item['date_publication_reelle'])): ?> · Date réelle : <?= htmlspecialchars((string) $item['date_publication_reelle']) ?><?php else: ?> · Date réelle : en attente<?php endif; ?></p>
                            <?php if ($canViewProjectResults && !empty($tracking['published_count'])): ?><button class="publication-stats-trigger" type="button" data-publication-stats data-stats-url="<?= htmlspecialchars(route_url('/reporting-metric/publicationTimeline/' . (int) ($item['deliverable_id'] ?? 0))) ?>" data-title="<?= htmlspecialchars((string) ($item['titre'] ?? 'Publication')) ?>" aria-label="Voir les statistiques de <?= htmlspecialchars((string) ($item['titre'] ?? 'la publication')) ?>">Statistiques <span aria-hidden="true">↗</span></button><?php endif; ?>
                            <div class="chips-row">
                                <a class="button secondary" href="<?= htmlspecialchars(publication_board_row_url($projectBoardUrl, (int) ($item['deliverable_id'] ?? 0))) ?>">Voir dans le calendrier principal</a>
                            </div>
                            <?php if ($canManageCalendar): ?>
                                <form method="post" action="<?= htmlspecialchars($publicationCalendarAction) ?>" class="mini-inline-form" style="margin-top:8px;">
                                    <input type="hidden" name="manager_action" value="move_publication_date">
                                    <input type="hidden" name="deliverable_id" value="<?= htmlspecialchars((string) ($item['deliverable_id'] ?? 0)) ?>">
                                    <label class="field" style="margin:0;">
                                        <span>Nouvelle date</span>
                                        <input type="date" name="new_date_prevue" value="<?= htmlspecialchars((string) ($item['date_prevue'] ?? '')) ?>" required>
                                    </label>
                                    <button class="button" type="submit">Mettre a jour</button>
                                </form>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </template>
<?php
    $cursor->modify('+1 day');
endwhile;
?>

<style>
.publication-calendar-controls,.publication-calendar-views{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px}
.publication-calendar-controls{margin:0 0 12px}.publication-calendar-views{justify-content:flex-start}
.calendar-event-legend{display:flex;flex-wrap:wrap;gap:8px 16px;margin:0 0 12px;padding:9px 12px;border:1px solid #e5ebf2;border-radius:10px;background:#fff;font-size:.8rem;color:#526981}
.calendar-event-legend span{display:inline-flex;align-items:center;gap:6px}
.calendar-event-swatch{display:inline-block;width:11px;height:11px;flex:0 0 11px;border:1px solid;border-radius:50%}
.calendar-event-swatch.reminder{background:#fff0d9;border-color:#e1a64f}
.calendar-event-swatch.scheduled{background:#dcebfa;border-color:#7ba7d4}
.calendar-event-swatch.published{background:#e4f6ec;border-color:#8dcfaf}
.publication-calendar-reminder{display:flex;align-items:flex-start;gap:6px;width:100%;padding:5px 7px;border:1px solid #e1a64f;border-radius:7px;background:#fff0d9;color:#805516;font-size:.72rem;line-height:1.3}
.publication-calendar-reminder .calendar-event-swatch{margin-top:2px}
.calendar-month-reminders{margin:0 0 14px;padding:12px 15px;border:1px solid #e1a64f;border-radius:12px;background:#fffdf7;color:#526981}
.calendar-month-reminders h3{margin:0 0 8px;font-size:1rem;color:#243b53}
.calendar-month-reminders ul{display:flex;flex-wrap:wrap;gap:6px 20px;margin:0 0 7px;padding-left:18px}
.calendar-month-reminders li{font-size:.82rem}
.calendar-month-reminders small{font-size:.75rem;color:#6c7c92}
.publication-calendar-filters{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 12px}.publication-calendar-filters .field{min-width:min(220px,100%)}
.publication-calendar-list{display:grid;gap:14px}.publication-calendar-list-day h3{margin:0 0 8px}.publication-calendar-list .file-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px}.publication-calendar-list .detail-card{display:grid;gap:8px}
.publication-calendar-item.status-scheduled{border-left:3px solid #447ab1}.publication-calendar-item.status-published{border-left:3px solid #2f8a62}.publication-calendar-item.status-partial,.publication-calendar-item.status-failed{border-left:3px solid #d99521}
.publication-stats-trigger{justify-self:start;min-height:40px;padding:7px 11px;border:1px solid var(--line);border-radius:9px;background:var(--bg-panel);color:var(--accent-strong);font:inherit;cursor:pointer}
.publication-day-card.has-calendar-reminder{border-color:#e1a64f;background:#fffdf7}
.publication-day-card.has-publication-scheduled:not(.has-publication-published){border-color:#7ba7d4;background:#eff6fd}
.publication-day-card.has-publication-published{border-color:#8dcfaf;background:#eff9f3}
.publication-day-card.has-publication-published.has-publication-scheduled{box-shadow:inset 0 -3px 0 #7ba7d4}
.publication-month-grid.is-week-view{grid-template-rows:auto}.publication-month-grid.is-week-view .publication-day-card{min-height:200px}
.publication-day-card[hidden],[data-publication-item][hidden],.publication-calendar-list-day[hidden]{display:none!important}
.publication-weekdays {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 10px;
}

.publication-weekdays div {
    font-size: 0.82rem;
    color: var(--muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.publication-month-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 10px;
}

.publication-day-card {
    appearance: none;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.84);
    padding: 10px;
    text-align: left;
    min-height: 120px;
    display: grid;
    gap: 8px;
    cursor: pointer;
}

.publication-day-card.is-outside-month {
    opacity: 0.5;
}

.publication-day-card:hover {
    border-color: rgba(63, 120, 168, 0.35);
}

.publication-day-modal[hidden] {
    display: none;
}

.publication-day-modal {
    position: fixed;
    inset: 0;
    z-index: 1200;
    display: flex;
    align-items: center;
    justify-content: center;
}

.publication-day-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(17, 24, 39, 0.52);
}

.publication-day-dialog {
    position: relative;
    z-index: 1;
    width: min(940px, 92vw);
    max-height: 88vh;
    overflow: auto;
    background: var(--bg-panel);
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 18px;
}

.publication-day-close {
    position: absolute;
    right: 10px;
    top: 8px;
    border: 0;
    background: transparent;
    font-size: 1.6rem;
    line-height: 1;
    cursor: pointer;
    color: var(--muted);
}
@media(max-width:760px){.publication-calendar-controls{align-items:stretch}.publication-calendar-controls>.publication-calendar-views{width:100%}.publication-calendar-views .button{flex:1 1 auto;min-height:44px;text-align:center}.publication-calendar-filters .field{flex:1 1 100%}.publication-month-grid.is-week-view .publication-day-card{min-height:140px}}
</style>

<script>
(function () {
    var modal = document.getElementById('publication-day-modal');
    var contentNode = document.getElementById('publication-day-content');
    var titleNode = document.getElementById('publication-day-title');
    if (!modal || !contentNode || !titleNode) {
        return;
    }

    function openDay(dateKey) {
        var template = document.getElementById('publication-day-template-' + dateKey);
        var fallback = document.getElementById('publication-day-empty-template');
        contentNode.innerHTML = '';
        if (template && template.content) {
            contentNode.appendChild(template.content.cloneNode(true));
        } else if (fallback && fallback.content) {
            contentNode.appendChild(fallback.content.cloneNode(true));
        }
        titleNode.textContent = 'Contenus du ' + dateKey.split('-').reverse().join('/');
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.hidden = true;
        document.body.style.overflow = '';
        contentNode.innerHTML = '';
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-day-open]');
        if (opener) {
            openDay(opener.getAttribute('data-day-open'));
            return;
        }

        if (event.target.closest('[data-day-close="1"]')) {
            closeModal();
        }
    });

    document.querySelectorAll('[data-publication-filter]').forEach(function (select) {
        select.addEventListener('change', function () {
            var typeFilter = document.querySelector('[data-publication-filter="type"]')?.value || '';
            var channelFilter = document.querySelector('[data-publication-filter="channel"]')?.value || '';
            document.querySelectorAll('[data-day-open]').forEach(function (day) {
                var pairs = [];
                try { pairs = JSON.parse(day.getAttribute('data-items') || '[]'); } catch (e) { pairs = []; }
                var matched = pairs.filter(function (item) { return (!typeFilter || item.type === typeFilter) && (!channelFilter || item.channel === channelFilter); });
                day.hidden = !!(typeFilter || channelFilter) && matched.length === 0 && day.getAttribute('data-has-reminder') !== '1';
                var count = day.querySelector('[data-day-count]');
                if (count) count.textContent = matched.length + ' contenu(x)';
            });
            document.querySelectorAll('[data-publication-item]').forEach(function (item) {
                item.hidden = !!((typeFilter && item.getAttribute('data-type') !== typeFilter) || (channelFilter && item.getAttribute('data-channel') !== channelFilter));
            });
            document.querySelectorAll('.publication-calendar-list-day').forEach(function (day) {
                day.hidden = !day.querySelector('[data-publication-item]:not([hidden])') && day.getAttribute('data-has-reminder') !== '1';
            });
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });

    // AJAX date modification
    document.addEventListener('submit', function (evt) {
        var form = evt.target;
        if (!form || !form.closest('#publication-day-content')) { return; }
        if (form.getAttribute('data-skip-ajax') === '1') { return; }
        var managerAction = (form.querySelector('[name="manager_action"]') || {}).value || '';
        if (managerAction !== 'move_publication_date') { return; }
        evt.preventDefault();

        var actionUrl = form.getAttribute('action') || window.location.href;
        var dateInput = form.querySelector('[name="new_date_prevue"]');
        var btn = form.querySelector('button[type="submit"]');
        var newDate = dateInput ? dateInput.value : '';

        if (!newDate) {
            if (window.AppUI && window.AppUI.toast) {
                window.AppUI.toast('error', 'Selectionnez une date valide.');
            }
            return;
        }

        if (btn) { btn.disabled = true; btn.textContent = '...'; }

        var fallbackSubmit = function () {
            form.setAttribute('data-skip-ajax', '1');
            form.submit();
        };

        var fd = new FormData(form);
        fetch(actionUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: fd
        }).then(function (r) {
            return r.text().then(function (text) {
                var json = null;
                try {
                    json = text ? JSON.parse(text) : null;
                } catch (e) {
                    json = null;
                }
                return { ok: r.ok, json: json };
            });
        }).then(function (result) {
            if (btn) { btn.disabled = false; btn.textContent = 'Mettre a jour'; }
            if (!result.json) {
                fallbackSubmit();
                return;
            }
            if (result.ok && result.json && result.json.ok) {
                if (window.AppUI && window.AppUI.toast) {
                    window.AppUI.toast('success', 'Date mise a jour.');
                }
                // Update date input displayed value
                if (dateInput) { dateInput.defaultValue = newDate; }
                // Update the day button label in the grid
                var deliverableId = (form.querySelector('[name="deliverable_id"]') || {}).value || '';
                var dayBtn = document.querySelector('[data-day-open]');
                // Reload page after short delay to reflect new calendar layout
                setTimeout(function () { window.location.reload(); }, 800);
            } else {
                var msg = (result.json && result.json.message) || 'Erreur lors de la mise a jour.';
                if (window.AppUI && window.AppUI.toast) {
                    window.AppUI.toast('error', msg);
                }
            }
        }).catch(function () {
            if (btn) { btn.disabled = false; btn.textContent = 'Mettre a jour'; }
            fallbackSubmit();
        });
    });
})();
</script>
