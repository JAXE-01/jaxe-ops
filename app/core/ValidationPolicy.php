<?php
/** Tenant-scoped defaults, project overrides and immutable per-content policy. */
class ValidationPolicy {
    private static function read(PDO $db, string $key): ?array {
        $q=$db->prepare('SELECT setting_value FROM app_settings WHERE setting_key=?');$q->execute([$key]);
        $value=json_decode((string)$q->fetchColumn(),true);return is_array($value)?$value:null;
    }
    private static function write(PDO $db,string $key,array $value): void {
        $q=$db->prepare('INSERT INTO app_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        $q->execute([$key,json_encode($value,JSON_UNESCAPED_UNICODE)]);
    }
    private static function validateInternalAssignee(int $assignee): void {
        if($assignee<=0)return;
        $options=(new SettingsModel())->getUserOptionsByRoles(['Admin','CC']);
        if(!array_key_exists((string)$assignee,$options))throw new RuntimeException('Le responsable de validation interne doit être un membre actif autorisé de cette entreprise.');
        $q=Database::getConnection()->prepare('SELECT email FROM users WHERE id=? AND statut=\'Actif\' LIMIT 1');$q->execute([$assignee]);$email=trim((string)$q->fetchColumn());
        if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Ce responsable n’a pas d’adresse e-mail valide. Corrigez son compte avant de l’assigner aux validations.');
    }
    private static function normalizeValidatorIds($ids): array {
        if (!is_array($ids)) $ids = [(int) $ids];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static function ($id) { return $id > 0; })));
        sort($ids);
        return $ids;
    }
    private static function validateInternalValidators(array $ids): void {
        $options=(new SettingsModel())->getUserOptionsByRoles(['CC']);
        foreach ($ids as $id) {
            if (!array_key_exists((string)$id,$options)) throw new RuntimeException('Chaque validateur interne doit être un chargé de clientèle actif de cette entreprise. Les administrateurs peuvent toujours valider sans recevoir la demande.');
            $q=Database::getConnection()->prepare("SELECT email FROM users WHERE id=? AND statut='Actif' LIMIT 1");$q->execute([$id]);$email=trim((string)$q->fetchColumn());
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Un validateur sélectionné n’a pas d’adresse e-mail valide.');
        }
    }
    private static function defaultRules(int $tenant): array {
        $accountType='';
        if($tenant>0){$q=Database::getConnection()->prepare('SELECT account_type FROM organizations WHERE tenant_id=? ORDER BY id LIMIT 1');$q->execute([$tenant]);$accountType=(string)$q->fetchColumn();}
        // Historic organizations without a recognizable type keep the safer agency defaults.
        return ['internal'=>true,'client'=>$accountType!=='ClientCompany','brief'=>true,'internal_assignee_id'=>0,'video_export_mode'=>'single_sound'];
    }
    public static function defaults(int $tenant): array {
        $saved=self::read(Database::getConnection(),'validation_tenant_'.$tenant)??[];
        $defaults=self::defaultRules($tenant);
        // Internal/client gates are now project-level. Ignore their legacy tenant-wide values.
        $ids=self::normalizeValidatorIds($saved['internal_validator_ids']??($saved['internal_assignee_id']??0));
        return array_merge($defaults,['brief'=>array_key_exists('brief',$saved)?!empty($saved['brief']):$defaults['brief'],'internal_validator_ids'=>$ids,'internal_assignee_id'=>(int)($ids[0]??0)]);
    }
    public static function saveDefaults(array $data): void {
        $tenant=TenantGuard::tenantId();if(!$tenant)throw new RuntimeException('Entreprise requise.');
        $ids=self::normalizeValidatorIds($data['validation_internal_validator_ids']??($data['validation_internal_assignee_id']??0));
        self::validateInternalValidators($ids);
        self::write(Database::getConnection(),'validation_tenant_'.$tenant,['brief'=>!empty($data['validation_brief']),'internal_validator_ids'=>$ids,'internal_assignee_id'=>(int)($ids[0]??0)]);
    }
    public static function project(int $id,int $tenant): array {
        $value=self::read(Database::getConnection(),'validation_project_'.$tenant.'_'.$id);
        $policy=array_merge(['inherit'=>true,'internal_assignee_id'=>0,'video_export_mode'=>'single_sound'],self::defaults($tenant),$value??[]);
        if(!empty($policy['inherit'])){$defaults=self::defaults($tenant);$policy['internal']=$defaults['internal'];$policy['client']=$defaults['client'];$policy['brief']=$defaults['brief'];}
        $ids=!empty($policy['inherit'])
            ? self::normalizeValidatorIds(self::defaults($tenant)['internal_validator_ids']??[])
            : self::normalizeValidatorIds($value['internal_validator_ids']??($value['internal_assignee_id']??0));
        $policy['internal_validator_ids']=$ids;
        $policy['internal_assignee_id']=(int)($ids[0]??0);
        return $policy;
    }
    public static function saveProject(int $id,array $data): void {
        if(empty($data['validation_policy_present']))return;
        $db=Database::getConnection();$tenant=TenantGuard::tenantId();
        TenantGuard::assertProject($id);
        $ids=self::normalizeValidatorIds($data['validation_internal_validator_ids']??($data['validation_internal_assignee_id']??0));
        self::validateInternalValidators($ids);
        $videoMode=(string)($data['video_export_mode']??'single_sound');if(!in_array($videoMode,['single_sound','with_and_without_sound'],true))$videoMode='single_sound';
        self::write($db,'validation_project_'.$tenant.'_'.$id,['inherit'=>($data['validation_mode']??'inherit')==='inherit','internal'=>!empty($data['validation_internal']),'client'=>!empty($data['validation_client']),'brief'=>!empty($data['validation_brief']),'internal_validator_ids'=>$ids,'internal_assignee_id'=>(int)($ids[0]??0),'video_export_mode'=>$videoMode]);
    }
    public static function internalAssigneeId(int $tenant,int $projectId,$projectFallback=null): int {
        $project=self::read(Database::getConnection(),'validation_project_'.$tenant.'_'.$projectId)??[];
        $projectAssignee=max(0,(int)($project['internal_assignee_id']??0));
        $defaultAssignee=max(0,(int)(self::defaults($tenant)['internal_assignee_id']??0));
        return $projectAssignee?:($defaultAssignee?:max(0,(int)$projectFallback));
    }
    public static function internalValidatorIds(int $tenant,int $projectId): array {
        $project=self::read(Database::getConnection(),'validation_project_'.$tenant.'_'.$projectId)??[];
        if (empty($project['inherit']) && array_key_exists('internal_validator_ids',$project)) return self::normalizeValidatorIds($project['internal_validator_ids']);
        $defaults=self::defaults($tenant);
        return self::normalizeValidatorIds($defaults['internal_validator_ids']??($defaults['internal_assignee_id']??0));
    }
    public static function forContent(PDO $db,int $project,int $item): array {
        $q=$db->prepare('SELECT c.tenant_id FROM projets p JOIN clients c ON c.id=p.client_id WHERE p.id=?');$q->execute([$project]);$tenant=(int)$q->fetchColumn();
        if(!$tenant)throw new RuntimeException('Entreprise du projet introuvable.');
        $key='validation_content_'.$tenant.'_'.$item;
        $saved=self::read($db,$key);if($saved!==null)return array_merge(['internal'=>true,'client'=>true,'brief'=>true,'internal_assignee_id'=>0],$saved);
        // Legacy content must keep its historical gates, even after changing defaults.
        $q=$db->prepare('SELECT COUNT(*) FROM taches_pipeline WHERE livrable_item_id=?');$q->execute([$item]);
        if((int)$q->fetchColumn()>0)$policy=['internal'=>true,'client'=>true,'brief'=>true];
        else {$policy=self::project($project,$tenant);if(!empty($policy['inherit']))$policy=self::defaults($tenant);}
        $policy=['internal'=>!empty($policy['internal']),'client'=>!empty($policy['client']),'brief'=>array_key_exists('brief',$policy)?!empty($policy['brief']):true,'internal_assignee_id'=>self::internalAssigneeId($tenant,$project,0)];
        self::write($db,$key,$policy);return $policy;
    }
    public static function contentRequires(PDO $db,int $item,string $stage): bool {
        $q=$db->prepare('SELECT c.tenant_id FROM livrable_items li JOIN projets p ON p.id=li.projet_id JOIN clients c ON c.id=p.client_id WHERE li.id=?');$q->execute([$item]);$tenant=(int)$q->fetchColumn();
        $policy=self::read($db,'validation_content_'.$tenant.'_'.$item);
        if($policy===null)return true;
        return !empty($policy[$stage==='Validation interne'?'internal':'client']);
    }
    public static function briefRequires(PDO $db,int $project,int $item): bool {
        return !empty(self::forContent($db,$project,$item)['brief']);
    }
}
