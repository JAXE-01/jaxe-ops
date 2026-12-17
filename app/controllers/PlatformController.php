<?php
/** SaaS diagnostics never switch tenant or impersonate a customer's account. */
class PlatformController extends Controller {
    public function __construct(){
        parent::__construct();$this->requireAuth();
        if(!OrganizationContext::isPlatformAdmin($this->currentUser())){http_response_code(403);exit('Accès réservé à l’administration SaaS.');}
    }
    public function index(){
        $_SESSION['workspace_mode']='platform';
        $pdo=Database::getConnection();
        $tenants=$pdo->query('SELECT t.id,t.name,t.status,t.plan_code,t.created_at,(SELECT COUNT(*) FROM organizations o WHERE o.tenant_id=t.id) organization_count,(SELECT COUNT(*) FROM tenant_memberships tm WHERE tm.tenant_id=t.id) member_count FROM tenants t ORDER BY t.created_at DESC,t.id DESC')->fetchAll(PDO::FETCH_ASSOC);
        $selected=(int)($_GET['tenant_id']??0);$members=[];
        if($selected){$stmt=$pdo->prepare('SELECT u.nom,u.email,u.statut,tm.membership_role,tm.status membership_status,o.name organization_name FROM tenant_memberships tm JOIN users u ON u.id=tm.user_id LEFT JOIN organizations o ON o.id=tm.organization_id WHERE tm.tenant_id=:tenant ORDER BY u.nom');$stmt->execute(['tenant'=>$selected]);$members=$stmt->fetchAll(PDO::FETCH_ASSOC);}
        $tickets=[];$supportAvailable=true;$canSupport=$this->isSupportOperator();
        if($canSupport){try{$tickets=(new SupportTicketModel())->listForSupport();}catch(Throwable $exception){$supportAvailable=false;}}
        $this->render('platform/index',['pageTitle'=>'Administration SaaS','tenants'=>$tenants,'members'=>$members,'selected'=>$selected,'tickets'=>$tickets,'supportAvailable'=>$supportAvailable,'canSupport'=>$canSupport,'styleSheets'=>['support-center.css']]);
    }

    public function ticket($id){
        if(!$this->isSupportOperator()){http_response_code(403);exit('La file support est réservée au personnel SaaS.');}
        $model=new SupportTicketModel();$ticket=$model->findForSupport((int)$id);
        if(!$ticket){http_response_code(404);exit('Demande introuvable.');}
        $this->render('platform/ticket',['pageTitle'=>'Support · Demande #'.(int)$id,'ticket'=>$ticket,'messages'=>$model->messages((int)$id,(int)$ticket['tenant_id'],true),'attachments'=>$model->attachments((int)$id,(int)$ticket['tenant_id'],true),'styleSheets'=>['support-center.css']]);
    }

    public function updateTicket($id){
        if(!$this->isPost()){http_response_code(405);return;}
        if(!$this->isSupportOperator()){http_response_code(403);exit('Accès réservé au support SaaS.');}
        $model=new SupportTicketModel();$ticket=$model->findForSupport((int)$id);
        if(!$ticket){http_response_code(404);exit('Demande introuvable.');}
        $status=(string)($_POST['status']??'Nouveau');$assigned=isset($_POST['assigned_to_me'])? (int)($this->currentUser()['id']??0):null;
        try{$model->updateSupport((int)$id,$status,$assigned,(int)($this->currentUser()['id']??0));$this->flash('success','Demande mise à jour.');}catch(Throwable $exception){$this->flash('error',$exception->getMessage());}
        $this->redirect('/platform/ticket/'.(int)$id);
    }

    public function replyTicket($id){
        if(!$this->isPost()){http_response_code(405);return;}
        if(!$this->isSupportOperator()){http_response_code(403);exit('Accès réservé au support SaaS.');}
        $model=new SupportTicketModel();$ticket=$model->findForSupport((int)$id);
        if(!$ticket){http_response_code(404);exit('Demande introuvable.');}
        try{$body=trim((string)($_POST['body']??''));if($body===''||mb_strlen($body)>12000)throw new RuntimeException('Saisissez un message de 12 000 caractères maximum.');$visibility=($_POST['visibility']??'Public')==='Internal'?'Internal':'Public';$model->reply((int)$id,(int)$ticket['tenant_id'],(int)($this->currentUser()['id']??0),'Support',$visibility,$body);$this->flash('success',$visibility==='Internal'?'Note interne ajoutée.':'Réponse envoyée dans le centre de demandes.');}catch(Throwable $exception){$this->flash('error',$exception->getMessage());}
        $this->redirect('/platform/ticket/'.(int)$id);
    }

    private function isSupportOperator(): bool {
        $user=$this->currentUser()??[];
        return OrganizationContext::accountType($user)==='Platform'&&UserRoles::hasRole($user,'Admin');
    }
}
