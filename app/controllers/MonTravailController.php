<?php
class MonTravailController extends Controller {
    public function __construct() {
        parent::__construct();
        $this->requirePermission('dashboard.view');
        $this->requirePermission('calendar.view');
    }

    public function index() {
        $user = $this->currentUser();
        $canTeamScope = !UserScope::isScopedOperationalUser($user)
            && $this->can('projects.manage')
            && $this->can('calendar.view');
        $scope = $canTeamScope && (($_GET['scope'] ?? '') === 'team') ? 'team' : 'personal';
        $buckets = ['today', 'overdue', 'upcoming', 'done', 'todo', 'corrections', 'approvals', 'blocked', 'unassigned', 'history'];
        $bucket = in_array((string) ($_GET['bucket'] ?? 'today'), $buckets, true)
            ? (string) ($_GET['bucket'] ?? 'today')
            : 'today';
        if ($bucket === 'unassigned' && $scope !== 'team') $bucket = 'today';
        $sort = in_array((string) ($_GET['sort'] ?? 'priority'), ['priority', 'deadline'], true)
            ? (string) ($_GET['sort'] ?? 'priority')
            : 'priority';

        $model = new DashboardModel();
        $work = $model->getMyWorkData($user, $bucket, $sort, $scope === 'team');
        if ($canTeamScope) $work['counts']['unassigned'] = $model->getMyWorkUnassignedCount($user);

        $this->render('mon-travail/index', [
            'pageTitle' => 'Mon travail',
            'work' => $work,
            'bucket' => $bucket,
            'sort' => $sort,
            'scope' => $scope,
            'canTeamScope' => $canTeamScope,
        ]);
    }
}
