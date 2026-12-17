<?php
class SupportTicketModel extends Model {
    public function create(array $ticket, string $body, ?array $attachment = null): int {
        $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare("INSERT INTO support_tickets (tenant_id,requester_id,category,title,page_path,urgency) VALUES (:tenant,:requester,:category,:title,:path,:urgency)");
            $insert->execute([
                'tenant' => (int) $ticket['tenant_id'], 'requester' => (int) $ticket['requester_id'],
                'category' => $ticket['category'], 'title' => $ticket['title'], 'path' => $ticket['page_path'], 'urgency' => $ticket['urgency'],
            ]);
            $ticketId = (int) $this->db->lastInsertId();
            $messageId = $this->insertMessage($ticketId, (int) $ticket['tenant_id'], (int) $ticket['requester_id'], 'Requester', 'Public', $body);
            if ($attachment) $this->insertAttachment($ticketId, $messageId, (int) $ticket['tenant_id'], $attachment);
            $this->db->commit();
            return $ticketId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    public function listForTenant(int $tenantId, int $userId, bool $canViewTenant): array {
        $sql = 'SELECT t.*,u.nom requester_name FROM support_tickets t JOIN users u ON u.id=t.requester_id WHERE t.tenant_id=:tenant';
        $params = ['tenant' => $tenantId];
        if (!$canViewTenant) { $sql .= ' AND t.requester_id=:user'; $params['user'] = $userId; }
        $sql .= ' ORDER BY FIELD(t.status,\'Nouveau\',\'En cours\',\'En attente\',\'Résolu\',\'Clos\'),t.updated_at DESC LIMIT 100';
        $stmt = $this->db->prepare($sql); $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listForSupport(): array {
        return $this->db->query("SELECT t.*,u.nom requester_name,tn.name tenant_name,assignee.nom assignee_name FROM support_tickets t JOIN users u ON u.id=t.requester_id JOIN tenants tn ON tn.id=t.tenant_id LEFT JOIN users assignee ON assignee.id=t.assigned_to ORDER BY FIELD(t.status,'Nouveau','En cours','En attente','Résolu','Clos'),FIELD(t.urgency,'Urgente','Normale'),t.updated_at DESC LIMIT 250")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForTenant(int $ticketId, int $tenantId, int $userId, bool $canViewTenant): ?array {
        $sql = 'SELECT t.*,u.nom requester_name FROM support_tickets t JOIN users u ON u.id=t.requester_id WHERE t.id=:id AND t.tenant_id=:tenant';
        $params = ['id'=>$ticketId,'tenant'=>$tenantId];
        if (!$canViewTenant) { $sql .= ' AND t.requester_id=:user'; $params['user']=$userId; }
        $stmt=$this->db->prepare($sql.' LIMIT 1');$stmt->execute($params);return $stmt->fetch(PDO::FETCH_ASSOC)?:null;
    }

    public function findForSupport(int $ticketId): ?array {
        $stmt=$this->db->prepare('SELECT t.*,u.nom requester_name,tn.name tenant_name,assignee.nom assignee_name FROM support_tickets t JOIN users u ON u.id=t.requester_id JOIN tenants tn ON tn.id=t.tenant_id LEFT JOIN users assignee ON assignee.id=t.assigned_to WHERE t.id=:id LIMIT 1');
        $stmt->execute(['id'=>$ticketId]);return $stmt->fetch(PDO::FETCH_ASSOC)?:null;
    }

    public function messages(int $ticketId, int $tenantId, bool $includeInternal = false): array {
        $sql='SELECT m.*,u.nom author_name FROM support_ticket_messages m JOIN users u ON u.id=m.author_id WHERE m.ticket_id=:ticket AND m.tenant_id=:tenant';
        if (!$includeInternal) $sql .= " AND m.visibility='Public'";
        $stmt=$this->db->prepare($sql.' ORDER BY m.created_at,m.id');$stmt->execute(['ticket'=>$ticketId,'tenant'=>$tenantId]);return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function attachments(int $ticketId, int $tenantId, bool $includeInternal = false): array {
        $sql='SELECT a.*,m.visibility FROM support_ticket_attachments a JOIN support_ticket_messages m ON m.id=a.message_id AND m.tenant_id=a.tenant_id WHERE a.ticket_id=:ticket AND a.tenant_id=:tenant';
        if (!$includeInternal) $sql .= " AND m.visibility='Public'";
        $stmt=$this->db->prepare($sql.' ORDER BY a.created_at,a.id');$stmt->execute(['ticket'=>$ticketId,'tenant'=>$tenantId]);return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function attachment(int $attachmentId): ?array {
        $stmt=$this->db->prepare('SELECT a.*,m.visibility FROM support_ticket_attachments a JOIN support_ticket_messages m ON m.id=a.message_id AND m.tenant_id=a.tenant_id WHERE a.id=:id LIMIT 1');
        $stmt->execute(['id'=>$attachmentId]);return $stmt->fetch(PDO::FETCH_ASSOC)?:null;
    }

    public function reply(int $ticketId, int $tenantId, int $authorId, string $authorType, string $visibility, string $body, ?array $attachment = null): void {
        $this->db->beginTransaction();
        try {
            $messageId=$this->insertMessage($ticketId,$tenantId,$authorId,$authorType,$visibility,$body);
            if($attachment)$this->insertAttachment($ticketId,$messageId,$tenantId,$attachment);
            $this->db->prepare('UPDATE support_tickets SET updated_at=NOW() WHERE id=:id AND tenant_id=:tenant')->execute(['id'=>$ticketId,'tenant'=>$tenantId]);
            $this->db->commit();
        } catch(Throwable $exception) { if($this->db->inTransaction())$this->db->rollBack(); throw $exception; }
    }

    public function updateSupport(int $ticketId, string $status, ?int $assignedTo, int $actorId): void {
        if (!in_array($status,['Nouveau','En cours','En attente','Résolu','Clos'],true)) throw new InvalidArgumentException('État de demande invalide.');
        $this->db->beginTransaction();
        try{$stmt=$this->db->prepare('SELECT tenant_id,status,assigned_to FROM support_tickets WHERE id=:id FOR UPDATE');$stmt->execute(['id'=>$ticketId]);$before=$stmt->fetch(PDO::FETCH_ASSOC);if(!$before)throw new RuntimeException('Demande introuvable.');$closed=in_array($status,['Résolu','Clos'],true);$flag=$closed?1:0;$update=$this->db->prepare("UPDATE support_tickets SET status=:status,assigned_to=:assignee,closed_at=IF(:closed_at_flag=1,IF(status IN ('Résolu','Clos') AND closed_at IS NOT NULL,closed_at,NOW()),NULL),retention_until=IF(:retention_flag=1,IF(status IN ('Résolu','Clos') AND retention_until IS NOT NULL,retention_until,DATE_ADD(NOW(),INTERVAL 12 MONTH)),NULL),updated_at=NOW() WHERE id=:id");$update->execute(['status'=>$status,'assignee'=>$assignedTo,'closed_at_flag'=>$flag,'retention_flag'=>$flag,'id'=>$ticketId]);$changes=[];if($before['status']!==$status)$changes[]='État : '.$before['status'].' → '.$status;if((int)($before['assigned_to']??0)!==(int)($assignedTo??0))$changes[]=$assignedTo?'Demande attribuée à un agent support.':'Attribution retirée.';if($changes)$this->insertMessage($ticketId,(int)$before['tenant_id'],$actorId,'Support','Internal',implode("\n",$changes));$this->db->commit();}catch(Throwable $exception){if($this->db->inTransaction())$this->db->rollBack();throw $exception;}
    }

    public function tenantIdForTicket(int $ticketId): int {
        $stmt=$this->db->prepare('SELECT tenant_id FROM support_tickets WHERE id=:id');$stmt->execute(['id'=>$ticketId]);return (int)$stmt->fetchColumn();
    }

    public function updateAttachmentStorageKey(int $ticketId,int $tenantId,string $oldKey,string $storageKey): void {
        $stmt=$this->db->prepare('UPDATE support_ticket_attachments SET storage_key=:key WHERE ticket_id=:ticket AND tenant_id=:tenant AND storage_key=:old_key');
        $stmt->execute(['key'=>$storageKey,'ticket'=>$ticketId,'tenant'=>$tenantId,'old_key'=>$oldKey]);
    }

    public function deleteAttachment(int $ticketId,int $tenantId,string $storageKey): void {
        $stmt=$this->db->prepare('DELETE FROM support_ticket_attachments WHERE ticket_id=:ticket AND tenant_id=:tenant AND storage_key=:key');
        $stmt->execute(['ticket'=>$ticketId,'tenant'=>$tenantId,'key'=>$storageKey]);
    }

    public function expiredTickets(): array {
        return $this->db->query("SELECT id,tenant_id FROM support_tickets WHERE retention_until IS NOT NULL AND retention_until<=NOW() AND status IN ('Résolu','Clos') ORDER BY retention_until LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function attachmentKeysForTicket(int $ticketId,int $tenantId): array {
        $stmt=$this->db->prepare('SELECT storage_key FROM support_ticket_attachments WHERE ticket_id=:ticket AND tenant_id=:tenant');$stmt->execute(['ticket'=>$ticketId,'tenant'=>$tenantId]);return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function deleteExpiredTicket(int $ticketId,int $tenantId): bool {
        $stmt=$this->db->prepare("DELETE FROM support_tickets WHERE id=:id AND tenant_id=:tenant AND retention_until IS NOT NULL AND retention_until<=NOW() AND status IN ('Résolu','Clos')");$stmt->execute(['id'=>$ticketId,'tenant'=>$tenantId]);return $stmt->rowCount()>0;
    }

    private function insertMessage(int $ticketId,int $tenantId,int $authorId,string $authorType,string $visibility,string $body): int {
        $stmt=$this->db->prepare('INSERT INTO support_ticket_messages (tenant_id,ticket_id,author_id,author_type,visibility,body) VALUES (:tenant,:ticket,:author,:type,:visibility,:body)');
        $stmt->execute(['tenant'=>$tenantId,'ticket'=>$ticketId,'author'=>$authorId,'type'=>$authorType,'visibility'=>$visibility,'body'=>$body]);return (int)$this->db->lastInsertId();
    }
    private function insertAttachment(int $ticketId,int $messageId,int $tenantId,array $file): void {
        $stmt=$this->db->prepare('INSERT INTO support_ticket_attachments (tenant_id,ticket_id,message_id,storage_key,original_name,mime_type,file_size) VALUES (:tenant,:ticket,:message,:key,:name,:mime,:size)');
        $stmt->execute(['tenant'=>$tenantId,'ticket'=>$ticketId,'message'=>$messageId,'key'=>$file['storage_key'],'name'=>$file['original_name'],'mime'=>$file['mime_type'],'size'=>$file['file_size']]);
    }
}
