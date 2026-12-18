<?php
class SocialPublisherService {
    private PDO $db;
    private $metaTransport;

    public function __construct(?callable $metaTransport = null) {
        $this->db = Database::getConnection();
        $this->metaTransport = $metaTransport;
    }
    public function processDue(int$limit=20,?int$tenantId=null,?int$targetId=null,?int$publicationId=null): array {$this->recoverStaleProcessing($tenantId);$limit=max(1,min(100,$limit));$processed=0;$published=0;$failed=0;$publishedTargets=[];for($i=0;$i<$limit;$i++){$target=$this->claimNext($tenantId,$targetId,$publicationId);if(!$target)break;$processed++;try{$result=$this->publish($target);$this->complete($target,$result);$this->syncPublicationTask((int)$target["publication_id"]);$published++;$publishedTargets[]=['target_id'=>(int)$target['id'],'tenant_id'=>(int)$target['tenant_id']];}catch(Throwable$e){$uncertain=$e instanceof PublicationOutcomeUnknownException;$this->fail($target,$e->getMessage(),!$uncertain&&!($e instanceof InstagramContainerException),$uncertain);$failed++;}}return['processed'=>$processed,'published'=>$published,'failed'=>$failed,'published_targets'=>$publishedTargets];}
    private function recoverStaleProcessing(?int$tenantId): void {$this->db->beginTransaction();try{$sql="SELECT t.id,t.publication_id,p.tenant_id FROM social_publication_targets t JOIN social_publications p ON p.id=t.publication_id WHERE t.status='Processing' AND t.updated_at<DATE_SUB(NOW(),INTERVAL 30 MINUTE)";$params=[];if($tenantId!==null){$sql.=' AND p.tenant_id=:tenant';$params['tenant']=$tenantId;}$sql.=' FOR UPDATE';$stmt=$this->db->prepare($sql);$stmt->execute($params);$rows=$stmt->fetchAll(PDO::FETCH_ASSOC);$update=$this->db->prepare("UPDATE social_publication_targets SET status='Failed',outcome_uncertain=1,last_error='Le traitement s’est interrompu sans confirmation du réseau. Vérification manuelle requise.' WHERE id=:id AND status='Processing'");foreach($rows as$row){$update->execute(['id'=>$row['id']]);if($update->rowCount())$this->event($row,'outcome_uncertain','Failed','Le traitement interrompu n’a pas confirmé le résultat distant. Vérification manuelle requise.',['manual_reconciliation_required'=>true]);}$this->db->commit();}catch(Throwable$e){if($this->db->inTransaction())$this->db->rollBack();throw$e;}}
    public function deleteRemote(int$targetId,int$tenantId,int$userId): void {$stmt=$this->db->prepare("SELECT t.*,p.tenant_id,c.external_account_id,c.access_token_encrypted,c.status connection_status FROM social_publication_targets t JOIN social_publications p ON p.id=t.publication_id JOIN social_connections c ON c.id=t.connection_id WHERE t.id=:id AND p.tenant_id=:tenant AND t.status='Published' AND t.remote_deleted_at IS NULL LIMIT 1");$stmt->execute(['id'=>$targetId,'tenant'=>$tenantId]);$row=$stmt->fetch(PDO::FETCH_ASSOC);if(!$row)throw new RuntimeException('Publication distante introuvable ou déjà supprimée.');if($row['provider']!=='facebook')throw new RuntimeException('La suppression automatique est disponible pour Facebook. Supprimez le contenu Instagram depuis Instagram.');$token=CryptoService::decrypt((string)$row['access_token_encrypted']);if($token===''||empty($row['external_post_id']))throw new RuntimeException('Jeton ou identifiant distant manquant.');try{$this->graph('DELETE','/'.(string)$row['external_post_id'],['access_token'=>$token]);$this->db->prepare('UPDATE social_publication_targets SET remote_deleted_at=NOW(),remote_delete_error=NULL WHERE id=:id')->execute(['id'=>$targetId]);$this->event($row,'remote_deleted','Deleted','Publication Facebook supprimée',['created_by'=>$userId]);}catch(Throwable$e){$this->db->prepare('UPDATE social_publication_targets SET remote_delete_error=:error WHERE id=:id')->execute(['id'=>$targetId,'error'=>mb_strimwidth($e->getMessage(),0,1000)]);throw$e;}}
    private function claimNext(?int$tenantId,?int$targetId=null,?int$publicationId=null): ?array {$this->db->beginTransaction();try{$sql="SELECT t.*,p.tenant_id,p.client_id,p.project_id,p.master_title,p.master_caption,p.media_url,p.media_path,p.media_mime,p.scheduled_at,c.external_account_id,c.access_token_encrypted,c.status connection_status FROM social_publication_targets t JOIN social_publications p ON p.id=t.publication_id JOIN social_connections c ON c.id=t.connection_id AND c.tenant_id=p.tenant_id AND c.client_id=p.client_id WHERE t.status IN ('Queued','Retrying') AND t.next_attempt_at<=NOW() AND p.approval_status='Approved' AND (p.publish_mode='Now' OR p.scheduled_at<=NOW())";$params=[];if($tenantId!==null){$sql.=' AND p.tenant_id=:tenant';$params['tenant']=$tenantId;}if($targetId!==null){$sql.=' AND t.id=:target';$params['target']=$targetId;}if($publicationId!==null){$sql.=' AND p.id=:publication';$params['publication']=$publicationId;}$sql.=' ORDER BY t.next_attempt_at,t.id LIMIT 1 FOR UPDATE';$stmt=$this->db->prepare($sql);$stmt->execute($params);$row=$stmt->fetch(PDO::FETCH_ASSOC);if(!$row){$this->db->commit();return null;}$update=$this->db->prepare("UPDATE social_publication_targets SET status='Processing',attempts=attempts+1,updated_at=NOW() WHERE id=:id AND status IN ('Queued','Retrying')");$update->execute(['id'=>$row['id']]);if(!$update->rowCount()){$this->db->rollBack();return null;}$row['attempts']=(int)$row['attempts']+1;$this->db->commit();return$row;}catch(Throwable$e){if($this->db->inTransaction())$this->db->rollBack();throw$e;}}
    private function publish(array$row): array {$scope=$this->db->prepare('SELECT COUNT(*) total,SUM(project_id=:project) allowed FROM social_connection_projects WHERE connection_id=:connection AND tenant_id=:tenant');$scope->execute(['project'=>$row['project_id'],'connection'=>$row['connection_id'],'tenant'=>$row['tenant_id']]);$access=$scope->fetch(PDO::FETCH_ASSOC);if((int)$access['total']>0&&(int)$access['allowed']===0)throw new RuntimeException('Destination explicitement associée à un autre projet.');if($row['connection_status']!=='Connected')throw new RuntimeException('Compte social non connecté.');$token=CryptoService::decrypt((string)$row['access_token_encrypted']);if($token==='')throw new RuntimeException('Jeton social absent ou illisible.');if($row['provider']==='youtube'){$persist=function(string$session,int$offset)use($row){$stmt=$this->db->prepare('UPDATE social_publication_targets SET youtube_upload_session_encrypted=:session,youtube_upload_offset=:offset,updated_at=NOW() WHERE id=:id AND status=\'Processing\'');$stmt->execute(['session'=>$session!==''?CryptoService::encrypt($session):null,'offset'=>$offset,'id'=>(int)$row['id']]);};return NetworkPublisherService::publish('youtube',$row,$token,$persist);}return match((string)$row['provider']){'facebook'=>$this->publishFacebook($row,$token),'instagram'=>$this->publishInstagram($row,$token),'linkedin'=>NetworkPublisherService::publish('linkedin',$row,$token),default=>throw new RuntimeException('Adaptateur '.$row['provider'].' non encore activé.')};}
    private function publishFacebook(array$row,string$token): array {$page=(string)$row['external_account_id'];if($page==='')throw new RuntimeException('Identifiant Page Facebook manquant.');$caption=(string)$row['adapted_caption'];$media=trim((string)$row['media_url']);$data=$media!==''?$this->graph('POST','/'.$page.'/photos',['url'=>$media,'caption'=>$caption,'access_token'=>$token]):$this->graph('POST','/'.$page.'/feed',['message'=>$caption,'access_token'=>$token]);$id=(string)($data['post_id']??$data['id']??'');if($id==='')throw new RuntimeException('Meta n a retourné aucun identifiant de publication.');return['external_post_id'=>$id,'external_post_url'=>'https://www.facebook.com/'.$id,'external_container_id'=>null];}
    private function publishInstagram(array $row, string $token): array {
        $account = (string) $row['external_account_id'];
        $media = trim((string) $row['media_url']);
        if ($account === '' || !str_starts_with(strtolower($media), 'https://')) {
            throw new InstagramContainerException('Instagram exige un compte professionnel et une URL JPEG publique en HTTPS.');
        }
        if (!empty($row['media_mime']) && $row['media_mime'] !== 'image/jpeg') {
            throw new InstagramContainerException('Instagram accepte ici uniquement une image JPEG.');
        }

        $creation = (string) ($row['external_container_id'] ?? '');
        if ($creation === '') {
            $container = $this->graph('POST', '/' . $account . '/media', [
                'image_url' => $media, 'caption' => (string) $row['adapted_caption'], 'access_token' => $token,
            ]);
            $creation = (string) ($container['id'] ?? '');
            if ($creation === '') {
                throw new RuntimeException('Conteneur Instagram non créé.');
            }
            $stmt = $this->db->prepare("UPDATE social_publication_targets
                SET external_container_id=:container WHERE id=:id AND status='Processing'");
            $stmt->execute(['container' => $creation, 'id' => $row['id']]);
        }

        $details = $this->graph('GET', '/' . $creation, ['fields' => 'status_code', 'access_token' => $token]);
        $status = (string) ($details['status_code'] ?? '');
        if ($status === 'PUBLISHED') {
            throw new InstagramContainerException('Instagram a déjà publié ce conteneur. Vérifiez le compte avant toute nouvelle publication.');
        }
        if (in_array($status, ['ERROR', 'EXPIRED'], true)) {
            throw new InstagramContainerException('Conteneur Instagram ' . $status . '. Vérifiez le média JPEG et recréez la publication.');
        }
        if ($status !== 'FINISHED') {
            throw new RuntimeException('Le conteneur Instagram est en attente (' . ($status ?: 'statut indisponible') . ').');
        }

        $result = $this->graph('POST', '/' . $account . '/media_publish', [
            'creation_id' => $creation, 'access_token' => $token,
        ]);
        $id = (string) ($result['id'] ?? '');
        if ($id === '') {
            throw new RuntimeException('Publication Instagram non confirmée.');
        }
        $url = '';
        try {
            $details = $this->graph('GET', '/' . $id, ['fields' => 'permalink', 'access_token' => $token]);
            $url = (string) ($details['permalink'] ?? '');
        } catch (Throwable $ignored) {
        }
        return ['external_post_id' => $id, 'external_post_url' => $url, 'external_container_id' => $creation];
    }

    private function syncPublicationTask(int $publicationId): void {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM social_publications WHERE id=? FOR UPDATE');
            $lock->execute([$publicationId]);
            $stmt = $this->db->prepare("SELECT tp.id, tp.livrable_item_id
                FROM social_publications sp
                JOIN contenus ct ON ct.id=sp.content_id AND ct.projet_id=sp.project_id
                JOIN taches_pipeline tp ON tp.livrable_item_id=ct.livrable_item_id AND tp.projet_id=sp.project_id
                WHERE sp.id=? AND tp.type_tache='Publication' AND tp.statut='En cours'
                  AND NOT EXISTS (SELECT 1 FROM social_publication_targets pending
                      WHERE pending.publication_id=sp.id AND pending.status<>'Published')");
            $stmt->execute([$publicationId]);
            $calendar = new CalendrierModel();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $task) {
                $calendar->setTaskStatus((int) $task['id'], 'Terminee');
                $calendar->syncDeliverableStatus((int) $task['livrable_item_id']);
                PipelineService::syncContentStatusByDeliverable((int) $task['livrable_item_id']);
                PipelineService::unlockChildren((int) $task['id']);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            // A confirmed remote post must remain published even if its task needs reconciliation.
            error_log('Publication ' . $publicationId . ' task synchronization failed: ' . $error->getMessage());
        }
    }

    private function graph(string$method,string$path,array$params): array {if ($this->metaTransport) return ($this->metaTransport)($method, $path, $params);$token=(string)($params['access_token']??'');$secret=trim((string)config_env_value('META_CLIENT_SECRET',''));if($token!==''&&$secret!==''&&!isset($params['appsecret_proof']))$params['appsecret_proof']=hash_hmac('sha256',$token,$secret);$url='https://graph.facebook.com/'.$this->version().$path;$ch=curl_init();if($method==='GET')$url.='?'.http_build_query($params);curl_setopt_array($ch,[CURLOPT_URL=>$url,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>45,CURLOPT_HTTPHEADER=>['Accept: application/json']]);if($method==='POST')curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($params)]);elseif($method==='DELETE')curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>'DELETE',CURLOPT_POSTFIELDS=>http_build_query($params)]);$body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);$data=json_decode((string)$body,true);if($method==='POST'&&($body===false||$status>=500))throw new PublicationOutcomeUnknownException('Meta a interrompu la réponse après la demande d’envoi. Vérifiez la destination sur le réseau avant toute reprise.'.($error!==''?' '.$error:''));if($body===false||$status<200||$status>=300){$meta=is_array($data['error']??null)?$data['error']:[];$message=(string)($meta['message']??$error?:('Meta HTTP '.$status));if(isset($meta['code']))$message.=' [code '.$meta['code'].(isset($meta['error_subcode'])?'/'.$meta['error_subcode']:'').']';if(!empty($meta['is_transient']))$message.=' [transitoire]';throw new RuntimeException($message);}return is_array($data)?$data:[];}
    private function complete(array$row,array$result): void {$postId=trim((string)($result['external_post_id']??''));if($postId==='')throw new PublicationOutcomeUnknownException('Le réseau n’a pas confirmé l’identifiant du contenu. Vérifiez la destination avant toute reprise.');$stmt=$this->db->prepare("UPDATE social_publication_targets SET status='Published',published_at=NOW(),external_post_id=:post,external_container_id=:container,external_post_url=:url,youtube_upload_session_encrypted=NULL,youtube_upload_offset=0,last_error=NULL,outcome_uncertain=0 WHERE id=:id AND status='Processing'");$stmt->execute(['post'=>$postId,'container'=>$result['external_container_id']??null,'url'=>$result['external_post_url']??null,'id'=>$row['id']]);$this->event($row,'published','Published','Publication envoyée avec succès',$result);}
    private function fail(array$row,string$error,bool $retryable=true,bool $uncertain=false): void {$retry=$retryable&&(int)$row['attempts']<(int)$row['max_attempts'];$minutes=min(240,5*(2**max(0,(int)$row['attempts']-1)));$stmt=$this->db->prepare("UPDATE social_publication_targets SET status=:status,outcome_uncertain=:uncertain,next_attempt_at=IF(:retry=1, DATE_ADD(NOW(), INTERVAL :minutes MINUTE), next_attempt_at),last_error=:error WHERE id=:id AND status='Processing'");$stmt->execute(['status'=>$retry?'Retrying':'Failed','uncertain'=>$uncertain?1:0,'retry'=>$retry?1:0,'minutes'=>$minutes,'error'=>mb_strimwidth($error,0,1000),'id'=>$row['id']]);$this->event($row,$uncertain?'outcome_uncertain':($retry?'retry_scheduled':'failed'),$uncertain?'Failed':($retry?'Retrying':'Failed'),$error,['attempt'=>$row['attempts'],'retry_minutes'=>$retry?$minutes:null,'manual_reconciliation_required'=>$uncertain]);}
    private function event(array$row,string$type,string$status,string$message,array$payload=[]): void {$stmt=$this->db->prepare('INSERT INTO social_publication_events(tenant_id,publication_id,target_id,event_type,status,message,payload_json) VALUES(:tenant,:publication,:target,:type,:status,:message,:payload)');$stmt->execute(['tenant'=>$row['tenant_id'],'publication'=>$row['publication_id'],'target'=>$row['id'],'type'=>$type,'status'=>$status,'message'=>mb_strimwidth($message,0,1000),'payload'=>json_encode($payload,JSON_UNESCAPED_SLASHES)]);}
    private function version(): string {$v=trim((string)config_env_value('META_GRAPH_VERSION','v23.0'));return preg_match('/^v\d+\.\d+$/',$v)?$v:'v23.0';}
}

class InstagramContainerException extends RuntimeException {}
class PublicationOutcomeUnknownException extends RuntimeException {}
