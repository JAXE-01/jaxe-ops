<?php
class ProjetController extends CrudController {
    protected $moduleKey = 'projet';
    private $settingsModel;

    public function __construct() {
        parent::__construct();
        $this->model = new ProjectModel();
        $this->settingsModel = new SettingsModel();
    }

    public function create() {
        $this->requirePermission('projects.manage');
        $returnTo = $this->resolveReturnTo('/' . $this->module['route']);
        $options = $this->filterProjectRoleOptions($this->loadOptions());
        $this->module['formFields']['type_projet']['options'] = $this->buildTypeOptions($this->settingsModel->getProjectTypeOptions());
        $defaultMode = !empty($options['abonnement_id']) ? 'abonnement' : 'custom';
        $defaultAssignments = $this->model->getDefaultProjectValues();

        if ($this->isPost()) {
            try {
                if(isset($_POST['social_pages_present'])) $this->requirePermission('publishing.manage');
                $projectId = $this->model->create($_POST);
                PipelineService::syncProject($projectId);
                $this->flash('success', 'Projet cree et pipeline initialise.');
                $this->redirectToTarget($returnTo, '/' . $this->module['route']);
            } catch (Throwable $exception) {
                $this->flash('error', $exception->getMessage());
            }
        }

        $this->render('crud/form', [
            'pageTitle' => 'Nouveau ' . $this->module['label'],
            'module' => $this->module,
            'record' => array_merge($defaultAssignments, ['configuration_mode' => $defaultMode], $_POST),
            'options' => $options,
            'returnTo' => $returnTo,
            'backLabel' => $this->buildBackLabel($returnTo, '/' . $this->module['route']),
            'formHint' => 'Choisissez un client, puis un forfait pour préremplir type et quotas; choisissez « Sur mesure » pour définir ces valeurs. Les dates déterminent la période du calendrier. Les rôles affectent les responsables et les règles de validation déterminent les approbations requises.'
        ]);
    }

    public function edit($id) {
        $this->requirePermission('projects.manage');
        $record = $this->model->getById($id);
        if (!$record) {
            $this->flash('error', 'Projet introuvable.');
            $this->redirect('/' . $this->module['route']);
        }

        $returnTo = $this->resolveReturnTo('/' . $this->module['route']);
        $options = $this->filterProjectRoleOptions($this->loadOptions());
        $this->module['formFields']['type_projet']['options'] = $this->buildTypeOptions($this->settingsModel->getProjectTypeOptions());
        $projectHasWorkflowHistory = $this->projectHasWorkflowHistory((int) $id);

        if ($this->isPost()) {
            try {
                $hasStructuralChanges = $this->hasStructuralProjectChanges($record, $_POST)
                    || isset($_POST['social_pages_present']);
                if ($projectHasWorkflowHistory && $hasStructuralChanges && empty($_POST['confirm_project_reconfiguration'])) {
                    throw new RuntimeException('Confirmez la reconfiguration du projet : les changements de client, période, forfait, quotas, réseaux ou responsables peuvent modifier le pipeline existant.');
                }
                if(isset($_POST['social_pages_present'])) $this->requirePermission('publishing.manage');
                $this->model->update($id, $_POST);
                PipelineService::syncProject($id);
                $this->flash('success', 'Projet mis a jour et pipeline synchronise.');
                $this->redirectToTarget($returnTo, '/' . $this->module['route']);
            } catch (Throwable $exception) {
                $this->flash('error', $exception->getMessage());
                $record = array_merge($record, $_POST);
            }
        }

        $this->render('crud/form', [
            'pageTitle' => 'Modifier ' . $this->module['label'],
            'module' => $this->module,
            'record' => $record,
            'options' => $options,
            'returnTo' => $returnTo,
            'backLabel' => $this->buildBackLabel($returnTo, '/' . $this->module['route']),
            'formHint' => 'Le forfait définit les quotas et le type de projet. Les rôles déterminent les responsables des étapes; les règles de validation s’appliquent au projet. Une modification de structure demande une confirmation avant de synchroniser le pipeline.',
            'projectHasWorkflowHistory' => $projectHasWorkflowHistory
        ]);
    }

    public function regenerate($id) {
        $this->requirePermission('projects.manage');
        $returnTo = $this->resolveReturnTo('/' . $this->module['route']);
        PipelineService::syncProject($id);
        $this->flash('success', 'Pipeline regenere.');
        $this->redirectToTarget($returnTo, '/' . $this->module['route']);
    }

    public function extend($id) {
        $this->requirePermission('projects.manage');
        $returnTo = $this->resolveReturnTo('/' . $this->module['route']);

        try {
            $this->model->extendOneMonth($id);
            PipelineService::syncProject($id);
            $this->flash('success', 'Projet prolonge d un mois et pipeline resynchronise.');
        } catch (Throwable $exception) {
            $this->flash('error', $exception->getMessage());
        }

        $this->redirectToTarget($returnTo, '/' . $this->module['route']);
    }

    private function filterProjectRoleOptions(array $options) {
        foreach ($this->settingsModel->getProjectRoleFieldMap() as $field => $roles) {
            $options[$field] = $this->settingsModel->getUserOptionsByRoles($roles);
        }

        return $options;
    }

    private function buildTypeOptions(array $types) {
        return array_combine($types, $types);
    }

    private function projectHasWorkflowHistory(int $projectId): bool {
        $stmt = Database::getConnection()->prepare('SELECT 1 FROM taches_pipeline WHERE projet_id = :project_id LIMIT 1');
        $stmt->execute(['project_id' => $projectId]);
        return (bool) $stmt->fetchColumn();
    }

    private function hasStructuralProjectChanges(array $record, array $submitted): bool {
        $fields = [
            'client_id', 'configuration_mode', 'type_projet', 'date_debut', 'date_fin', 'abonnement_id',
            'quota_videos_mensuel', 'quota_visuels_mensuel', 'canal_principal', 'sea_budget'
        ];
        foreach ($this->settingsModel->getProjectRoleFieldMap() as $field => $roles) {
            $fields[] = $field;
        }
        foreach (array_unique($fields) as $field) {
            if (!array_key_exists($field, $submitted)) { continue; }
            $before = trim((string) ($record[$field] ?? ''));
            $after = trim((string) $submitted[$field]);
            if ($before !== $after) { return true; }
        }
        return false;
    }
}
