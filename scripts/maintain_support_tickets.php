<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require dirname(__DIR__) . '/config/config.php';
$apply=in_array('--apply',$argv,true);$model=new SupportTicketModel();$tickets=$model->expiredTickets();$deleted=0;$files=0;$errors=[];
$storageBase=dirname((string)UPLOADS_PATH,2).DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'support-tickets';
foreach($tickets as $ticket){
    $id=(int)$ticket['id'];$tenant=(int)$ticket['tenant_id'];$keys=$model->attachmentKeysForTicket($id,$tenant);$paths=[];$safe=true;
    foreach($keys as $key){$key=(string)$key;if(!preg_match('~^support-tickets/([0-9]+)/([0-9]+)/[a-f0-9]{40}\.(png|jpg|jpeg|pdf|txt)$~',$key,$matches)||(int)$matches[1]!==$tenant||(int)$matches[2]!==$id){$errors[]="Ticket {$id}: clé fichier non reconnue ou hors périmètre.";$safe=false;break;}$path=$storageBase.DIRECTORY_SEPARATOR.$tenant.DIRECTORY_SEPARATOR.$id.DIRECTORY_SEPARATOR.basename($key);if(is_file($path))$paths[]=$path;}
    if(!$safe)continue;
    if(!$apply)continue;
    foreach($paths as $path){if(!@unlink($path)){$errors[]="Ticket {$id}: impossible de supprimer une pièce jointe.";$safe=false;break;}}
    if($safe&&$model->deleteExpiredTicket($id,$tenant))$deleted++;
    if($safe){$files+=count($paths);$directory=$storageBase.DIRECTORY_SEPARATOR.$tenant.DIRECTORY_SEPARATOR.$id;if(is_dir($directory))@rmdir($directory);}
}
echo json_encode(['mode'=>$apply?'apply':'dry-run','expired_tickets'=>count($tickets),'deleted_tickets'=>$deleted,'deleted_files'=>$files,'errors'=>$errors],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT).PHP_EOL;
if($errors)exit(1);
