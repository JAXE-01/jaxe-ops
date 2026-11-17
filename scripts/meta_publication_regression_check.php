<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require dirname(__DIR__) . '/config/config.php';

$pdo=Database::getConnection();$connectionId=0;$publicationId=0;$instagramPublicationId=0;$exitCode=0;
try {
    $user=$pdo->query("SELECT * FROM users WHERE statut='Actif' ORDER BY FIELD(role,'Admin','SuperAdmin') DESC,id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if(!$user) throw new RuntimeException('Aucun utilisateur actif pour le test.');
    $_SESSION['user']=['id'=>(int)$user['id'],'nom'=>(string)$user['nom'],'email'=>(string)$user['email'],'role'=>(string)$user['role'],'secondary_roles'=>(string)($user['secondary_roles']??''),'roles'=>UserRoles::extractRoles($user)];
    TenantContext::clear();$tenant=TenantContext::resolveForUser($_SESSION['user']);$tenantId=(int)($tenant['tenant_id']??$tenant['id']??0);if(!$tenantId)throw new RuntimeException('Tenant de test introuvable.');$organization=OrganizationContext::forUser($_SESSION['user']);$organizationId=(int)($organization['id']??$organization['organization_id']??0)?:null;
    $clientStmt=$pdo->prepare("SELECT c.id FROM clients c WHERE c.tenant_id=:tenant AND c.statut='Actif' AND EXISTS (SELECT 1 FROM projets p WHERE p.client_id=c.id) ORDER BY c.id LIMIT 1");$clientStmt->execute(['tenant'=>$tenantId]);$clientId=(int)$clientStmt->fetchColumn();if(!$clientId)throw new RuntimeException('Aucun client actif dans le tenant de test.');
    $external='regression-'.bin2hex(random_bytes(8));$insert=$pdo->prepare("INSERT INTO social_connections(tenant_id,organization_id,client_id,provider,account_label,external_account_id,account_type,access_token_encrypted,status,scopes_json,connected_by,last_validated_at) VALUES(:tenant,:organization,:client,'facebook','Meta regression temporaire',:external,'Page',:token,'Connected',:scopes,:user,NOW())");
    $insert->execute(['tenant'=>$tenantId,'organization'=>$organizationId,'client'=>$clientId,'external'=>$external,'token'=>CryptoService::encrypt('not-a-real-token'),'scopes'=>json_encode(['pages_show_list','pages_read_engagement','pages_manage_posts']),'user'=>(int)$user['id']]);$connectionId=(int)$pdo->lastInsertId();
    $testProject=(int)$pdo->query('SELECT id FROM projets WHERE client_id='.(int)$clientId.' ORDER BY id LIMIT 1')->fetchColumn();
    $pdo->prepare('INSERT INTO social_connection_projects(tenant_id,connection_id,project_id,created_by) VALUES(?,?,?,?)')->execute([$tenantId,$connectionId,$testProject,(int)$user['id']]);
    $model=new SocialPublishingModel();$publicationId=$model->createPublication(['client_id'=>$clientId,'project_id'=>(int)$pdo->query('SELECT id FROM projets WHERE client_id='.(int)$clientId.' ORDER BY id LIMIT 1')->fetchColumn(),'connection_ids'=>[$connectionId],'master_title'=>'Regression Meta','master_caption'=>'Publication technique non envoyée au réseau.','publish_mode'=>'Scheduled','scheduled_at'=>date('Y-m-d H:i:s',time()+86400)],[],(int)$user['id']);
    $model->submit($publicationId,(int)$user['id']);$model->approve($publicationId,(int)$user['id']);
    $status=$pdo->query('SELECT status FROM social_publication_targets WHERE publication_id='.(int)$publicationId)->fetchColumn();if($status!=='Queued')throw new RuntimeException('Statut attendu Queued, reçu '.(string)$status);
    $model->cancel($publicationId,(int)$user['id']);$status=$pdo->query('SELECT status FROM social_publication_targets WHERE publication_id='.(int)$publicationId)->fetchColumn();if($status!=='Cancelled')throw new RuntimeException('Statut attendu Cancelled, reçu '.(string)$status);
    echo "OK: Draft -> Pending -> Approved/Queued -> Cancelled, sans appel Meta.\n";
    $pdo->prepare("UPDATE social_connections SET provider='instagram', scopes_json=? WHERE id=?")
        ->execute([json_encode(['instagram_content_publish']), $connectionId]);
    $pipelineTask = null;
    if (DB_NAME === 'jaxe_regression') {
        $fixture = $pdo->prepare("SELECT tp.id, ct.id AS content_id FROM taches_pipeline tp
            JOIN contenus ct ON ct.livrable_item_id=tp.livrable_item_id
            WHERE tp.projet_id=? AND tp.type_tache='Publication' LIMIT 1");
        $fixture->execute([$testProject]);
        $pipelineTask = $fixture->fetch(PDO::FETCH_ASSOC);
        if (!$pipelineTask) throw new RuntimeException('Tâche Publication de test absente.');
        (new CalendrierModel())->setTaskStatus((int) $pipelineTask['id'], 'En cours');
    }
    $instagramPublicationId = $model->createPublication([
        'client_id' => $clientId, 'project_id' => $testProject, 'connection_ids' => [$connectionId],
        'content_id' => $pipelineTask['content_id'] ?? null,
        'master_title' => 'Instagram regression', 'master_caption' => 'Publication simulée.',
        'media_url' => 'https://example.test/fixture.jpg', 'publish_mode' => 'Now', 'submit_approval' => true,
    ], [], (int) $user['id']);
    $model->approve($instagramPublicationId, (int) $user['id']);
    $readTaskStatus = static function () use ($pdo, $pipelineTask) {
        $stmt = $pdo->prepare('SELECT statut FROM taches_pipeline WHERE id=?');
        $stmt->execute([$pipelineTask['id'] ?? 0]);
        return $stmt->fetchColumn();
    };
    $calls = [];
    $statusCode = 'IN_PROGRESS';
    $worker = new SocialPublisherService(static function (string $method, string $path, array $params) use (&$calls, &$statusCode, $external): array {
        $calls[] = [$method, $path];
        return match ($path) {
            '/' . $external . '/media' => ['id' => 'mock-container'],
            '/mock-container' => ['status_code' => $statusCode],
            '/' . $external . '/media_publish' => ($params['creation_id'] ?? '') === 'mock-container'
                ? ['id' => 'mock-post'] : throw new RuntimeException('Mauvais conteneur envoyé.'),
            '/mock-post' => ['permalink' => 'https://example.test/mock-post'],
            default => throw new RuntimeException('Appel inattendu : ' . $path),
        };
    });
    $targetQuery = $pdo->prepare('SELECT * FROM social_publication_targets WHERE publication_id=?');
    $readTarget = static function () use ($targetQuery, $instagramPublicationId): array {
        $targetQuery->execute([$instagramPublicationId]);
        return $targetQuery->fetch(PDO::FETCH_ASSOC);
    };
    $worker->processDue(1, $tenantId, null, $instagramPublicationId);
    $target = $readTarget();
    if ($target['status'] !== 'Retrying' || $target['external_container_id'] !== 'mock-container' || count($calls) !== 2) {
        throw new RuntimeException('Le conteneur en attente doit être conservé sans publication. Statut : '
            . $target['status'] . ', appels : ' . count($calls) . ', erreur : ' . ($target['last_error'] ?? ''));
    }
    if ($pipelineTask && $readTaskStatus() !== 'En cours') {
        throw new RuntimeException('La tâche doit rester ouverte pendant la relance.');
    }
    $pdo->prepare('UPDATE social_publication_targets SET next_attempt_at=NOW() WHERE id=?')->execute([$target['id']]);
    $statusCode = 'FINISHED';
    $worker->processDue(1, $tenantId, null, $instagramPublicationId);
    $target = $readTarget();
    if ($target['status'] !== 'Published' || $target['external_post_id'] !== 'mock-post' || count($calls) !== 5) {
        throw new RuntimeException('La relance doit publier une fois avec le conteneur existant.');
    }
    if ($pipelineTask && $readTaskStatus() !== 'Terminee') {
        throw new RuntimeException('La diffusion confirmée doit terminer la tâche Publication.');
    }
    $worker->processDue(1, $tenantId, null, $instagramPublicationId);
    if (count($calls) !== 5) {
        throw new RuntimeException('Une cible publiée ne doit pas être réexécutée.');
    }
    echo "OK: Instagram IN_PROGRESS -> Retrying -> FINISHED -> Published, avec un seul conteneur et des appels simulés.\n";
} catch(Throwable $exception) { fwrite(STDERR,get_class($exception).': '.$exception->getMessage().PHP_EOL); $exitCode=1; }
finally { foreach ([$publicationId, $instagramPublicationId] as $id) { if ($id) $pdo->prepare('DELETE FROM social_publications WHERE id=:id')->execute(['id'=>$id]); } if($connectionId){$pdo->prepare('DELETE FROM social_connections WHERE id=:id')->execute(['id'=>$connectionId]);} }

exit($exitCode);
