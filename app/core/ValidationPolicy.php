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
    public static function defaults(int $tenant): array {
        return array_merge(['internal'=>true,'client'=>true,'brief'=>true],self::read(Database::getConnection(),'validation_tenant_'.$tenant)??[]);
    }
    public static function saveDefaults(array $data): void {
        $tenant=TenantGuard::tenantId();if(!$tenant)throw new RuntimeException('Entreprise requise.');
        self::write(Database::getConnection(),'validation_tenant_'.$tenant,['internal'=>!empty($data['validation_internal']),'client'=>!empty($data['validation_client']),'brief'=>!empty($data['validation_brief'])]);
    }
    public static function project(int $id,int $tenant): array {
        $value=self::read(Database::getConnection(),'validation_project_'.$tenant.'_'.$id);
        return array_merge(['inherit'=>true],self::defaults($tenant),$value??[]);
    }
    public static function saveProject(int $id,array $data): void {
        if(empty($data['validation_policy_present']))return;
        $db=Database::getConnection();$tenant=TenantGuard::tenantId();
        TenantGuard::assertProject($id);
        self::write($db,'validation_project_'.$tenant.'_'.$id,['inherit'=>($data['validation_mode']??'inherit')==='inherit','internal'=>!empty($data['validation_internal']),'client'=>!empty($data['validation_client']),'brief'=>!empty($data['validation_brief'])]);
    }
    public static function forContent(PDO $db,int $project,int $item): array {
        $q=$db->prepare('SELECT c.tenant_id FROM projets p JOIN clients c ON c.id=p.client_id WHERE p.id=?');$q->execute([$project]);$tenant=(int)$q->fetchColumn();
        if(!$tenant)throw new RuntimeException('Entreprise du projet introuvable.');
        $key='validation_content_'.$tenant.'_'.$item;
        $saved=self::read($db,$key);if($saved!==null)return array_merge(['internal'=>true,'client'=>true,'brief'=>true],$saved);
        // Legacy content must keep its historical gates, even after changing defaults.
        $q=$db->prepare('SELECT COUNT(*) FROM taches_pipeline WHERE livrable_item_id=?');$q->execute([$item]);
        if((int)$q->fetchColumn()>0)$policy=['internal'=>true,'client'=>true,'brief'=>true];
        else {$policy=self::project($project,$tenant);if(!empty($policy['inherit']))$policy=self::defaults($tenant);}
        $policy=['internal'=>!empty($policy['internal']),'client'=>!empty($policy['client']),'brief'=>array_key_exists('brief',$policy)?!empty($policy['brief']):true];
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
