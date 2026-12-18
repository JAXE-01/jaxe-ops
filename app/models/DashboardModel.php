<?php
class DashboardModel extends Model {
    public function getOverviewStats(array $currentUser = null) {
        if (UserScope::isScopedOperationalUser($currentUser)) {
            return $this->getScopedOverviewStats($currentUser);
        }

        $scope=AgencyAccessPolicy::clientSqlScope('c','projects','dashboard_stats');
        $params=$scope['params'];$where=$scope['sql'];
        return [
            'clients'=>$this->scalarPrepared('SELECT COUNT(*) FROM clients c WHERE '.$where,$params),
            'projets'=>$this->scalarPrepared("SELECT COUNT(*) FROM projets p JOIN clients c ON c.id=p.client_id WHERE ".$where." AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé')",$params),
            'abonnements'=>$this->scalarPrepared("SELECT COUNT(*) FROM projets p JOIN clients c ON c.id=p.client_id WHERE ".$where." AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé') AND p.type_projet IN ('Abonnement mensuel','Abonnement mixte')",$params),
            'sea'=>$this->scalarPrepared("SELECT COUNT(*) FROM projets p JOIN clients c ON c.id=p.client_id WHERE ".$where." AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé') AND p.type_projet='SEA ponctuel'",$params),
            'taches_en_retard'=>$this->scalarPrepared("SELECT COUNT(*) FROM taches_pipeline tp JOIN projets p ON p.id=tp.projet_id JOIN clients c ON c.id=p.client_id WHERE ".$where." AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé') AND tp.statut NOT IN ('Terminee','Annulee','Bloquee','Echouee') AND tp.deadline<CURDATE()",$params),
            'taches_a_faire'=>$this->scalarPrepared("SELECT COUNT(*) FROM taches_pipeline tp JOIN projets p ON p.id=tp.projet_id JOIN clients c ON c.id=p.client_id WHERE ".$where." AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé') AND tp.statut IN ('A faire','En cours') AND (tp.deadline IS NULL OR tp.deadline<=DATE_ADD(CURDATE(),INTERVAL 15 DAY))",$params)
        ];
    }

    public function getProjectsByType(array $currentUser = null) {
        if (UserScope::isScopedOperationalUser($currentUser)) {
            $counts = [];
            foreach ($this->getScopedProjectRows(UserScope::userId($currentUser), $currentUser) as $row) {
                $projectType = (string) ($row['type_projet'] ?? '');
                $projectId = (int) ($row['project_id'] ?? 0);
                if ($projectType === '' || $projectId <= 0) {
                    continue;
                }
                $counts[$projectType][$projectId] = true;
            }

            $result = [];
            foreach ($counts as $type => $projectIds) {
                $result[] = ['type_projet' => $type, 'total' => count($projectIds)];
            }

            usort($result, static function ($left, $right) {
                return $right['total'] <=> $left['total'];
            });

            return $result;
        }

        $scope=AgencyAccessPolicy::clientSqlScope('c','projects','dashboard_types');
        $stmt=$this->db->prepare("SELECT p.type_projet,COUNT(*) AS total FROM projets p JOIN clients c ON c.id=p.client_id WHERE ".$scope['sql']." AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé') GROUP BY p.type_projet ORDER BY total DESC");
        $stmt->execute($scope['params']);return $stmt->fetchAll();
    }

    public function getCurrentMonthPlans(array $currentUser = null, $workingMonth = null) {
        $monthStart = (preg_match('/^\d{4}-\d{2}$/', (string) $workingMonth) ? $workingMonth : date('Y-m')) . '-01';
        $scope=AgencyAccessPolicy::clientSqlScope('c','projects','dashboard_month');$params=$scope['params'];
        $params['working_month'] = $monthStart;
        $sql="SELECT DISTINCT pm.id,p.id AS projet_id,pm.periode_mois,pm.videos_prevus,pm.videos_livres,pm.visuels_prevus,pm.visuels_livres,pm.livrables_prevus,pm.livrables_livres,pm.statut,p.nom AS projet_nom,c.entreprise
              FROM plans_mensuels pm JOIN projets p ON p.id=pm.projet_id JOIN clients c ON c.id=p.client_id";
        if(UserScope::isScopedOperationalUser($currentUser)){$sql.=' JOIN taches_pipeline scope_tp ON scope_tp.projet_id=p.id AND scope_tp.auteur_id=:user_id AND scope_tp.statut<>\'Bloquee\'';$params['user_id']=UserScope::userId($currentUser);}
        $sql.=" WHERE pm.periode_mois=:working_month AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé') AND ".$scope['sql'].' ORDER BY c.entreprise,p.nom';
        $stmt=$this->db->prepare($sql);$stmt->execute($params);return $stmt->fetchAll();
    }
    public function getUpcomingDeadlines(array $currentUser = null, $workingMonth = null) {
        $monthStart = (preg_match('/^\d{4}-\d{2}$/', (string) $workingMonth) ? $workingMonth : date('Y-m')) . '-01';
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        if(UserScope::isScopedOperationalUser($currentUser))return $this->getScopedVisibleTasks(UserScope::userId($currentUser),$currentUser,"tp.statut IN ('A faire','En cours') AND tp.deadline BETWEEN :month_start AND :month_end AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé')",['month_start'=>$monthStart,'month_end'=>$monthEnd],12);
        $scope=AgencyAccessPolicy::clientSqlScope('c','projects','dashboard_upcoming');
        $sql="SELECT tp.id,tp.titre,tp.type_tache,tp.statut,tp.deadline,u.nom AS auteur,p.nom AS projet_nom,c.entreprise FROM taches_pipeline tp JOIN projets p ON p.id=tp.projet_id JOIN clients c ON c.id=p.client_id LEFT JOIN users u ON u.id=tp.auteur_id WHERE tp.statut IN ('A faire','En cours') AND tp.deadline BETWEEN :month_start AND :month_end AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé') AND ".$scope['sql'].' ORDER BY tp.deadline ASC LIMIT 12';
        $params=array_merge($scope['params'],['month_start'=>$monthStart,'month_end'=>$monthEnd]);$stmt=$this->db->prepare($sql);$stmt->execute($params);return $stmt->fetchAll();
    }
    public function getDelayedTasks(array $currentUser = null, $workingMonth = null) {
        $monthEnd = date('Y-m-t', strtotime((preg_match('/^\d{4}-\d{2}$/', (string) $workingMonth) ? $workingMonth : date('Y-m')) . '-01'));
        if(UserScope::isScopedOperationalUser($currentUser))return $this->getScopedVisibleTasks(UserScope::userId($currentUser),$currentUser,"tp.statut NOT IN ('Terminee','Annulee','Bloquee','Echouee') AND tp.deadline<=:month_end AND tp.deadline<CURDATE() AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé')",['month_end'=>$monthEnd],10);
        $scope=AgencyAccessPolicy::clientSqlScope('c','projects','dashboard_delayed');
        $sql="SELECT tp.id,tp.titre,tp.deadline,tp.statut,p.nom AS projet_nom,c.entreprise FROM taches_pipeline tp JOIN projets p ON p.id=tp.projet_id JOIN clients c ON c.id=p.client_id WHERE tp.statut NOT IN ('Terminee','Annulee','Bloquee','Echouee') AND tp.deadline<=:month_end AND tp.deadline<CURDATE() AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé') AND ".$scope['sql'].' ORDER BY tp.deadline ASC LIMIT 10';
        $params=array_merge($scope['params'],['month_end'=>$monthEnd]);$stmt=$this->db->prepare($sql);$stmt->execute($params);return $stmt->fetchAll();
    }
    public function getPhilsFocus(array $currentUser = null) {
        if(UserScope::isScopedOperationalUser($currentUser))return $this->getTasksToCorrect(UserScope::userId($currentUser),$currentUser);
        $scope=AgencyAccessPolicy::clientSqlScope('c','projects','dashboard_focus');
        $sql="SELECT p.id,p.nom,p.type_projet,p.date_debut,p.date_fin,p.quota_videos_mensuel,p.quota_visuels_mensuel,COUNT(DISTINCT pm.id) AS mois_planifies,COUNT(DISTINCT li.id) AS livrables_generes,SUM(CASE WHEN tp.statut='Terminee' THEN 1 ELSE 0 END) AS taches_terminees,SUM(CASE WHEN tp.statut IN ('A faire','En cours','Bloquee') THEN 1 ELSE 0 END) AS taches_restantes FROM projets p JOIN clients c ON c.id=p.client_id LEFT JOIN plans_mensuels pm ON pm.projet_id=p.id LEFT JOIN livrable_items li ON li.projet_id=p.id LEFT JOIN taches_pipeline tp ON tp.projet_id=p.id WHERE c.entreprise='Galerie PHIL''S' AND ".$scope['sql'].' GROUP BY p.id ORDER BY p.date_fin DESC';
        $stmt=$this->db->prepare($sql);$stmt->execute($scope['params']);return $stmt->fetchAll();
    }

    /**
     * Personal/team work queue. Team visibility is intentionally restricted to
     * non-scoped roles; the controller additionally requires projects.manage.
     */
    public function getMyWorkData(array $currentUser, string $bucket = 'today', string $sort = 'priority', bool $team = false): array {
        $team = $team && !UserScope::isScopedOperationalUser($currentUser);
        // Keep the active queue focused on the current and future editorial
        // cycles. Older monthly work remains available through the History tab.
        $scope = $this->myWorkScope($currentUser, $team, in_array($bucket, ['history', 'failed'], true));
        $counts = $this->myWorkCounts($scope);
        if ($bucket !== 'history') {
            $historyScope = $this->myWorkScope($currentUser, $team, true);
            $historyCounts = $this->myWorkCounts($historyScope);
            $counts['history'] = (int) ($historyCounts['history'] ?? 0);
            $counts['failed'] = (int) ($historyCounts['failed'] ?? 0);
        }
        $rows = $this->myWorkRows($scope, $bucket, $sort);
        return ['tasks' => $rows, 'counts' => $counts, 'scope' => $team ? 'team' : 'personal'];
    }

    public function getMyWorkUnassignedCount(array $currentUser): int {
        if (UserScope::isScopedOperationalUser($currentUser)) return 0;
        $scope = $this->myWorkScope($currentUser, true);
        return (int) ($this->myWorkCounts($scope)['unassigned'] ?? 0);
    }

    private function myWorkScope(array $currentUser, bool $team, bool $history = false): array {
        $access = AgencyAccessPolicy::clientSqlScope('c', 'projects', 'my_work');
        $where = [$access['sql']];
        if (!$history) {
            $where[] = "COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé','Archive')";
        }
        $where[] = $history
            ? "tp.plan_mensuel_id IS NOT NULL AND EXISTS (SELECT 1 FROM plans_mensuels old_pm WHERE old_pm.id=tp.plan_mensuel_id AND old_pm.periode_mois < DATE_FORMAT(CURDATE(), '%Y-%m-01') AND CURDATE() > DATE_ADD(LAST_DAY(old_pm.periode_mois), INTERVAL 7 DAY))"
            : "(tp.plan_mensuel_id IS NULL OR EXISTS (SELECT 1 FROM plans_mensuels active_pm WHERE active_pm.id=tp.plan_mensuel_id AND (active_pm.periode_mois >= DATE_FORMAT(CURDATE(), '%Y-%m-01') OR CURDATE() <= DATE_ADD(LAST_DAY(active_pm.periode_mois), INTERVAL 7 DAY))))";
        if (!$history) {
            // Keep the active queue actionable: show pending work only once it
            // is due within the next 15 days. Completed and undated tasks stay
            // visible, and historical months remain available in their tab.
            $where[] = "(tp.statut NOT IN ('Bloquee','A faire','En cours') OR tp.deadline IS NULL OR tp.deadline <= DATE_ADD(CURDATE(), INTERVAL 15 DAY))";
        }
        $params = $access['params'];
        if (UserScope::isScopedOperationalUser($currentUser)) {
            $types = UserScope::allowedTaskTypes($currentUser);
            $userId = UserScope::userId($currentUser);
            if (!$userId || !$types) {
                $where[] = '1 = 0';
            } else {
                $where[] = 'tp.auteur_id = :my_work_author';
                $params['my_work_author'] = $userId;
                $typeKeys = [];
                foreach (array_values($types) as $index => $type) {
                    $key = 'my_work_type_' . $index;
                    $typeKeys[] = ':' . $key;
                    $params[$key] = $type;
                }
                $where[] = 'tp.type_tache IN (' . implode(',', $typeKeys) . ')';
            }
        } elseif (!$team) {
            $userId = UserScope::userId($currentUser);
            if (!$userId) $where[] = '1 = 0';
            else {
                $where[] = 'tp.auteur_id = :my_work_author';
                $params['my_work_author'] = $userId;
            }
        }
        return ['sql' => implode(' AND ', $where), 'params' => $params];
    }

    private function myWorkCounts(array $scope): array {
        $sql = "SELECT
            SUM(CASE WHEN tp.statut IN ('A faire','En cours') AND tp.deadline = CURDATE() THEN 1 ELSE 0 END) AS today,
            SUM(CASE WHEN tp.statut IN ('A faire','En cours') AND tp.deadline < CURDATE() THEN 1 ELSE 0 END) AS overdue,
            SUM(CASE WHEN tp.statut IN ('A faire','En cours') AND (tp.deadline > CURDATE() OR tp.deadline IS NULL) THEN 1 ELSE 0 END) AS upcoming,
            SUM(CASE WHEN tp.statut IN ('A faire','En cours') THEN 1 ELSE 0 END) AS todo,
            SUM(CASE WHEN tp.statut = 'Terminee' THEN 1 ELSE 0 END) AS done,
            SUM(CASE WHEN tp.statut = 'Echouee' THEN 1 ELSE 0 END) AS failed,
            SUM(CASE WHEN tp.statut = 'Bloquee' THEN 1 ELSE 0 END) AS blocked,
            SUM(CASE WHEN (tp.statut = 'Annulee' AND tp.type_tache IN ('Brief','Script','Production','Tournage','Montage'))
                OR EXISTS (SELECT 1 FROM taches_pipeline rejected WHERE rejected.parent_task_id = tp.id AND rejected.validation_decision = 'Non valide') THEN 1 ELSE 0 END) AS corrections,
            SUM(CASE WHEN tp.type_tache IN ('Validation interne','Validation client') AND tp.statut IN ('A faire','En cours')
                AND COALESCE(tp.validation_decision,'') NOT IN ('Valide','Non valide','Non requis') THEN 1 ELSE 0 END) AS approvals,
            SUM(CASE WHEN tp.auteur_id IS NULL AND tp.statut IN ('A faire','En cours') THEN 1 ELSE 0 END) AS unassigned
            ,COUNT(*) AS history
            FROM taches_pipeline tp JOIN projets p ON p.id=tp.projet_id JOIN clients c ON c.id=p.client_id
            WHERE {$scope['sql']}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($scope['params']);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        foreach (['today','overdue','upcoming','todo','done','failed','blocked','corrections','approvals','unassigned'] as $key) {
            $row[$key] = (int) ($row[$key] ?? 0);
        }
        return $row;
    }

    private function myWorkRows(array $scope, string $bucket, string $sort): array {
        $filters = [
            'today' => "tp.statut IN ('A faire','En cours') AND tp.deadline=CURDATE()",
            'overdue' => "tp.statut IN ('A faire','En cours') AND tp.deadline<CURDATE()",
            'upcoming' => "tp.statut IN ('A faire','En cours') AND (tp.deadline>CURDATE() OR tp.deadline IS NULL)",
            'todo' => "tp.statut IN ('A faire','En cours')",
            'done' => "tp.statut='Terminee'",
            'failed' => "tp.statut='Echouee'",
            'corrections' => "(tp.statut='Annulee' AND tp.type_tache IN ('Brief','Script','Production','Tournage','Montage')) OR EXISTS (SELECT 1 FROM taches_pipeline rejected WHERE rejected.parent_task_id=tp.id AND rejected.validation_decision='Non valide')",
            'approvals' => "tp.type_tache IN ('Validation interne','Validation client') AND tp.statut IN ('A faire','En cours') AND COALESCE(tp.validation_decision,'') NOT IN ('Valide','Non valide','Non requis')",
            'blocked' => "tp.statut='Bloquee'",
            'unassigned' => "tp.auteur_id IS NULL AND tp.statut IN ('A faire','En cours')",
            'history' => '1 = 1',
        ];
        if (!isset($filters[$bucket])) $bucket = 'today';
        $order = $sort === 'deadline'
            ? "CASE WHEN tp.deadline IS NULL THEN 1 ELSE 0 END, tp.deadline ASC, tp.id ASC"
            : "CASE WHEN tp.deadline<CURDATE() AND tp.statut IN ('A faire','En cours') THEN 0 WHEN tp.deadline=CURDATE() THEN 1 WHEN tp.statut='En cours' THEN 2 ELSE 3 END, CASE WHEN tp.deadline IS NULL THEN 1 ELSE 0 END, tp.deadline ASC, tp.id ASC";
        if ($bucket === 'done') $order = "CASE WHEN tp.deadline IS NULL THEN 1 ELSE 0 END, tp.deadline DESC, tp.id DESC";
        $sql = "SELECT tp.id,tp.titre,tp.type_tache,tp.statut,tp.deadline,tp.validation_decision,tp.auteur_id,
                    u.nom AS auteur,p.id AS projet_id,p.nom AS projet_nom,c.entreprise,
                    parent.id AS parent_task_id,parent.titre AS parent_task_title,
                    (SELECT MAX(rejected.validation_commentaire) FROM taches_pipeline rejected WHERE rejected.parent_task_id=tp.id AND rejected.validation_decision='Non valide') AS correction_commentaire
                FROM taches_pipeline tp
                JOIN projets p ON p.id=tp.projet_id
                JOIN clients c ON c.id=p.client_id
                LEFT JOIN users u ON u.id=tp.auteur_id
                LEFT JOIN taches_pipeline parent ON parent.id=tp.parent_task_id
                WHERE {$scope['sql']} AND ({$filters[$bucket]})
                ORDER BY {$order} LIMIT 100";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($scope['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getScopedOverviewStats(array $currentUser) {
        $userId = UserScope::userId($currentUser);
        $visibleProjects = $this->getScopedProjectRows($userId, $currentUser);
        $clientIds = [];
        $projectIds = [];
        $subscriptionProjectIds = [];
        $seaProjectIds = [];

        foreach ($visibleProjects as $row) {
            $clientIds[(int) $row['client_id']] = true;
            $projectIds[(int) $row['project_id']] = true;

            if (in_array($row['type_projet'], ['Abonnement mensuel', 'Abonnement mixte'], true)) {
                $subscriptionProjectIds[(int) $row['project_id']] = true;
            }

            if (($row['type_projet'] ?? null) === 'SEA ponctuel') {
                $seaProjectIds[(int) $row['project_id']] = true;
            }
        }

        return [
            'clients' => count($clientIds),
            'projets' => count($projectIds),
            'abonnements' => count($subscriptionProjectIds),
            'sea' => count($seaProjectIds),
            'taches_en_retard' => count($this->getScopedVisibleTasks($userId, $currentUser, "tp.statut IN ('A faire','En cours') AND tp.deadline < CURDATE() AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé')", [], null)),
            'taches_a_faire' => count($this->getScopedVisibleTasks($userId, $currentUser, "tp.statut IN ('A faire', 'En cours') AND (tp.deadline IS NULL OR tp.deadline<=DATE_ADD(CURDATE(),INTERVAL 15 DAY)) AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé')", [], null)),
            'corrections' => count($this->getTasksToCorrect($userId, $currentUser, null))
        ];
    }

    private function getScopedPendingTasks($userId, array $currentUser = null) {
        return $this->getScopedVisibleTasks($userId, $currentUser, "tp.statut IN ('A faire', 'En cours') AND (tp.deadline IS NULL OR tp.deadline<=DATE_ADD(CURDATE(),INTERVAL 15 DAY)) AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé')", [], 12);
    }

    private function getTasksToCorrect($userId, array $currentUser = null, $limit = 10) {
        $sql = "SELECT DISTINCT tp.id, tp.titre, tp.type_tache, tp.statut, tp.deadline, p.nom AS projet_nom, c.entreprise,
                       validation.type_tache AS validation_type, validation.validation_commentaire
                FROM taches_pipeline tp
                JOIN projets p ON p.id = tp.projet_id
                JOIN clients c ON c.id = p.client_id
                                LEFT JOIN taches_pipeline validation ON validation.parent_task_id = tp.id
                WHERE tp.auteur_id = :user_id AND c.tenant_id = :dashboard_tenant
                                    AND tp.statut <> 'Bloquee'
                                    AND (
                                        validation.validation_decision = 'Non valide'
                                        OR tp.statut = 'Annulee'
                                    )
                ORDER BY CASE WHEN tp.deadline IS NULL THEN 1 ELSE 0 END, tp.deadline ASC, tp.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId,'dashboard_tenant'=>TenantGuard::tenantId()]);
        $tasks = $this->filterVisibleOperationalTasks($stmt->fetchAll(), $currentUser, 'type_tache');
        if ($limit === null) {
            return $tasks;
        }

        return array_slice($tasks, 0, (int) $limit);
    }

    private function getScopedVisibleTasks($userId, array $currentUser = null, $whereClause = '1 = 1', array $params = [], $limit = 12) {
        $sql = "SELECT tp.id, tp.titre, tp.type_tache, tp.statut, tp.deadline, u.nom AS auteur, p.nom AS projet_nom, c.entreprise
                FROM taches_pipeline tp
                JOIN projets p ON p.id = tp.projet_id
                JOIN clients c ON c.id = p.client_id
                LEFT JOIN users u ON u.id = tp.auteur_id
                WHERE tp.auteur_id = :user_id AND c.tenant_id = :dashboard_tenant
                  AND " . $whereClause . "
                ORDER BY CASE WHEN tp.deadline IS NULL THEN 1 ELSE 0 END, tp.deadline ASC, tp.id ASC";

        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_merge(['user_id' => $userId,'dashboard_tenant'=>TenantGuard::tenantId()], $params));
        return $this->filterVisibleOperationalTasks($stmt->fetchAll(), $currentUser, 'type_tache');
    }

    private function getScopedProjectRows($userId, array $currentUser = null) {
        $sql = "SELECT tp.type_tache, p.id AS project_id, p.client_id, p.type_projet
                FROM taches_pipeline tp
                JOIN projets p ON p.id = tp.projet_id
                JOIN clients c ON c.id = p.client_id
                WHERE tp.auteur_id = :user_id AND c.tenant_id = :dashboard_tenant
                  AND tp.statut <> 'Bloquee'
                  AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Termine','Terminé')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId,'dashboard_tenant'=>TenantGuard::tenantId()]);
        return $this->filterVisibleOperationalTasks($stmt->fetchAll(), $currentUser, 'type_tache');
    }

    private function filterVisibleOperationalTasks(array $rows, array $currentUser = null, $taskTypeKey = 'type_tache') {
        if (!UserScope::isScopedOperationalUser($currentUser)) {
            return $rows;
        }

        return array_values(array_filter($rows, static function ($row) use ($currentUser, $taskTypeKey) {
            return UserScope::canAccessTaskType($currentUser, $row[$taskTypeKey] ?? null);
        }));
    }

    private function scalar($sql) {
        return (int) $this->db->query($sql)->fetchColumn();
    }

    private function scalarPrepared($sql, array $params) {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
