<?php
// Run against a disposable seeded jaxe_regression database and PHP local test server.
if (!in_array(PHP_SAPI, ['cli', 'cli-server'], true) || getenv('DB_DATABASE_LOCAL') !== 'jaxe_regression') {
    http_response_code(403);
    exit(2);
}
require dirname(__DIR__) . '/config/config.php';
if (DB_NAME !== 'jaxe_regression') {
    exit(2);
}

$db = Database::getConnection();
$user = $db->query("SELECT * FROM users WHERE statut='Actif' AND role='Admin' ORDER BY id LIMIT 1")->fetch();
if (!$user) {
    throw new RuntimeException('Utilisateur Admin de test absent.');
}
$_SESSION['user'] = [
    'id' => (int) $user['id'], 'nom' => $user['nom'], 'email' => $user['email'], 'role' => $user['role'],
    'roles' => UserRoles::extractRoles($user),
];
TenantContext::clear();
$tenant = TenantGuard::tenantId();
$query = $db->prepare("SELECT li.id, li.titre, li.plan_mensuel_id
    FROM livrable_items li JOIN projets p ON p.id=li.projet_id JOIN clients c ON c.id=p.client_id
    WHERE c.tenant_id=? AND EXISTS (SELECT 1 FROM taches_pipeline t
        WHERE t.livrable_item_id=li.id AND t.type_tache IN ('Brief','Script'))
    ORDER BY li.id LIMIT 1");
$query->execute([$tenant]);
$item = $query->fetch();
if (!$item) {
    throw new RuntimeException('Livrable de test absent.');
}
$id = (int) $item['id'];
$plan = (int) $item['plan_mensuel_id'];

if (PHP_SAPI === 'cli-server') {
    $controller = new CalendrierController();
    if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/test-csrf') {
        echo $controller->csrfToken();
        return;
    }
    $controller->contenu($id);
    return;
}

function checkEditorial(bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$base = $argv[1] ?? '';
checkEditorial((bool) preg_match('~^http://127\.0\.0\.1:[0-9]+$~D', $base), 'URL de test locale requise.');
$curl = curl_init();
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20]);
$request = static function (string $path, ?array $post = null) use ($curl, $base): array {
    curl_setopt($curl, CURLOPT_URL, $base . $path);
    if ($post === null) {
        curl_setopt($curl, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $post);
    }
    $body = curl_exec($curl);
    return [$body, (int) curl_getinfo($curl, CURLINFO_HTTP_CODE)];
};
[$csrf, $status] = $request('/test-csrf');
checkEditorial($status === 200 && preg_match('/^[a-f0-9]{64}$/D', (string) $csrf), 'CSRF de la session de test inaccessible.');
$path = tempnam(sys_get_temp_dir(), 'jaxe-editorial-check-');
try {
    foreach (['xlsx', 'csv'] as $format) {
        foreach (['modele', 'export'] as $mode) {
            [$download, $status] = $request('/?editorial_file=' . $mode . '&format=' . $format);
            checkEditorial($status === 200 && is_string($download) && $download !== '', "Téléchargement $mode $format.");
        }
        $fields = ['contenu' => ['sujet'], 'brief' => ['description_publication']];
        $caption = "\t**Publication $format**\n\tSuite";
        $rows = [['livrable_id' => $id, 'titre' => $item['titre'],
            'contenu' => ['sujet' => "Sujet $format"], 'brief' => ['description_publication' => $caption]]];
        $fixture = static function (int $fixturePlan) use ($format, $rows, $fields, $path): void {
            ob_start();
            EditorialSpreadsheet::download($format, $fixturePlan, $rows, $fields, 'export');
            file_put_contents($path, ob_get_clean());
        };
        $upload = static function () use ($request, $path, $format, $csrf): array {
            return $request('/', ['_csrf_token' => $csrf, 'editorial_action' => 'preview',
                'editorial_file' => new CURLFile($path, 'application/octet-stream', 'fixture.' . $format)]);
        };
        $readSubject = static fn() => $db->query('SELECT sujet FROM contenus WHERE livrable_item_id=' . $id)->fetchColumn();
        $before = $readSubject();
        $fixture($plan + 1);
        [, $status] = $upload();
        checkEditorial($status === 302, "Aperçu invalide $format.");
        [$html] = $request('/');
        checkEditorial(strpos($html, 'hors du calendrier') !== false && strpos($html, 'Confirmer l’import') === false, "Blocage du calendrier $format.");
        $fixture($plan);
        [, $status] = $upload();
        checkEditorial($status === 302 && $readSubject() === $before, "Aperçu sans écriture préalable $format.");
        [$html] = $request('/');
        checkEditorial(strpos($html, '<strong>Publication ' . $format . '</strong>') !== false
            && preg_match('/name="preview_token" value="([a-f0-9]{48})"/', $html, $token), "Aperçu valide $format.");
        [, $status] = $request('/', ['_csrf_token' => $csrf, 'editorial_action' => 'confirm', 'preview_token' => $token[1]]);
        checkEditorial($status === 302 && $readSubject() === "Sujet $format", "Persistance du contenu $format.");
        $actual = $db->query('SELECT description_publication FROM briefs WHERE livrable_item_id=' . $id)->fetchColumn();
        checkEditorial($actual === $caption, "Persistance du descriptif avec gras et tabulations $format.");
    }
} finally {
    unlink($path);
    curl_close($curl);
}
echo "OK: modèles, exports, aperçus, refus et confirmations XLSX/CSV via HTTP et MariaDB.\n";
