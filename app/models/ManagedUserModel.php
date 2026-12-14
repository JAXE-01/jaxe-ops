<?php
/** Management lookup includes suspended memberships; login/assignment guards stay unchanged. */
class ManagedUserModel extends CrudModel {
    public function __construct(){parent::__construct(ModuleRegistry::get('user'));}
    public function getAll(){
        $q=$this->db->prepare("SELECT u.*,tm.tenant_id,tm.status membership_status,tm.membership_role FROM users u JOIN tenant_memberships tm ON tm.user_id=u.id WHERE tm.tenant_id=:tenant ORDER BY u.nom");
        $q->execute(['tenant'=>TenantGuard::tenantId()]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getById($id){
        $q=$this->db->prepare('SELECT u.*,tm.tenant_id,tm.status membership_status,tm.membership_role FROM users u JOIN tenant_memberships tm ON tm.user_id=u.id WHERE u.id=:id AND tm.tenant_id=:tenant');
        $q->execute(['id'=>(int)$id,'tenant'=>TenantGuard::tenantId()]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
    }
    public function update($id,array$data){
        if(isset($data['password'])&&trim((string)$data['password'])==='')unset($data['password']);
        // Shared identities must not have their global roles/password changed from one tenant.
        $q=$this->db->prepare('SELECT COUNT(*) FROM tenant_memberships WHERE user_id=:user AND tenant_id<>:tenant');
        $q->execute(['user'=>(int)$id,'tenant'=>TenantGuard::tenantId()]);
        if((int)$q->fetchColumn()>0)throw new RuntimeException('Compte partagé entre plusieurs entreprises : gérez son adhésion dans Mon équipe et son profil depuis la supervision SaaS.');
        $currentRecord=$this->getById($id);
        if(!$currentRecord)throw new RuntimeException('Utilisateur inaccessible dans cette entreprise.');
        if((string)($currentRecord['membership_role']??'')==='Owner'){
            foreach(['role','secondary_roles','statut','password']as$protectedField){
                if(array_key_exists($protectedField,$data)&&(string)$data[$protectedField]!== (string)($currentRecord[$protectedField]??''))
                    throw new RuntimeException('Le rôle, le statut et le mot de passe du propriétaire ne peuvent pas être modifiés depuis cette liste.');
            }
        }
        $payload=[];
        foreach(['nom','email','role','secondary_roles','statut']as$field)if(array_key_exists($field,$data))$payload[$field]=trim((string)$data[$field]);
        if(isset($payload['email'])&&!filter_var($payload['email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Adresse email invalide.');
        if(isset($payload['nom'])&&$payload['nom']==='')throw new RuntimeException('Nom obligatoire.');
        if(isset($payload['role'])&&!array_key_exists($payload['role'],ModuleRegistry::roleOptions()))throw new RuntimeException('Rôle invalide.');
        if(isset($payload['statut'])&&!in_array($payload['statut'],['Actif','Inactif'],true))throw new RuntimeException('Statut invalide.');
        if((int)$id===(int)($_SESSION['user']['id']??0)&&($payload['statut']??'Actif')!=='Actif')throw new RuntimeException('Vous ne pouvez pas désactiver votre propre compte.');
        if(isset($data['password'])){if(strlen((string)$data['password'])<12)throw new RuntimeException('Le nouveau mot de passe doit contenir au moins 12 caractères.');$payload['password']=password_hash((string)$data['password'],PASSWORD_DEFAULT);}
        if(!$payload)return true;
        $columns=array_map(static fn($field)=>'u.'.$field.'=:'.$field,array_keys($payload));
        $q=$this->db->prepare('UPDATE users u JOIN tenant_memberships tm ON tm.user_id=u.id SET '.implode(',',$columns).' WHERE u.id=:managed_user AND tm.tenant_id=:managed_tenant');
        return $q->execute(array_merge($payload,['managed_user'=>(int)$id,'managed_tenant'=>TenantGuard::tenantId()]));
    }

    public function bulkUpdateByIds(array$ids,$primaryKey,array$fields,$excludeId=0){
        if((string)$primaryKey!=='id')throw new RuntimeException('Clé utilisateur non autorisée.');
        $allowedFields=['role','statut'];
        foreach(array_keys($fields)as$field)if(!in_array($field,$allowedFields,true))throw new RuntimeException('Champ utilisateur non autorisé pour une action groupée.');
        if(isset($fields['role'])&&!array_key_exists((string)$fields['role'],ModuleRegistry::roleOptions()))throw new RuntimeException('Rôle invalide.');
        if(isset($fields['statut'])&&!in_array((string)$fields['statut'],['Actif','Inactif'],true))throw new RuntimeException('Statut invalide.');
        $ids=array_values(array_unique(array_filter(array_map('intval',$ids),static function($id)use($excludeId){return$id>0&&$id!==(int)$excludeId;})));
        if(!$ids||!$fields)return 0;
        if(isset($fields['statut'])&&(string)$fields['statut']!=='Actif'&&in_array((int)($_SESSION['user']['id']??0),$ids,true))
            throw new RuntimeException('Vous ne pouvez pas désactiver votre propre compte.');

        $this->db->beginTransaction();
        try{
            $memberships=$this->db->prepare('SELECT tenant_id,membership_role FROM tenant_memberships WHERE user_id=:user'.($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));
            foreach($ids as$id){
                $record=$this->getById($id);
                if(!$record)throw new RuntimeException('Un utilisateur sélectionné n’est pas accessible dans cette entreprise. Actualisez la liste.');
                if((string)($record['membership_role']??'')==='Owner')throw new RuntimeException('Le propriétaire ne peut pas être modifié dans une action groupée.');
                $memberships->execute(['user'=>$id]);
                foreach($memberships->fetchAll(PDO::FETCH_ASSOC)as$membership){
                    if((int)$membership['tenant_id']!==(int)TenantGuard::tenantId())
                        throw new RuntimeException('Un compte sélectionné est partagé avec une autre entreprise. Gérez séparément les adhésions sans modifier son rôle ou son statut global.');
                }
            }
            $updated=parent::bulkUpdateByIds($ids,'id',$fields,(int)$excludeId);
            $this->db->commit();
            return$updated;
        }catch(Throwable$exception){
            if($this->db->inTransaction())$this->db->rollBack();
            throw$exception;
        }
    }
}
