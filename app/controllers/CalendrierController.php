<?php
class CalendrierValidationException extends RuntimeException {
    private $fieldErrors;

    public function __construct($message, array $fieldErrors = [], $code = 0, Throwable $previous = null) {
        parent::__construct($message, (int) $code, $previous);
        $this->fieldErrors = $fieldErrors;
    }

    public function getFieldErrors() {
        return $this->fieldErrors;
    }
}

class CalendrierController extends Controller {
    private $calendrierModel;

    public function __construct() {
        parent::__construct();
        $this->requireAuth();
        $this->requirePermission('calendar.view');
        $this->calendrierModel = new CalendrierModel();
    }

    public function importMasse() {
        $user = $this->currentUser() ?? [];
        $projects = $this->calendrierModel->getProjectsOverview($user, ['month' => WorkingMonth::resolve($_GET['month'] ?? null)]);
        $projectId = (int) ($_POST['project_id'] ?? $_GET['project_id'] ?? ($projects[0]['id'] ?? 0));
        $calendar = $projectId > 0 ? $this->calendrierModel->getProjectCalendar($projectId, null, $user) : null;
        $availableMonths = (array) ($calendar['availableMonths'] ?? []);
        $selectedMonths = array_values(array_unique(array_filter(array_map(static function ($value) {
            $value = substr(trim((string) $value), 0, 7);
            return preg_match('/^\d{4}-\d{2}$/D', $value) ? $value : '';
        }, (array) ($_POST['months'] ?? $_GET['months'] ?? [])))));
        if (!$selectedMonths) {
            $legacyMonth = trim((string) ($_POST['month'] ?? $_GET['month'] ?? ''));
            $selectedMonths[] = preg_match('/^\d{4}-\d{2}$/D', substr($legacyMonth, 0, 7))
                ? substr($legacyMonth, 0, 7)
                : substr((string) ($calendar['selectedMonth'] ?? $availableMonths[0]['value'] ?? ''), 0, 7);
        }
        $planRows = [];
        if ($calendar && $projectId > 0) {
            $stmt = Database::getConnection()->prepare('SELECT id, periode_mois, contexte_mois, objectif_mois, temps_forts_mois FROM plans_mensuels WHERE projet_id = :project_id');
            $stmt->execute(['project_id' => $projectId]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $planRow) {
                if (in_array(substr((string) $planRow['periode_mois'], 0, 7), $selectedMonths, true)) $planRows[] = $planRow;
            }
        }
        $selectedMonths = array_values(array_map(static function ($row) { return substr((string) $row['periode_mois'], 0, 7); }, $planRows));
        $plan = null;
        if ($planRows) {
            $planMap = [];
            foreach ($planRows as $planRow) $planMap[(int) $planRow['id']] = $projectId;
            $plan = ['id' => (int) $planRows[0]['id']];
            $workspace = [
                'plan_mensuel_id' => (int) $planRows[0]['id'], 'projet_id' => $projectId,
                'plan_map' => $planMap, 'selected_months' => $selectedMonths,
            ];
        } else $workspace = null;
        $error = '';
        if ($workspace && $this->isPost()) {
            try { $this->transferEditorialFile($workspace, $user, $planRows); }
            catch (Throwable $exception) { $error = $exception->getMessage(); }
        }
        if (isset($_GET['editorial_file']) && $workspace && !$this->isPost()) {
            try { $this->transferEditorialFile($workspace, $user, $planRows); }
            catch (Throwable $exception) { $error = $exception->getMessage(); }
        }
        $monthOptions = [];
        foreach ($availableMonths as $available) $monthOptions[substr((string) $available['value'], 0, 7)] = $available['label'];
        $selectedMonthQuery = http_build_query(['project_id' => $projectId, 'months' => $selectedMonths]);
        $this->render('import-masse/index', [
            'pageTitle' => 'Centre d’import', 'projects' => $projects, 'projectId' => $projectId,
            'month' => $selectedMonths[0] ?? '', 'selectedMonths' => $selectedMonths, 'monthOptions' => $monthOptions,
            'calendar' => $calendar, 'plan' => $plan, 'selectedMonthQuery' => $selectedMonthQuery,
            'preview' => $workspace ? $this->editorialPreview($workspace, $user) : null,
            'error' => $error, 'canImport' => $this->canManageContentSetup($user),
        ]);
    }

    public function validationMasse() {
        $user = $this->currentUser() ?? [];
        $projects = $this->calendrierModel->getProjectsOverview($user, ['month' => WorkingMonth::resolve($_GET['month'] ?? null)]);
        $projectId = (int) ($_POST['project_id'] ?? $_GET['project_id'] ?? ($projects[0]['id'] ?? 0));
        $month = WorkingMonth::resolve($_POST['month'] ?? $_GET['month'] ?? null);
        $calendar = $projectId > 0 ? $this->calendrierModel->getProjectCalendar($projectId, $month . '-01', $user) : null;
        if (!empty($calendar['selectedMonth'])) $month = substr((string) $calendar['selectedMonth'], 0, 7);
        $pending = [];
        if ($calendar && !empty($calendar['plans'][0])) {
            $planData = $calendar['plans'][0];
            $taskRows = (array) ($planData['month_tasks'] ?? []);
            foreach ((array) ($planData['deliverables'] ?? []) as $deliverable) {
                foreach ((array) ($deliverable['tasks'] ?? []) as $task) {
                    $task['livrable_titre'] = $deliverable['titre'] ?? '';
                    $task['date_prevue'] = $deliverable['date_prevue'] ?? '';
                    $taskRows[] = $task;
                    if (in_array((string) ($task['type_tache'] ?? ''), ['Brief', 'Script'], true)
                        && in_array((string) ($task['statut'] ?? ''), ['A faire', 'En cours'], true)) {
                        $briefWorkspace = $this->calendrierModel->getDeliverableWorkspace((int) ($deliverable['id'] ?? 0), $user);
                        if ((string) ($briefWorkspace['brief']['statut'] ?? '') === 'En attente de validation') {
                            $task['approval_kind'] = 'brief';
                            $task['type_tache'] = 'Validation du ' . strtolower((string) $task['type_tache']);
                            $pending[(int) $task['id']] = $task;
                        }
                    }
                }
            }
            foreach ($taskRows as $task) {
                if (!in_array((string) ($task['type_tache'] ?? ''), ['Validation interne', 'Validation client'], true)
                    || !in_array((string) ($task['statut'] ?? ''), ['En cours', 'A faire'], true)
                    || in_array((string) ($task['validation_decision'] ?? ''), ['Valide', 'Non valide'], true)) continue;
                $pending[(int) $task['id']] = $task;
            }
        }
        $message = '';
        if ($this->isPost() && (string) ($_POST['bulk_action'] ?? '') === 'apply') {
            $decision = (string) ($_POST['decision'] ?? '');
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['task_ids'] ?? [])))));
            if (!in_array($decision, ['Valide', 'Non valide'], true) || !$ids) $message = 'Choisissez au moins une validation et une décision.';
            elseif (count($ids) > 100) $message = 'Une décision groupée est limitée à 100 éléments. Réduisez votre sélection puis réessayez.';
            else {
                $db = Database::getConnection(); $db->beginTransaction();
                try {
                    $processedItems = [];
                    foreach ($ids as $id) {
                        $task = $this->calendrierModel->getTaskWorkspace($id, $user);
                        if (!$task || !isset($pending[$id]) || (int) ($task['plan_mensuel_id'] ?? 0) !== (int) ($calendar['plans'][0]['id'] ?? 0)) throw new RuntimeException('Une tâche sélectionnée est inaccessible ou n’est plus en attente. Rechargez la page.');
                        $this->assertWorkspaceCapability($task, 'validation', true);
                        if (!in_array((string) ($task['statut'] ?? ''), ['A faire', 'En cours'], true)) {
                            throw new RuntimeException('Aucune décision appliquée : la tâche « ' . (string) ($task['titre'] ?? ('#' . $id)) . ' » a déjà changé d’état. Toute la sélection a été annulée.');
                        }
                        $status = $decision === 'Valide' ? 'Terminee' : 'En cours';
                        $comment = trim((string) ($_POST['comment'] ?? ''));
                        if (($pending[$id]['approval_kind'] ?? '') === 'brief') {
                            if (!$this->canManageBoardActions($user)) throw new RuntimeException('Seuls un manager ou un responsable d’équipe peut valider un brief.');
                            $deliverable = $this->calendrierModel->getDeliverableWorkspace((int) ($task['livrable_item_id'] ?? 0), $user);
                            if (!$deliverable || !ValidationPolicy::briefRequires($db, (int) $task['projet_id'], (int) $task['livrable_item_id'])) throw new RuntimeException('Ce brief ne nécessite plus de validation. Rechargez la page.');
                            if ((string) ($deliverable['brief']['statut'] ?? '') !== 'En attente de validation') throw new RuntimeException('Aucune décision appliquée : le brief « ' . (string) ($deliverable['titre'] ?? $task['titre'] ?? ('#' . $id)) . ' » a déjà changé d’état. Toute la sélection a été annulée.');
                            $this->calendrierModel->updateBriefStatusByDeliverable((int) $task['livrable_item_id'], $decision === 'Valide' ? 'Valide' : 'En cours');
                        }
                        if ($decision === 'Valide') $this->validateFinalApprovalRequirements($task, $status, $decision);
                        $this->calendrierModel->saveTaskWorkflow($id, [
                            'statut' => $status, 'notes' => (string) ($task['notes'] ?? ''),
                            'fichiers_livres' => (string) ($task['fichiers_livres'] ?? '[]'),
                            'validation_decision' => $decision, 'note_sur_10' => $task['note_sur_10'] ?? null,
                            'validation_commentaire' => $comment, 'publication_reseaux' => (string) ($task['publication_reseaux'] ?? '[]'),
                        ]);
                        $this->calendrierModel->recordInternalValidationDecision($id, $decision, $comment);
                        $processedItems[] = trim((string) ($pending[$id]['livrable_titre'] ?? $pending[$id]['titre'] ?? 'Livrable') . ' · ' . (string) ($pending[$id]['type_tache'] ?? 'Validation'));
                        if ($decision === 'Non valide' && !empty($task['livrable_item_id'])) $this->calendrierModel->markCreativeTaskAsInvalidForDeliverable((int) $task['livrable_item_id']);
                        if (!empty($task['livrable_item_id'])) {
                            $this->calendrierModel->syncDeliverableStatus((int) $task['livrable_item_id']);
                            PipelineService::syncContentStatusByDeliverable((int) $task['livrable_item_id']);
                        }
                        if ($status === 'Terminee') {
                            if (($pending[$id]['approval_kind'] ?? '') === 'brief') PipelineService::unlockChildrenIfParentCompleted($id);
                            else PipelineService::unlockChildren($id);
                        }
                    }
                    $db->commit();
                    if ($decision === 'Valide') {
                        foreach ($ids as $approvedTaskId) {
                            try { (new ValidationClientDigestService())->scheduleForTask((int) $approvedTaskId); }
                            catch (Throwable $digestException) { error_log('[validation-client-digest] task=' . (int) $approvedTaskId . ' ' . $digestException->getMessage()); }
                        }
                    }
                    $decisionLabel = $decision === 'Valide' ? 'validé(s)' : 'renvoyé(s) en correction';
                    $resultMessage = count($processedItems) . ' élément(s) ' . $decisionLabel . ' : ' . implode(' ; ', $processedItems);
                    $this->flash('success', $resultMessage);
                    $this->redirect('/validation-masse?project_id=' . $projectId . '&month=' . urlencode($month));
                } catch (Throwable $exception) {
                    if ($db->inTransaction()) $db->rollBack();
                    $message = $exception->getMessage();
                }
            }
        }
        $this->render('validation-masse/index', [
            'pageTitle' => 'Validations en masse', 'projects' => $projects, 'projectId' => $projectId,
            'month' => $month, 'calendar' => $calendar, 'pending' => $pending, 'message' => $message,
        ]);
    }

    public function index() {
        $currentUser = $this->currentUser();
        $settingsModel = new SettingsModel();
        $monthFilter = WorkingMonth::resolve($_POST['month'] ?? $_GET['month'] ?? null);
        if (!preg_match('/^\d{4}-\d{2}$/', $monthFilter)) {
            $monthFilter = date('Y-m');
        }
        $filters = [
            'client_id' => trim((string) ($_GET['client_id'] ?? '')),
            'search' => substr(trim((string) ($_GET['search'] ?? '')), 0, 120),
            'from' => trim((string) ($_GET['from'] ?? '')),
            'to' => trim((string) ($_GET['to'] ?? '')),
            'completion_min' => trim((string) ($_GET['completion_min'] ?? '')),
            'completion_max' => trim((string) ($_GET['completion_max'] ?? '')),
            'month' => $monthFilter,
            'group_by_client' => trim((string) ($_GET['group_by_client'] ?? '0')),
            'include_inactive_projects' => !empty($_GET['include_inactive_projects']) ? '1' : '0',
        ];
        $projects = $this->calendrierModel->getProjectsOverview($currentUser, $filters);
        if ($this->isPost() && (string) ($_POST['calendar_action'] ?? '') === 'send_progress_flash') {
            $submitted = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['project_ids'] ?? [])))));
            $allowed = array_fill_keys(array_map(static fn($project) => (int) $project['id'], $projects), true);
            if (!$submitted || count(array_filter($submitted, static fn($id) => isset($allowed[$id]))) !== count($submitted)) {
                $this->flash('error', 'Sélection de calendriers invalide ou hors de votre périmètre.');
            } else {
                try {
                    $sent=(new WorkflowNotificationService())->sendCalendarFlash($submitted,(int)($currentUser['id']??0),$monthFilter,(string)($_POST['progress_flash']??''));
                    if($sent){
                        $copies=StraxMailTransport::rejectedCcCount();
                        $this->flash($copies?'warning':'success',$copies?'Flash envoyé au destinataire principal, mais '.$copies.' destinataire(s) en copie ont été refusés par le serveur.':'Flash d’avancement envoyé dans un seul courriel.');
                    }else{
                        $mailError=StraxMailTransport::lastError();
                        $detail=$mailError ? ' '.$mailError['message'].' — référence '.$mailError['reference'].'.' : '';
                        $this->flash('error','Flash enregistré, mais l’envoi SMTP a échoué.'.$detail);
                    }
                } catch(Throwable $exception) { $this->flash('error',$exception->getMessage()); }
            }
            header('Location: '.route_url('/calendrier').'?month='.urlencode($monthFilter));exit;
        }

        $this->render('calendrier/index', [
            'pageTitle' => 'Pilotage projets',
            'projects' => $projects,
            'clients' => $this->calendrierModel->getAllClientsSimple(),
            'filters' => $filters,
            'globalStats' => $this->calendrierModel->getGlobalCalendarStats($currentUser),
            'globalMonthCalendar' => $this->calendrierModel->getGlobalPublicationCalendar($monthFilter, $filters['client_id'] ?? '', $currentUser, $filters['include_inactive_projects'] === '1'),
            'calendarColorScheme' => $settingsModel->getCalendarColorScheme(),
            'openGlobalCalendar' => false,
            'showGlobalCalendar' => false,
            'showProjectsPilotage' => true,
        ]);
    }

    public function client($clientId) {
        $currentUser = $this->currentUser();
        $client = $this->calendrierModel->getClient($clientId);
        if (!$client) {
            $this->flash('error', 'Client introuvable.');
            $this->redirect('/calendrier');
        }

        $projects = $this->calendrierModel->getClientProjects($clientId, $currentUser);
        $projectCalendarStats = $this->calendrierModel->getClientProjectsCalendarStats($clientId, $currentUser);
        if (UserScope::isScopedOperationalUser($currentUser) && empty($projects)) {
            $this->flash('error', 'Vous n\'avez pas acces a ce client.');
            $this->redirect('/calendrier');
        }

        $this->render('calendrier/client', [
            'pageTitle' => 'Calendriers de ' . $client['entreprise'],
            'client' => $client,
            'projects' => $projects,
            'projectCalendarStats' => $projectCalendarStats
        ]);
    }

    public function projet($projectId) {
        $currentUser = $this->currentUser();
        $hasMonthFilter = true;
        $selectedMonth = WorkingMonth::resolve($_GET['month']??null).'-01';
        $calendar = $this->calendrierModel->getProjectCalendar($projectId, $hasMonthFilter ? $selectedMonth : null, $currentUser);
        if (!$calendar) {
            $this->flash('error', 'Projet introuvable ou non accessible.');
            $this->redirect('/calendrier');
        }

        $defaultProjectView = 'kanban';
        try {
            $defaultProjectView = (new UserPreferenceModel())->get((int) ($currentUser['id'] ?? 0), 'project_default_view', 'kanban');
        } catch (Throwable $exception) {
            // Kanban reste le défaut tant que la migration des préférences n’est pas appliquée.
        }
        if (!in_array($defaultProjectView, ['list', 'kanban', 'gallery', 'calendar'], true)) { $defaultProjectView = 'kanban'; }
        $requestedProjectView = (string) ($_GET['view'] ?? '');
        if ($requestedProjectView === 'calendar' || ($requestedProjectView === '' && $defaultProjectView === 'calendar')) {
            $calendarUrl = route_url('/calendrier/publicationCalendar/' . (int) $projectId) . '?' . http_build_query(['month' => substr((string) ($calendar['selectedMonth'] ?? $selectedMonth), 0, 7), 'view' => 'month', 'board_view' => 'calendar']);
            header('Location: ' . $calendarUrl, true, 302);
            exit;
        }
        if (!in_array($requestedProjectView, ['list', 'kanban', 'gallery'], true)) { $requestedProjectView = $defaultProjectView === 'calendar' ? 'kanban' : $defaultProjectView; }

        $returnParams = ['month' => substr((string) ($calendar['selectedMonth'] ?? $selectedMonth), 0, 7)];
        if (in_array($requestedProjectView, ['list', 'kanban', 'gallery'], true)) $returnParams['view'] = $requestedProjectView;
        $projectReturnUrl = route_url('/calendrier/projet/' . (int) $projectId) . '?' . http_build_query($returnParams);

        if ($this->isPost() && (string) ($_POST['manager_action'] ?? '') === 'send_internal_validation_batch') {
            try {
                if (!$this->canManageBoardActions($currentUser)) throw new RuntimeException('Cette action est réservée aux responsables du projet.');
                $planId=(int)($_POST['plan_id']??0);
                $visiblePlan=false;foreach((array)($calendar['plans']??[]) as $planRow){if((int)($planRow['id']??0)===$planId){$visiblePlan=true;break;}}
                if(!$visiblePlan)throw new RuntimeException('Le calendrier sélectionné n’est plus disponible.');
                $result=(new ValidationRequestService())->sendInternalForPlan((int)$projectId,$planId,$currentUser);
                if((int)$result['tasks']===0)$this->flash('success','Aucun contenu prêt en attente de validation interne pour ce calendrier.');
                elseif((int)$result['sent']>0)$this->flash('success',(int)$result['tasks'].' contenu(s) transmis à '.(int)$result['sent'].' validateur(s).'.((int)$result['failed']>0?' '.(int)$result['failed'].' destinataire(s) en échec.':''));
                else $this->flash('error','Les demandes n’ont pas été remises : '.implode(' · ',(array)$result['errors']));
            } catch (Throwable $exception) { $this->flash('error',$exception->getMessage()); }
            $this->redirect($projectReturnUrl);
        }
        if ($this->isPost() && (string) ($_POST['manager_action'] ?? '') === 'schedule_client_validation_digest') {
            try {
                if (!$this->canManageBoardActions($currentUser)) throw new RuntimeException('Cette action est réservée aux responsables du projet.');
                $planId=(int)($_POST['plan_id']??0);$visiblePlan=false;
                foreach((array)($calendar['plans']??[]) as $planRow){if((int)($planRow['id']??0)===$planId){$visiblePlan=true;break;}}
                if(!$visiblePlan)throw new RuntimeException('Le calendrier sélectionné n’est plus disponible.');
                $scheduled=(new ValidationClientDigestService())->schedulePlan((int)$projectId,$planId);
                if(!$scheduled)throw new RuntimeException('Aucun contenu n’attend actuellement la validation client après validation interne.');
                $this->flash('success','Digest client prêt : l’e-mail groupé partira 30 minutes après la dernière validation interne. Les liens WhatsApp préremplis apparaîtront pour les contacts ayant donné leur consentement.');
            } catch(Throwable $exception) {$this->flash('error',$exception->getMessage());}
            $this->redirect($projectReturnUrl);
        }

        $canAddDirectDeliverable = $this->canManageContentSetup($currentUser) || $this->can('calendar.manage');
        if ($this->isPost() && (string) ($_POST['manager_action'] ?? '') === 'add_direct_deliverable') {
            $uploadedFiles = [];
            try {
                if (!$canAddDirectDeliverable) throw new RuntimeException('Vous ne pouvez pas ajouter de contenu à ce projet.');
                $projectScope = Database::getConnection()->prepare('SELECT p.id,p.client_id,c.tenant_id,c.organization_id FROM projets p JOIN clients c ON c.id=p.client_id WHERE p.id=:project LIMIT 1');
                $projectScope->execute(['project' => (int) $projectId]);
                $projectRecord = $projectScope->fetch(PDO::FETCH_ASSOC) ?: null;
                AgencyAccessPolicy::assertRecordCapability('projets', $projectRecord, 'content', true);
                AgencyAccessPolicy::auditAccess('projets', (int) $projectId, 'content', $projectRecord ?? []);
                $type = trim((string) ($_POST['direct_type'] ?? ''));
                $allowedExtensions = $type === 'Video' ? ['mp4', 'mov'] : ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'psd', 'psb'];
                $fileNames = (array) ($_FILES['direct_media']['name'] ?? []);
                $uploadBytes = 0;
                foreach ($fileNames as $index => $fileName) {
                    $uploadError = (int) (($_FILES['direct_media']['error'][$index] ?? UPLOAD_ERR_NO_FILE));
                    if ($uploadError === UPLOAD_ERR_NO_FILE) continue;
                    $uploadBytes += (int) ($_FILES['direct_media']['size'][$index] ?? 0);
                    if ($uploadBytes > 100 * 1024 * 1024) throw new RuntimeException('La taille totale des fichiers ajoutés ne peut pas dépasser 100 Mo.');
                    $extension = strtolower(pathinfo((string) $fileName, PATHINFO_EXTENSION));
                    if (!in_array($extension, $allowedExtensions, true)) throw new RuntimeException($type === 'Video' ? 'Pour une vidéo, ajoutez un fichier MP4 ou MOV.' : 'Pour un visuel, ajoutez une image, un PDF ou un fichier PSD/PSB.');
                }
                $uploadedFiles = $this->processUploads('direct_media', $allowedExtensions, []);
                $planId = (int) ($_POST['plan_id'] ?? 0);
                $planIsVisible = false;
                foreach ((array) ($calendar['plans'] ?? []) as $planRow) {
                    if ((int) ($planRow['id'] ?? 0) === $planId) { $planIsVisible = true; break; }
                }
                if (!$planIsVisible) throw new RuntimeException('Le mois de calendrier n’est plus disponible pour ce projet.');
                $itemId = PipelineService::createDirectDeliverable(
                    (int) $projectId,
                    $planId,
                    $type,
                    trim((string) ($_POST['direct_title'] ?? '')),
                    trim((string) ($_POST['direct_date'] ?? '')),
                    trim((string) ($_POST['direct_channel'] ?? '')),
                    $uploadedFiles,
                    trim((string) ($_POST['direct_caption'] ?? ''))
                );
                $this->flash('success', 'Contenu déjà produit ajouté au calendrier et au workflow. Les validations prévues par le projet restent requises.');
                $view = in_array((string) ($_POST['view'] ?? ''), ['list', 'kanban', 'gallery'], true) ? (string) $_POST['view'] : 'kanban';
                $this->redirect('/calendrier/projet/' . (int) $projectId . '?' . http_build_query(['month' => substr((string) $calendar['selectedMonth'], 0, 7), 'view' => $view, 'focus_deliverable' => $itemId]));
            } catch (Throwable $exception) {
                foreach ($uploadedFiles as $file) {
                    $path = (string) ($file['path'] ?? '');
                    if ($path !== '' && strpos($path, 'calendrier/') === 0) {
                        $absolute = UPLOADS_PATH . '/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
                        if (is_file($absolute)) @unlink($absolute);
                    }
                }
                $this->flash('error', $exception->getMessage());
                $this->redirect($projectReturnUrl);
            }
        }

        if ($this->isPost() && (string) ($_POST['manager_action'] ?? '') === 'reassign_task') {
            $this->requirePermission('calendar.view');

            try {
                $taskId = (int) ($_POST['task_id'] ?? 0);
                $newAuthorId = (int) ($_POST['auteur_id'] ?? 0);
                $task = $this->calendrierModel->getTaskWorkspace($taskId);
                if (!$task || (int) ($task['projet_id'] ?? 0) !== (int) $projectId) {
                    throw new RuntimeException('Tache introuvable pour ce projet.');
                }

                if (!$this->canManageBoardTask($currentUser, $task)) {
                    throw new RuntimeException('Seul le charge de com ou le responsable de cette tache peut modifier le responsable.');
                }

                $options = $this->getTaskReassignmentOptions($task);
                if ($newAuthorId <= 0 || !isset($options[(string) $newAuthorId])) {
                    throw new RuntimeException('Selectionnez un responsable valide pour cette tache.');
                }

                $this->calendrierModel->reassignTask($taskId, $newAuthorId);
                $this->flash('success', 'Responsable de la tache mis a jour.');
            } catch (Throwable $exception) {
                $this->flash('error', $exception->getMessage());
            }

            header('Location: ' . $projectReturnUrl);
            exit;
        }

        if ($this->isPost() && (string) ($_POST['manager_action'] ?? '') === 'move_publication_date') {
            $this->requirePermission('calendar.view');

            try {
                $deliverableId = (int) ($_POST['deliverable_id'] ?? 0);
                $targetDate = trim((string) ($_POST['new_date_prevue'] ?? ''));
                if ($deliverableId <= 0 || $targetDate === '') {
                    throw new RuntimeException('Selectionnez un contenu et une date valides.');
                }

                $deliverable = $this->calendrierModel->getDeliverableWorkspace($deliverableId, $currentUser);
                if (!$deliverable || (int) ($deliverable['projet_id'] ?? 0) !== (int) $projectId) {
                    throw new RuntimeException('Livrable introuvable pour ce projet.');
                }

                if (!$this->canManageBoardDeliverableDate($currentUser, $deliverable)) {
                    throw new RuntimeException('Seul le charge de com ou un responsable de ce livrable peut modifier la date.');
                }

                $this->calendrierModel->moveDeliverablePublicationDate($deliverableId, $targetDate);

                if ($this->isAjaxRequest()) {
                    $this->respondJson(['ok' => true, 'message' => 'Date de publication mise a jour.']);
                    return;
                }

                $this->flash('success', 'Date de publication mise a jour.');
            } catch (Throwable $exception) {
                if ($this->isAjaxRequest()) {
                    $this->respondJson(['ok' => false, 'message' => $exception->getMessage()], 400);
                    return;
                }

                $this->flash('error', $exception->getMessage());
            }

            header('Location: ' . $projectReturnUrl);
            exit;
        }

        $selectedPlanId = !empty($calendar['plans'][0]['id']) ? (int) $calendar['plans'][0]['id'] : 0;
        $readyDeliverablesForPublicValidation = $selectedPlanId > 0
            ? $this->calendrierModel->getReadyDeliverablesForClientValidation($selectedPlanId)
            : [];
        $publicValidationLinks = $selectedPlanId > 0
            ? $this->calendrierModel->getPublicValidationLinksByPlan($selectedPlanId)
            : [];
        $calendarStatsByPlan = $this->calendrierModel->getProjectStatsByCalendars((int) $projectId);

        $previousCalendarUrl = null;
        $nextCalendarUrl = null;
        $availableMonths = array_values((array) ($calendar['availableMonths'] ?? []));
        $resolvedMonth = (string) ($calendar['selectedMonth'] ?? '');

        if (!empty($availableMonths) && $resolvedMonth !== '') {
            $monthValues = array_values(array_map(static function ($month) {
                return (string) ($month['value'] ?? '');
            }, $availableMonths));
            $currentIndex = array_search($resolvedMonth, $monthValues, true);
            if ($currentIndex !== false) {
                if ($currentIndex > 0 && !empty($monthValues[$currentIndex - 1])) {
                    $previousCalendarUrl = route_url('/calendrier/projet/' . (int) $projectId) . '?' . http_build_query(['month' => $monthValues[$currentIndex - 1], 'view' => $requestedProjectView]);
                }
                if ($currentIndex < count($monthValues) - 1 && !empty($monthValues[$currentIndex + 1])) {
                    $nextCalendarUrl = route_url('/calendrier/projet/' . (int) $projectId) . '?' . http_build_query(['month' => $monthValues[$currentIndex + 1], 'view' => $requestedProjectView]);
                }
            }
        }

        $viewData = [
            'pageTitle' => 'Calendrier projet',
            'calendar' => $calendar,
            'defaultProjectView' => $defaultProjectView,
            'activeProjectView' => $requestedProjectView,
            'canViewStrategy' => $this->can('content.view'),
            'canViewProjectResults' => $this->can('reporting.view'),
            'showAllPipelineStages' => !UserScope::isScopedOperationalUser($currentUser),
            'selectedPlanId' => $selectedPlanId,
            'readyDeliverablesForPublicValidation' => $readyDeliverablesForPublicValidation,
            'publicValidationLinks' => $publicValidationLinks,
            'calendarStatsByPlan' => $calendarStatsByPlan,
            'previousCalendarUrl' => $previousCalendarUrl,
            'nextCalendarUrl' => $nextCalendarUrl,
            'boardCurrentUserId' => UserScope::userId($currentUser),
            'boardCanManageAsCC' => $this->canManageBoardActions($currentUser),
            'canAddDirectDeliverable' => $canAddDirectDeliverable,
            'boardReassignmentOptions' => $this->can('calendar.view') ? [
                'creative' => (new SettingsModel())->getUserOptionsByRoles(['Admin', 'Createur', 'Designer', 'CC']),
                'video' => (new SettingsModel())->getUserOptionsByRoles(['Admin', 'Cadreur', 'Videaste', 'CC']),
                'validation_client' => (new SettingsModel())->getUserOptionsByRoles(['Admin', 'Clientele', 'CC']),
                'validation_interne' => (new SettingsModel())->getUserOptionsByRoles(['Admin', 'CC']),
                'publication' => (new SettingsModel())->getUserOptionsByRoles(['Admin', 'CM', 'CC']),
                'generic' => (new SettingsModel())->getUserOptionsByRoles(['Admin', 'CC', 'Createur', 'Designer', 'Cadreur', 'Videaste', 'CM', 'Clientele']),
            ] : [],
        ];

        if ($this->isAjaxRequest() && ((string) ($_GET['fragment'] ?? '') === 'board')) {
            extract($viewData);
            ob_start();
            require __DIR__ . '/../views/calendrier/projet_board.php';
            echo ob_get_clean();
            exit;
        }

        $this->render('calendrier/projet', $viewData);
    }

    public function publicationCalendar($projectId) {
        $projectId = (int) $projectId;
        $currentUser = $this->currentUser();
        $hasMonthFilter = true;
        $selectedMonth = WorkingMonth::resolve($_GET['month']??null).'-01';
        $calendar = $this->calendrierModel->getProjectCalendar($projectId, $hasMonthFilter ? $selectedMonth : null, $currentUser);
        if (!$calendar || empty($calendar['plans'][0])) {
            $this->flash('error', 'Calendrier publication introuvable.');
            $this->redirect('/calendrier');
        }

        $plan = $calendar['plans'][0];
        $viewState = in_array((string) ($_GET['view'] ?? ''), ['month', 'week', 'list'], true) ? (string) $_GET['view'] : 'month';
        $viewQuery = ['month' => substr((string) ($plan['periode_mois'] ?? ''), 0, 7), 'view' => $viewState];
        $weekState = (string) ($_GET['week_start'] ?? '');
        if ($viewState === 'week' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekState)) $viewQuery['week_start'] = $weekState;
        $currentViewUrl = route_url('/calendrier/publicationCalendar/' . $projectId) . '?' . http_build_query($viewQuery);

        if ($this->isPost() && (string) ($_POST['manager_action'] ?? '') === 'move_publication_date') {
            $this->requirePermission('calendar.view');
            $targetDate = trim((string) ($_POST['new_date_prevue'] ?? ''));
            $deliverableId = (int) ($_POST['deliverable_id'] ?? 0);

            if ($this->isAjaxRequest()) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }
                try {
                    if ($deliverableId <= 0 || $targetDate === '') {
                        throw new RuntimeException('Selectionnez un contenu et une date valides.');
                    }
                    $this->calendrierModel->moveDeliverablePublicationDate($deliverableId, $targetDate);
                    $this->respondJson(['ok' => true, 'message' => 'Date de publication mise a jour.']);
                } catch (Throwable $exception) {
                    $this->respondJson(['ok' => false, 'message' => $exception->getMessage()], 400);
                }
                return;
            }

            try {
                if ($deliverableId <= 0 || $targetDate === '') {
                    throw new RuntimeException('Selectionnez un contenu et une date valides.');
                }

                $this->calendrierModel->moveDeliverablePublicationDate($deliverableId, $targetDate);
                $this->flash('success', 'Date de publication mise a jour.');
            } catch (Throwable $exception) {
                $this->flash('error', $exception->getMessage());
            }

            header('Location: ' . $currentViewUrl);
            exit;
        }

        $entries = $this->calendrierModel->getPublicationCalendarByPlan((int) $plan['id']);
        $items = $this->calendrierModel->getPublicationCalendarItemsByPlan((int) $plan['id']);
        $byDate = [];
        foreach ($entries as $entry) {
            $date = (string) ($entry['date_prevue'] ?? '');
            if ($date === '') {
                continue;
            }
            if (!isset($byDate[$date])) {
                $byDate[$date] = ['total' => 0, 'channels' => []];
            }
            $count = (int) ($entry['total'] ?? 0);
            $canal = (string) ($entry['canal'] ?? 'Non defini');
            $byDate[$date]['total'] += $count;
            $byDate[$date]['channels'][$canal] = ($byDate[$date]['channels'][$canal] ?? 0) + $count;
        }

        $itemsByDate = [];
        foreach ($items as $item) {
            $date = (string) ($item['date_prevue'] ?? '');
            if ($date === '') {
                continue;
            }
            if (!isset($itemsByDate[$date])) {
                $itemsByDate[$date] = [];
            }
            $itemsByDate[$date][] = $item;
        }

        $editorialCalendar = TogoleseEditorialCalendar::calendarEvents(substr((string) ($plan['periode_mois'] ?? date('Y-m-01')), 0, 7));
        $calendarRemindersByDate = (array) ($editorialCalendar['by_date'] ?? []);

        $boardView = (string) ($_GET['board_view'] ?? '');
        if (!in_array($boardView, ['list', 'kanban', 'gallery'], true)) {
            try { $boardView = (new UserPreferenceModel())->get((int) ($currentUser['id'] ?? 0), 'project_default_view', 'kanban'); }
            catch (Throwable $exception) { $boardView = 'kanban'; }
        }
        if (!in_array($boardView, ['list', 'kanban', 'gallery'], true)) { $boardView = 'kanban'; }
        $projectBoardUrl = route_url('/calendrier/projet/' . $projectId) . '?' . http_build_query(['month' => substr((string) ($plan['periode_mois'] ?? ''), 0, 7), 'view' => $boardView]);

        $this->render('calendrier/publication-calendar', [
            'pageTitle' => 'Calendrier publication',
            'project' => $calendar['project'],
            'plan' => $plan,
            'eventsByDate' => $byDate,
            'itemsByDate' => $itemsByDate,
            'calendarRemindersByDate' => $calendarRemindersByDate,
            'monthEditorialReminders' => (array) ($editorialCalendar['month_reminders'] ?? []),
            'canManageCalendar' => $this->can('calendar.view'),
            'projectBoardUrl' => $projectBoardUrl,
            'activeProjectView' => $boardView,
            'defaultProjectView' => $boardView,
            'canViewStrategy' => $this->can('content.view'),
            'canViewProjectResults' => $this->can('reporting.view'),
            'returnTo' => $projectBoardUrl,
            'availableMonths' => (array) ($calendar['availableMonths'] ?? []),
        ]);
    }

    public function createPublicValidationLink($planId = null) {
        $planId = (int) ($planId ?? ($_POST['plan_id'] ?? 0));
        $returnTo = trim((string) ($_POST['return_to'] ?? $_GET['return_to'] ?? route_url('/calendrier')));
        if ($planId <= 0) {
            $this->flash('error', 'Plan invalide pour le lien client.');
            header('Location: ' . $returnTo);
            exit;
        }

        try {
            $deliverableIds = array_values(array_filter(array_map('intval', (array) ($_POST['deliverable_ids'] ?? []))));
            $expiryDays = (int) ($_POST['expiry_days'] ?? 45);
            $token = $this->calendrierModel->createPublicValidationLink($planId, (int) (($this->currentUser()['id'] ?? 0)), $deliverableIds, $expiryDays);
            $url = route_url('/public-validation/index/' . $token);
            $this->flash('success', 'Lien public genere: ' . $url);
        } catch (Throwable $exception) {
            $this->flash('error', $exception->getMessage());
        }

        header('Location: ' . $returnTo);
        exit;
    }

    public function revokePublicValidationLink($linkId) {
        $linkId = (int) $linkId;
        $returnTo = trim((string) ($_GET['return_to'] ?? route_url('/calendrier')));
        if ($linkId <= 0) {
            $this->flash('error', 'Lien invalide.');
            header('Location: ' . $returnTo);
            exit;
        }

        try {
            $this->calendrierModel->revokePublicValidationLink($linkId);
            $this->flash('success', 'Lien public revoque.');
        } catch (Throwable $exception) {
            $this->flash('error', $exception->getMessage());
        }

        header('Location: ' . $returnTo);
        exit;
    }

    public function contenu($deliverableId) {
        $currentUser = $this->currentUser();
        $isInlineAutosave = $this->isPost() && $this->isAjaxRequest() && !empty($_POST['autosave_mode']);
        $workspace = $this->calendrierModel->getContentWorkspace($deliverableId, $currentUser);
        if (!$workspace) {
            $this->flash('error', 'Fiche contenu introuvable ou non accessible.');
            $this->redirect('/calendrier');
        }

        $this->assertWorkspaceCapability($workspace,'content',$this->isPost());
        $returnTo = $this->resolveCalendarReturn($workspace['projet_id'], $workspace['periode_mois'] ?? null);
        $returnView = (string) ($_GET['view'] ?? '');
        if (in_array($returnView, ['list', 'kanban', 'gallery'], true)) {
            $returnTo .= (strpos($returnTo, '?') === false ? '?' : '&') . 'view=' . rawurlencode($returnView);
        }
        if (isset($_GET['editorial_file']) || isset($_POST['editorial_action'])) {
            try {
                $this->transferEditorialFile($workspace, $currentUser ?? []);
            } catch (RuntimeException $exception) {
                $this->flash('error', $exception->getMessage());
            }
            $this->redirect('/calendrier/contenu/' . (int) $deliverableId);
        }
        $campaignOptions = (new CrudModel(ModuleRegistry::get('campagne')))->getRelationOptions('campagne');
        $personaOptions = $this->calendrierModel->getPersonaOptionsByClient(
            (int) ($workspace['client_id'] ?? 0),
            (int) ($workspace['persona_id'] ?? 0)
        );
        $editorialUserOptions = [];
        foreach ((new ManagedUserModel())->getAll() as $managedUser) {
            $userStatus = strtolower(trim((string) ($managedUser['statut'] ?? $managedUser['status'] ?? 'Actif')));
            $membershipStatus = strtolower(trim((string) ($managedUser['membership_status'] ?? 'Active')));
            if (in_array($userStatus, ['suspendu', 'suspended', 'inactif', 'inactive'], true)
                || in_array($membershipStatus, ['suspendu', 'suspended', 'inactif', 'inactive', 'revoked'], true)) {
                continue;
            }
            $name = trim((string) ($managedUser['nom'] ?? $managedUser['name'] ?? ''));
            if ($name !== '') {
                $editorialUserOptions[$name] = $name;
            }
        }
        $currentEditorialOwner = trim((string) ($workspace['contenu_responsable'] ?? ''));
        if ($currentEditorialOwner !== '' && !isset($editorialUserOptions[$currentEditorialOwner])) {
            $editorialUserOptions[$currentEditorialOwner] = $currentEditorialOwner;
        }
        natcasesort($editorialUserOptions);
        $contentObjectiveOptions = (new SettingsModel())->getContentObjectiveOptions();
        $canEdit = $this->canManageContentSetup($currentUser);
        $canManagerInvalidate = $this->canManagerInvalidateContent($currentUser);
        $monthStart = !empty($workspace['periode_mois']) ? date('Y-m-01', strtotime((string) $workspace['periode_mois'])) : '';
        $monthEnd = !empty($workspace['periode_mois']) ? date('Y-m-t', strtotime((string) $workspace['periode_mois'])) : '';
        if (!$this->isPost() && trim((string) ($workspace['temps_forts_mois'] ?? '')) === '') {
            $workspace['temps_forts_mois'] = implode("\n", TogoleseEditorialCalendar::suggestions(
                substr((string) ($workspace['periode_mois'] ?? ''), 0, 7)
            ));
        }
        $scheduledPublicationDates = $this->calendrierModel->getPlanScheduledPublicationDates((int) ($workspace['plan_mensuel_id'] ?? 0), (int) $deliverableId);
        $contentNavigation = $this->calendrierModel->getSiblingContentNavigation((int) $deliverableId, (int) ($workspace['plan_mensuel_id'] ?? 0), $currentUser);
        $briefTaskType = (($workspace['type_livrable'] ?? '') === 'Video') ? 'Script' : 'Brief';
        $briefTaskId = null;
        foreach ((array) ($workspace['tasks'] ?? []) as $taskRow) {
            if ((string) ($taskRow['type_tache'] ?? '') === $briefTaskType) {
                $briefTaskId = (int) ($taskRow['id'] ?? 0);
                break;
            }
        }

        if ($this->isPost()) {
            if ((string) ($_POST['manager_action'] ?? '') === 'invalidate_content') {
                if (!$canManagerInvalidate) {
                    $this->flash('error', 'Seul un manager peut invalider la fiche contenu.');
                    header('Location: ' . $returnTo);
                    exit;
                }

                try {
                    $this->calendrierModel->invalidatePlanTaskByType((int) ($workspace['plan_mensuel_id'] ?? 0), 'Calendrier');
                    PipelineService::syncContentReadinessForPlan((int) ($workspace['plan_mensuel_id'] ?? 0));
                    PipelineService::syncContentStatusByDeliverable((int) $deliverableId);
                    if ($isInlineAutosave) {
                        $this->respondJson(['ok' => true, 'autosaved' => true, 'message' => 'Fiche invalidee.', 'at' => date('H:i:s')]);
                    }
                    $this->flash('success', 'Fiche contenu marquee comme non valide.');
                    header('Location: ' . $returnTo);
                    exit;
                } catch (Throwable $exception) {
                    if ($isInlineAutosave) {
                        $this->respondJson(['ok' => false, 'message' => $exception->getMessage()], 422);
                    }
                    $this->flash('error', $exception->getMessage());
                    $workspace = array_merge($workspace, $_POST);
                }
            }

            if (!$canEdit) {
                $this->flash('error', 'Seul le charge de communication peut completer la fiche contenu.');
                header('Location: ' . $returnTo);
                exit;
            }

            try {
                [$monthlyPayload, $contentPayload] = $this->buildContentWorkspacePayload($workspace);
                $this->calendrierModel->saveContentWorkspace((int) $deliverableId, $monthlyPayload, $contentPayload);
                $calendarTaskSync = $this->calendrierModel->syncPlanCalendarTaskStatus((int) $workspace['plan_mensuel_id']);
                if (!empty($calendarTaskSync['became_completed']) && !empty($calendarTaskSync['id'])) {
                    PipelineService::unlockChildren((int) $calendarTaskSync['id']);
                }
                PipelineService::syncContentReadinessForPlan((int) $workspace['plan_mensuel_id']);
                PipelineService::syncContentStatusByDeliverable((int) $deliverableId);
                if ($isInlineAutosave) {
                    $fresh=$this->calendrierModel->getContentWorkspace((int)$deliverableId,$this->currentUser());
                    $this->respondJson(['ok' => true, 'autosaved' => true, 'message' => 'Brouillon enregistre.', 'requirements'=>ContentCompletion::requirements($fresh?:[]), 'at' => date('H:i:s')]);
                }
                $this->flash('success', 'Fiche contenu mise a jour.');
                header('Location: ' . $returnTo);
                exit;
            } catch (Throwable $exception) {
                if ($isInlineAutosave) {
                    $this->respondJson(['ok' => false, 'message' => $exception->getMessage()], 422);
                }
                $this->flash('error', $exception->getMessage());
                $workspace = array_merge($workspace, $_POST);
            }
        }

        $this->render('calendrier/contenu', [
            'pageTitle' => 'Fiche contenu',
            'workspace' => $workspace,
            'returnTo' => $returnTo,
            'campaignOptions' => $campaignOptions,
            'personaOptions' => $personaOptions,
            'editorialUserOptions' => $editorialUserOptions,
            'contentObjectiveOptions' => $contentObjectiveOptions,
            'canEditContentSetup' => $canEdit,
            'editorialPreview' => $canEdit ? $this->editorialPreview($workspace, $currentUser ?? []) : null,
            'canManagerInvalidate' => $canManagerInvalidate,
            'monthStart' => $monthStart,
            'monthEnd' => $monthEnd,
            'scheduledPublicationDates' => $scheduledPublicationDates,
            'previousContentUrl' => !empty($contentNavigation['previous']) ? route_url('/calendrier/contenu/' . (int) $contentNavigation['previous']) : null,
            'nextContentUrl' => !empty($contentNavigation['next']) ? route_url('/calendrier/contenu/' . (int) $contentNavigation['next']) : null,
            'briefEditUrl' => $briefTaskId > 0 ? route_url('/calendrier/task/' . $briefTaskId) : null
        ]);
    }

    public function task($taskId) {
        $isInlineAutosave = $this->isPost() && $this->isAjaxRequest() && !empty($_POST['autosave_mode']);
        $isAjaxUpload = $this->isPost() && $this->isAjaxRequest()
            && (!empty($_POST['ajax_upload']) || (string) ($_SERVER['HTTP_X_STRAX_UPLOAD'] ?? '') === '1');
        $inlineErrors = [];
        $canManageTaskActions = $this->canManageBoardActions($this->currentUser());
        $task = $this->calendrierModel->getTaskWorkspace($taskId, $this->currentUser());
        if (!$task) {
            $this->flash('error', 'Tache introuvable ou non accessible.');
            $this->redirect('/calendrier');
        }

        $this->assertWorkspaceCapability($task,$this->capabilityForTask($task),$this->isPost()||isset($_GET['remove_brief_file'])||isset($_GET['remove_file']));
        $task = $this->hydrateTournageTaskFields($task);

        $this->guardClienteleTaskAccess($task);

        $returnTo = $this->resolveCalendarReturn($task['projet_id'], $task['periode_mois'] ?? null);
        if ($this->isPost() && (string) ($_POST['manager_action'] ?? '') === 'send_validation_requests') {
            try {
                $result = (new ValidationRequestService())->send($task, $this->currentUser());
                if (!empty($result['scheduled'])) {
                    $message = 'Demande groupée planifiée : le chargé de clientèle recevra un récapitulatif 30 minutes après la dernière validation interne.';
                } elseif ($result['tasks'] === 0) {
                    $message = 'Aucun contenu prêt en attente de validation pour ce calendrier.';
                } else {
                    $message = $result['tasks'] . ' contenu(s) en attente : ' . $result['sent'] . ' e-mail(s) envoyé(s) aux responsables.';
                }
                if ($result['failed']) {
                    $message .= ' ' . $result['failed'] . ' envoi(s) échoué(s).';
                    $message .= ' ' . implode(' ; ', array_unique($result['errors'])) . '.';
                }
                if ($result['unassigned']) $message .= ' ' . $result['unassigned'] . ' contenu(s) sans responsable actif avec une adresse e-mail valide.';
                $this->flash($result['failed'] || $result['unassigned'] ? 'error' : 'success', $message);
            } catch (Throwable $exception) {
                $this->flash('error', $exception->getMessage());
            }
            $this->redirect('/calendrier/task/' . (int) $taskId);
        }


        if (isset($_GET['remove_brief_file']) && in_array((string) ($task['type_tache'] ?? ''), ['Brief', 'Script'], true) && !empty($task['deliverable'])) {
            $this->removeBriefFile($task['deliverable'], (int) $_GET['remove_brief_file'], $returnTo);
        }

        if (isset($_GET['remove_file'])) {
            $this->removeTaskFile($task, (int) $_GET['remove_file'], $returnTo);
        }

        if ($this->isPost()) {
            try {
                if ((string) ($_POST['manager_action'] ?? '') === 'confirm_filming_session') {
                    if (($task['type_tache'] ?? '') !== 'Tournage' || empty($task['plan_mensuel_id'])) throw new RuntimeException('Cette action est réservée à une tâche de tournage du calendrier.');
                    $taskIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['filming_task_ids'] ?? [])))));
                    if (!$taskIds || !in_array((int) $taskId, $taskIds, true)) throw new RuntimeException('Sélectionnez au minimum cette tâche et les contenus couverts par le tournage.');
                    if (count($taskIds) > 40) throw new RuntimeException('Une session est limitée à 40 contenus.');
                    $disk = trim((string) ($_POST['session_disk'] ?? ''));
                    $folder = trim((string) ($_POST['session_folder'] ?? ''));
                    if ($disk === '' || $folder === '') throw new RuntimeException('Le lieu de stockage par défaut est requis.');
                    $db = Database::getConnection();
                    $db->beginTransaction();
                    $safeTasks = [];
                    foreach ($taskIds as $selectedId) {
                        $selected = $this->calendrierModel->getTaskWorkspace($selectedId, $this->currentUser());
                        if (!$selected || ($selected['type_tache'] ?? '') !== 'Tournage' || (int) ($selected['plan_mensuel_id'] ?? 0) !== (int) $task['plan_mensuel_id']) throw new RuntimeException('Un contenu sélectionné est inaccessible ou ne fait pas partie du même mois.');
                        $this->assertWorkspaceCapability($selected, 'content', true);
                        if (!in_array((string) ($selected['statut'] ?? ''), ['A faire', 'En cours'], true)) throw new RuntimeException('Une des tâches de tournage sélectionnées n’est plus ouverte.');
                        $safeTasks[] = $selected;
                    }
                    $insert = $db->prepare("INSERT INTO tournage_sessions (tenant_id, projet_id, plan_mensuel_id, titre, date_tournage, disque_stockage, dossier_stockage, notes, cree_par) VALUES (:tenant, :project, :plan, :title, :date, :disk, :folder, :notes, :user)");
                    $insert->execute(['tenant' => TenantGuard::tenantId(), 'project' => (int) $task['projet_id'], 'plan' => (int) $task['plan_mensuel_id'], 'title' => trim((string) ($_POST['session_title'] ?? 'Session de tournage')), 'date' => trim((string) ($_POST['session_date'] ?? '')) ?: null, 'disk' => $disk, 'folder' => $folder, 'notes' => trim((string) ($_POST['session_notes'] ?? '')), 'user' => (int) (($this->currentUser()['id'] ?? 0))]);
                    $sessionId = (int) $db->lastInsertId();
                    $link = $db->prepare('INSERT INTO tournage_session_items (tenant_id, session_id, task_id, disque_stockage, dossier_stockage) VALUES (:tenant, :session, :task, :disk, :folder)');
                    foreach ($safeTasks as $selected) {
                        $sid = (int) $selected['id'];
                        $itemDisk = trim((string) ($_POST['task_disk'][$sid] ?? '')) ?: $disk;
                        $itemFolder = trim((string) ($_POST['task_folder'][$sid] ?? '')) ?: $folder;
                        $link->execute(['tenant' => TenantGuard::tenantId(), 'session' => $sessionId, 'task' => $sid, 'disk' => $itemDisk, 'folder' => $itemFolder]);
                        $taskNotes = $this->extractTournageNotesData($selected['notes'] ?? '')['notes'];
                        $this->calendrierModel->saveTaskWorkflow($sid, ['statut' => 'Terminee', 'notes' => $this->composeTournageNotes($itemDisk, $itemFolder, $taskNotes), 'fichiers_livres' => (string) ($selected['fichiers_livres'] ?? '[]'), 'validation_decision' => (string) ($selected['validation_decision'] ?? 'En attente'), 'note_sur_10' => $selected['note_sur_10'] ?? null, 'validation_commentaire' => (string) ($selected['validation_commentaire'] ?? ''), 'publication_reseaux' => (string) ($selected['publication_reseaux'] ?? '[]')]);
                        if (!empty($selected['livrable_item_id'])) { $this->calendrierModel->syncDeliverableStatus((int) $selected['livrable_item_id']); PipelineService::syncContentStatusByDeliverable((int) $selected['livrable_item_id']); }
                        PipelineService::unlockChildren((int) $sid);
                    }
                    $db->commit();
                    $this->flash('success', 'Session de tournage confirmée pour ' . count($safeTasks) . ' contenu(s).');
                    $this->redirect('/calendrier/task/' . (int) $taskId);
                }
                if ((string) ($_POST['manager_action'] ?? '') === 'create_public_validation_link') {
                    if (($task['type_tache'] ?? '') !== 'Validation client') {
                        throw new RuntimeException('La generation de lien public est reservee a la validation client.');
                    }

                    $canGenerateFromTask = $canManageTaskActions || $this->can('calendar.view') || $this->isClienteleUser();
                    if (!$canGenerateFromTask) {
                        throw new RuntimeException('Vous n avez pas la permission de generer un lien public.');
                    }

                    $planId = (int) ($task['plan_mensuel_id'] ?? 0);
                    if ($planId <= 0) {
                        throw new RuntimeException('Plan mensuel introuvable pour cette tache.');
                    }

                    $deliverableIds = array_values(array_filter(array_map('intval', (array) ($_POST['deliverable_ids'] ?? []))));
                    if (empty($deliverableIds) && !empty($task['livrable_item_id'])) {
                        $deliverableIds = [(int) $task['livrable_item_id']];
                    }
                    $expiryDays = (int) ($_POST['expiry_days'] ?? 45);
                    $token = $this->calendrierModel->createPublicValidationLink($planId, (int) (($this->currentUser()['id'] ?? 0)), $deliverableIds, $expiryDays);
                    $url = route_url('/public-validation/index/' . $token);
                    $this->flash('success', 'Lien public genere: ' . $url);
                    header('Location: ' . route_url('/calendrier/task/' . (int) $taskId));
                    exit;
                }

                if ((string) ($_POST['manager_action'] ?? '') === 'reassign_task') {
                    if (!$canManageTaskActions) {
                        throw new RuntimeException('Vous n avez pas la permission de reattribuer cette tache.');
                    }

                    $newAuthorId = (int) ($_POST['auteur_id'] ?? 0);
                    $options = $this->getTaskReassignmentOptions($task);
                    if ($newAuthorId <= 0 || !isset($options[(string) $newAuthorId])) {
                        throw new RuntimeException('Selectionnez un responsable valide pour cette reattribution.');
                    }

                    $this->calendrierModel->reassignTask((int) $taskId, $newAuthorId);
                    $this->flash('success', 'Responsable de la tache mis a jour.');
                    header('Location: ' . route_url('/calendrier/task/' . (int) $taskId));
                    exit;
                }

                if ($this->requestExceededPostMaxSize()) {
                    throw new RuntimeException('Le fichier selectionne depasse la taille maximale acceptee par le serveur (' . $this->getPhpUploadLimitLabel() . '). Augmente upload_max_filesize et post_max_size dans PHP/XAMPP pour charger ce fichier.');
                }

                if (in_array((string) ($task['type_tache'] ?? ''), ['Brief', 'Script'], true) && !empty($task['livrable_item_id'])) {
                    if ((string) ($_POST['manager_action'] ?? '') === 'invalidate_brief') {
                        if (!$this->canManagerInvalidateContent($this->currentUser())) {
                            throw new RuntimeException('Seul un manager peut invalider le brief.');
                        }

                        $this->calendrierModel->invalidateTaskById((int) $taskId);
                        $this->calendrierModel->syncDeliverableStatus((int) $task['livrable_item_id']);
                        PipelineService::syncContentStatusByDeliverable((int) $task['livrable_item_id']);
                        $this->flash('success', 'Brief marque comme non valide.');
                        header('Location: ' . $returnTo);
                        exit;
                    }

                    $deliverable = $task['deliverable'] ?? $this->calendrierModel->getDeliverableWorkspace((int) $task['livrable_item_id'], $this->currentUser());
                    if (!$deliverable) {
                        throw new RuntimeException('Livrable introuvable pour cette tache.');
                    }

                    [$briefPayload, $deliverablePayload, $taskPayload] = $this->buildDeliverablePayload($deliverable, ($task['type_tache'] ?? '') === 'Script');
                    $isManager = $this->canManageBoardActions($this->currentUser());
                    $requiresBriefApproval = ValidationPolicy::briefRequires(Database::getConnection(), (int) $task['projet_id'], (int) $deliverable['id']);
                    if (($briefPayload['statut'] ?? '') === 'Valide' && !$isManager && $requiresBriefApproval) {
                        $briefPayload['statut'] = 'En attente de validation';
                        if ($taskPayload) {
                            $taskPayload['update']['statut'] = 'En cours';
                            $taskPayload['update']['validation_decision'] = 'En attente';
                        }
                    } elseif (($briefPayload['statut'] ?? '') === 'Valide' && $taskPayload) {
                        $taskPayload['update']['validation_decision'] = $isManager ? 'Valide' : 'Non requis';
                        $taskPayload['update']['validation_commentaire'] = $isManager ? 'Brief validé par un manager.' : 'Validation du brief non requise selon la règle du projet.';
                    }
                    $this->calendrierModel->saveDeliverableBrief((int) $deliverable['id'], $briefPayload, $deliverablePayload);
                    (new SocialPublishingModel())->syncPendingCaptionForContent((int) ($briefPayload['contenu_id'] ?? 0), EditorialDescription::plain($briefPayload['description_publication']));
                    if ($taskPayload !== null) {
                        $this->calendrierModel->saveTaskWorkflow((int) $taskPayload['id'], $taskPayload['update']);
                        if ($isManager && ($briefPayload['statut'] ?? '') === 'Valide') $this->calendrierModel->recordInternalValidationDecision((int) $taskPayload['id'], 'Valide', 'Brief validé par un manager.');
                        if ($taskPayload['update']['statut'] === 'Terminee') {
                            PipelineService::unlockChildrenIfParentCompleted((int) $taskPayload['id']);
                        }
                    }
                    $this->calendrierModel->syncDeliverableStatus((int) $deliverable['id']);
                    PipelineService::syncContentStatusByDeliverable((int) $deliverable['id']);
                } else {
                    $publicationAction = ($task['type_tache'] ?? '') === 'Publication'
                        ? trim((string) ($_POST['publication_action'] ?? ''))
                        : '';
                    if ($publicationAction !== '' && !$isInlineAutosave) {
                        $this->calendrierModel->setTaskStatus((int) $taskId, 'En cours');
                        $this->executeTaskPublicationAction($task, $publicationAction);
                        $_POST['statut'] = $publicationAction === 'now' ? 'Terminee' : 'En cours';
                    } elseif (($task['type_tache'] ?? '') === 'Publication' && !$isInlineAutosave) {
                        $_POST['statut'] = ($task['statut'] ?? '') === 'Terminee' ? 'Terminee' : 'En cours';
                    }
                    $payload = $this->buildTaskPayload($task);

                    if (($task['type_tache'] ?? '') === 'Publication' && !empty($task['livrable_item_id'])) {
                        $plannedDate = trim((string) ($_POST['date_prevue'] ?? ''));
                        if ($plannedDate !== '') {
                            if (!$canManageTaskActions) {
                                throw new RuntimeException('Seuls Admin, CC et responsables d equipe peuvent modifier la date planifiee.');
                            }
                            $this->calendrierModel->moveDeliverablePublicationDate((int) $task['livrable_item_id'], $plannedDate);
                        }

                        $publicationPayload = $this->buildPublicationEntryPayload($task, $payload);
                        if ($publicationPayload !== null) {
                            $this->calendrierModel->savePublicationEntry((int) $taskId, $publicationPayload['payload'], $publicationPayload['id']);
                        }
                    }

                    if (($task['type_tache'] ?? '') === 'Collecte KPI' && !empty($task['livrable_item_id'])) {
                        $resultPayloads = $this->buildContentResultPayloads();
                        foreach ($resultPayloads as $resultPayload) {
                            $this->calendrierModel->createContentResultEntry((int) $taskId, $resultPayload);
                        }
                    }

                    $this->calendrierModel->saveTaskWorkflow((int) $taskId, $payload);
                    if (in_array((string) ($task['type_tache'] ?? ''), ['Validation interne', 'Validation client'], true)
                        && in_array((string) ($payload['validation_decision'] ?? ''), ['Valide', 'Non valide'], true)) {
                        $this->calendrierModel->recordInternalValidationDecision((int) $taskId, (string) $payload['validation_decision'], (string) ($payload['validation_commentaire'] ?? ''));
                        if (($task['type_tache'] ?? '') === 'Validation interne' && $payload['validation_decision'] === 'Valide') {
                            try { (new ValidationClientDigestService())->scheduleForTask((int) $taskId); }
                            catch (Throwable $digestException) { error_log('[validation-client-digest] task=' . (int) $taskId . ' ' . $digestException->getMessage()); }
                        }
                    }
                    if (in_array((string) ($task['type_tache'] ?? ''), ['Validation interne', 'Validation client'], true)
                        && ($payload['validation_decision'] ?? '') === 'Non valide'
                        && !empty($task['livrable_item_id'])) {
                        $this->calendrierModel->markCreativeTaskAsInvalidForDeliverable((int) $task['livrable_item_id']);
                    }
                    if (!empty($task['livrable_item_id'])) {
                        $this->calendrierModel->syncDeliverableStatus((int) $task['livrable_item_id']);
                        PipelineService::syncContentStatusByDeliverable((int) $task['livrable_item_id']);
                    }
                    if ($payload['statut'] === 'Terminee') {
                        PipelineService::unlockChildren((int) $taskId);
                    }
                }

                if (($task['type_tache'] ?? '') === 'Calendrier' && !empty($task['plan_mensuel_id'])) {
                    PipelineService::syncContentReadinessForPlan((int) $task['plan_mensuel_id']);
                }
                $this->flash('success', 'Tache mise a jour.');
                if ($isInlineAutosave) {
                    $this->respondJson(['ok' => true, 'autosaved' => true, 'message' => 'Brouillon enregistre.', 'at' => date('H:i:s')]);
                }
                if ($isAjaxUpload) {
                    $this->respondJson(['ok' => true, 'message' => 'Fichiers envoyés et tâche mise à jour.', 'redirect' => route_url('/calendrier/task/' . (int) $taskId)]);
                }
                header('Location: ' . $returnTo);
                exit;
            } catch (Throwable $exception) {
                if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                $fieldErrors = [];
                if ($exception instanceof CalendrierValidationException) {
                    $fieldErrors = $exception->getFieldErrors();
                }
                if ($isInlineAutosave) {
                    $this->respondJson(['ok' => false, 'message' => $exception->getMessage(), 'errors' => $fieldErrors], 422);
                }
                if ($isAjaxUpload) {
                    $this->respondJson(['ok' => false, 'message' => $exception->getMessage(), 'errors' => $fieldErrors], 422);
                }
                $this->flash('error', $exception->getMessage());
                $task = array_merge($task, $_POST);
                $this->assertWorkspaceCapability($task,$this->capabilityForTask($task),$this->isPost()||isset($_GET['remove_brief_file'])||isset($_GET['remove_file']));
        $task = $this->hydrateTournageTaskFields($task);
                $inlineErrors = $fieldErrors;
            }
        }

        $navigation = $this->calendrierModel->getSiblingTaskNavigation((int) $taskId, (string) ($task['type_tache'] ?? ''), (int) ($task['plan_mensuel_id'] ?? 0), $this->currentUser());
        $previousTaskUrl = !empty($navigation['previous']) ? route_url('/calendrier/task/' . (int) $navigation['previous']) : null;
        $nextTaskUrl = !empty($navigation['next']) ? route_url('/calendrier/task/' . (int) $navigation['next']) : null;
        $selectedSocialAccountPreview = [];
        $publicationConnections = [];
        if ((string) ($task['type_tache'] ?? '') === 'Publication') {
            try {
                $selectedSocialAccountPreview = $this->calendrierModel->getClientSocialAccountPreview(
                    (int) ($task['client_id'] ?? 0),
                    (string) ($_POST['canal'] ?? $task['latest_publication']['canal'] ?? $task['reseau_cible'] ?? $task['canal_principal'] ?? '')
                );
            } catch (Throwable $exception) {
                // Une connexion sociale ancienne ou incomplète ne doit jamais bloquer
                // l'ouverture de la tâche Publication. L'utilisateur garde l'option manuelle.
                $selectedSocialAccountPreview = [];
            }
            try {
                $publicationConnections = (new SocialPublishingModel())->publishableConnectionsForProject(
                    (int) ($task['client_id'] ?? 0),
                    (int) ($task['projet_id'] ?? 0)
                );
            } catch (Throwable $exception) {
                $publicationConnections = [];
            }
        }
        $canReassignTask = $canManageTaskActions;
        $reassignmentOptions = $canReassignTask ? $this->getTaskReassignmentOptions($task) : [];
        $canGeneratePublicValidationLink = ($task['type_tache'] ?? '') === 'Validation client'
            && ($canManageTaskActions || $this->can('calendar.view') || $this->isClienteleUser());
        $taskPublicValidationLinks = [];
        $taskReadyDeliverablesForPublicValidation = [];
        $clientValidationOpinions = [];
        if (($task['type_tache'] ?? '') === 'Validation client' && !empty($task['livrable_item_id'])) {
            $opinionStmt = Database::getConnection()->prepare('SELECT o.reviewer_name,o.reviewer_email,o.decision,o.score,o.comment,o.created_at,c.entreprise AS client_name FROM public_validation_opinions o JOIN client_contacts cc ON cc.id=o.contact_id JOIN clients c ON c.id=o.client_id WHERE o.tenant_id=:tenant AND o.task_id=:task AND cc.tenant_id=:contact_tenant AND c.tenant_id=:client_tenant ORDER BY o.created_at DESC,o.id DESC');
            $opinionStmt->execute(['tenant'=>TenantGuard::tenantId(),'task'=>(int)$taskId,'contact_tenant'=>TenantGuard::tenantId(),'client_tenant'=>TenantGuard::tenantId()]);
            $clientValidationOpinions = $opinionStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($canGeneratePublicValidationLink && !empty($task['plan_mensuel_id'])) {
            $taskReadyDeliverablesForPublicValidation = $this->calendrierModel->getReadyDeliverablesForClientValidation((int) $task['plan_mensuel_id']);
            $taskPublicValidationLinks = $this->calendrierModel->getPublicValidationLinksByPlan((int) $task['plan_mensuel_id']);
        }
        $requireSecondMontageVideo = $this->isSecondMontageVideoRequired((int) ($task['projet_id'] ?? 0));
        $filmingCandidates = [];
        $filmingSession = null;
        if (($task['type_tache'] ?? '') === 'Tournage' && !empty($task['plan_mensuel_id'])) {
            $candidateStmt = Database::getConnection()->prepare("SELECT id FROM taches_pipeline WHERE plan_mensuel_id = :plan AND type_tache = 'Tournage' AND statut IN ('A faire','En cours') ORDER BY deadline, id");
            $candidateStmt->execute(['plan' => (int) $task['plan_mensuel_id']]);
            foreach ($candidateStmt->fetchAll(PDO::FETCH_COLUMN) as $candidateId) {
                $candidate = $this->calendrierModel->getTaskWorkspace((int) $candidateId, $this->currentUser());
                if ($candidate && (int) ($candidate['projet_id'] ?? 0) === (int) $task['projet_id']) $filmingCandidates[] = $candidate;
            }
            try {
                $sessionStmt = Database::getConnection()->prepare('SELECT s.*, i.disque_stockage AS contenu_disque, i.dossier_stockage AS contenu_dossier FROM tournage_session_items i JOIN tournage_sessions s ON s.id = i.session_id WHERE i.task_id = :task AND i.tenant_id = :tenant_item AND s.tenant_id = :tenant_session AND s.statut = \'Confirme\' ORDER BY s.id DESC LIMIT 1');
                $sessionStmt->execute(['task' => (int) $taskId, 'tenant_item' => TenantGuard::tenantId(), 'tenant_session' => TenantGuard::tenantId()]);
                $filmingSession = $sessionStmt->fetch(PDO::FETCH_ASSOC) ?: null;
                if ($filmingSession) {
                    $itemsStmt = Database::getConnection()->prepare('SELECT i.task_id, i.disque_stockage, i.dossier_stockage, t.titre FROM tournage_session_items i JOIN taches_pipeline t ON t.id = i.task_id WHERE i.session_id = :session AND i.tenant_id = :tenant ORDER BY i.id');
                    $itemsStmt->execute(['session' => (int) $filmingSession['id'], 'tenant' => TenantGuard::tenantId()]);
                    $filmingSession['items'] = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
                }
            } catch (Throwable $ignored) { $filmingSession = null; }
        }
        $kpiNetworkConfig = $this->getKpiNetworkConfig();

        $this->render('calendrier/task', [
            'pageTitle' => (string) (($task['livrable_titre'] ?? '') ?: ($task['titre'] ?? 'Tâche')),
            'task' => $task,
            'returnTo' => $returnTo,
            'canViewFutureContentInfo' => $this->canViewFutureContentInfo($this->currentUser()),
            'phpUploadLimitLabel' => $this->getPhpUploadLimitLabel(),
            'canManagerInvalidate' => $this->canManagerInvalidateContent($this->currentUser()),
            'previousTaskUrl' => $previousTaskUrl,
            'nextTaskUrl' => $nextTaskUrl,
            'selectedSocialAccountPreview' => $selectedSocialAccountPreview,
            'publicationConnections' => $publicationConnections,
            'canReassignTask' => $canReassignTask,
            'canManageTaskPlanningDate' => $canManageTaskActions,
            'reassignmentOptions' => $reassignmentOptions,
            'inlineErrors' => $inlineErrors,
            'canGeneratePublicValidationLink' => $canGeneratePublicValidationLink,
            'taskPublicValidationLinks' => $taskPublicValidationLinks,
            'taskReadyDeliverablesForPublicValidation' => $taskReadyDeliverablesForPublicValidation,
            'clientValidationOpinions' => $clientValidationOpinions,
            'requireSecondMontageVideo' => $requireSecondMontageVideo,
            'filmingCandidates' => $filmingCandidates,
            'filmingSession' => $filmingSession,
            'canImportEditorial' => $this->canManageContentSetup($this->currentUser()),
            'kpiNetworkConfig' => $kpiNetworkConfig,
        ]);
    }

    public function brief($deliverableId) {
        $deliverable = $this->calendrierModel->getDeliverableWorkspace($deliverableId, $this->currentUser());
        if (!$deliverable) {
            $this->flash('error', 'Livrable introuvable ou non accessible.');
            $this->redirect('/calendrier');
        }

        $taskId = $this->resolveDeliverableTaskId($deliverable, 'Brief');
        if ($taskId === null && ($deliverable['type_livrable'] ?? '') === 'Video') {
            $taskId = $this->resolveDeliverableTaskId($deliverable, 'Script');
        }

        $this->flash('success', 'Le brief se gere maintenant depuis la tache du pipeline.');
        $this->redirectToTaskWorkspace($taskId, (int) ($deliverable['projet_id'] ?? 0));
    }

    public function script($deliverableId) {
        $deliverable = $this->calendrierModel->getDeliverableWorkspace($deliverableId, $this->currentUser());
        if (!$deliverable) {
            $this->flash('error', 'Livrable introuvable ou non accessible.');
            $this->redirect('/calendrier');
        }

        $taskId = $this->resolveDeliverableTaskId($deliverable, 'Script');
        if ($taskId === null && ($deliverable['type_livrable'] ?? '') !== 'Video') {
            $taskId = $this->resolveDeliverableTaskId($deliverable, 'Brief');
        }

        $this->flash('success', 'Le script se gere maintenant depuis la tache du pipeline.');
        $this->redirectToTaskWorkspace($taskId, (int) ($deliverable['projet_id'] ?? 0));
    }

    public function livrable($deliverableId) {
        $deliverable = $this->calendrierModel->getDeliverableWorkspace($deliverableId, $this->currentUser());
        if (!$deliverable) {
            $this->flash('error', 'Livrable introuvable ou non accessible.');
            $this->redirect('/calendrier');
        }
        $stage = trim((string) ($_GET['stage'] ?? ''));
        $resolvedStage = $stage !== '' ? $stage : (($deliverable['type_livrable'] ?? '') === 'Video' ? 'Montage' : 'Production');
        $taskId = $this->resolveDeliverableTaskId($deliverable, $resolvedStage);

        $this->flash('success', 'Le livrable se gere maintenant depuis la tache du pipeline.');
        $this->redirectToTaskWorkspace($taskId, (int) ($deliverable['projet_id'] ?? 0));
    }

    public function publication($taskId) {
        $this->flash('success', 'La publication se gere maintenant depuis la tache du pipeline.');
        $this->redirect('/calendrier/task/' . (int) $taskId);
    }

    private function resolveCalendarReturn($projectId, $periodMonth = null) {
        $url = route_url('/calendrier/projet/' . $projectId);
        if (!empty($periodMonth)) {
            $url .= '?month=' . urlencode((string) $periodMonth);
        }
        return $url;
    }

    private function guardClienteleTaskAccess(array $task) {
        if (!$this->isClienteleUser()) {
            return;
        }

        if (!$this->isPost() && !isset($_GET['remove_file'])) {
            return;
        }

        if ((string) ($_POST['manager_action'] ?? '') === 'invalidate_brief' && $this->canManagerInvalidateContent($this->currentUser())) {
            return;
        }

        if (in_array((string) ($task['type_tache'] ?? ''), ['Validation client', 'Livraison'], true)) {
            return;
        }

        $this->flash('error', 'Le role clientele peut modifier uniquement les taches de validation client et de livraison.');
        $this->redirect($this->resolveCalendarReturn($task['projet_id'], $task['periode_mois'] ?? null));
    }

    private function isClienteleUser() {
        return UserRoles::hasRole($this->currentUser(), 'Clientele');
    }

    private function canManageContentSetup(array $user = null) {
        return UserRoles::hasAnyRole($user, ['Admin', 'CC', 'CM']);
    }

    private function canManagerInvalidateContent(array $user = null) {
        return UserRoles::hasAnyRole($user, ['Admin', 'Clientele']);
    }

    private function canViewFutureContentInfo(array $user = null) {
        return UserRoles::hasAnyRole($user, ['Admin', 'CC', 'Clientele']);
    }
    private function isSecondMontageVideoRequired(int $projectId): bool {
        if ($projectId <= 0) return false;
        $policy = ValidationPolicy::project($projectId, TenantGuard::tenantId());
        return ($policy['video_export_mode'] ?? 'single_sound') === 'with_and_without_sound';
    }

    private function getTaskReassignmentOptions(array $task) {
        $roles = $this->getReassignmentRolesForTaskType((string) ($task['type_tache'] ?? ''));
        return (new SettingsModel())->getUserOptionsByRoles($roles);
    }

    private function getReassignmentRolesForTaskType($taskType) {
        $taskType = trim((string) $taskType);
        if (in_array($taskType, ['Brief', 'Script', 'Production'], true)) {
            return ['Admin', 'CC', 'Createur', 'Designer'];
        }
        if (in_array($taskType, ['Tournage', 'Montage'], true)) {
            return ['Admin', 'CC', 'Cadreur', 'Videaste'];
        }
        if (in_array($taskType, ['Validation client', 'Livraison'], true)) {
            return ['Admin', 'CC', 'Clientele'];
        }
        if ($taskType === 'Validation interne') {
            return ['Admin', 'CC'];
        }
        if (in_array($taskType, ['Publication', 'Interactions', 'Collecte KPI'], true)) {
            return ['Admin', 'CC', 'CM'];
        }

        return ['Admin', 'CC', 'Createur', 'Designer', 'Cadreur', 'Videaste', 'CM', 'Clientele'];
    }

    private function resolveDeliverableTaskId(array $deliverable, $taskType) {
        $taskMap = $deliverable['taskMap'] ?? [];
        $task = $taskMap[$taskType] ?? null;
        return !empty($task['id']) ? (int) $task['id'] : null;
    }

    private function redirectToTaskWorkspace($taskId, $projectId = 0) {
        if ((int) $taskId > 0) {
            $this->redirect('/calendrier/task/' . (int) $taskId);
        }

        if ((int) $projectId > 0) {
            $this->redirect('/calendrier/projet/' . (int) $projectId);
        }

        $this->redirect('/calendrier');
    }

    private function editorialFileFields(): array {
        return [
            'contenu' => ['sujet', 'message', 'objectif_publication', 'cible_libre', 'tpack_target',
                'tpack_objective', 'tpack_problem', 'tpack_product', 'tpack_format', 'tpack_cta', 'tpack_platform', 'tpack_hook'],
            'brief' => ['titre_brief', 'details_message', 'informations_complementaires', 'cta',
                'recommandation_design', 'description_publication', 'format', 'hook_video', 'plan_script', 'texte_script', 'instructions_visuelles', 'pages_carrousel'],
            'mois' => ['temps_forts_mois', 'contexte_mois', 'objectif_mois'],
        ];
    }

    private function transferEditorialFile(array $workspace, array $user, array $selectedPlans = []): void {
        $db = Database::getConnection();
        $fields = $this->editorialFileFields();
        $planId = (int) $workspace['plan_mensuel_id'];
        if (!$selectedPlans) {
            $planStmt = $db->prepare('SELECT id, periode_mois, contexte_mois, objectif_mois, temps_forts_mois FROM plans_mensuels WHERE id = :id');
            $planStmt->execute(['id' => $planId]);
            $selectedPlans = $planStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        if (!$this->isPost()) {
            $mode = $_GET['editorial_file'];
            if (!in_array($mode, ['modele', 'export'], true)) {
                throw new RuntimeException('Téléchargement inconnu.');
            }
            $rows = [];
            $hasTpackData = false;
            foreach ($selectedPlans as $planRow) {
                $selectedPlanId = (int) ($planRow['id'] ?? $planRow['plan_mensuel_id'] ?? 0);
                $monthlyContextWritten = false;
                $stmt = $db->prepare('SELECT id FROM livrable_items WHERE plan_mensuel_id = ? ORDER BY id');
                $stmt->execute([$selectedPlanId]);
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
                    $isContentManager = $this->canManageContentSetup($user);
                    $item = $isContentManager
                        ? $this->calendrierModel->getEditorialImportWorkspace($id)
                        : $this->calendrierModel->getContentWorkspace($id, $user);
                    if (!$item) continue;
                    $taskType = $item['type_livrable'] === 'Video' ? 'Script' : 'Brief';
                    $task = $item['taskMap'][$taskType] ?? null;
                    if (!$isContentManager && (!$task || !$this->calendrierModel->getTaskWorkspace((int)$task['id'], $user))) continue;
                    foreach ($fields['contenu'] as $key) {
                        if (strpos($key, 'tpack_') === 0
                            && trim((string) ($item['contenu_' . $key] ?? $item[$key] ?? '')) !== '') {
                            $hasTpackData = true;
                        }
                    }
                    $row = [
                        'plan_id' => $selectedPlanId, 'livrable_id' => (int) $id,
                        'titre' => $item['titre'], 'client' => $item['client_nom'] ?? '',
                        'secteur' => $item['client_secteur'] ?? '',
                        'projet' => $item['projet_nom'] ?? '', 'campagne' => $item['campagne_nom'] ?? '',
                        'canal' => $item['canal_principal'] ?? '',
                        '_carousel_enabled' => strcasecmp((string) ($item['sous_type'] ?? ''), 'Carrousel') === 0,
                        '_carousel_count' => max(1, (int) ($item['brief']['nombre_pages_carrousel'] ?? $item['nombre_pages'] ?? 1)),
                    ];
                    foreach ($fields as $section => $keys) {
                        foreach ($keys as $key) {
                            if ($section === 'brief') $value = $item['brief'][$key] ?? '';
                            elseif ($section === 'mois') $value = $monthlyContextWritten ? '' : ($planRow[$key] ?? $item[$key] ?? '');
                            else $value = $item['contenu_' . $key] ?? $item[$key] ?? '';
                            if ($section === 'mois' && !$monthlyContextWritten && $key === 'temps_forts_mois' && $mode === 'modele') {
                                $existing = trim((string) $value);
                                $suggestions = array_values(array_filter(TogoleseEditorialCalendar::suggestions(
                                    substr((string) ($item['periode_mois'] ?? ''), 0, 7)
                                ), static function ($suggestion) use ($existing) {
                                    return $existing === '' || stripos($existing, $suggestion) === false;
                                }));
                                $value = $existing === '' ? implode("\n", $suggestions)
                                    : ($suggestions ? $existing . "\n\nSuggestions à vérifier :\n" . implode("\n", $suggestions) : $existing);
                            }
                            $row[$section][$key] = $section === 'mois' ? (string) $value : ($mode === 'modele' ? null : (string) $value);
                        }
                    }
                    if (!empty($row['_carousel_enabled']) && empty($row['brief']['pages_carrousel'])) {
                        $row['brief']['pages_carrousel'] = array_map(static function ($index) { return ['index' => $index + 1, 'format' => '', 'titre' => '', 'details_message' => '', 'cta' => '', 'informations_complementaires' => '', 'recommandation_design' => '']; }, range(0, (int) $row['_carousel_count'] - 1));
                    }
                    $rows[] = $row;
                    $monthlyContextWritten = true;
                }
            }
            $format = $_GET['format'] ?? 'xlsx';
            if (!in_array($format, ['xlsx', 'csv'], true)) {
                throw new RuntimeException('Format de téléchargement inconnu.');
            }
            $downloadFields = $fields;
            if (!$hasTpackData) {
                $downloadFields['contenu'] = array_values(array_filter($downloadFields['contenu'], static function ($key) {
                    return strpos($key, 'tpack_') !== 0;
                }));
            }
            EditorialSpreadsheet::download($format, $planId, $rows, $downloadFields, $mode);
            exit;
        }

        if (!$this->canManageContentSetup($user)) {
            throw new RuntimeException('Accès refusé : seuls les rôles Admin, CC ou CM peuvent importer les fiches et les briefs.');
        }
        $action = $_POST['editorial_action'];
        if ($action === 'cancel') {
            unset($_SESSION['editorial_preview']);
            return;
        }
        if ($action === 'preview') {
            unset($_SESSION['editorial_preview']);
            $file = $_FILES['editorial_file'] ?? [];
            $format = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
            if (!in_array($format, ['xlsx', 'csv'], true) || ($file['error'] ?? null) !== UPLOAD_ERR_OK
                || $file['size'] > 2 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
                throw new RuntimeException('Sélectionnez un fichier Excel (.xlsx) ou CSV de 2 Mo maximum.');
            }
            $allowedPlanIds = array_map('intval', array_keys($workspace['plan_map'] ?? [$planId => (int) $workspace['projet_id']]));
            [$rows, $errors] = EditorialSpreadsheet::read($file['tmp_name'], $format, $planId, $fields, $allowedPlanIds);
            [$changes, $validationErrors, $warnings] = $this->editorialChanges($rows, $workspace, $user);
            $_SESSION['editorial_preview'] = [
                'token' => bin2hex(random_bytes(24)),
                'user' => (int) ($user['id'] ?? 0),
                'plan' => $planId,
                'project' => (int) $workspace['projet_id'],
                'plan_map' => $workspace['plan_map'] ?? [$planId => (int) $workspace['projet_id']],
                'expires' => time() + 1800,
                'changes' => $changes,
                'errors' => array_merge($errors, $validationErrors),
                'warnings' => $warnings,
            ];
            return;
        }
        $preview = $this->editorialPreview($workspace, $user);
        $token = $_POST['preview_token'] ?? null;
        if ($action !== 'confirm' || !$preview || !is_string($token) || !hash_equals($preview['token'], $token)
            || !$preview['changes']) {
            throw new RuntimeException('Préparez un aperçu valide avant de confirmer.');
        }
        $originalPost = $_POST;
        $db->beginTransaction();
        try {
            [$freshChanges, $validationErrors, $warnings] = $this->editorialChanges($preview['changes'], $workspace, $user);
            if ($warnings !== ($preview['warnings'] ?? []) || $freshChanges !== $preview['changes']) {
                unset($_SESSION['editorial_preview']);
                throw new RuntimeException('Les données ou les accès ont changé. Préparez un nouvel aperçu.');
            }
            $updatedMonthlyPlans = [];
            $partialErrorCount = count((array)($preview['errors'] ?? []));
            foreach ($freshChanges as $values) {
                $id = $values['livrable_id'];
                $item = $this->calendrierModel->getEditorialImportWorkspace($id);
                $planId = (int) ($values['plan_id'] ?? $item['plan_mensuel_id']);
                if (!empty($values['mois']) && !isset($updatedMonthlyPlans[$planId])) {
                    $monthly = [
                        'temps_forts_mois' => (string) ($item['temps_forts_mois'] ?? ''),
                        'contexte_mois' => (string) ($item['contexte_mois'] ?? ''),
                        'objectif_mois' => (string) ($item['objectif_mois'] ?? ''),
                    ];
                    $this->calendrierModel->updatePlanMonthlyContext($planId, array_replace($monthly, $values['mois']));
                    $updatedMonthlyPlans[$planId] = true;
                    $item = $this->calendrierModel->getEditorialImportWorkspace($id);
                }
                if ($values['contenu']) {
                    $_POST = $values['contenu'];
                    [$month, $content] = $this->buildContentWorkspacePayload($item);
                    $this->calendrierModel->saveContentWorkspace($id, $month, $content);
                    $item = $this->calendrierModel->getEditorialImportWorkspace($id);
                }
                if ($values['brief']) {
                    $isVideo = $item['type_livrable'] === 'Video';
                    $task = $item['taskMap'][$isVideo ? 'Script' : 'Brief'] ?? null;
                    $existing = $item['brief'] ?? [];
                    $_POST = array_replace($existing, $values['brief']);
                    $_POST['page_messages'] = array_column((array) ($existing['pages_carrousel'] ?? []), 'message');
                    [$brief, $deliverable, $taskPayload] = $this->buildDeliverablePayload($item, $isVideo);
                    $managerImport = $this->canManageBoardActions($user);
                    $requiresApproval = ValidationPolicy::briefRequires($db, (int) $item['projet_id'], (int) $id);
                    if ($managerImport || !$requiresApproval) {
                        $brief['statut'] = 'Valide';
                        if ($taskPayload) {
                            $taskPayload['update']['statut'] = 'Terminee';
                            $taskPayload['update']['validation_decision'] = $managerImport ? 'Valide' : 'Non requis';
                            $taskPayload['update']['validation_commentaire'] = $managerImport ? 'Brief validé lors de l’import par un manager.' : 'Validation du brief non requise selon la règle du projet.';
                        }
                    } else {
                        $brief['statut'] = 'En attente de validation';
                        if ($taskPayload) {
                            $taskPayload['update']['statut'] = 'En cours';
                            $taskPayload['update']['validation_decision'] = 'En attente';
                            $taskPayload['update']['validation_commentaire'] = '';
                        }
                    }
                    $this->calendrierModel->saveDeliverableBrief($id, $brief, $deliverable);
                    if ($taskPayload && $task) {
                        $this->calendrierModel->saveTaskWorkflow((int) $taskPayload['id'], $taskPayload['update']);
                        if ($managerImport) $this->calendrierModel->recordInternalValidationDecision((int) $taskPayload['id'], 'Valide', 'Brief validé lors de l’import par un manager.');
                        if ($taskPayload['update']['statut'] === 'Terminee') PipelineService::unlockChildrenIfParentCompleted((int) $taskPayload['id']);
                    }
                    if (array_key_exists('description_publication', $values['brief'])) {
                        (new SocialPublishingModel())->syncPendingCaptionForContent(
                            (int) ($brief['contenu_id'] ?? 0), EditorialDescription::plain($brief['description_publication'])
                        );
                    }
                }
                PipelineService::syncContentStatusByDeliverable($id);
            }
            foreach (array_unique(array_map(static function ($change) { return (int) ($change['plan_id'] ?? 0); }, $freshChanges)) as $planId) {
                if ($planId <= 0) continue;
                $calendar = $this->calendrierModel->syncPlanCalendarTaskStatus($planId);
                if (!empty($calendar['became_completed']) && !empty($calendar['id'])) {
                    PipelineService::unlockChildren((int) $calendar['id']);
                }
                PipelineService::syncContentReadinessForPlan($planId);
            }
            $db->commit();
            unset($_SESSION['editorial_preview']);
            $message = count($freshChanges) . ' livrable(s) mis à jour.';
            if ($partialErrorCount > 0) $message .= ' Import partiel : ' . $partialErrorCount . ' ligne(s) ou champ(s) ignoré(s), détaillés dans l’aperçu.';
            $this->flash('success', $message);
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($exception instanceof PDOException) {
                error_log($exception->getMessage());
                throw new RuntimeException('Import annulé. Vérifiez la longueur et le format des champs.');
            }
            throw $exception;
        } finally {
            $_POST = $originalPost;
        }
    }

    private function editorialPreview(array $workspace, array $user): ?array {
        $preview = $_SESSION['editorial_preview'] ?? null;
        $planMap = $workspace['plan_map'] ?? [(int) $workspace['plan_mensuel_id'] => (int) $workspace['projet_id']];
        $previewPlanMap = is_array($preview['plan_map'] ?? null) ? $preview['plan_map'] : [];
        ksort($planMap);
        ksort($previewPlanMap);
        if (!$preview || $preview['expires'] < time()
            || $preview['user'] !== (int) ($user['id'] ?? 0)
            || $preview['project'] !== (int) $workspace['projet_id']
            || $planMap !== $previewPlanMap) {
            return null;
        }
        return $preview;
    }

    private function editorialChanges(array $rows, array $workspace, array $user): array {
        $changes = [];
        $errors = [];
        $warnings = [];
        $monthlyValuesByPlan = [];
        foreach ($rows as $row) {
            $id = $row['livrable_id'];
            if (empty($row['contenu']) && empty($row['brief']) && empty($row['mois'])) {
                continue;
            }
            try {
                $item = $this->calendrierModel->getEditorialImportWorkspace($id);
            } catch (DomainException $exception) {
                $errors[] = "[Permissions] Livrable $id : " . $exception->getMessage();
                continue;
            }
            $rowPlanId = (int) ($row['plan_id'] ?? $workspace['plan_mensuel_id']);
            $planMap = (array) ($workspace['plan_map'] ?? []);
            $allowedProjectId = (int) ($planMap[$rowPlanId] ?? $workspace['projet_id']);
            if (!$item || (int) $item['plan_mensuel_id'] !== $rowPlanId
                || (int) $item['projet_id'] !== (int) $workspace['projet_id']
                || (!$planMap && $rowPlanId !== (int) $workspace['plan_mensuel_id'])
                || ($planMap && !array_key_exists($rowPlanId, $planMap))
                || $allowedProjectId !== (int) $item['projet_id']) {
                $errors[] = $item
                    ? "[Identifiant] Livrable $id hors du projet ou du calendrier sélectionné."
                    : "[Identifiant] Livrable $id introuvable.";
                continue;
            }
            if (!empty($row['brief'])) {
                $initializationIssue = $this->calendrierModel->getBriefInitializationPrerequisite((int) $id);
                if ($initializationIssue !== null) {
                    $errors[] = "[Prérequis] Livrable $id : $initializationIssue";
                    unset($row['brief']);
                }
            }
            if (!empty($row['brief'])) {
                $type = $item['type_livrable'] === 'Video' ? 'Script' : 'Brief';
                if (isset($row['brief']['pages_carrousel']) && strcasecmp((string) ($item['sous_type'] ?? ''), 'Carrousel') !== 0) {
                    $errors[] = "[Donnée] Livrable $id : les pages carrousel sont ignorées car ce livrable n’est pas un carrousel.";
                    unset($row['brief']['pages_carrousel']);
                }
                $task = $item['taskMap'][$type] ?? null;
                if (!$task) {
                    $warnings[] = "[Prérequis workflow] Livrable $id : le brief/script sera enregistré, mais aucune tâche $type n’existe; le statut de la tâche pipeline ne sera pas modifié.";
                }
            }
            $change = ['plan_id' => (int) $item['plan_mensuel_id'], 'livrable_id' => $id, 'titre' => $item['titre'], 'contenu' => [], 'brief' => [], 'mois' => [], 'avant' => []];
            foreach (['contenu', 'brief', 'mois'] as $section) {
                foreach ($row[$section] as $key => $value) {
                    if ($section === 'brief') $current = $item['brief'][$key] ?? '';
                    elseif ($section === 'mois') $current = $item[$key] ?? '';
                    else $current = $item['contenu_' . $key] ?? $item[$key] ?? '';
                    if ($key === 'pages_carrousel') {
                        if (!is_array($value)) { $errors[] = "Livrable $id : les pages du carrousel doivent être une liste."; continue; }
                        $value = array_values($value);
                        $current = is_array($current) ? array_values($current) : [];
                        if (count($value) > 100) { $errors[] = "Livrable $id : un carrousel ne peut dépasser 100 pages."; continue; }
                        foreach ($value as $pageIndex => &$page) {
                            if (!is_array($page)) { $errors[] = "Livrable $id : données invalides à la page " . ($pageIndex + 1) . '.'; continue 2; }
                            foreach (['titre', 'format', 'cta', 'details_message', 'informations_complementaires', 'recommandation_design'] as $pageField) {
                                $page[$pageField] = trim((string) ($page[$pageField] ?? ''));
                                if (mb_strlen($page[$pageField]) > 10000) { $errors[] = "Livrable $id, page " . ($pageIndex + 1) . " : champ trop long ($pageField)."; continue 3; }
                            }
                        }
                        unset($page);
                        if (json_encode($current, JSON_UNESCAPED_UNICODE) !== json_encode($value, JSON_UNESCAPED_UNICODE)) {
                            $change[$section][$key] = $value;
                            $change['avant'][$section][$key] = $current;
                        }
                        continue;
                    }
                    if ($key !== 'description_publication') {
                        $value = trim($value);
                    }
                    if ($section === 'mois') {
                        $planId = (int) $item['plan_mensuel_id'];
                        if (isset($monthlyValuesByPlan[$planId][$key]) && $monthlyValuesByPlan[$planId][$key] !== $value) {
                            $errors[] = "[Donnée] Calendrier $planId : les valeurs du mois diffèrent entre plusieurs lignes ($key).";
                            continue;
                        } else {
                            $monthlyValuesByPlan[$planId][$key] = $value;
                        }
                    }
                    $limit = [
                        'titre_brief' => 190, 'cta' => 190, 'hook_video' => 255,
                        'tpack_target' => 180, 'tpack_objective' => 180, 'tpack_product' => 180,
                        'tpack_format' => 180, 'tpack_problem' => 255, 'tpack_cta' => 255,
                        'tpack_hook' => 255, 'tpack_platform' => 120,
                    ][$key] ?? null;
                    if ($limit !== null && mb_strlen($value) > $limit) {
                        $errors[] = "[Donnée] Livrable $id, $key : $limit caractères maximum; ce champ n’est pas importé.";
                        continue;
                    }
                    if ((string) $current !== $value) {
                        $change[$section][$key] = $value;
                        $change['avant'][$section][$key] = (string) $current;
                    }
                }
            }
            if ($change['contenu'] || $change['brief'] || $change['mois']) {
                $changes[] = $change;
            }
        }
        return [$changes, $errors, array_values(array_unique($warnings))];
    }

    private function buildContentWorkspacePayload(array $workspace) {
        $monthlyPayload = [
            'contexte_mois' => trim((string) ($_POST['contexte_mois'] ?? $workspace['contexte_mois'] ?? '')),
            'objectif_mois' => trim((string) ($_POST['objectif_mois'] ?? $workspace['objectif_mois'] ?? '')),
            'temps_forts_mois' => trim((string) ($_POST['temps_forts_mois'] ?? $workspace['temps_forts_mois'] ?? ''))
        ];

        $personaId = (int) ($_POST['persona_id'] ?? $workspace['persona_id'] ?? 0);
        $contentPayload = [
            'campagne_id' => !empty($workspace['campagne_id']) ? (int) $workspace['campagne_id'] : null,
            'persona_id' => $personaId > 0 ? $personaId : null,
            'sous_type' => trim((string) ($_POST['sous_type'] ?? $workspace['sous_type'] ?? '')),
            'nombre_pages_carrousel' => max(1, (int) ($_POST['nombre_pages_carrousel'] ?? $workspace['nombre_pages'] ?? 1)),
            'date_prevue' => trim((string) ($_POST['date_prevue'] ?? $workspace['date_prevue'] ?? '')),
            'sujet' => trim((string) ($_POST['sujet'] ?? $workspace['contenu_sujet'] ?? $workspace['titre'] ?? '')),
            'message' => trim((string) ($_POST['message'] ?? $workspace['contenu_message'] ?? '')),
            'objectif_publication' => trim((string) ($_POST['objectif_publication'] ?? $workspace['objectif_publication'] ?? '')),
            'cible_libre' => trim((string) ($_POST['cible_libre'] ?? $workspace['cible_libre'] ?? '')),
            'reseau_cible' => trim((string) ($_POST['reseau_cible'] ?? $workspace['reseau_cible'] ?? $workspace['canal'] ?? $workspace['canal_principal'] ?? '')),
            'responsable' => trim((string) ($_POST['responsable'] ?? $workspace['contenu_responsable'] ?? '')),
            'composition_method' => 'TPACK',
            'tpack_target' => trim((string) ($_POST['tpack_target'] ?? $workspace['tpack_target'] ?? '')),
            'tpack_objective' => trim((string) ($_POST['tpack_objective'] ?? $workspace['tpack_objective'] ?? '')),
            'tpack_problem' => trim((string) ($_POST['tpack_problem'] ?? $workspace['tpack_problem'] ?? '')),
            'tpack_product' => trim((string) ($_POST['tpack_product'] ?? $workspace['tpack_product'] ?? '')),
            'tpack_format' => trim((string) ($_POST['tpack_format'] ?? $workspace['tpack_format'] ?? '')),
            'tpack_cta' => trim((string) ($_POST['tpack_cta'] ?? $workspace['tpack_cta'] ?? '')),
            'tpack_platform' => trim((string) ($_POST['tpack_platform'] ?? $workspace['tpack_platform'] ?? '')),
            'tpack_hook' => trim((string) ($_POST['tpack_hook'] ?? $workspace['tpack_hook'] ?? '')),
            'tpack_priority' => trim((string) ($_POST['tpack_priority'] ?? $workspace['tpack_priority'] ?? 'Moyenne')),
            'tpack_status' => trim((string) ($_POST['tpack_status'] ?? $workspace['tpack_status'] ?? 'A discuter')),
            'tpack_generated_brief' => trim((string) ($_POST['tpack_generated_brief'] ?? $workspace['tpack_generated_brief'] ?? ''))
        ];

        return [$monthlyPayload, $contentPayload];
    }

    private function buildTaskPayload(array $task) {
        $status = trim((string) ($_POST['statut'] ?? $task['statut'] ?? 'A faire'));
        $notes = trim((string) ($_POST['notes'] ?? $task['notes'] ?? ''));
        $validationDecision = trim((string) ($_POST['validation_decision'] ?? $task['validation_decision'] ?? 'En attente'));
        $rawScore = trim((string) ($_POST['note_sur_10'] ?? $task['note_sur_10'] ?? ''));
        $score = null;
        if ($rawScore !== '') {
            $score = (int) $rawScore;
            if ($score < 0 || $score > 10) {
                throw $this->taskValidationError('La note doit etre comprise entre 0 et 10.', ['note_sur_10' => 'Entrez une note entre 0 et 10.']);
            }
        }
        $validationComment = trim((string) ($_POST['validation_commentaire'] ?? $task['validation_commentaire'] ?? ''));
        $networks = array_values(array_filter((array) ($_POST['publication_reseaux'] ?? [])));

        if (in_array($task['type_tache'], ['Validation interne', 'Validation client'], true)) {
            if ($validationDecision === 'Valide') {
                $status = 'Terminee';
            } elseif ($validationDecision === 'Non valide') {
                $status = 'En cours';
                if ($validationComment !== '') {
                    $notes = $this->appendInvalidationHistory($notes, (string) ($task['type_tache'] ?? ''), $validationComment);
                }
            }
        }

        if (($task['type_tache'] ?? '') === 'Tournage') {
            $storageDisk = trim((string) ($_POST['tournage_disque'] ?? ''));
            $storageFolder = trim((string) ($_POST['tournage_dossier'] ?? ''));

            if ($status === 'Terminee' && ($storageDisk === '' || $storageFolder === '')) {
                throw $this->taskValidationError(
                    'Pour terminer le tournage, renseigne le disque et le dossier de copie des fichiers.',
                    [
                        'tournage_disque' => $storageDisk === '' ? 'Le disque de copie est requis.' : '',
                        'tournage_dossier' => $storageFolder === '' ? 'Le dossier de copie est requis.' : '',
                    ]
                );
            }

            $notes = $this->composeTournageNotes($storageDisk, $storageFolder, $notes);
        }

        $isCarouselProduction = strcasecmp((string) ($task['sous_type'] ?? ''), 'Carrousel') === 0 && ($task['type_tache'] ?? '') === 'Production';
        if ($isCarouselProduction && !empty($_FILES['fichiers_livres']['name'])) {
            foreach ((array) $_FILES['fichiers_livres']['name'] as $generalFileName) {
                if (in_array(strtolower(pathinfo((string) $generalFileName, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true)) throw new RuntimeException('Associez chaque export image à sa page dans la section Exports des sous-visuels.');
            }
        }
        $files = $this->processUploads('fichiers_livres', ['png','jpg','jpeg','pdf','psd','psb','mp4','mov','zip'], $task['fichiers_livres'] ?? null);
        if (($task['type_livrable'] ?? '') === 'Video') {
            $files = $this->processUploads('video_with_sound', ['mp4','mov'], $files, 'video_with_sound');
            $files = $this->processUploads('video_without_sound', ['mp4','mov'], $files, 'video_without_sound');
            $files = $this->processUploads('video_rush', ['mp4','mov'], $files, 'video_rush');
        }
        foreach ((array) ($_POST['file_roles'] ?? []) as $fileIndex => $fileRole) {
            $role = (string) $fileRole;
            if (isset($files[$fileIndex]) && in_array($role, ['video_with_sound','video_without_sound','video_rush'], true)) $files[$fileIndex]['role'] = $role;
        }
        if ($isCarouselProduction) $files = array_merge($files, $this->processCarouselPageUploads($task));
        $this->validateTaskFiles($task, $status, $files);
        $this->validateFinalApprovalRequirements($task, $status, $validationDecision);

        return [
            'statut' => $status,
            'notes' => $notes,
            'fichiers_livres' => json_encode($files, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'validation_decision' => $validationDecision,
            'note_sur_10' => $score,
            'validation_commentaire' => $validationComment,
            'publication_reseaux' => json_encode($networks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        ];
    }

    private function appendInvalidationHistory($notes, $taskType, $comment) {
        $notes = trim((string) $notes);
        $taskType = trim((string) $taskType);
        $comment = trim((string) $comment);
        if ($comment === '') {
            return $notes;
        }

        $line = '[[INVALIDATION]]' . date('Y-m-d H:i:s') . '|' . $taskType . '|' . str_replace(["\r", "\n"], ' ', $comment);
        return $notes === '' ? $line : ($notes . "\n" . $line);
    }

    private function buildPublicationEntryPayload(array $task, array $taskPayload) {
        $date = trim((string) ($_POST['date_publication'] ?? $task['latest_publication']['date_publication'] ?? ''));
        $time = trim((string) ($_POST['heure_publication'] ?? $task['latest_publication']['heure_publication'] ?? ''));
        $canal = trim((string) ($_POST['canal'] ?? $task['latest_publication']['canal'] ?? $task['reseau_cible'] ?? $task['canal_principal'] ?? ''));
        $note = trim((string) ($_POST['publication_note'] ?? $task['latest_publication']['note'] ?? ''));
        $entryId = (int) ($_POST['publication_entry_id'] ?? $task['latest_publication']['id'] ?? 0);

        if ($date === '' && $time === '' && $canal === '' && $note === '' && $entryId <= 0) {
            return null;
        }

        if ($date === '') {
            throw $this->taskValidationError('La publication attend au minimum une date de publication.', ['date_publication' => 'Renseignez une date de publication.']);
        }

        return [
            'id' => $entryId,
            'payload' => [
                'date_publication' => $date,
                'heure_publication' => $time,
                'canal' => $canal,
                'statut' => (($_POST['publication_action'] ?? '') === 'schedule' || $taskPayload['statut'] !== 'Terminee') ? 'Planifie' : 'Publie',
                'note' => $note,
            ]
        ];
    }

    private function executeTaskPublicationAction(array $task, string $action): void {
        if (!in_array($action, ['now', 'schedule', 'manual'], true)) {
            throw new RuntimeException('Action de publication invalide.');
        }

        $date = trim((string) ($_POST['date_publication'] ?? ''));
        $time = trim((string) ($_POST['heure_publication'] ?? ''));
        $note = trim((string) ($_POST['publication_note'] ?? ''));
        $networks = array_values(array_unique(array_filter(array_map('trim', (array) ($_POST['publication_reseaux'] ?? [])))));

        if ($action === 'manual') {
            preg_match_all('~https?://[^\\s<>"\']+~iu', $note, $matches);
            $links = array_values(array_unique(array_filter((array) ($matches[0] ?? []), static fn($url) => filter_var($url, FILTER_VALIDATE_URL) !== false)));
            if (empty($links)) {
                throw $this->taskValidationError('Une publication manuelle doit contenir au moins un lien public.', ['publication_note' => 'Collez le lien exact de chaque publication manuelle.']);
            }
            if (empty($networks)) {
                throw $this->taskValidationError('Sélectionnez au moins un réseau publié manuellement.', ['publication_reseaux' => 'Choisissez le ou les réseaux concernés.']);
            }
            if ($date === '') {
                $_POST['date_publication'] = date('Y-m-d');
            }
            return;
        }

        if (!$this->can('publishing.manage') || !$this->can('publishing.approve')) {
            throw new RuntimeException('La publication SaaS exige les droits de gestion et d approbation des publications.');
        }
        $connectionIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['connection_ids'] ?? [])))));
        if (empty($connectionIds)) {
            throw new RuntimeException('Sélectionnez au moins une page connectée.');
        }

        if ($action === 'now') {
            $_POST['date_publication'] = date('Y-m-d');
            $_POST['heure_publication'] = date('H:i');
        } else {
            if ($date === '' || $time === '') {
                throw $this->taskValidationError('La planification exige une date et une heure.', ['date_publication' => $date === '' ? 'Choisissez la date.' : '', 'heure_publication' => $time === '' ? 'Choisissez l heure.' : '']);
            }
            if (strtotime($date . ' ' . $time) <= time()) {
                throw new RuntimeException('La date de planification doit être dans le futur.');
            }
        }

        $brief = is_array($task['brief'] ?? null) ? $task['brief'] : [];
        $caption = '';
        foreach ([EditorialDescription::plain((string) ($brief['description_publication'] ?? '')), $task['contenu_message'] ?? '', $brief['details_message'] ?? '', $task['notes'] ?? ''] as $candidateCaption) {
            if (trim((string) $candidateCaption) !== '') { $caption = trim((string) $candidateCaption); break; }
        }
        if ($caption === '') {
            throw new RuntimeException('Le descriptif de publication est vide. Complétez le script avant de publier.');
        }
        $publishing = new SocialPublishingModel();
        $availableConnections = $publishing->publishableConnectionsForProject((int) ($task['client_id'] ?? 0), (int) ($task['projet_id'] ?? 0));
        $selectedConnectionMap = array_fill_keys($connectionIds, true);
        $needsInstagramJpeg = false;
        $needsMedia = false;
        foreach ($availableConnections as $availableConnection) {
            if (!isset($selectedConnectionMap[(int) $availableConnection['id']])) {
                continue;
            }
            $provider = $availableConnection['provider'];
            $needsMedia = $needsMedia || $provider !== 'linkedin';
            $needsInstagramJpeg = $needsInstagramJpeg || $provider === 'instagram';
        }
        $mediaUrl = $needsMedia ? $this->resolveTaskPublicationMediaUrl($task, $needsInstagramJpeg) : '';
        $publicationId = $publishing->createPublication([
            'client_id' => (int) ($task['client_id'] ?? 0),
            'project_id' => (int) ($task['projet_id'] ?? 0),
            'content_id' => (int) ($task['content_id'] ?? 0),
            'connection_ids' => $connectionIds,
            'master_title' => (string) ($task['livrable_titre'] ?? $task['titre'] ?? 'Publication'),
            'master_caption' => $caption,
            'media_url' => $mediaUrl,
            'publish_mode' => $action === 'now' ? 'Now' : 'Scheduled',
            'scheduled_at' => $action === 'now' ? date('Y-m-d H:i:s') : ($date . ' ' . $time . ':00'),
            'submit_approval' => '1',
        ], [], (int) ($this->currentUser()['id'] ?? 0));
        $publishing->approve($publicationId, (int) ($this->currentUser()['id'] ?? 0));

        if ($action === 'now') {
            $result = (new SocialPublisherService())->processDue(count($connectionIds), TenantGuard::tenantId(), null, $publicationId);
            if ((int) ($result['published'] ?? 0) !== count($connectionIds)) {
                throw new RuntimeException('La publication n a pas abouti sur toutes les pages. La tâche reste ouverte ; consultez le détail dans Publications.');
            }
        }
    }

    private function resolveTaskPublicationMediaUrl(array $task, bool $needsInstagramJpeg): string {
        $files = [];
        $appendFiles = static function ($raw) use (&$files): void {
            $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $file) {
                    if (is_array($file)) {
                        $files[] = $file;
                    }
                }
            }
        };

        $appendFiles($task['fichiers_livres'] ?? []);
        $deliverable = is_array($task['deliverable'] ?? null) ? $task['deliverable'] : [];
        $appendFiles($deliverable['pieces_jointes'] ?? []);
        foreach ((array) ($deliverable['tasks'] ?? []) as $pipelineTask) {
            if (is_array($pipelineTask)) {
                $appendFiles($pipelineTask['fichiers_livres'] ?? []);
            }
        }

        foreach (array_reverse($files) as $file) {
            $relativePath = ltrim(trim((string) ($file['path'] ?? '')), '/\\');
            $extension = strtolower(pathinfo((string) ($file['name'] ?? $relativePath), PATHINFO_EXTENSION));
            if ($relativePath === '' || !in_array($extension, ['jpg', 'jpeg', 'png', 'mp4'], true)) {
                continue;
            }
            if ($extension === 'mp4' && ($file['role'] ?? '') !== 'video_with_sound') continue;
            $absolutePath = UPLOADS_PATH . '/' . str_replace('\\', '/', $relativePath);
            if (!is_file($absolutePath)) {
                continue;
            }

            if ($needsInstagramJpeg && $extension === 'png') {
                if (function_exists('imagecreatefrompng') && function_exists('imagejpeg')) {
                    $source = @imagecreatefrompng($absolutePath);
                    if (!$source) {
                        throw new RuntimeException('Le fichier PNG est illisible et ne peut pas être préparé pour Instagram.');
                    }
                    $width = imagesx($source);
                    $height = imagesy($source);
                    $canvas = imagecreatetruecolor($width, $height);
                    $white = imagecolorallocate($canvas, 255, 255, 255);
                    imagefill($canvas, 0, 0, $white);
                    imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);
                    $convertedRelative = 'social-publication/generated/' . date('Y/m') . '/' . hash('sha256', $relativePath . '|' . (string) filemtime($absolutePath)) . '.jpg';
                    $convertedAbsolute = UPLOADS_PATH . '/' . $convertedRelative;
                    $convertedDirectory = dirname($convertedAbsolute);
                    if (!is_dir($convertedDirectory) && !mkdir($convertedDirectory, 0775, true) && !is_dir($convertedDirectory)) {
                        imagedestroy($source);
                        imagedestroy($canvas);
                        throw new RuntimeException('Impossible de créer la copie JPEG destinée à Instagram.');
                    }
                    $converted = is_file($convertedAbsolute) || imagejpeg($canvas, $convertedAbsolute, 92);
                    imagedestroy($source);
                    imagedestroy($canvas);
                    if (!$converted) {
                        throw new RuntimeException('La conversion du PNG pour Instagram a échoué.');
                    }
                    $relativePath = $convertedRelative;
                    $extension = 'jpg';
                }
            }

            if ($needsInstagramJpeg && !in_array($extension, ['jpg', 'jpeg'], true)) {
                continue;
            }
            $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
            return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . upload_url($relativePath);
        }

        if ($needsInstagramJpeg) {
            throw new RuntimeException('Instagram exige une image. Ajoutez un fichier JPG ou PNG dans la production du contenu.');
        }
        if (($task['type_livrable'] ?? '') === 'Video') throw new RuntimeException('Aucun export vidéo « avec son » n’est prêt pour la publication. Classez ou ajoutez le bon export dans la tâche Montage.');
        return '';
    }

    private function buildContentResultPayloads() {
        $dateCollecte = trim((string) ($_POST['date_collecte'] ?? ''));
        if ($dateCollecte === '') {
            $dateCollecte = date('Y-m-d');
        }

        $timestamp = strtotime($dateCollecte);
        if ($timestamp === false) {
            $dateCollecte = date('Y-m-d');
            $timestamp = strtotime($dateCollecte);
        }

        $kpiConfig = $this->getKpiNetworkConfig();
        $note = trim((string) ($_POST['result_note'] ?? ''));
        $selectedNetworks = array_values(array_unique(array_filter(array_map(static function ($value) {
            return strtolower(trim((string) $value));
        }, (array) ($_POST['kpi_networks'] ?? [])))));

        $rawValuesByNetwork = is_array($_POST['kpi_values'] ?? null) ? $_POST['kpi_values'] : [];

        if (empty($selectedNetworks) && !empty($_POST['kpi_network'])) {
            $selectedNetworks[] = strtolower(trim((string) $_POST['kpi_network']));
        }

        if (empty($selectedNetworks) && $note === '') {
            return [];
        }

        if (empty($selectedNetworks)) {
            throw new RuntimeException('Selectionne au moins un reseau de collecte.');
        }

        $periodeLabel = date('Y-m', (int) $timestamp);
        $payloads = [];

        foreach ($selectedNetworks as $network) {
            $networkMeta = $kpiConfig[$network] ?? null;
            if (!is_array($networkMeta)) {
                continue;
            }

            $rawValues = is_array($rawValuesByNetwork[$network] ?? null) ? $rawValuesByNetwork[$network] : [];
            $kpis = [];
            foreach ((array) ($networkMeta['kpis'] ?? []) as $kpiDef) {
                $name = trim((string) ($kpiDef['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $type = strtolower((string) ($kpiDef['type'] ?? 'integer'));
                $raw = $rawValues[$name] ?? '';
                $value = $type === 'float' ? (float) $raw : (int) $raw;
                if ($type === 'integer') {
                    $value = max(0, (int) $value);
                }

                $kpis[] = [
                    'name' => $name,
                    'label' => (string) ($kpiDef['label'] ?? $name),
                    'type' => $type,
                    'value' => $value,
                ];
            }

            $valeurCle = 'Aucune mesure cle';
            foreach ($kpis as $kpi) {
                if ((float) ($kpi['value'] ?? 0) > 0) {
                    $valeurCle = (string) ($kpi['label'] ?? $kpi['name']) . ': ' . (string) $kpi['value'];
                    break;
                }
            }

            $metricSnapshot = json_encode([
                'reseau' => $network,
                'reseau_label' => (string) ($networkMeta['label'] ?? ucfirst($network)),
                'periode_auto' => $periodeLabel,
                'kpis' => $kpis,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $payloads[] = [
                'date_collecte' => $dateCollecte,
                'periode_label' => $periodeLabel,
                'valeur_cle' => $valeurCle,
                'metric_snapshot' => (string) $metricSnapshot,
                'note' => $note,
                'reseau_collecte' => $network,
            ];
        }

        return $payloads;
    }

    private function getKpiNetworkConfig() {
        return (new SettingsModel())->getKpiNetworksConfig();
    }

    private function buildDeliverablePayload(array $deliverable, $isVideo) {
        $brief = $deliverable['brief'];
        $sousType = trim((string) ($_POST['sous_type'] ?? $deliverable['sous_type'] ?? ''));
        $nombrePages = max(1, (int) ($_POST['nombre_pages_carrousel'] ?? $_POST['nombre_pages'] ?? $brief['nombre_pages_carrousel'] ?? $deliverable['nombre_pages'] ?? 1));
        if ($nombrePages > 100) throw new RuntimeException('Un carrousel ne peut contenir plus de 100 pages.');
        $pages = [];
        $submittedPages = $_POST['page_fields'] ?? $_POST['pages_carrousel'] ?? [];
        if (is_array($submittedPages) && $submittedPages) {
            if (isset($_POST['pages_carrousel']) && is_array($_POST['pages_carrousel'])) $nombrePages = count($submittedPages);
            if ($nombrePages > 100) throw new RuntimeException('Un carrousel ne peut contenir plus de 100 pages.');
            foreach ($submittedPages as $index => $page) {
                if (!is_array($page)) $page = ['message' => (string) $page];
                $pages[] = [
                    'index' => (int) ($page['index'] ?? ((int) $index + 1)),
                    'titre' => trim((string) ($page['titre'] ?? '')),
                    'format' => trim((string) ($page['format'] ?? '')),
                    'cta' => trim((string) ($page['cta'] ?? '')),
                    'details_message' => trim((string) ($page['details_message'] ?? $page['message'] ?? '')),
                    'informations_complementaires' => trim((string) ($page['informations_complementaires'] ?? '')),
                    'recommandation_design' => trim((string) ($page['recommandation_design'] ?? '')),
                ];
            }
        } else {
            foreach ((array) ($_POST['page_messages'] ?? []) as $index => $message) $pages[] = ['index' => (int) $index + 1, 'details_message' => trim((string) $message)];
        }

        $briefFiles = $this->processUploads('pieces_jointes', ['png','jpg','jpeg','pdf','psd','psb','doc','docx','txt'], $brief['pieces_jointes'] ?? []);
        $deliverableFiles = $this->processUploads('deliverable_files', ['png','jpg','jpeg','pdf','psd','psb','mp4','mov','zip'], $deliverable['pieces_jointes'] ?? []);

        if (!$isVideo && strcasecmp($sousType, 'Carrousel') === 0) {
            if (count($pages) < $nombrePages) {
                for ($cursor = count($pages); $cursor < $nombrePages; $cursor++) {
                    $pages[] = ['index' => $cursor + 1, 'message' => ''];
                }
            }
        }

        $briefPayload = [
            'contenu_id' => $brief['contenu_id'] ?? $deliverable['content_id'] ?? null,
            'nature_brief' => $isVideo ? 'Script video' : 'Brief visuel',
            'format_livrable' => $sousType !== '' ? $sousType : ($deliverable['type_livrable'] ?? ''),
            'nombre_pages_carrousel' => $nombrePages,
            'pdf_requis' => !$isVideo && strcasecmp($sousType, 'Carrousel') === 0 ? 1 : 0,
            'source_requis' => $isVideo ? 0 : 1,
            'titre_brief' => trim((string) ($_POST['titre_brief'] ?? '')),
            'details_message' => trim((string) ($_POST['details_message'] ?? '')),
            'informations_complementaires' => trim((string) ($_POST['informations_complementaires'] ?? '')),
            'cta' => trim((string) ($_POST['cta'] ?? '')),
            'recommandation_design' => trim((string) ($_POST['recommandation_design'] ?? '')),
            'description_publication' => (string) ($_POST['description_publication'] ?? ''),
            'hook_video' => trim((string) ($_POST['hook_video'] ?? '')),
            'plan_script' => trim((string) ($_POST['plan_script'] ?? '')),
            'pages_carrousel' => $pages,
            'texte_script' => trim((string) ($_POST['texte_script'] ?? '')),
            'instructions_visuelles' => trim((string) ($_POST['instructions_visuelles'] ?? '')),
            'format' => trim((string) ($_POST['format'] ?? '')),
            'statut' => trim((string) ($_POST['statut'] ?? 'En cours')),
            'responsable' => trim((string) ($_POST['responsable'] ?? '')),
            'pieces_jointes' => $briefFiles
        ];

        $deliverablePayload = [
            'sous_type' => $sousType,
            'nombre_pages' => $nombrePages,
            'pieces_jointes' => $deliverableFiles
        ];

        $workflowTask = $deliverable['taskMap'][$isVideo ? 'Script' : 'Brief'] ?? null;
        $workflowTaskUpdate = null;
        if ($workflowTask) {
            $taskStatus = $this->mapBriefStatusToTaskStatus((string) ($briefPayload['statut'] ?? 'A faire'));
            $workflowTaskUpdate = [
                'id' => (int) $workflowTask['id'],
                'update' => [
                    'statut' => $taskStatus,
                    'notes' => trim((string) ($briefPayload['plan_script'] ?? $briefPayload['details_message'] ?? $workflowTask['notes'] ?? '')),
                    'fichiers_livres' => $workflowTask['fichiers_livres'] ?? json_encode([]),
                    'validation_decision' => $workflowTask['validation_decision'] ?? 'En attente',
                    'validation_commentaire' => $workflowTask['validation_commentaire'] ?? '',
                    'publication_reseaux' => $workflowTask['publication_reseaux'] ?? json_encode([])
                ]
            ];
        }

        return [$briefPayload, $deliverablePayload, $workflowTaskUpdate];
    }

    private function mapBriefStatusToTaskStatus($briefStatus) {
        if ($briefStatus === 'En attente de validation') return 'En cours';
        if ($briefStatus === 'Valide') {
            return 'Terminee';
        }

        if ($briefStatus === 'En cours') {
            return 'En cours';
        }

        return 'A faire';
    }

    private function processUploads($field, array $allowedExtensions, $existingValue, $role = '') {
        $uploadStartedAt = microtime(true);
        $existing = $this->decodeFiles($existingValue);
        if (!isset($_FILES[$field])) {
            return $existing;
        }

        $fileBag = $_FILES[$field];
        $names = is_array($fileBag['name']) ? $fileBag['name'] : [$fileBag['name']];
        $tmpNames = is_array($fileBag['tmp_name']) ? $fileBag['tmp_name'] : [$fileBag['tmp_name']];
        $errors = is_array($fileBag['error']) ? $fileBag['error'] : [$fileBag['error']];
        $sizes = is_array($fileBag['size']) ? $fileBag['size'] : [$fileBag['size']];
        $uploaded = [];

        foreach ($names as $index => $name) {
            if (($errors[$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (($errors[$index] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $errorCode = (int) ($errors[$index] ?? UPLOAD_ERR_CANT_WRITE);
                throw new RuntimeException($this->buildUploadErrorMessage((string) $name, $errorCode));
            }

            $extension = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
            if (!in_array($extension, $allowedExtensions, true)) {
                throw new RuntimeException('Format non autorise pour ' . $name . '.');
            }

            $targetDirectory = UPLOADS_PATH . '/calendrier/' . date('Y') . '/' . date('m');
            if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0777, true) && !is_dir($targetDirectory)) {
                throw new RuntimeException('Impossible de creer le dossier des uploads calendrier.');
            }

            $safeBase = preg_replace('/[^A-Za-z0-9_-]+/', '-', pathinfo((string) $name, PATHINFO_FILENAME));
            $safeBase = trim((string) $safeBase, '-');
            $fileName = uniqid($safeBase . '-', true) . '.' . $extension;
            $targetPath = $targetDirectory . '/' . $fileName;

            if (!move_uploaded_file($tmpNames[$index], $targetPath)) {
                throw new RuntimeException('Le televersement du fichier a echoue.');
            }

            $uploaded[] = [
                'name' => $name,
                'path' => 'calendrier/' . date('Y') . '/' . date('m') . '/' . $fileName,
                'size' => (int) ($sizes[$index] ?? 0),
                'uploaded_at' => date('Y-m-d H:i:s')
            ];
            if ($role !== '') $uploaded[count($uploaded) - 1]['role'] = $role;
        }

        $durationMs = (int) round((microtime(true) - $uploadStartedAt) * 1000);
        $uploadedBytes = array_sum(array_map(static function (array $file): int { return (int) ($file['size'] ?? 0); }, $uploaded));
        if ($uploaded) {
            error_log('[upload-telemetry] field=' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $field) . ' files=' . count($uploaded) . ' bytes=' . $uploadedBytes . ' server_ms=' . $durationMs);
            if (!headers_sent()) header('Server-Timing: strax-upload;dur=' . $durationMs);
        }
        return array_values(array_merge($existing, $uploaded));
    }

    private function processCarouselPageUploads(array $task): array {
        $bag = $_FILES['page_exports'] ?? null;
        if (!is_array($bag) || !is_array($bag['name'] ?? null)) return [];
        $added = [];
        foreach ($bag['name'] as $pageKey => $names) {
            $pageNumber = (int) $pageKey;
            if ($pageNumber < 1 || $pageNumber > max(1, (int) ($task['nombre_pages'] ?? 1))) throw new RuntimeException('Numéro de page de carrousel invalide.');
            foreach ((array) $names as $index => $name) {
                $error = (int) ($bag['error'][$pageKey][$index] ?? UPLOAD_ERR_NO_FILE);
                if ($error === UPLOAD_ERR_NO_FILE) continue;
                if ($error !== UPLOAD_ERR_OK) throw new RuntimeException($this->buildUploadErrorMessage((string) $name, $error));
                $extension = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
                if (!in_array($extension, ['png', 'jpg', 'jpeg'], true)) throw new RuntimeException('Chaque sous-visuel doit être une image PNG ou JPG.');
                $tmp = (string) ($bag['tmp_name'][$pageKey][$index] ?? '');
                $dir = UPLOADS_PATH . '/calendrier/' . date('Y') . '/' . date('m');
                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new RuntimeException('Impossible de créer le dossier des exports de page.');
                $safeBase = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', pathinfo((string) $name, PATHINFO_FILENAME)), '-');
                $fileName = uniqid(($safeBase ?: 'page-' . $pageNumber) . '-', true) . '.' . $extension;
                if (!move_uploaded_file($tmp, $dir . '/' . $fileName)) throw new RuntimeException('Le téléversement de la page ' . $pageNumber . ' a échoué.');
                $added[] = ['name' => (string) $name, 'path' => 'calendrier/' . date('Y') . '/' . date('m') . '/' . $fileName, 'size' => (int) ($bag['size'][$pageKey][$index] ?? 0), 'uploaded_at' => date('Y-m-d H:i:s'), 'carousel_page' => $pageNumber];
            }
        }
        return $added;
    }

    private function removeBriefFile(array $deliverable, $index, $returnTo) {
        $files = is_array($deliverable['brief']['pieces_jointes'] ?? null) ? $deliverable['brief']['pieces_jointes'] : [];
        if (!isset($files[$index])) {
            $this->flash('error', 'Fichier introuvable.');
            header('Location: ' . $returnTo);
            exit;
        }

        $this->deletePhysicalFile($files[$index]['path'] ?? '');
        array_splice($files, $index, 1);
        $this->calendrierModel->updateBriefFiles((int) $deliverable['id'], array_values($files));
        $this->flash('success', 'Fichier supprime.');
        $paramToClear = isset($_GET['remove_brief_file']) ? 'remove_brief_file' : 'remove_file';
        header('Location: ' . $this->currentUrlWithoutParam($paramToClear));
        exit;
    }

    private function removeTaskFile(array $task, $index, $returnTo) {
        $files = $this->decodeFiles($task['fichiers_livres'] ?? '[]');
        if (!isset($files[$index])) {
            $this->flash('error', 'Fichier introuvable.');
            header('Location: ' . $returnTo);
            exit;
        }

        $this->deletePhysicalFile($files[$index]['path'] ?? '');
        array_splice($files, $index, 1);
        $this->calendrierModel->updateTaskFiles((int) $task['id'], array_values($files));
        if (!empty($task['livrable_item_id'])) {
            $this->calendrierModel->syncDeliverableStatus((int) $task['livrable_item_id']);
        }
        $this->flash('success', 'Fichier supprime.');
        header('Location: ' . $this->currentUrlWithoutParam('remove_file'));
        exit;
    }

    private function deletePhysicalFile($relativePath) {
        $relativePath = trim((string) $relativePath, '/');
        if ($relativePath === '') {
            return;
        }

        FileTrashService::trashByRelativePath($relativePath, [
            'module_key' => 'calendrier',
            'source_table' => 'calendrier_contenus',
            'source_record_id' => 0,
            'deleted_by' => (int) (($this->currentUser()['id'] ?? 0)),
        ]);
    }

    private function currentUrlWithoutParam($param) {
        $query = $_GET;
        unset($query[$param]);
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        foreach (array_filter([PUBLIC_BASE_URL, BASE_URL], static function ($value) { return $value !== ''; }) as $prefix) {
            if (strpos($path, $prefix) === 0) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }
        $path = '/' . ltrim($path, '/');
        $url = (BASE_URL === '' ? '' : BASE_URL) . $path;
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }
        return $url;
    }

    private function decodeFiles($value) {
        if (empty($value)) {
            return [];
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function composeTournageNotes($disk, $folder, $notes) {
        $disk = trim(preg_replace('/\s+/', ' ', (string) $disk));
        $folder = trim(preg_replace('/\s+/', ' ', (string) $folder));
        $notes = trim((string) $notes);

        $header = "[TOURNAGE_STORAGE]\n"
            . 'disque=' . $disk . "\n"
            . 'dossier=' . $folder . "\n"
            . '[/TOURNAGE_STORAGE]';

        return $notes === '' ? $header : ($header . "\n\n" . $notes);
    }

    private function extractTournageNotesData($rawNotes) {
        $rawNotes = (string) $rawNotes;
        $pattern = '/^\[TOURNAGE_STORAGE\]\Rdisque=(.*)\Rdossier=(.*)\R\[\/TOURNAGE_STORAGE\](?:\R\R)?/';
        if (!preg_match($pattern, $rawNotes, $matches)) {
            return [
                'disque' => '',
                'dossier' => '',
                'notes' => trim($rawNotes),
            ];
        }

        $cleanNotes = trim((string) substr($rawNotes, strlen($matches[0])));
        return [
            'disque' => trim((string) ($matches[1] ?? '')),
            'dossier' => trim((string) ($matches[2] ?? '')),
            'notes' => $cleanNotes,
        ];
    }

    private function hydrateTournageTaskFields(array $task) {
        if (($task['type_tache'] ?? '') !== 'Tournage') {
            return $task;
        }

        $meta = $this->extractTournageNotesData($task['notes'] ?? '');
        if (!isset($task['tournage_disque']) || trim((string) $task['tournage_disque']) === '') {
            $task['tournage_disque'] = $meta['disque'];
        }
        if (!isset($task['tournage_dossier']) || trim((string) $task['tournage_dossier']) === '') {
            $task['tournage_dossier'] = $meta['dossier'];
        }
        $task['notes'] = $meta['notes'];

        return $task;
    }

    private function validateTaskFiles(array $task, $status, array $files) {
        if ($status !== 'Terminee' || empty($task['type_livrable'])) {
            return;
        }

        if (($task['type_tache'] ?? '') === 'Livraison' && !$files) {
            throw $this->taskValidationError('Ajoutez les fichiers transmis ou un justificatif avant de terminer la livraison.', ['fichiers_livres' => 'Une pièce jointe est requise pour confirmer la livraison.']);
        }

        if (!in_array($task['type_tache'], ['Production', 'Montage'], true)) {
            return;
        }

        $extensions = array_map(static function ($file) {
            return strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        }, $files);
        $taskType = (string) ($task['type_tache'] ?? '');
        $isMontage = $taskType === 'Montage';

        if ($task['type_livrable'] === 'Video') {
            $videoCount = count(array_filter($extensions, static function ($extension) {
                return in_array($extension, ['mp4', 'mov'], true);
            }));
            if ($isMontage && $videoCount === 0) {
                throw $this->taskValidationError('Pour terminer la tache Montage, charge au moins les exports video finaux.', ['fichiers_livres' => 'Ajoutez au moins un export video final (MP4/MOV).']);
            }
            $withSound = count(array_filter($files, static function ($file) { return ($file['role'] ?? '') === 'video_with_sound'; }));
            $withoutSound = count(array_filter($files, static function ($file) { return ($file['role'] ?? '') === 'video_without_sound'; }));
            if ($isMontage && $withSound < 1) {
                throw $this->taskValidationError('Identifiez l’export final avec son avant de terminer le montage.', ['fichiers_livres' => 'Classez un export comme « Avec son — publication StraX ».']);
            }
            if ($isMontage && $this->isSecondMontageVideoRequired((int) ($task['projet_id'] ?? 0)) && $withoutSound < 1) {
                throw $this->taskValidationError('Le projet demande aussi un export sans son.', ['fichiers_livres' => 'Ajoutez et classez un export « Sans son ».']);
            }
            return;
        }

        $hasSource = count(array_filter($extensions, static function ($extension) {
            return in_array($extension, ['psd', 'psb'], true);
        })) > 0;
        if (!$hasSource) {
            throw $this->taskValidationError(
                $isMontage
                    ? 'Pour terminer la tache Montage, ajoute le fichier source PSD ou PSB.'
                    : 'Pour un visuel termine, ajoute le fichier source PSD ou PSB.',
                ['fichiers_livres' => 'Ajoutez le fichier source PSD ou PSB.']
            );
        }

        if (strcasecmp((string) ($task['sous_type'] ?? ''), 'Carrousel') === 0) {
            $pageCount = max(1, (int) ($task['nombre_pages'] ?? 1));
            $pageExports = [];
            $legacyImageIndex = 0;
            foreach ($files as $file) {
                $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
                if (!in_array($extension, ['png', 'jpg', 'jpeg'], true)) continue;
                $legacyImageIndex++;
                $pageNumber = (int) ($file['carousel_page'] ?? $legacyImageIndex);
                if ($pageNumber > 0 && $pageNumber <= $pageCount) $pageExports[$pageNumber] = true;
            }
            if (count($pageExports) < $pageCount) {
                throw $this->taskValidationError('Le carrousel attend une image exportee par page.', ['fichiers_livres' => 'Ajoutez une image exportee pour chaque page du carrousel.']);
            }
            if (!in_array('pdf', $extensions, true)) {
                throw $this->taskValidationError('Le carrousel attend aussi un PDF.', ['fichiers_livres' => 'Ajoutez aussi le PDF du carrousel.']);
            }
            return;
        }

        $hasImage = count(array_filter($extensions, static function ($extension) {
            return in_array($extension, ['png', 'jpg', 'jpeg'], true);
        })) > 0;
        if (!$hasImage) {
            throw $this->taskValidationError(
                $isMontage
                    ? 'Pour terminer la tache Montage, ajoute au moins un export PNG/JPG/JPEG.'
                    : 'Pour un visuel termine, ajoute au moins un export PNG/JPG/JPEG.',
                ['fichiers_livres' => 'Ajoutez au moins un export PNG/JPG/JPEG.']
            );
        }
    }

    private function buildUploadErrorMessage($fileName, $errorCode) {
        $label = $fileName !== '' ? $fileName : 'ce fichier';
        $message = 'Le televersement a echoue pour ' . $label . '.';

        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            return $message . ' Le fichier depasse la taille autorisee.';
        }
        if ($errorCode === UPLOAD_ERR_PARTIAL) {
            return $message . ' Le fichier est incomplet, recommence le chargement.';
        }
        if ($errorCode === UPLOAD_ERR_NO_TMP_DIR) {
            return $message . ' Le dossier temporaire du serveur est introuvable.';
        }
        if ($errorCode === UPLOAD_ERR_CANT_WRITE) {
            return $message . ' Le serveur ne peut pas ecrire le fichier sur le disque.';
        }
        if ($errorCode === UPLOAD_ERR_EXTENSION) {
            return $message . ' Une extension PHP a bloque le televersement.';
        }

        return $message;
    }

    private function requestExceededPostMaxSize() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return false;
        }

        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($contentLength <= 0) {
            return false;
        }

        $postMaxSize = $this->parseIniSizeToBytes((string) ini_get('post_max_size'));
        if ($postMaxSize <= 0 || $contentLength <= $postMaxSize) {
            return false;
        }

        return empty($_POST) && empty($_FILES);
    }

    private function getPhpUploadLimitLabel() {
        $uploadMax = trim((string) ini_get('upload_max_filesize'));
        $postMax = trim((string) ini_get('post_max_size'));
        if ($uploadMax === '' && $postMax === '') {
            return 'limite inconnue';
        }

        if ($uploadMax === $postMax || $postMax === '') {
            return $uploadMax;
        }

        if ($uploadMax === '') {
            return $postMax;
        }

        return $uploadMax . ' par fichier, ' . $postMax . ' par requete';
    }

    private function parseIniSizeToBytes($value) {
        $value = trim(strtolower((string) $value));
        if ($value === '') {
            return 0;
        }

        $unit = substr($value, -1);
        $number = (float) $value;
        if ($unit === 'g') {
            return (int) round($number * 1024 * 1024 * 1024);
        }
        if ($unit === 'm') {
            return (int) round($number * 1024 * 1024);
        }
        if ($unit === 'k') {
            return (int) round($number * 1024);
        }

        return (int) round((float) $value);
    }

    private function validateLivrableFiles(array $deliverable, $stage, array $files, $sousType, $pageCount, $status) {
        if ($status !== 'Terminee') {
            return;
        }

        if ($stage === 'Tournage') {
            return;
        }

        $extensions = array_map(static function ($file) {
            return strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        }, $files);

        if (($deliverable['type_livrable'] ?? '') === 'Video') {
            $projectId = (int) ($deliverable['projet_id'] ?? 0);
            $policy = $projectId > 0 ? ValidationPolicy::project($projectId, TenantGuard::tenantId()) : ['video_export_mode' => 'single_sound'];
            $requiredCount = ($policy['video_export_mode'] ?? 'single_sound') === 'with_and_without_sound' ? 2 : 1;
            $withSound = count(array_filter($files, static function ($file) { return in_array(strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)), ['mp4','mov'], true) && ($file['role'] ?? '') === 'video_with_sound'; }));
            $withoutSound = count(array_filter($files, static function ($file) { return in_array(strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)), ['mp4','mov'], true) && ($file['role'] ?? '') === 'video_without_sound'; }));
            if ($withSound < 1 || ($requiredCount === 2 && $withoutSound < 1)) {
                $message = $requiredCount === 2
                    ? 'Ce projet attend un export vidéo avec son et un export sans son, tous deux identifiés.'
                    : 'Identifiez un export vidéo avec son avant de demander la validation.';
                throw $this->taskValidationError($message, ['validation_decision' => $message]);
            }
            return;
        }

        if (strcasecmp($sousType, 'Carrousel') === 0) {
            $pageExports = [];
            $legacyImageIndex = 0;
            foreach ($files as $file) {
                $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
                if (!in_array($extension, ['png', 'jpg', 'jpeg'], true)) continue;
                $legacyImageIndex++;
                $pageNumber = (int) ($file['carousel_page'] ?? $legacyImageIndex);
                if ($pageNumber > 0 && $pageNumber <= $pageCount) $pageExports[$pageNumber] = true;
            }
            if (count($pageExports) < $pageCount) {
                throw $this->taskValidationError('Le carrousel attend une image exportee par page.', ['validation_decision' => 'Le carrousel doit contenir un export image par page.']);
            }
            if (!in_array('pdf', $extensions, true)) {
                throw $this->taskValidationError('Le carrousel attend aussi un fichier PDF.', ['validation_decision' => 'Ajoutez le PDF du carrousel avant validation client.']);
            }
            return;
        }

        $hasImageExport = count(array_filter($extensions, static function ($extension) {
            return in_array($extension, ['png', 'jpg', 'jpeg'], true);
        })) > 0;
        if (!$hasImageExport) {
            throw $this->taskValidationError('Le livrable visuel attend au minimum un export image (PNG/JPG/JPEG).', ['validation_decision' => 'Ajoutez au moins un export image (PNG/JPG/JPEG) avant validation client.']);
        }
    }

    private function validateFinalApprovalRequirements(array $task, $status, $validationDecision) {
        if (($task['type_tache'] ?? '') !== 'Validation client') {
            return;
        }

        $isFinalApproval = $status === 'Terminee' || $validationDecision === 'Valide';
        if (!$isFinalApproval || empty($task['livrable_item_id'])) {
            return;
        }

        $deliverable = $this->calendrierModel->getDeliverableWorkspace((int) $task['livrable_item_id']);
        if (!$deliverable) {
            throw $this->taskValidationError('Livrable introuvable pour la validation finale.', ['validation_decision' => 'Impossible de valider sans livrable associe.']);
        }

        $files = $this->collectDeliverableFiles($deliverable);
        $pageCount = max(1, (int) ($deliverable['nombre_pages'] ?? 1));
        $sousType = trim((string) ($deliverable['sous_type'] ?? ''));
        $this->validateLivrableFiles($deliverable, 'Validation client', $files, $sousType, $pageCount, 'Terminee');
    }

    private function collectDeliverableFiles(array $deliverable) {
        $files = $this->decodeFiles($deliverable['pieces_jointes'] ?? '[]');
        foreach ((array) ($deliverable['tasks'] ?? []) as $task) {
            $files = array_merge($files, $this->decodeFiles($task['fichiers_livres'] ?? '[]'));
        }

        $seen = [];
        $uniqueFiles = [];
        foreach ($files as $file) {
            $path = (string) ($file['path'] ?? '');
            if ($path === '' || isset($seen[$path])) {
                continue;
            }
            $seen[$path] = true;
            $uniqueFiles[] = $file;
        }

        return $uniqueFiles;
    }

    private function taskValidationError($message, array $fieldErrors = []) {
        $cleanErrors = [];
        foreach ($fieldErrors as $field => $errorMessage) {
            $field = trim((string) $field);
            $errorMessage = trim((string) $errorMessage);
            if ($field === '' || $errorMessage === '') {
                continue;
            }
            $cleanErrors[$field] = $errorMessage;
        }

        return new CalendrierValidationException((string) $message, $cleanErrors);
    }

    public function reassignTask($taskId) {
        $this->requirePermission('calendar.view');
        $taskId = (int) $taskId;
        if ($taskId <= 0) {
            $this->respondJson(['ok' => false, 'message' => 'Tache invalide.'], 400);
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $task = $this->calendrierModel->getTaskWorkspace($taskId);
        if (!$task) {
            $this->respondJson(['ok' => false, 'message' => 'Tache introuvable.'], 404);
            return;
        }

        if (!$this->canManageBoardTask($this->currentUser(), $task)) {
            $this->respondJson(['ok' => false, 'message' => 'Seul le charge de com ou le responsable de cette tache peut modifier le responsable.'], 403);
            return;
        }

        $newAuthorId = (int) ($_POST['auteur_id'] ?? 0);
        $options = $this->getTaskReassignmentOptions($task);
        if ($newAuthorId <= 0 || !isset($options[(string) $newAuthorId])) {
            $this->respondJson(['ok' => false, 'message' => 'Auteur invalide pour cette tache.'], 400);
            return;
        }

        try {
            $result = $this->calendrierModel->reassignTask($taskId, $newAuthorId);
            $this->respondJson([
                'ok' => true,
                'message' => 'Tache reattribuee avec succes.'
            ] + $result);
        } catch (Throwable $exception) {
            $this->respondJson(['ok' => false, 'message' => 'Erreur lors de la reattribution: ' . $exception->getMessage()], 500);
        }
    }

    private function canManageBoardTask(array $currentUser = null, array $task = null) {
        if ($task === null || empty($task)) {
            return false;
        }

        return $this->canManageBoardActions($currentUser);
    }

    private function canManageBoardDeliverableDate(array $currentUser = null, array $deliverable = null) {
        if ($deliverable === null || empty($deliverable)) {
            return false;
        }

        return $this->canManageBoardActions($currentUser);
    }

    private function canManageBoardActions(array $currentUser = null) {
        if (UserRoles::hasAnyRole($currentUser, ['Admin', 'CC'])) {
            return true;
        }

        if ($this->can('calendar.manage')) {
            return true;
        }

        $secondary = strtolower(trim((string) ($currentUser['secondary_roles'] ?? '')));
        if ($secondary === '') {
            return false;
        }

        return strpos($secondary, 'responsable') !== false && strpos($secondary, 'equipe') !== false;
    }
    private function capabilityForTask(array $task): string {
        $type=(string)($task['type_tache']??'');
        if(in_array($type,['Brief','Script','Calendrier','Production','Tournage','Montage'],true))return 'content';
        if(in_array($type,['Validation interne','Validation client','Livraison'],true))return 'validation';
        if($type==='Publication')return 'publishing';
        if($type==='Collecte KPI')return 'analytics';
        return 'projects';
    }

    private function assertWorkspaceCapability(array $workspace,string $capability,bool $write=false): void {
        $projectId=(int)($workspace['projet_id']??$workspace['project_id']??0);
        if($projectId<=0)throw new RuntimeException('Projet associe introuvable.');
        $stmt=Database::getConnection()->prepare('SELECT p.*,c.tenant_id,c.organization_id FROM projets p JOIN clients c ON c.id=p.client_id WHERE p.id=:id LIMIT 1');
        $stmt->execute(['id'=>$projectId]);
        AgencyAccessPolicy::assertRecordCapability('projets',$stmt->fetch(PDO::FETCH_ASSOC)?:null,$capability,$write);
        AgencyAccessPolicy::auditAccess('projets',$projectId,$capability,$workspace);
    }
}
