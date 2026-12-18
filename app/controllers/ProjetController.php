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
        $validationAssigneeOptions = $this->settingsModel->getUserOptionsByRoles(['Admin','CC']);
        $this->module['formFields']['type_projet']['options'] = $this->buildTypeOptions($this->settingsModel->getProjectTypeOptions());
        $defaultMode = !empty($options['abonnement_id']) ? 'abonnement' : 'custom';
        $defaultAssignments = $this->model->getDefaultProjectValues();
        $defaultAssignments['mode_livraison'] = 'publication';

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
            'validationAssigneeOptions' => $validationAssigneeOptions,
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
        $validationAssigneeOptions = $this->settingsModel->getUserOptionsByRoles(['Admin','CC']);
        $this->module['formFields']['type_projet']['options'] = $this->buildTypeOptions($this->settingsModel->getProjectTypeOptions());
        $projectHasWorkflowHistory = $this->projectHasWorkflowHistory((int) $id);
        $projectPlanningInitialValues = array_intersect_key($record, array_flip(['date_debut', 'date_fin', 'type_projet', 'quota_videos_mensuel', 'quota_visuels_mensuel']));
        $projectPlanningChangeDetected = false;
        $projectCadenceChangeDetected = false;
        $projectDeliveryModeInitialValue = (string) ($record['mode_livraison'] ?? 'publication');
        $projectDeliveryModeChangeDetected = false;

        if ($this->isPost()) {
            try {
                $projectPlanningChangeDetected = $this->model->hasPlanningChanges($id, $_POST);
                $projectCadenceChangeDetected = $this->hasCadenceChanges($record, $_POST);
                $projectDeliveryModeChangeDetected = (string) ($_POST['mode_livraison'] ?? 'publication') !== $projectDeliveryModeInitialValue;
                if ($projectHasWorkflowHistory && $projectPlanningChangeDetected && empty($_POST['confirm_project_reconfiguration'])) {
                    throw new RuntimeException('Confirmez la mise à jour du calendrier : vous avez modifié les dates, le type ou les quotas du projet.');
                }
                if ($projectHasWorkflowHistory && $projectDeliveryModeChangeDetected && empty($_POST['confirm_delivery_mode_change'])) {
                    throw new RuntimeException('Confirmez le changement du workflow final du projet.');
                }
                if(isset($_POST['social_pages_present'])) $this->requirePermission('publishing.manage');
                $this->model->update($id, $_POST);
                if ($projectPlanningChangeDetected || $projectCadenceChangeDetected) {
                    PipelineService::syncProject($id);
                }
                $this->flash('success', ($projectPlanningChangeDetected || $projectCadenceChangeDetected)
                    ? 'Projet mis à jour et calendrier synchronisé.'
                    : 'Projet mis à jour. Le calendrier n’a pas été modifié.');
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
            'validationAssigneeOptions' => $validationAssigneeOptions,
            'returnTo' => $returnTo,
            'backLabel' => $this->buildBackLabel($returnTo, '/' . $this->module['route']),
            'formHint' => 'Le calendrier est resynchronisé uniquement si les dates, le type, les quotas ou le rythme de publication changent. Les autres réglages n’entraînent pas de réorganisation des dates.',
            'projectHasWorkflowHistory' => $projectHasWorkflowHistory,
            'projectPlanningChangeDetected' => $projectPlanningChangeDetected,
            'projectCadenceChangeDetected' => $projectCadenceChangeDetected,
            'projectPlanningInitialValues' => $projectPlanningInitialValues,
            'projectDeliveryModeInitialValue' => $projectDeliveryModeInitialValue,
            'projectDeliveryModeChangeDetected' => $projectDeliveryModeChangeDetected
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

    private function hasCadenceChanges(array $record, array $submitted): bool {
        if (!isset($submitted['cadence_present'])) { return false; }
        $posted = EditorialCadence::normalize((array) ($submitted['cadence'] ?? []));
        $current = EditorialCadence::normalize(CadenceRevision::latest((string) ($record['publication_rules'] ?? '')));
        return $posted !== $current;
    }
}
