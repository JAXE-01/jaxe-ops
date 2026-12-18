<?php
/** Manual monthly reminders. Validation decisions remain unchanged. */
class ValidationRequestService {
    private PDO $db;
    public function __construct() { $this->db = Database::getConnection(); }

    public function pending(array $context, array $user): array {
        $sourceType = (string) ($context['type_tache'] ?? '');
        $targetType = ['Production' => 'Validation interne', 'Montage' => 'Validation interne', 'Validation interne' => 'Validation client'][$sourceType] ?? null;
        if (!$targetType || empty($context['plan_mensuel_id']) || empty($context['projet_id'])) {
            throw new RuntimeException('Cette étape ne permet pas un envoi groupé en validation.');
        }
        if (!UserScope::canAccessTaskType($user, $sourceType)) throw new RuntimeException('Étape inaccessible.');
        $project = $this->db->prepare('SELECT p.*,c.tenant_id,c.organization_id FROM projets p JOIN clients c ON c.id=p.client_id WHERE p.id=?');
        $project->execute([(int) $context['projet_id']]);
        AgencyAccessPolicy::assertRecordCapability('projets', $project->fetch(PDO::FETCH_ASSOC) ?: null, $sourceType === 'Validation interne' ? 'validation' : 'content', true);

        // Follow the actual dependency, including customized validation gates.
        $sql = "SELECT target.id,target.titre,target.auteur_id,u.nom,u.email,u.statut user_status,li.titre livrable_titre
                FROM taches_pipeline source
                JOIN taches_pipeline target ON target.parent_task_id=source.id
                    AND target.livrable_item_id=source.livrable_item_id
                    AND target.plan_mensuel_id=source.plan_mensuel_id AND target.projet_id=source.projet_id
                JOIN livrable_items li ON li.id=source.livrable_item_id
                LEFT JOIN users u ON u.id=target.auteur_id
                WHERE source.projet_id=:project AND source.plan_mensuel_id=:plan
                    AND source.type_tache=:source AND source.statut='Terminee'
                    AND target.type_tache=:target AND target.statut IN ('A faire','En cours')
                    AND COALESCE(target.validation_decision,'') NOT IN ('Valide','Non valide')
                    AND NOT EXISTS (SELECT 1 FROM taches_pipeline correction WHERE correction.livrable_item_id=source.livrable_item_id AND correction.type_tache IN ('Corrections','Correction') AND correction.statut NOT IN ('Terminee','Annulee','Annulé'))
                    AND COALESCE(li.statut,'') NOT IN ('Annule','Exclu')";
        $params = ['project' => (int) $context['projet_id'], 'plan' => (int) $context['plan_mensuel_id'], 'source' => $sourceType, 'target' => $targetType];
        if ($sourceType === 'Validation interne') $sql .= " AND source.validation_decision='Valide'";
        if (UserScope::isScopedOperationalUser($user)) {
            $sql .= ' AND source.auteur_id=:author';
            $params['author'] = UserScope::userId($user);
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY target.auteur_id,li.numero_ordre,target.id');
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Sends one monthly internal-review digest to configured CC validators only. */
    public function sendInternalForPlan(int $projectId, int $planId, array $user): array {
        if (!UserScope::canAccessTaskType($user, 'Validation interne')) throw new RuntimeException('Validation interne inaccessible.');
        $check=$this->db->prepare('SELECT p.id,p.nom,p.client_id,c.entreprise client_nom,c.organization_id,c.tenant_id,pm.periode_mois FROM projets p JOIN clients c ON c.id=p.client_id JOIN plans_mensuels pm ON pm.projet_id=p.id WHERE p.id=:project AND pm.id=:plan LIMIT 1');
        $check->execute(['project'=>$projectId,'plan'=>$planId]);$project=$check->fetch(PDO::FETCH_ASSOC);
        if(!$project)throw new RuntimeException('Projet ou calendrier introuvable.');
        AgencyAccessPolicy::assertRecordCapability('projets',['id'=>$projectId,'client_id'=>$project['client_id'],'organization_id'=>$project['organization_id'],'tenant_id'=>$project['tenant_id']],'validation',true);
        $tasks=[];
        foreach(['Production','Montage'] as $sourceType){
            $tasks=array_merge($tasks,$this->pending(['type_tache'=>$sourceType,'projet_id'=>$projectId,'plan_mensuel_id'=>$planId],$user));
        }
        if(!$tasks)return ['tasks'=>0,'sent'=>0,'failed'=>0,'unassigned'=>0,'errors'=>[]];
        $validatorIds=ValidationPolicy::internalValidatorIds((int)$project['tenant_id'],$projectId);
        $allowed=(new SettingsModel())->getUserOptionsByRoles(['CC']);
        $validatorIds=array_values(array_filter($validatorIds,static function($id)use($allowed){return isset($allowed[(string)$id]);}));
        if(!$validatorIds)throw new RuntimeException('Aucun validateur interne (chargé de clientèle) n’est configuré. Les administrateurs peuvent toujours statuer depuis leur accès.');
        $marks=implode(',',array_fill(0,count($validatorIds),'?'));
        $stmt=$this->db->prepare("SELECT id,nom,email,statut FROM users WHERE id IN ($marks)");$stmt->execute($validatorIds);$recipients=$stmt->fetchAll(PDO::FETCH_ASSOC);
        $result=['tasks'=>count($tasks),'sent'=>0,'failed'=>0,'unassigned'=>0,'errors'=>[]];
        $log=$this->db->prepare('INSERT INTO workflow_progress_reports(tenant_id,task_id,sender_id,subject,message,primary_recipient,cc_recipients,delivery_status) VALUES(?,?,?,?,?,?,?,?)');
        $lines=['Bonjour,','','Des contenus prêts sont en attente de validation interne.'];
        foreach($tasks as $task){$lines[]=(string)($task['livrable_titre']??'Contenu').' · '.(string)($task['titre']??'');$lines[]=route_url('/calendrier/task/'.(int)$task['id']);}
        $body=implode("\n",$lines);$subject='Validation interne · '.$project['client_nom'].' · '.$project['nom'].' · '.substr((string)$project['periode_mois'],0,7);
        foreach($recipients as $recipient){$email=trim((string)$recipient['email']);if(($recipient['statut']??'')!=='Actif'||!filter_var($email,FILTER_VALIDATE_EMAIL)){$result['failed']++;$result['errors'][]='Adresse manquante ou compte suspendu pour '.(string)$recipient['nom'];continue;}
            try{$ok=StraxMailTransport::send([$email],$subject,$body,route_url('/calendrier/projet/'.$projectId.'?'.http_build_query(['month'=>substr((string)$project['periode_mois'],0,7),'view'=>'kanban'])),'Ouvrir le projet');}
            catch(Throwable $exception){$ok=false;}
            $result[$ok?'sent':'failed']++;if(!$ok)$result['errors'][]='Échec de remise à '.$email;
            foreach($tasks as $task)$log->execute([(int)$project['tenant_id'],(int)$task['id'],(int)($user['id']??0),$subject,$body,$email,'',$ok?'Sent':'Failed']);
        }
        return $result;
    }

    public function send(array $context, array $user): array {
        if (in_array((string)($context['type_tache']??''), ['Production','Montage'], true)) {
            return $this->sendInternalForPlan((int)($context['projet_id']??0),(int)($context['plan_mensuel_id']??0),$user);
        }
        if (($context['type_tache'] ?? '') === 'Validation interne') {
            $scheduled = (new ValidationClientDigestService())->schedulePlan(
                (int) ($context['projet_id'] ?? 0),
                (int) ($context['plan_mensuel_id'] ?? 0)
            );
            return ['sent' => 0, 'failed' => 0, 'unassigned' => 0, 'tasks' => 0, 'scheduled' => $scheduled ? 1 : 0, 'errors' => []];
        }
        $tasks = $this->pending($context, $user);
        $result = ['sent' => 0, 'failed' => 0, 'unassigned' => 0, 'tasks' => count($tasks), 'errors' => []];
        $groups = [];
        foreach ($tasks as $task) {
            $email = trim((string) ($task['email'] ?? ''));
            if (($task['user_status'] ?? '') !== 'Actif' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $result['unassigned']++;
                continue;
            }
            $groups[$email][] = $task;
        }
        $log = $this->db->prepare('INSERT INTO workflow_progress_reports(tenant_id,task_id,sender_id,subject,message,primary_recipient,cc_recipients,delivery_status) VALUES(?,?,?,?,?,?,?,?)');
        foreach ($groups as $email => $items) {
            $subject = 'Demande de validation · ' . ($context['client_nom'] ?? '') . ' · ' . ($context['projet_nom'] ?? '');
            $lines = ['Bonjour ' . ($items[0]['nom'] ?? ''), '', 'Ces contenus sont prêts et attendent votre validation.', 'Calendrier : ' . substr((string) ($context['periode_mois'] ?? ''), 0, 7), 'Demande de : ' . ($user['nom'] ?? ''), ''];
            foreach ($items as $item) {
                $lines[] = $item['livrable_titre'] . ' · ' . $item['titre'];
                $lines[] = route_url('/calendrier/task/' . (int) $item['id']);
                $lines[] = '';
            }
            $body = implode("\n", $lines);
            $deliveryError = null;
            try {
                $ok = StraxMailTransport::send([$email], $subject, $body, route_url('/calendrier/task/' . (int) $items[0]['id']), 'Ouvrir la validation');
                if (!$ok) $deliveryError = StraxMailTransport::lastError();
            } catch (Throwable $exception) {
                $reference = bin2hex(random_bytes(8));
                error_log('[validation-request] reference=' . $reference . ' ' . $exception->getMessage());
                $deliveryError = ['message' => 'Erreur interne lors de l’envoi', 'reference' => $reference];
                $ok = false;
            }
            if (!$ok) {
                $detail = (string) ($deliveryError['message'] ?? 'Échec sans diagnostic SMTP disponible');
                if (!empty($deliveryError['reference'])) $detail .= ' — référence ' . $deliveryError['reference'];
                $result['errors'][] = $detail;
            }
            $result[$ok ? 'sent' : 'failed']++;
            foreach ($items as $item) {
                $log->execute([TenantGuard::tenantId(), (int) $item['id'], (int) $user['id'], $subject, $body, $email, '', $ok ? 'Sent' : 'Failed']);
            }
        }
        return $result;
    }
}
