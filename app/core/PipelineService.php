<?php
class PipelineService {
    public static function syncProject($projectId) {
        $pdo = Database::getConnection();
        $project = self::getProject($pdo, $projectId);
        if (!$project) {
            return;
        }

        $cadenceHistory=CadenceRevision::decode((string)($project['publication_rules']??''));
        $hasCadenceHistory=!empty($cadenceHistory['revisions']);
        $firstRevision=$hasCadenceHistory?min(array_keys($cadenceHistory['revisions'])):null;
        if(!$hasCadenceHistory)self::cleanupLegacyTasks($pdo, $project['id']);

        $periods = self::buildMonthlyPeriods($project['date_debut'], $project['date_fin'], $project['duree_mois'] ?? null);
        if(!$hasCadenceHistory)self::pruneExtraPlans($pdo, $project['id'], $periods);
        if(!$hasCadenceHistory)self::ensureProjectOnboarding($pdo, $project);

        $videoMonthlyCap=max(0,(int)($project['quota_videos_mensuel']??0));
        $visualMonthlyCap=max(0,(int)($project['quota_visuels_mensuel']??0));
        foreach ($periods as $index => $period) {
            if($hasCadenceHistory && ($period->format('Y-m')<$firstRevision || $period->format('Y-m')<date('Y-m')))continue;
            unset($project['_cadence']);
            $rules=CadenceRevision::rules((string)($project['publication_rules']??''),$period->format('Y-m'));
            if($rules){
                $project['_cadence']=EditorialCadence::dates($rules,$project['date_debut'],$project['date_fin'],$period->format('Y-m'));
                if($videoMonthlyCap>0)$project['_cadence']['Video']=array_slice($project['_cadence']['Video'],0,$videoMonthlyCap);
                if($visualMonthlyCap>0)$project['_cadence']['Visuel']=array_slice($project['_cadence']['Visuel'],0,$visualMonthlyCap);
                $project['quota_videos_mensuel']=count($project['_cadence']['Video']);
                $project['quota_visuels_mensuel']=count($project['_cadence']['Visuel']);
            }
            $planId = self::ensureMonthlyPlan($pdo, $project, $period, $index + 1);
            $monthWithArticle = self::monthLabelWithArticle($period);
            $strategyId = self::ensureTask($pdo, [
                'projet_id' => $project['id'],
                'plan_mensuel_id' => $planId,
                'livrable_item_id' => null,
                'parent_task_id' => null,
                'titre' => 'Strategie du mois ' . $monthWithArticle,
                'type_tache' => 'Strategie',
                'auteur_id' => $project['charge_compte_id'],
                'statut' => 'A faire',
                'deadline' => self::formatDate(clone $period, -10),
                'ordre_pipeline' => 1,
                'notes' => 'Definir l angle editorial, les objectifs et les sujets du mois.'
            ]);

            $calendarId = self::ensureTask($pdo, [
                'projet_id' => $project['id'],
                'plan_mensuel_id' => $planId,
                'livrable_item_id' => null,
                'parent_task_id' => $strategyId,
                'titre' => 'Importer le calendrier et les briefs/scripts du mois ' . $monthWithArticle,
                'type_tache' => 'Calendrier',
                'auteur_id' => $project['charge_compte_id'],
                'statut' => 'Bloquee',
                'deadline' => self::formatDate(clone $period, -7),
                'ordre_pipeline' => 2,
                'notes' => 'Tache mensuelle unique pour importer ou mettre a jour le calendrier, les fiches contenu et les briefs/scripts. Les taches individuelles restent disponibles pour le travail detaille.'
            ]);

            $interactionId = self::ensureTask($pdo, [
                'projet_id' => $project['id'],
                'plan_mensuel_id' => $planId,
                'livrable_item_id' => null,
                'parent_task_id' => $calendarId,
                'titre' => 'Gestion interactions du mois ' . $monthWithArticle,
                'type_tache' => 'Interactions',
                'auteur_id' => $project['cm_id'],
                'statut' => 'Bloquee',
                'deadline' => self::formatDate(clone $period, 20),
                'ordre_pipeline' => 8,
                'notes' => 'Assurer les reponses aux commentaires et messages pendant la periode de publication.'
            ]);

            $reportingId = self::ensureTask($pdo, [
                'projet_id' => $project['id'],
                'plan_mensuel_id' => $planId,
                'livrable_item_id' => null,
                'parent_task_id' => $interactionId,
                'titre' => 'Reporting du mois ' . $monthWithArticle,
                'type_tache' => 'Reporting',
                'auteur_id' => $project['charge_compte_id'],
                'statut' => 'Bloquee',
                'deadline' => self::formatDate(clone $period, 26),
                'ordre_pipeline' => 9,
                'notes' => 'Consolider les resultats du mois et preparer la restitution client.'
            ]);

            self::ensureTask($pdo, [
                'projet_id' => $project['id'],
                'plan_mensuel_id' => $planId,
                'livrable_item_id' => null,
                'parent_task_id' => $reportingId,
                'titre' => 'Optimisation du mois ' . $monthWithArticle,
                'type_tache' => 'Optimisation',
                'auteur_id' => $project['charge_compte_id'],
                'statut' => 'Bloquee',
                'deadline' => self::formatDate(clone $period, 28),
                'ordre_pipeline' => 10,
                'notes' => 'Ajuster les formats, messages et tests a lancer pour le mois suivant.'
            ]);

            self::ensureDeliverableChain($pdo, $project, $planId, $calendarId, 'Video', (int) $project['quota_videos_mensuel'], $period);
            self::ensureDeliverableChain($pdo, $project, $planId, $calendarId, 'Visuel', (int) $project['quota_visuels_mensuel'], $period);
            if(isset($project['_cadence'])){
                $finalStage=($project['mode_livraison']??'publication')==='fichiers'?'Livraison':'Publication';
                self::reconcileCadenceExtras($pdo,$planId,'Video',(int)$project['quota_videos_mensuel'],$finalStage);
                self::reconcileCadenceExtras($pdo,$planId,'Visuel',(int)$project['quota_visuels_mensuel'],$finalStage);
            }
            if(!$hasCadenceHistory)self::syncContentReadinessForPlan($planId);
            if($hasCadenceHistory){
                $actual=$pdo->prepare("UPDATE plans_mensuels SET videos_prevus=(SELECT COUNT(*) FROM livrable_items WHERE plan_mensuel_id=? AND type_livrable='Video' AND origine='forfait' AND COALESCE(statut,'') NOT IN ('Annule','Exclu')),visuels_prevus=(SELECT COUNT(*) FROM livrable_items WHERE plan_mensuel_id=? AND type_livrable='Visuel' AND origine='forfait' AND COALESCE(statut,'') NOT IN ('Annule','Exclu')),livrables_prevus=(SELECT COUNT(*) FROM livrable_items WHERE plan_mensuel_id=? AND origine='forfait' AND COALESCE(statut,'') NOT IN ('Annule','Exclu')) WHERE id=?");
                $actual->execute([$planId,$planId,$planId,$planId]);
            }
        }

        if(!$hasCadenceHistory)self::reconcileTaskTransitions($pdo, (int) $project['id']);
    }

    /** Update inherited assignees without rebuilding dates, slots, or workflow states. */
    public static function syncProjectAssignees(int $projectId, array $previousProject): void {
        $pdo=Database::getConnection();
        $project=self::getProject($pdo,$projectId);
        if(!$project)return;
        $oldCreative=self::getCreativeOwnerId($previousProject);
        $newCreative=self::getCreativeOwnerId($project);
        $oldCamera=self::getCameraOwnerId($previousProject);
        $newCamera=self::getCameraOwnerId($project);
        $oldEditor=self::getVideoEditorOwnerId($previousProject);
        $newEditor=self::getVideoEditorOwnerId($project);
        $oldValidationClient=self::getValidationClientOwnerId($previousProject);
        $newValidationClient=self::getValidationClientOwnerId($project);
        $tenantStmt=$pdo->prepare('SELECT c.tenant_id FROM projets p JOIN clients c ON c.id=p.client_id WHERE p.id=?');$tenantStmt->execute([$projectId]);$tenant=(int)$tenantStmt->fetchColumn();
        $oldValidationInternal=(int)($previousProject['_validation_internal_assignee_id']??($previousProject['charge_compte_id']??0));
        $newValidationInternal=ValidationPolicy::internalAssigneeId($tenant,$projectId,$project['charge_compte_id']??null);
        $owners=[
            'Strategie'=>[$previousProject['charge_compte_id']??null,$project['charge_compte_id']??null],
            'Calendrier'=>[$previousProject['charge_compte_id']??null,$project['charge_compte_id']??null],
            'Reporting'=>[$previousProject['charge_compte_id']??null,$project['charge_compte_id']??null],
            'Optimisation'=>[$previousProject['charge_compte_id']??null,$project['charge_compte_id']??null],
            'Validation interne'=>[$oldValidationInternal?:null,$newValidationInternal?:null],
            'Interactions'=>[$previousProject['cm_id']??null,$project['cm_id']??null],
            'Publication'=>[$previousProject['cm_id']??null,$project['cm_id']??null],
            'Collecte KPI'=>[$previousProject['cm_id']??null,$project['cm_id']??null],
            'Script'=>[$oldCreative,$newCreative],'Brief'=>[$oldCreative,$newCreative],'Production'=>[$oldCreative,$newCreative],
            'Tournage'=>[$oldCamera,$newCamera],'Montage'=>[$oldEditor,$newEditor],
            'Validation client'=>[$oldValidationClient,$newValidationClient],
            'Livraison'=>[$previousProject['charge_clientele_id']??($previousProject['charge_compte_id']??null),$project['charge_clientele_id']??($project['charge_compte_id']??null)],
            'Onboarding'=>[$previousProject['charge_compte_id']??null,$project['charge_compte_id']??null],
        ];
        $query=$pdo->prepare('SELECT id,type_tache,auteur_id FROM taches_pipeline WHERE projet_id=?');
        $query->execute([$projectId]);
        $update=$pdo->prepare('UPDATE taches_pipeline SET auteur_id=? WHERE id=?');
        foreach($query->fetchAll(PDO::FETCH_ASSOC) as $task){
            $type=(string)$task['type_tache'];
            if(!isset($owners[$type]))continue;
            [$oldOwner,$newOwner]=$owners[$type];
            if((int)($task['auteur_id']??0)===(int)($oldOwner??0))$update->execute([$newOwner?:null,(int)$task['id']]);
        }
    }

    /** Switch only the final task for each deliverable; keep its planned date untouched. */
    public static function syncProjectDeliveryMode(int $projectId): void {
        $pdo=Database::getConnection();
        $project=self::getProject($pdo,$projectId);
        if(!$project)return;
        $filesOnly=($project['mode_livraison']??'publication')==='fichiers';
        $items=$pdo->prepare("SELECT * FROM livrable_items WHERE projet_id=? AND COALESCE(statut,'') NOT IN ('Annule','Exclu') ORDER BY id");
        $items->execute([$projectId]);
        foreach($items->fetchAll(PDO::FETCH_ASSOC) as $item){
            $tasksQuery=$pdo->prepare('SELECT id,type_tache,statut,auteur_id FROM taches_pipeline WHERE livrable_item_id=?');
            $tasksQuery->execute([(int)$item['id']]);
            $tasks=[];foreach($tasksQuery->fetchAll(PDO::FETCH_ASSOC) as $task)$tasks[(string)$task['type_tache']]=$task;
            $publication=$tasks['Publication']??null;$kpi=$tasks['Collecte KPI']??null;$delivery=$tasks['Livraison']??null;
            $published=(string)($item['statut']??'')==='Publie'||(($publication['statut']??'')==='Terminee');
            if($filesOnly){
                if($published)continue;
                if(in_array('En cours',[$publication['statut']??null,$kpi['statut']??null],true))throw new RuntimeException('Terminez ou annulez la publication ou la collecte en cours avant de passer ce projet en livraison de fichiers.');
                foreach([$publication,$kpi] as $oldTask){if($oldTask&&$oldTask['statut']!=='Terminee')$pdo->prepare("UPDATE taches_pipeline SET statut='Annulee' WHERE id=?")->execute([(int)$oldTask['id']]);}
                $parent=self::deliveryParentTask($tasks);
                $owner=$project['charge_clientele_id']?:$project['charge_compte_id'];
                self::upsertModeTask($pdo,$delivery,(int)$project['id'],(int)$item['plan_mensuel_id'],(int)$item['id'],$parent,'Livraison '.strtolower((string)$item['type_livrable']).' #'.(int)$item['numero_ordre'],'Livraison',$owner,(string)$item['date_prevue'],(string)$item['type_livrable']==='Video'?8:7,'Remettre les fichiers finaux au client et confirmer la livraison.');
            }else{
                if(($delivery['statut']??'')==='En cours')throw new RuntimeException('Terminez ou annulez la livraison en cours avant de réactiver le suivi des publications.');
                if($delivery&&$delivery['statut']!=='Terminee')$pdo->prepare("UPDATE taches_pipeline SET statut='Annulee' WHERE id=?")->execute([(int)$delivery['id']]);
                $parent=self::deliveryParentTask($tasks);
                $date=(string)$item['date_prevue'];
                $publicationId=self::upsertModeTask($pdo,$publication,(int)$project['id'],(int)$item['plan_mensuel_id'],(int)$item['id'],$parent,'Publication '.strtolower((string)$item['type_livrable']).' #'.(int)$item['numero_ordre'],'Publication',$project['cm_id'],$date,(string)$item['type_livrable']==='Video'?8:7,'Publier le contenu selon le calendrier valide.');
                self::upsertModeTask($pdo,$kpi,(int)$project['id'],(int)$item['plan_mensuel_id'],(int)$item['id'],$publicationId,'Collecte KPI '.strtolower((string)$item['type_livrable']).' #'.(int)$item['numero_ordre'],'Collecte KPI',$project['cm_id'],(new DateTimeImmutable($date))->modify('+14 days')->format('Y-m-d'),(string)$item['type_livrable']==='Video'?9:8,'Collecter les performances 14 jours apres la publication.');
            }
            (new CalendrierModel())->syncDeliverableStatus((int)$item['id']);
        }
    }

    private static function deliveryParentTask(array $tasks): ?int {
        foreach(['Validation client','Validation interne','Montage','Production'] as $type){
            if(!empty($tasks[$type]['id'])&&($tasks[$type]['statut']??'')!=='Annulee')return (int)$tasks[$type]['id'];
        }
        return null;
    }

    private static function upsertModeTask(PDO $pdo,?array $existing,int $projectId,int $planId,int $itemId,?int $parentId,string $title,string $type,$owner,string $deadline,int $order,string $notes): int {
        $desiredStatus='Bloquee';
        if($parentId){$parent=$pdo->prepare('SELECT statut FROM taches_pipeline WHERE id=?');$parent->execute([$parentId]);if($parent->fetchColumn()==='Terminee')$desiredStatus='A faire';}
        $status=$existing&&in_array((string)$existing['statut'],['Terminee','En cours'],true)?$existing['statut']:$desiredStatus;
        $assigned=$existing&&!empty($existing['auteur_id'])?$existing['auteur_id']:$owner;
        if($existing){
            $pdo->prepare('UPDATE taches_pipeline SET parent_task_id=?,titre=?,auteur_id=?,statut=?,deadline=?,ordre_pipeline=?,notes=? WHERE id=?')->execute([$parentId,$title,$assigned,$status,$deadline,$order,$notes,(int)$existing['id']]);
            return (int)$existing['id'];
        }
        $pdo->prepare('INSERT INTO taches_pipeline (projet_id,plan_mensuel_id,livrable_item_id,parent_task_id,titre,type_tache,auteur_id,statut,deadline,ordre_pipeline,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute([$projectId,$planId,$itemId,$parentId,$title,$type,$owner,$status,$deadline,$order,$notes]);
        return (int)$pdo->lastInsertId();
    }

    public static function createDirectDeliverable(int $projectId, int $planId, string $type, string $title, string $date, string $channel, array $files, string $caption = ''): int {
        $pdo = Database::getConnection();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $project = self::getProject($pdo, $projectId);
            if (!$project) throw new RuntimeException('Projet introuvable.');
            $planQuery = $pdo->prepare('SELECT id,periode_mois FROM plans_mensuels WHERE id=:plan AND projet_id=:project LIMIT 1 FOR UPDATE');
            $planQuery->execute(['plan' => $planId, 'project' => $projectId]);
            $plan = $planQuery->fetch(PDO::FETCH_ASSOC);
            if (!$plan) throw new RuntimeException('Le calendrier mensuel sélectionné ne correspond pas à ce projet.');
            if (!in_array($type, ['Video', 'Visuel'], true)) throw new RuntimeException('Choisissez un type de contenu valide.');
            if ($title === '' || mb_strlen($title) > 190) throw new RuntimeException('Le titre est obligatoire et limité à 190 caractères.');
            if ($channel === '' || mb_strlen($channel) > 100) throw new RuntimeException('Le réseau de publication est obligatoire.');
            $validDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$validDate || $validDate->format('Y-m-d') !== $date || substr($date, 0, 7) !== substr((string) $plan['periode_mois'], 0, 7)) throw new RuntimeException('La date doit être valide et appartenir au mois du calendrier sélectionné.');
            $previewExtensions = $type === 'Video' ? ['mp4', 'mov'] : ['jpg', 'jpeg', 'png', 'webp'];
            $hasPreview = false;
            foreach ($files as $file) {
                $extension = strtolower(pathinfo((string) ($file['path'] ?? $file['name'] ?? ''), PATHINFO_EXTENSION));
                if (in_array($extension, $previewExtensions, true)) { $hasPreview = true; break; }
            }
            if (!$hasPreview) throw new RuntimeException('Ajoutez au moins un aperçu publiable (image pour un visuel, MP4/MOV pour une vidéo).');

            $calendarQuery = $pdo->prepare("SELECT id,statut FROM taches_pipeline WHERE projet_id=:project AND plan_mensuel_id=:plan AND type_tache='Calendrier' ORDER BY id LIMIT 1");
            $calendarQuery->execute(['project' => $projectId, 'plan' => $planId]);
            $calendarTask = $calendarQuery->fetch(PDO::FETCH_ASSOC);
            if (!$calendarTask) throw new RuntimeException('La tâche Calendrier de ce mois est introuvable. Synchronisez d’abord le pipeline du projet.');

            $orderQuery = $pdo->prepare('SELECT COALESCE(MAX(numero_ordre),0)+1 FROM livrable_items WHERE plan_mensuel_id=:plan AND type_livrable=:type');
            $orderQuery->execute(['plan' => $planId, 'type' => $type]);
            $order = max(1, (int) $orderQuery->fetchColumn());
            $period = new DateTimeImmutable((string) $plan['periode_mois']);
            $itemQuery = $pdo->prepare("INSERT INTO livrable_items (projet_id,plan_mensuel_id,type_livrable,numero_ordre,origine,titre,statut,date_prevue,canal,pieces_jointes) VALUES (:project,:plan,:type,:order,'direct',:title,'Planifie',:date,:channel,:files)");
            $itemQuery->execute([
                'project' => $projectId, 'plan' => $planId, 'type' => $type, 'order' => $order,
                'title' => $title, 'date' => $date, 'channel' => $channel,
                'files' => json_encode(array_values($files), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            $itemId = (int) $pdo->lastInsertId();
            self::ensureContentItem($pdo, $project, $planId, $itemId, $type, $order, DateTime::createFromImmutable($period));
            $contentQuery = $pdo->prepare('UPDATE contenus SET sujet=:title,message=:caption,reseau_cible=:channel,statut=\'En production\' WHERE livrable_item_id=:item');
            $contentQuery->execute(['title' => $title, 'caption' => $caption, 'channel' => $channel, 'item' => $itemId]);

            self::ensureDeliverableChain($pdo, $project, $planId, (int) $calendarTask['id'], $type, $order, DateTime::createFromImmutable($period), $order);
            $completedStages = $type === 'Video' ? ['Script', 'Tournage', 'Montage'] : ['Brief', 'Production'];
            $finish = $pdo->prepare("UPDATE taches_pipeline SET statut='Terminee',notes=CONCAT(COALESCE(notes,''),' Contenu importé comme déjà produit; aucun brief préalable.') WHERE livrable_item_id=:item AND type_tache=:stage");
            foreach ($completedStages as $stage) $finish->execute(['item' => $itemId, 'stage' => $stage]);
            $dateStages = ['Script' => -6, 'Brief' => -6, 'Tournage' => -4, 'Production' => -3, 'Montage' => -2, 'Validation interne' => -2, 'Validation client' => -1, 'Publication' => 0, 'Livraison' => 0, 'Collecte KPI' => 14];
            $deadline = $pdo->prepare('UPDATE taches_pipeline SET deadline=:deadline WHERE livrable_item_id=:item AND type_tache=:stage');
            $publicationDate = new DateTimeImmutable($date);
            foreach ($dateStages as $stage => $offset) $deadline->execute(['deadline' => $publicationDate->modify(($offset >= 0 ? '+' : '') . $offset . ' days')->format('Y-m-d'), 'item' => $itemId, 'stage' => $stage]);
            if ((string) ($calendarTask['statut'] ?? '') === 'Terminee') self::unlockChildren((int) $calendarTask['id']);
            (new CalendrierModel())->syncDeliverableStatus($itemId);
            if ($ownsTransaction) $pdo->commit();
            return $itemId;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function unlockChildren($taskId) {
        $pdo = Database::getConnection();
        $visited = [];
        $unlock = function ($parentId) use (&$unlock, &$visited, $pdo) {
            $parentId = (int) $parentId;
            if ($parentId <= 0 || isset($visited[$parentId])) return;
            $visited[$parentId] = true;
            $stmt = $pdo->prepare("UPDATE taches_pipeline SET statut = 'A faire', validation_decision = CASE WHEN type_tache IN ('Validation interne','Validation client') AND validation_decision = 'Non valide' THEN NULL ELSE validation_decision END, validation_commentaire = CASE WHEN type_tache IN ('Validation interne','Validation client') AND validation_decision = 'Non valide' THEN '' ELSE validation_commentaire END WHERE parent_task_id = ? AND (statut IN ('Bloquee', 'Annulee') OR (type_tache IN ('Validation interne','Validation client') AND validation_decision = 'Non valide'))");
            $stmt->execute([$parentId]);
            $children = $pdo->prepare("SELECT id FROM taches_pipeline WHERE parent_task_id = ? AND statut = 'Terminee'");
            $children->execute([$parentId]);
            foreach ($children->fetchAll(PDO::FETCH_COLUMN) as $completedChild) $unlock((int) $completedChild);
        };
        $unlock($taskId);
    }

    public static function unlockChildrenIfParentCompleted($taskId) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT parent.statut FROM taches_pipeline child LEFT JOIN taches_pipeline parent ON parent.id = child.parent_task_id WHERE child.id = ? LIMIT 1");
        $stmt->execute([(int) $taskId]);
        if ($stmt->fetchColumn() === 'Terminee') self::unlockChildren((int) $taskId);
    }

    public static function syncContentReadinessForPlan($planId) {
        $planId = (int) $planId;
        if ($planId <= 0) {
            return;
        }

        $pdo = Database::getConnection();
        $sql = "SELECT tp.id, tp.statut, tp.type_tache,
                       pm.objectif_mois, pm.temps_forts_mois,
                       p.campagne_id,li.origine,li.pieces_jointes,li.date_prevue,li.titre AS livrable_titre,
                       ct.sujet, ct.message, ct.objectif_publication, ct.cible_libre, ct.persona_id, ct.reseau_cible
                FROM taches_pipeline tp
                JOIN plans_mensuels pm ON pm.id = tp.plan_mensuel_id
                JOIN projets p ON p.id = tp.projet_id
                LEFT JOIN livrable_items li ON li.id = tp.livrable_item_id
                LEFT JOIN contenus ct ON ct.livrable_item_id = tp.livrable_item_id
                WHERE tp.plan_mensuel_id = :plan_id
                  AND tp.type_tache IN ('Brief', 'Script')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['plan_id' => $planId]);

        $update = $pdo->prepare('UPDATE taches_pipeline SET statut = :statut WHERE id = :id');
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (in_array((string) $row['statut'], ['En cours', 'Terminee', 'Annulee', 'Echouee'], true)) {
                continue;
            }

            $contentReady = self::isContentReady($row);
            $newStatus = $contentReady ? 'A faire' : 'Bloquee';
            if ($newStatus !== (string) $row['statut']) {
                $update->execute([
                    'statut' => $newStatus,
                    'id' => $row['id']
                ]);
            }
        }
    }

    public static function syncContentStatusByDeliverable($deliverableId) {
        $deliverableId = (int) $deliverableId;
        if ($deliverableId <= 0) {
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT ct.id,
                                      tp.type_tache,
                                      tp.statut
                               FROM contenus ct
                               LEFT JOIN taches_pipeline tp ON tp.livrable_item_id = ct.livrable_item_id
                               WHERE ct.livrable_item_id = :deliverable_id");
        $stmt->execute(['deliverable_id' => $deliverableId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            return;
        }

        $contentId = (int) ($rows[0]['id'] ?? 0);
        if ($contentId <= 0) {
            return;
        }

        $statusByTask = [];
        foreach ($rows as $row) {
            if (!empty($row['type_tache'])) {
                $statusByTask[$row['type_tache']] = $row['statut'];
            }
        }

        $contentStatus = 'Strategique defini';
        if (($statusByTask['Publication'] ?? '') === 'Terminee') {
            $contentStatus = 'Publie';
        } elseif (($statusByTask['Validation client'] ?? '') === 'Terminee') {
            $contentStatus = 'Finalise';
        } elseif (array_intersect($statusByTask, ['En cours', 'Terminee'])) {
            $contentStatus = 'En production';
        } elseif (($statusByTask['Brief'] ?? '') === 'A faire' || ($statusByTask['Script'] ?? '') === 'A faire') {
            $contentStatus = 'Brief cree';
        }

        $update = $pdo->prepare('UPDATE contenus SET statut = :statut WHERE id = :id');
        $update->execute([
            'statut' => $contentStatus,
            'id' => $contentId
        ]);
    }

    private static function reconcileTaskTransitions(PDO $pdo, int $projectId): void {
        if ($projectId <= 0) {
            return;
        }

        $stmt = $pdo->prepare("UPDATE taches_pipeline child
            JOIN taches_pipeline parent ON parent.id = child.parent_task_id
            SET child.statut = 'A faire'
            WHERE parent.projet_id = :project_id
              AND parent.statut = 'Terminee'
              AND child.statut IN ('Bloquee', 'Annulee')");
        $stmt->execute(['project_id' => $projectId]);
    }

    private static function getProject(PDO $pdo, $projectId) {
        $stmt = $pdo->prepare('SELECT * FROM projets WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $projectId]);
        return $stmt->fetch();
    }

    private static function buildMonthlyPeriods($startDate, $endDate, $durationMonths = null) {
        $periods = [];
        $cursor = new DateTime(date('Y-m-01', strtotime($startDate)));
        if ($durationMonths !== null && (int) $durationMonths > 0) {
            for ($index = 0; $index < (int) $durationMonths; $index++) {
                $periods[] = clone $cursor;
                $cursor->modify('+1 month');
            }
            return $periods;
        }

        $end = new DateTime(date('Y-m-01', strtotime($endDate)));

        while ($cursor <= $end) {
            $periods[] = clone $cursor;
            $cursor->modify('+1 month');
        }

        return $periods;
    }

    private static function ensureMonthlyPlan(PDO $pdo, array $project, DateTime $period, $monthIndex) {
        $stmt = $pdo->prepare('SELECT id FROM plans_mensuels WHERE projet_id = :projet_id AND periode_mois = :periode_mois LIMIT 1');
        $stmt->execute([
            'projet_id' => $project['id'],
            'periode_mois' => $period->format('Y-m-01')
        ]);
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            // Preserve existing workflow state during cadence revisions.
            if (CadenceRevision::hasHistory($pdo, (int) $project['id'])) {
                return (int) $existingId;
            }
            $update = $pdo->prepare('UPDATE plans_mensuels
                SET videos_prevus = :videos_prevus,
                    visuels_prevus = :visuels_prevus,
                    livrables_prevus = :livrables_prevus,
                    statut = :statut
                WHERE id = :id');
            $update->execute([
                'videos_prevus' => $project['quota_videos_mensuel'],
                'visuels_prevus' => $project['quota_visuels_mensuel'],
                'livrables_prevus' => $project['quota_videos_mensuel'] + $project['quota_visuels_mensuel'],
                'statut' => 'Planifie',
                'id' => $existingId
            ]);
            return (int) $existingId;
        }

        $insert = $pdo->prepare('INSERT INTO plans_mensuels
            (projet_id, periode_mois, index_mois, videos_prevus, videos_livres, visuels_prevus, visuels_livres, livrables_prevus, livrables_livres, statut)
            VALUES
            (:projet_id, :periode_mois, :index_mois, :videos_prevus, 0, :visuels_prevus, 0, :livrables_prevus, 0, :statut)');
        $insert->execute([
            'projet_id' => $project['id'],
            'periode_mois' => $period->format('Y-m-01'),
            'index_mois' => $monthIndex,
            'videos_prevus' => $project['quota_videos_mensuel'],
            'visuels_prevus' => $project['quota_visuels_mensuel'],
            'livrables_prevus' => $project['quota_videos_mensuel'] + $project['quota_visuels_mensuel'],
            'statut' => 'Planifie'
        ]);

        return (int) $pdo->lastInsertId();
    }

    private static function pruneExtraPlans(PDO $pdo, $projectId, array $periods) {
        if (empty($periods)) {
            return;
        }

        $placeholders = [];
        $params = ['projet_id' => $projectId];
        foreach ($periods as $index => $period) {
            $key = 'period_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $period->format('Y-m-01');
        }

        $sql = sprintf(
            'DELETE FROM plans_mensuels WHERE projet_id = :projet_id AND periode_mois NOT IN (%s)',
            implode(', ', $placeholders)
        );

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    private static function ensureProjectOnboarding(PDO $pdo, array $project) {
        $kickoffId = self::ensureTask($pdo, [
            'projet_id' => $project['id'],
            'plan_mensuel_id' => null,
            'livrable_item_id' => null,
            'parent_task_id' => null,
            'titre' => 'Onboarding - kickoff et collecte infos',
            'type_tache' => 'Onboarding',
            'auteur_id' => $project['charge_compte_id'],
            'statut' => 'A faire',
            'deadline' => $project['date_debut'],
            'ordre_pipeline' => 0,
            'notes' => 'Kick-off, collecte des informations client, acces plateformes et cadrage des objectifs.'
        ]);

        self::ensureTask($pdo, [
            'projet_id' => $project['id'],
            'plan_mensuel_id' => null,
            'livrable_item_id' => null,
            'parent_task_id' => $kickoffId,
            'titre' => 'Onboarding - pages et acces',
            'type_tache' => 'Onboarding',
            'auteur_id' => $project['charge_compte_id'],
            'statut' => 'Bloquee',
            'deadline' => self::formatDate(new DateTime($project['date_debut']), 2),
            'ordre_pipeline' => 0,
            'notes' => 'Creation ou optimisation des pages, verification Meta, WhatsApp et autres acces utiles.'
        ]);
    }

    private static function cleanupLegacyTasks(PDO $pdo, $projectId) {
        $stmt = $pdo->prepare("DELETE FROM taches_pipeline
            WHERE projet_id = :projet_id
              AND (type_tache = '' OR (titre LIKE 'Validation %' AND type_tache NOT IN ('Validation interne', 'Validation client'))) ");
        $stmt->execute(['projet_id' => $projectId]);
    }

    private static function getValidationClientOwnerId(array $project) {
        $clienteleId = (int) ($project['charge_clientele_id'] ?? 0);
        if ($clienteleId > 0) {
            return $clienteleId;
        }

        return $project['charge_compte_id'];
    }

    private static function getCreativeOwnerId(array $project) {
        $creativeId = (int) ($project['createur_id'] ?? 0);
        if ($creativeId > 0) {
            return $creativeId;
        }

        return $project['charge_compte_id'];
    }

    private static function getCameraOwnerId(array $project) {
        $cameraId = (int) ($project['cadreur_id'] ?? 0);
        if ($cameraId > 0) {
            return $cameraId;
        }

        return self::getCreativeOwnerId($project);
    }

    private static function getVideoEditorOwnerId(array $project) {
        $editorId = (int) ($project['videaste_id'] ?? 0);
        if ($editorId > 0) {
            return $editorId;
        }

        return self::getCreativeOwnerId($project);
    }

    private static function ensureDeliverableChain(PDO $pdo, array $project, $planId, $calendarId, $type, $quantity, DateTime $period, $onlyIndex = null) {
        if ($quantity <= 0) {
            return;
        }

        $startIndex = $onlyIndex === null ? 1 : max(1, (int) $onlyIndex);
        $endIndex = $onlyIndex === null ? $quantity : $startIndex;
        for ($index = $startIndex; $index <= $endIndex; $index++) {
            $itemId = self::ensureDeliverableItem($pdo, $project, $planId, $type, $index, $period);
            $validationPolicy=ValidationPolicy::forContent($pdo,(int)$project['id'],(int)$itemId); self::ensureContentItem($pdo, $project, $planId, $itemId, $type, $index, $period);
            $cadenceDate=null;if(isset($project['_cadence'])){$dateQuery=$pdo->prepare('SELECT date_prevue FROM livrable_items WHERE id=:id');$dateQuery->execute(['id'=>$itemId]);$cadenceDate=$dateQuery->fetchColumn();}
            if ($type === 'Video') {
                $scriptId = self::ensureTask($pdo, [
                    'projet_id' => $project['id'],
                    'plan_mensuel_id' => $planId,
                    'livrable_item_id' => $itemId,
                    'parent_task_id' => $calendarId,
                    'titre' => 'Script video #' . $index,
                    'type_tache' => 'Script',
                    'auteur_id' => self::getCreativeOwnerId($project),
                    'statut' => 'Bloquee',
                    'deadline' => $cadenceDate?(new DateTimeImmutable($cadenceDate))->modify('-6 days')->format('Y-m-d'):self::formatDate(clone $period, 1 + (($index - 1) * 7)),
                    'ordre_pipeline' => 3,
                    'notes' => 'Rediger le script, l intention editoriale et les indications de tournage.'
                ]);

                $shootId = self::ensureTask($pdo, [
                    'projet_id' => $project['id'],
                    'plan_mensuel_id' => $planId,
                    'livrable_item_id' => $itemId,
                    'parent_task_id' => $scriptId,
                    'titre' => 'Tournage video #' . $index,
                    'type_tache' => 'Tournage',
                    'auteur_id' => self::getCameraOwnerId($project),
                    'statut' => 'Bloquee',
                    'deadline' => $cadenceDate?(new DateTimeImmutable($cadenceDate))->modify('-5 days')->format('Y-m-d'):self::formatDate(clone $period, 2 + (($index - 1) * 7)),
                    'ordre_pipeline' => 4,
                    'notes' => 'Realiser la captation selon le script valide.'
                ]);

                $productionId = self::ensureTask($pdo, [
                    'projet_id' => $project['id'],
                    'plan_mensuel_id' => $planId,
                    'livrable_item_id' => $itemId,
                    'parent_task_id' => $shootId,
                    'titre' => 'Montage video #' . $index,
                    'type_tache' => 'Montage',
                    'auteur_id' => self::getVideoEditorOwnerId($project),
                    'statut' => 'Bloquee',
                    'deadline' => $cadenceDate?(new DateTimeImmutable($cadenceDate))->modify('-3 days')->format('Y-m-d'):self::formatDate(clone $period, 4 + (($index - 1) * 7)),
                    'ordre_pipeline' => 5,
                    'notes' => 'Monter la video, integrer habillage et version finale pour validation.'
                ]);
            } else {
                $briefId = self::ensureTask($pdo, [
                    'projet_id' => $project['id'],
                    'plan_mensuel_id' => $planId,
                    'livrable_item_id' => $itemId,
                    'parent_task_id' => $calendarId,
                    'titre' => 'Brief visuel #' . $index,
                    'type_tache' => 'Brief',
                    'auteur_id' => self::getCreativeOwnerId($project),
                    'statut' => 'Bloquee',
                    'deadline' => $cadenceDate?(new DateTimeImmutable($cadenceDate))->modify('-6 days')->format('Y-m-d'):self::formatDate(clone $period, 1 + (($index - 1) * 7)),
                    'ordre_pipeline' => 3,
                    'notes' => 'Produire le brief detaille du visuel, ses formats et ses livrables attendus.'
                ]);

                $productionId = self::ensureTask($pdo, [
                    'projet_id' => $project['id'],
                    'plan_mensuel_id' => $planId,
                    'livrable_item_id' => $itemId,
                    'parent_task_id' => $briefId,
                    'titre' => 'Production visuel #' . $index,
                    'type_tache' => 'Production',
                    'auteur_id' => self::getCreativeOwnerId($project),
                    'statut' => 'Bloquee',
                    'deadline' => $cadenceDate?(new DateTimeImmutable($cadenceDate))->modify('-3 days')->format('Y-m-d'):self::formatDate(clone $period, 3 + (($index - 1) * 7)),
                    'ordre_pipeline' => 4,
                    'notes' => 'Produire le visuel et preparer exports ainsi que source PSD/PSB si necessaire.'
                ]);
            }

            $validationInternalId = $productionId; if ($validationPolicy['internal']) { $validationInternalId = self::ensureTask($pdo, [
                'projet_id' => $project['id'],
                'plan_mensuel_id' => $planId,
                'livrable_item_id' => $itemId,
                'parent_task_id' => $productionId,
                'titre' => 'Validation interne ' . strtolower($type) . ' #' . $index,
                'type_tache' => 'Validation interne',
                'auteur_id' => ((int)($validationPolicy['internal_assignee_id']??0))?:($project['charge_compte_id']??null),
                'statut' => 'Bloquee',
                'deadline' => $cadenceDate?(new DateTimeImmutable($cadenceDate))->modify('-2 days')->format('Y-m-d'):self::formatDate(clone $period, ($type === 'Video' ? 5 : 4) + (($index - 1) * 7)),
                'ordre_pipeline' => $type === 'Video' ? 6 : 5,
                'notes' => $type === 'Video'
                    ? 'Verifier script, montage, habillage et conformite avant envoi client.'
                    : 'Verifier la coherence strategique, le branding et la qualite avant envoi client.'
            ]);
            } $validationClientId = $validationInternalId; if ($validationPolicy['client']) { $validationClientId = self::ensureTask($pdo, [
                'projet_id' => $project['id'],
                'plan_mensuel_id' => $planId,
                'livrable_item_id' => $itemId,
                'parent_task_id' => $validationInternalId,
                'titre' => 'Validation client ' . strtolower($type) . ' #' . $index,
                'type_tache' => 'Validation client',
                'auteur_id' => self::getValidationClientOwnerId($project),
                'statut' => 'Bloquee',
                'deadline' => $cadenceDate?(new DateTimeImmutable($cadenceDate))->modify('-1 day')->format('Y-m-d'):self::formatDate(clone $period, ($type === 'Video' ? 6 : 5) + (($index - 1) * 7)),
                'ordre_pipeline' => $type === 'Video' ? 7 : 6,
                'notes' => 'Envoyer au client, recueillir les retours et valider la version finale.'
            ]);
            }
            if (($project['mode_livraison'] ?? 'publication') === 'fichiers') {
                self::ensureTask($pdo, [
                    'projet_id' => $project['id'],
                    'plan_mensuel_id' => $planId,
                    'livrable_item_id' => $itemId,
                    'parent_task_id' => $validationClientId,
                    'titre' => 'Livraison ' . strtolower($type) . ' #' . $index,
                    'type_tache' => 'Livraison',
                    'auteur_id' => $project['charge_clientele_id'] ?: $project['charge_compte_id'],
                    'statut' => 'Bloquee',
                    'deadline' => $cadenceDate ?: self::formatDate(clone $period, ($type === 'Video' ? 7 : 6) + (($index - 1) * 7)),
                    'ordre_pipeline' => $type === 'Video' ? 8 : 7,
                    'notes' => 'Remettre les fichiers finaux au client et confirmer la livraison.'
                ]);
            } else {
            $publicationId = self::ensureTask($pdo, [
                'projet_id' => $project['id'],
                'plan_mensuel_id' => $planId,
                'livrable_item_id' => $itemId,
                'parent_task_id' => $validationClientId,
                'titre' => 'Publication ' . strtolower($type) . ' #' . $index,
                'type_tache' => 'Publication',
                'auteur_id' => $project['cm_id'],
                'statut' => 'Bloquee',
                'deadline' => $cadenceDate?:self::formatDate(clone $period, ($type === 'Video' ? 7 : 6) + (($index - 1) * 7)),
                'ordre_pipeline' => $type === 'Video' ? 8 : 7,
                'notes' => 'Publier le contenu selon le calendrier valide.'
            ]);
            self::ensureTask($pdo, [
                'projet_id' => $project['id'],
                'plan_mensuel_id' => $planId,
                'livrable_item_id' => $itemId,
                'parent_task_id' => $publicationId,
                'titre' => 'Collecte KPI ' . strtolower($type) . ' #' . $index,
                'type_tache' => 'Collecte KPI',
                'auteur_id' => $project['cm_id'],
                'statut' => 'Bloquee',
                'deadline' => $cadenceDate?(new DateTimeImmutable($cadenceDate))->modify('+14 days')->format('Y-m-d'):self::formatDate(clone $period, 20 + (($index - 1) * 7)),
                'ordre_pipeline' => $type === 'Video' ? 9 : 8,
                'notes' => 'Collecter les performances 14 jours apres la publication.'
            ]);
            }
        }
    }

    private static function ensureDeliverableItem(PDO $pdo, array $project, $planId, $type, $index, DateTime $period) {
        $stmt = $pdo->prepare('SELECT id, date_prevue, statut, origine FROM livrable_items WHERE plan_mensuel_id = :plan_mensuel_id AND type_livrable = :type_livrable AND numero_ordre = :numero_ordre LIMIT 1');
        $stmt->execute([
            'plan_mensuel_id' => $planId,
            'type_livrable' => $type,
            'numero_ordre' => $index
        ]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $existingId = (int) ($existing['id'] ?? 0);

        if ($existingId > 0 && (string) ($existing['origine'] ?? '') === 'direct') return $existingId;

        $slot=$project['_cadence'][$type][$index-1]??null;
        $datePrevue = $slot['date']??self::formatDate(clone $period, 5 + (($index - 1) * 7));
        $titre = !empty($slot['label'])?(string)$slot['label']:sprintf('%s %s #%s', $type, self::monthLabelForTitle($period), $index);

        if ($existingId > 0 && isset($project['_cadence'])) {
            if(($existing['statut']??'')==='Annule'){$pdo->prepare("UPDATE livrable_items SET statut='Planifie' WHERE id=?")->execute([$existingId]);$pdo->prepare("UPDATE taches_pipeline SET statut='Bloquee' WHERE livrable_item_id=? AND statut='Annulee'")->execute([$existingId]);}
            if($slot)CadenceRevision::alignUntouchedItem($pdo,$existingId,$slot,$project);
            return $existingId;
        }
        if ($existingId > 0) {
            $existingDate = trim((string) ($existing['date_prevue'] ?? ''));
            $dateToKeep = $existingDate !== '' ? $existingDate : $datePrevue;
            $update = $pdo->prepare('UPDATE livrable_items SET titre = :titre, date_prevue = :date_prevue WHERE id = :id');
            $update->execute([
                'titre' => $titre,
                'date_prevue' => $dateToKeep,
                'id' => $existingId
            ]);
            return $existingId;
        }

        $insert = $pdo->prepare('INSERT INTO livrable_items
            (projet_id, plan_mensuel_id, type_livrable, numero_ordre, titre, statut, date_prevue, canal)
            VALUES
            (:projet_id, :plan_mensuel_id, :type_livrable, :numero_ordre, :titre, :statut, :date_prevue, :canal)');
        $insert->execute([
            'projet_id' => $project['id'],
            'plan_mensuel_id' => $planId,
            'type_livrable' => $type,
            'numero_ordre' => $index,
            'titre' => $titre,
            'statut' => 'Planifie',
            'date_prevue' => $datePrevue,
            'canal' => $project['canal_principal']
        ]);

        $createdId=(int)$pdo->lastInsertId();
        if(!empty($slot['format']))$pdo->prepare('UPDATE livrable_items SET sous_type=:format WHERE id=:id')->execute(['format'=>$slot['format'],'id'=>$createdId]);
        return $createdId;
    }

    private static function reconcileCadenceExtras(PDO $pdo,int $planId,string $type,int $quantity,string $finalStage='Publication'): void {
        $q=$pdo->prepare("SELECT li.id FROM livrable_items li WHERE li.plan_mensuel_id=? AND li.type_livrable=? AND li.numero_ordre>? AND li.origine='forfait' AND COALESCE(li.statut,'') NOT IN ('Publie','Livre','Exclu') AND NOT EXISTS(SELECT 1 FROM taches_pipeline tp WHERE tp.livrable_item_id=li.id AND tp.type_tache=? AND tp.statut='Terminee')");
        $q->execute([$planId,$type,$quantity,$finalStage]);$ids=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
        foreach($ids as$id){$pdo->prepare("UPDATE livrable_items SET statut='Annule' WHERE id=?")->execute([$id]);$pdo->prepare("UPDATE taches_pipeline SET statut='Annulee' WHERE livrable_item_id=? AND statut<>'Terminee'")->execute([$id]);}
    }

    private static function ensureContentItem(PDO $pdo, array $project, $planId, $deliverableId, $type, $index, DateTime $period) {
        $stmt = $pdo->prepare('SELECT id FROM contenus WHERE livrable_item_id = :livrable_item_id LIMIT 1');
        $stmt->execute(['livrable_item_id' => $deliverableId]);
        $existingId = $stmt->fetchColumn();

        $contentType = $type === 'Video' ? 'Video' : 'Visuel';
        $slot=$project['_cadence'][$type][$index-1]??null; $subject = $slot['label']??sprintf('%s mois %s #%s', $type, date('m/Y', strtotime($period->format('Y-m-01'))), $index);
        $personaId = !empty($project['campagne_id']) ? self::findCampaignPersonaId($pdo, (int) $project['campagne_id']) : null;

        $payload = [
            'campagne_id' => !empty($project['campagne_id']) ? (int) $project['campagne_id'] : null,
            'persona_id' => $personaId,
            'projet_id' => (int) $project['id'],
            'plan_mensuel_id' => (int) $planId,
            'livrable_item_id' => (int) $deliverableId,
            'type' => $contentType,
            'sous_type' => $slot['format']??null,
            'nombre_pages_carrousel' => 1,
            'sujet' => $subject,
            'message' => '',
            'objectif_publication' => '',
            'cible_libre' => '',
            'reseau_cible' => $project['canal_principal'] ?? '',
            'statut' => 'Strategique defini',
            'responsable' => ''
        ];

        if ($existingId && CadenceRevision::hasHistory($pdo,(int)$project['id']))return (int)$existingId;
        if ($existingId) {
            $update = $pdo->prepare('UPDATE contenus
                SET campagne_id = :campagne_id,
                    persona_id = COALESCE(persona_id, :persona_id),
                    projet_id = :projet_id,
                    plan_mensuel_id = :plan_mensuel_id,
                    type = :type,
                    sujet = CASE WHEN sujet IS NULL OR sujet = "" THEN :sujet ELSE sujet END,
                    reseau_cible = CASE WHEN reseau_cible IS NULL OR reseau_cible = "" THEN :reseau_cible ELSE reseau_cible END
                WHERE id = :id');
            $update->execute([
                'campagne_id' => $payload['campagne_id'],
                'persona_id' => $payload['persona_id'],
                'projet_id' => $payload['projet_id'],
                'plan_mensuel_id' => $payload['plan_mensuel_id'],
                'type' => $payload['type'],
                'sujet' => $payload['sujet'],
                'reseau_cible' => $payload['reseau_cible'],
                'id' => $existingId,
            ]);
            return (int) $existingId;
        }

        $insert = $pdo->prepare('INSERT INTO contenus
            (campagne_id, persona_id, projet_id, plan_mensuel_id, livrable_item_id, type, sous_type, nombre_pages_carrousel, sujet, message, objectif_publication, cible_libre, reseau_cible, statut, responsable)
            VALUES
            (:campagne_id, :persona_id, :projet_id, :plan_mensuel_id, :livrable_item_id, :type, :sous_type, :nombre_pages_carrousel, :sujet, :message, :objectif_publication, :cible_libre, :reseau_cible, :statut, :responsable)');
        $insert->execute($payload);

        return (int) $pdo->lastInsertId();
    }

    private static function findCampaignPersonaId(PDO $pdo, $campaignId) {
        if ($campaignId <= 0) {
            return null;
        }

        $stmt = $pdo->prepare('SELECT persona_cible FROM campagnes WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $campaignId]);
        $personaId = (int) $stmt->fetchColumn();
        return $personaId > 0 ? $personaId : null;
    }

    private static function isContentReady(array $row) {
        if ((string) ($row['origine'] ?? '') === 'direct') {
            $files = json_decode((string) ($row['pieces_jointes'] ?? '[]'), true);
            $previewExtensions = (string) ($row['type_livrable'] ?? '') === 'Video' ? ['mp4', 'mov'] : ['jpg', 'jpeg', 'png', 'webp'];
            $hasPreview = false;
            foreach ((array) $files as $file) {
                $extension = strtolower(pathinfo((string) ($file['path'] ?? $file['name'] ?? ''), PATHINFO_EXTENSION));
                if (in_array($extension, $previewExtensions, true)) { $hasPreview = true; break; }
            }
            return trim((string) ($row['sujet'] ?? $row['livrable_titre'] ?? '')) !== ''
                && trim((string) ($row['reseau_cible'] ?? '')) !== ''
                && trim((string) ($row['date_prevue'] ?? '')) !== ''
                && $hasPreview;
        }
        $hasMonthlyContext = (int) ($row['campagne_id'] ?? 0) > 0 || trim((string) ($row['objectif_mois'] ?? '')) !== '';
        $hasKeyDates = trim((string) ($row['temps_forts_mois'] ?? '')) !== '';
        $hasSpecificBrief = trim((string) ($row['sujet'] ?? '')) !== ''
            && trim((string) ($row['objectif_publication'] ?? '')) !== ''
            && trim((string) ($row['message'] ?? '')) !== ''
            && (((int) ($row['persona_id'] ?? 0) > 0) || trim((string) ($row['cible_libre'] ?? '')) !== '')
            && trim((string) ($row['reseau_cible'] ?? '')) !== '';

        return $hasMonthlyContext && $hasKeyDates && $hasSpecificBrief;
    }

    private static function ensureTask(PDO $pdo, array $data) {
                $stmt = $pdo->prepare("SELECT id, statut, auteur_id FROM taches_pipeline
            WHERE projet_id = :projet_id
              AND plan_mensuel_id <=> :plan_mensuel_id
              AND livrable_item_id <=> :livrable_item_id
              AND (
                    titre = :titre
                    OR (
                        type_tache = :type_tache
                        AND NOT (
                            plan_mensuel_id IS NULL
                            AND livrable_item_id IS NULL
                            AND type_tache = 'Onboarding'
                        )
                    )
              )
            LIMIT 1");
        $stmt->execute([
            'projet_id' => $data['projet_id'],
            'plan_mensuel_id' => $data['plan_mensuel_id'],
            'livrable_item_id' => $data['livrable_item_id'],
            'titre' => $data['titre'],
            'type_tache' => $data['type_tache']
        ]);
        $existing = $stmt->fetch();

        if ($existing) {
            if(CadenceRevision::hasHistory($pdo,(int)$data['projet_id']))return (int)$existing['id'];
            $currentStatus = $existing['statut'];
            $statusToKeep = in_array($currentStatus, ['En cours', 'Terminee', 'Annulee', 'Echouee'], true) ? $currentStatus : $data['statut'];
            $existingAuthorId = (int) ($existing['auteur_id'] ?? 0);
            $authorToKeep = $existingAuthorId > 0 ? $existingAuthorId : $data['auteur_id'];
            $update = $pdo->prepare('UPDATE taches_pipeline
                SET titre = :titre,
                    parent_task_id = :parent_task_id,
                    type_tache = :type_tache,
                    auteur_id = :auteur_id,
                    statut = :statut,
                    deadline = :deadline,
                    ordre_pipeline = :ordre_pipeline,
                    notes = :notes
                WHERE id = :id');
            $update->execute([
                'titre' => $data['titre'],
                'parent_task_id' => $data['parent_task_id'],
                'type_tache' => $data['type_tache'],
                'auteur_id' => $authorToKeep,
                'statut' => $statusToKeep,
                'deadline' => $data['deadline'],
                'ordre_pipeline' => $data['ordre_pipeline'],
                'notes' => $data['notes'],
                'id' => $existing['id']
            ]);
            return (int) $existing['id'];
        }

        $insert = $pdo->prepare('INSERT INTO taches_pipeline
            (projet_id, plan_mensuel_id, livrable_item_id, parent_task_id, titre, type_tache, auteur_id, statut, deadline, ordre_pipeline, notes)
            VALUES
            (:projet_id, :plan_mensuel_id, :livrable_item_id, :parent_task_id, :titre, :type_tache, :auteur_id, :statut, :deadline, :ordre_pipeline, :notes)');
        $insert->execute($data);
        return (int) $pdo->lastInsertId();
    }

    private static function formatDate(DateTime $date, $dayOffset) {
        if ($dayOffset !== 0) {
            $date->modify(($dayOffset > 0 ? '+' : '') . $dayOffset . ' day');
        }
        return $date->format('Y-m-d');
    }

    private static function monthNameFr(DateTime $period) {
        $names = [
            1 => 'janvier',
            2 => 'fevrier',
            3 => 'mars',
            4 => 'avril',
            5 => 'mai',
            6 => 'juin',
            7 => 'juillet',
            8 => 'aout',
            9 => 'septembre',
            10 => 'octobre',
            11 => 'novembre',
            12 => 'decembre',
        ];
        $month = (int) $period->format('n');
        return $names[$month] ?? strtolower($period->format('F'));
    }

    private static function monthLabelForTitle(DateTime $period) {
        $name = self::monthNameFr($period);
        return ucfirst($name);
    }

    private static function monthLabelWithArticle(DateTime $period) {
        $name = self::monthNameFr($period);
        $first = strtolower(substr($name, 0, 1));
        $vowels = ['a', 'e', 'i', 'o', 'u', 'y'];
        if (in_array($first, $vowels, true)) {
            return "d'" . $name;
        }

        return 'de ' . $name;
    }
}
