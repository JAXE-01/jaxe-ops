<?php
class SupportController extends Controller {
    private SupportTicketModel $model;
    public function __construct(){ parent::__construct(); $this->requireAuth(); $this->model=new SupportTicketModel(); }

    public function index(){
        $user=$this->currentUser()??[];$tenant=(int)TenantGuard::tenantId();
        $context=OrganizationContext::forUser($user)?:[];
        if($tenant<=0||!$context){http_response_code(403);exit('Aucun espace actif pour créer une demande.');}
        $canViewTenant=in_array((string)($context['membership_role']??''),['Owner','Admin'],true);
        $supportAvailable=true;$tickets=[];try{$tickets=$this->model->listForTenant($tenant,(int)($user['id']??0),$canViewTenant);}catch(Throwable $exception){$supportAvailable=false;}
        $this->render('support/index',['pageTitle'=>'Aide & demandes','tickets'=>$tickets,'canViewTenant'=>$canViewTenant,'supportAvailable'=>$supportAvailable,'styleSheets'=>['support-center.css']]);
    }

    public function create(){
        if(!$this->isPost()){http_response_code(405);return;}
        $user=$this->currentUser()??[];$tenant=(int)TenantGuard::tenantId();$context=OrganizationContext::forUser($user);
        try{
            if($tenant<=0||!$context)throw new RuntimeException('Aucun espace actif pour créer une demande.');
            $category=(string)($_POST['category']??'');$urgency=(string)($_POST['urgency']??'Normale');
            if(!in_array($category,['Question','Blocage','Bug','Suggestion'],true))throw new RuntimeException('Choisissez un type de demande.');
            if(!in_array($urgency,['Normale','Urgente'],true))$urgency='Normale';
            $title=trim((string)($_POST['title']??''));$body=trim((string)($_POST['body']??''));
            if($title===''||mb_strlen($title)>180)throw new RuntimeException('Le titre est obligatoire (180 caractères maximum).');
            if($body===''||mb_strlen($body)>12000)throw new RuntimeException('Décrivez votre demande (12 000 caractères maximum).');
            $path=$this->safePath((string)($_POST['page_path']??''));
            $stored=$this->storeAttachment($_FILES['attachment']??[],$tenant,0);
            $ticketId=$this->model->create(['tenant_id'=>$tenant,'requester_id'=>(int)$user['id'],'category'=>$category,'title'=>$title,'page_path'=>$path,'urgency'=>$urgency],$body,$stored['metadata']??null);
            $attachmentWarning='';if($stored){try{$this->moveTicketAttachment($stored,$tenant,$ticketId);}catch(Throwable $exception){$attachmentWarning=' La demande est enregistrée, mais la pièce jointe n’a pas pu être conservée.';}}
            $this->flash('success','Demande envoyée au support. Son suivi est disponible ici.'.$attachmentWarning);$this->redirect('/support/show/'.$ticketId);
        }catch(Throwable $exception){$this->flash('error',$exception instanceof RuntimeException && !($exception instanceof PDOException)?$exception->getMessage():'Le centre de demandes est momentanément indisponible. Réessayez plus tard.');$this->redirect('/support');}
    }

    public function show($id){
        $user=$this->currentUser()??[];$tenant=(int)TenantGuard::tenantId();$context=OrganizationContext::forUser($user)?:[];
        $canViewTenant=in_array((string)($context['membership_role']??''),['Owner','Admin'],true);
        $ticket=$this->model->findForTenant((int)$id,$tenant,(int)($user['id']??0),$canViewTenant);
        if(!$ticket){http_response_code(404);$this->flash('error','Demande introuvable ou inaccessible.');$this->redirect('/support');}
        $this->render('support/show',['pageTitle'=>'Demande support #'.(int)$id,'ticket'=>$ticket,'messages'=>$this->model->messages((int)$id,$tenant),'attachments'=>$this->model->attachments((int)$id,$tenant),'closed'=>in_array($ticket['status'],['Résolu','Clos'],true),'styleSheets'=>['support-center.css']]);
    }

    public function reply($id){
        if(!$this->isPost()){http_response_code(405);return;}
        $user=$this->currentUser()??[];$tenant=(int)TenantGuard::tenantId();$context=OrganizationContext::forUser($user)?:[];
        $canViewTenant=in_array((string)($context['membership_role']??''),['Owner','Admin'],true);
        $ticket=$this->model->findForTenant((int)$id,$tenant,(int)($user['id']??0),$canViewTenant);
        if(!$ticket){http_response_code(404);$this->flash('error','Demande introuvable ou inaccessible.');$this->redirect('/support');}
        try{
            if(in_array($ticket['status'],['Résolu','Clos'],true))throw new RuntimeException('Cette demande est clôturée. Créez une nouvelle demande pour poursuivre.');
            $body=trim((string)($_POST['body']??''));if($body===''||mb_strlen($body)>12000)throw new RuntimeException('Saisissez une réponse de 12 000 caractères maximum.');
            $stored=$this->storeAttachment($_FILES['attachment']??[],$tenant,(int)$id);
            $this->model->reply((int)$id,$tenant,(int)$user['id'],'Requester','Public',$body,$stored['metadata']??null);
            $attachmentWarning='';if($stored){try{$this->moveTicketAttachment($stored,$tenant,(int)$id);}catch(Throwable $exception){$attachmentWarning=' La réponse est conservée, mais la pièce jointe n’a pas pu être gardée.';}}
            $this->flash('success','Votre réponse a été ajoutée.'.$attachmentWarning);
        }catch(Throwable $exception){$this->flash('error',$exception instanceof RuntimeException && !($exception instanceof PDOException)?$exception->getMessage():'La réponse n’a pas pu être enregistrée. Réessayez plus tard.');}
        $this->redirect('/support/show/'.(int)$id);
    }

    public function file($id){
        $user=$this->currentUser()??[];$attachment=$this->model->attachment((int)$id);
        if(!$attachment){http_response_code(404);return;}
        $isSupport=OrganizationContext::isPlatformAdmin($user);
        if(!$isSupport){
            $context=OrganizationContext::forUser($user)?:[];$tenant=(int)TenantGuard::tenantId();
            $canViewTenant=in_array((string)($context['membership_role']??''),['Owner','Admin'],true);
            $ticket=$this->model->findForTenant((int)$attachment['ticket_id'],$tenant,(int)($user['id']??0),$canViewTenant);
            if(!$ticket||$attachment['visibility']!=='Public'){http_response_code(404);return;}
        }
        $key=(string)$attachment['storage_key'];
        if(!preg_match('~^support-tickets/[0-9]+/[0-9]+/[a-f0-9]{40}\.(png|jpg|jpeg|pdf|txt)$~',$key)){http_response_code(404);return;}
        $root=realpath(dirname((string)UPLOADS_PATH,2).'/storage/support-tickets');
        $path=$root?realpath(dirname($root).DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$key)):false;
        if(!$root||!$path||strpos($path,$root.DIRECTORY_SEPARATOR)!==0||!is_file($path)){http_response_code(404);return;}
        header('Content-Type: '.(string)$attachment['mime_type']);header('Content-Length: '.(int)$attachment['file_size']);header('X-Content-Type-Options: nosniff');header('Content-Disposition: attachment; filename="'.str_replace(['"',"\r","\n"],'_',basename((string)$attachment['original_name'])).'"');readfile($path);
    }

    private function safePath(string $path): ?string {
        $path=trim($path);if($path===''||strlen($path)>500||$path[0]!=='/'||substr($path,0,2)==='//')return null;
        if(preg_match('/[\r\n\x00]/',$path))return null;
        return preg_replace('/[?#].*$/','',$path);
    }
    private function storeAttachment(array $file,int $tenant,int $ticket): ?array {
        if(($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return null;
        if(($file['error']??null)!==UPLOAD_ERR_OK||!is_uploaded_file((string)($file['tmp_name']??'')))throw new RuntimeException('La pièce jointe n’a pas été téléversée correctement.');
        if((int)($file['size']??0)>10*1024*1024)throw new RuntimeException('La pièce jointe dépasse 10 Mo.');
        $name=basename((string)($file['name']??'capture'));$extension=strtolower(pathinfo($name,PATHINFO_EXTENSION));
        $map=['png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','pdf'=>'application/pdf','txt'=>'text/plain'];
        if(!isset($map[$extension]))throw new RuntimeException('Formats autorisés : PNG, JPEG, PDF ou TXT.');
        $mime=class_exists('finfo')?(new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']):$map[$extension];
        if($mime!==$map[$extension]&&!(in_array($extension,['jpg','jpeg'],true)&&$mime==='image/pjpeg'))throw new RuntimeException('Le type réel de la pièce jointe ne correspond pas à son extension.');
        $key=(int)$tenant.'/'.($ticket>0?(int)$ticket:0).'/'.bin2hex(random_bytes(20)).'.'.$extension;
        return ['tmp_path'=>(string)$file['tmp_name'],'tenant'=>(int)$tenant,'ticket'=>(int)$ticket,'metadata'=>['storage_key'=>'support-tickets/'.$key,'original_name'=>mb_substr($name,0,255),'mime_type'=>$mime,'file_size'=>(int)$file['size']]];
    }
    private function moveTicketAttachment(array &$stored,int $tenant,int $ticket): void {
        $oldKey=(string)$stored['metadata']['storage_key'];$relative='support-tickets/'.$tenant.'/'.$ticket.'/'.basename($oldKey);
        $root=dirname((string)UPLOADS_PATH,2).'/storage/'.$relative;$directory=dirname($root);
        if(!is_dir($directory)&&!mkdir($directory,0770,true)&&!is_dir($directory))throw new RuntimeException('Le stockage privé des pièces jointes est indisponible.');
        if(!move_uploaded_file($stored['tmp_path'],$root)){
            $this->model->deleteAttachment($ticket,$tenant,$oldKey);
            throw new RuntimeException('Impossible de ranger la pièce jointe dans le stockage privé. La demande reste enregistrée sans pièce jointe.');
        }
        $stored['tmp_path']=$root;
        try{$this->model->updateAttachmentStorageKey($ticket,$tenant,$oldKey,$relative);}catch(Throwable $exception){@unlink($root);$this->model->deleteAttachment($ticket,$tenant,$oldKey);throw $exception;}
        $stored['metadata']['storage_key']=$relative;
    }
}
