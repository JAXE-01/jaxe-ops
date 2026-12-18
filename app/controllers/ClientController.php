<?php
class ClientController extends CrudController {
    protected $moduleKey = 'client';

    public function show($id) {
        $this->requireModulePermission('view');
        $record = $this->model->getById($id);
        if (!$record) {
            $this->flash('error', 'Element introuvable.');
            $this->redirect('/' . $this->module['route']);
        }

        $accounts = (new SocialPublishingModel())->connectionsForClient((int) $id);
        $tenantId = (int) TenantGuard::tenantId();
        $pdo = Database::getConnection();
        $contactsQuery = $pdo->prepare('SELECT * FROM client_contacts WHERE tenant_id=:tenant AND client_id=:client AND status=\'Actif\' ORDER BY is_primary DESC,nom ASC');
        $contactsQuery->execute(['tenant' => $tenantId, 'client' => (int) $id]);
        $documentsQuery = $pdo->prepare('SELECT id,title,category,original_name,mime_type,file_size,created_at FROM client_documents WHERE tenant_id=:tenant AND client_id=:client AND status=\'Actif\' ORDER BY created_at DESC');
        $documentsQuery->execute(['tenant' => $tenantId, 'client' => (int) $id]);
        $legacyClientDocuments = (new CalendrierModel())->getDocumentationFiles(['client_id' => (int) $id], 1, 100);

        $returnTo = $this->resolveReturnTo('/' . $this->module['route']);

        $this->render('crud/show', [
            'pageTitle' => $this->module['label'],
            'module' => $this->module,
            'record' => $record,
            'options' => $this->loadOptions(),
            'returnTo' => $returnTo,
            'backLabel' => $this->buildBackLabel($returnTo, '/' . $this->module['route']),
            'clientSocialAccounts' => $accounts,
            'editingSocialAccount' => null,
            'clientContacts' => $contactsQuery->fetchAll(PDO::FETCH_ASSOC),
            'clientDocuments' => $documentsQuery->fetchAll(PDO::FETCH_ASSOC),
            'legacyClientDocuments' => $legacyClientDocuments,
            'canManageClientDirectory' => $this->can('clients.manage'),
        ]);
    }

    public function saveContact($clientId) {
        $this->requireModulePermission('manage');
        $clientId = (int) $clientId;
        try {
        TenantGuard::assertClient($clientId);
        $tenantId = (int) TenantGuard::tenantId();
        $name = trim((string) ($_POST['nom'] ?? ''));
        if ($name === '') throw new RuntimeException('Le nom du contact est obligatoire.');
        $consents = [];
        foreach (['email', 'sms', 'whatsapp'] as $channel) {
            $value = (string) ($_POST['consent_' . $channel] ?? 'Inconnu');
            if (!in_array($value, ['Inconnu', 'Accorde', 'Refuse', 'Retire'], true)) $value = 'Inconnu';
            $consents[$channel] = $value;
        }
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['telephone'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Adresse e-mail invalide.');
        if ($consents['email'] === 'Accorde' && $email === '') throw new RuntimeException('Un e-mail est requis pour enregistrer le consentement e-mail.');
        $canValidate = !empty($_POST['can_validate']);
        if ($canValidate && ($consents['email'] !== 'Accorde' || $email === '')) throw new RuntimeException('Un validateur client doit avoir une adresse e-mail autorisée.');
        if (in_array($consents['sms'], ['Accorde'], true) || $consents['whatsapp'] === 'Accorde') {
            if ($phone === '') throw new RuntimeException('Un téléphone est requis pour enregistrer le consentement SMS ou WhatsApp.');
        }
        $consentSource = trim((string) ($_POST['consent_source'] ?? ''));
        if (in_array('Accorde', $consents, true) && $consentSource === '') throw new RuntimeException('Indiquez où le consentement a été recueilli avant d’enregistrer une autorisation.');
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $isPrimary = !empty($_POST['is_primary']) ? 1 : 0;
            if ($isPrimary) $pdo->prepare('UPDATE client_contacts SET is_primary=0 WHERE tenant_id=:tenant AND client_id=:client')->execute(['tenant' => $tenantId, 'client' => $clientId]);
            $insert = $pdo->prepare('INSERT INTO client_contacts (tenant_id,client_id,nom,fonction,email,telephone,is_primary,can_validate,consent_email,consent_sms,consent_whatsapp,consent_updated_at,consent_source,notes,created_by) VALUES (:tenant,:client,:nom,:fonction,:email,:telephone,:primary,:can_validate,:email_consent,:sms_consent,:whatsapp_consent,:consent_at,:consent_source,:notes,:user)');
            $hasConsentRecord = count(array_filter($consents, static fn($value) => $value !== 'Inconnu')) > 0;
            $insert->execute(['tenant'=>$tenantId,'client'=>$clientId,'nom'=>$name,'fonction'=>trim((string)($_POST['fonction']??'')) ?: null,'email'=>$email ?: null,'telephone'=>$phone ?: null,'primary'=>$isPrimary,'can_validate'=>$canValidate?1:0,'email_consent'=>$consents['email'],'sms_consent'=>$consents['sms'],'whatsapp_consent'=>$consents['whatsapp'],'consent_at'=>$hasConsentRecord?date('Y-m-d H:i:s'):null,'consent_source'=>$consentSource ?: null,'notes'=>trim((string)($_POST['notes']??'')) ?: null,'user'=>(int)($this->currentUser()['id']??0) ?: null]);
            $contactId = (int) $pdo->lastInsertId();
            $consentEvent = $pdo->prepare('INSERT INTO client_contact_consent_history (tenant_id,client_id,contact_id,channel,decision,source,recorded_by) VALUES (:tenant,:client,:contact,:channel,:decision,:source,:user)');
            foreach ($consents as $channel => $decision) {
                if ($decision === 'Inconnu') continue;
                $consentEvent->execute(['tenant'=>$tenantId,'client'=>$clientId,'contact'=>$contactId,'channel'=>$channel,'decision'=>$decision,'source'=>$consentSource ?: null,'user'=>(int)($this->currentUser()['id']??0) ?: null]);
            }
            if ($isPrimary) $pdo->prepare('UPDATE clients SET email=COALESCE(:email,email),telephone=COALESCE(:telephone,telephone) WHERE id=:client AND tenant_id=:tenant')->execute(['email'=>$email ?: null,'telephone'=>$phone ?: null,'client'=>$clientId,'tenant'=>$tenantId]);
            $pdo->commit();
            $this->flash('success', 'Contact ajouté au répertoire du client.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        } catch (Throwable $exception) {
            $this->flash('error', $exception->getMessage());
        }
        $this->redirect('/client/show/' . $clientId);
    }

    public function uploadDocument($clientId) {
        $this->requireModulePermission('manage');
        $clientId = (int) $clientId;
        $storedPath = null;
        try {
        TenantGuard::assertClient($clientId);
        if (empty($_FILES['client_document']) || ($_FILES['client_document']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Sélectionnez un document à téléverser.');
        $file = $_FILES['client_document'];
        $originalName = basename((string) ($file['name'] ?? 'document'));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowed = ['pdf','doc','docx','xls','xlsx','png','jpg','jpeg','webp','txt','zip'];
        if (!in_array($extension, $allowed, true)) throw new RuntimeException('Format de document non autorisé.');
        $maxBytes = 25 * 1024 * 1024;
        if ((int) ($file['size'] ?? 0) > $maxBytes) throw new RuntimeException('Le document dépasse la limite de 25 Mo.');
        $privateRoot = dirname((string) UPLOADS_PATH, 2) . '/storage';
        $directory = $privateRoot . '/client-documents/' . (int) TenantGuard::tenantId() . '/' . $clientId;
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) throw new RuntimeException('Impossible de préparer le stockage des documents clients.');
        $safeBase = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', pathinfo($originalName, PATHINFO_FILENAME)), '-');
        $fileName = uniqid(($safeBase ?: 'document') . '-', true) . '.' . $extension;
        if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $fileName)) throw new RuntimeException('Le document n’a pas pu être enregistré.');
        $storedPath = $directory . '/' . $fileName;
        $relativeKey = 'client-documents/' . (int) TenantGuard::tenantId() . '/' . $clientId . '/' . $fileName;
        $mime = class_exists('finfo') ? (new finfo(FILEINFO_MIME_TYPE))->file($directory . '/' . $fileName) : null;
        if (is_string($mime) && in_array($mime, ['text/html','application/x-php','text/x-php'], true)) { @unlink($directory . '/' . $fileName); throw new RuntimeException('Le type réel du fichier n’est pas autorisé.'); }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO client_documents (tenant_id,client_id,title,category,storage_key,original_name,mime_type,file_size,uploaded_by) VALUES (:tenant,:client,:title,:category,:storage_key,:name,:mime,:size,:user)');
        $stmt->execute(['tenant'=>(int)TenantGuard::tenantId(),'client'=>$clientId,'title'=>trim((string)($_POST['title']??'')) ?: pathinfo($originalName, PATHINFO_FILENAME),'category'=>in_array($_POST['category']??'', ['Contrat','Identité','Brief','Stratégie','Facturation','Autre'], true)?$_POST['category']:'Autre','storage_key'=>$relativeKey,'name'=>$originalName,'mime'=>is_string($mime)?$mime:null,'size'=>(int)($file['size']??0),'user'=>(int)($this->currentUser()['id']??0)?:null]);
        $this->flash('success', 'Document ajouté à la fiche client.');
        } catch (Throwable $exception) {
            if ($storedPath !== null && is_file($storedPath)) @unlink($storedPath);
            $this->flash('error', $exception->getMessage());
        }
        $this->redirect('/client/show/' . $clientId);
    }

    public function saveSocialAccount($clientId) {
        $this->requireModulePermission('manage');
        $clientId = (int) $clientId;
        if ($clientId <= 0 || !$this->isPost()) {
            $this->redirect('/client');
        }

        try {
            $model = new ClientSocialAccountModel();
            $model->save([
                'id' => (int) ($_POST['social_account_id'] ?? 0),
                'client_id' => $clientId,
                'reseau' => (string) ($_POST['reseau'] ?? ''),
                'compte_label' => (string) ($_POST['compte_label'] ?? ''),
                'identifiant_compte' => (string) ($_POST['identifiant_compte'] ?? ''),
                'page_id' => (string) ($_POST['page_id'] ?? ''),
                'page_nom' => (string) ($_POST['page_nom'] ?? ''),
                'access_token' => (string) ($_POST['access_token'] ?? ''),
                'refresh_token' => (string) ($_POST['refresh_token'] ?? ''),
                'statut' => (string) ($_POST['statut'] ?? 'Actif'),
                'is_default' => !empty($_POST['is_default']) ? 1 : 0,
                'notes' => (string) ($_POST['notes'] ?? ''),
            ]);
            $this->flash('success', 'Compte social enregistre.');
        } catch (Throwable $exception) {
            $this->flash('error', $exception->getMessage());
        }

        $this->redirect('/client/show/' . $clientId);
    }

    public function deleteSocialAccount($clientId, $accountId) {
        $this->requireModulePermission('manage');
        $clientId = (int) $clientId;
        $accountId = (int) $accountId;
        if ($clientId <= 0 || $accountId <= 0) {
            $this->redirect('/client');
        }

        try {
            $model = new ClientSocialAccountModel();
            $deleted = $model->delete($accountId, $clientId);
            if ($deleted > 0) {
                $this->flash('success', 'Compte social supprime.');
            } else {
                $this->flash('error', 'Compte social introuvable.');
            }
        } catch (Throwable $exception) {
            $this->flash('error', $exception->getMessage());
        }

        $this->redirect('/client/show/' . $clientId);
    }
}
