<?php
class AssetController extends Controller {
    public function clientDocument() {
        $this->requireAuth();
        $this->requirePermission('clients.view');
        $documentId = (int) ($_GET['id'] ?? 0);
        $tenantId = (int) TenantGuard::tenantId();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT d.* FROM client_documents d WHERE d.id=:id AND d.tenant_id=:tenant AND d.status='Actif' LIMIT 1");
        $stmt->execute(['id' => $documentId, 'tenant' => $tenantId]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        $clientQuery = $document ? $pdo->prepare('SELECT * FROM clients WHERE id=:id LIMIT 1') : null;
        if ($clientQuery) $clientQuery->execute(['id' => (int) $document['client_id']]);
        $client = $clientQuery ? ($clientQuery->fetch(PDO::FETCH_ASSOC) ?: null) : null;
        if (!$document || !$client || !TenantGuard::canAccessRecord('clients', $client)) {
            http_response_code(404);
            echo 'Document introuvable.';
            return;
        }
        $key = str_replace('\\', '/', trim((string) $document['storage_key'], '/'));
        if (strpos($key, 'client-documents/' . $tenantId . '/' . (int) $document['client_id'] . '/') !== 0 || preg_match('#(^|/)\.\.(/|$)#', $key)) {
            http_response_code(403);
            echo 'Accès refusé.';
            return;
        }
        $privateRoot = realpath(dirname((string) UPLOADS_PATH, 2) . '/storage');
        $absolutePath = realpath(dirname((string) UPLOADS_PATH, 2) . '/storage/' . $key);
        if ($privateRoot === false || $absolutePath === false || !is_file($absolutePath) || strpos(str_replace('\\', '/', $absolutePath), rtrim(str_replace('\\', '/', $privateRoot), '/') . '/') !== 0) {
            http_response_code(404);
            echo 'Document introuvable.';
            return;
        }
        $name = str_replace(["\r", "\n", '"', '\\'], '-', (string) $document['original_name']);
        $name = $name !== '' ? $name : 'document';
        $mime = preg_match('#^[a-z0-9.+-]+/[a-z0-9.+-]+$#i', (string) $document['mime_type']) ? $document['mime_type'] : 'application/octet-stream';
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('Content-Length: ' . filesize($absolutePath));
        header('Cache-Control: private, no-store');
        readfile($absolutePath);
    }

    public function download() {
        $relativePath = str_replace('\\', '/', trim((string) ($_GET['path'] ?? ''), '/'));
        $downloadName = trim((string) ($_GET['name'] ?? basename($relativePath))) ?: 'fichier';

        if ($relativePath === '' || preg_match('#(^|/)\.\.(/|$)#', $relativePath) || strpos($relativePath, "\0") !== false) {
            http_response_code(400);
            echo 'Fichier invalide.';
            return;
        }

        if (strpos($relativePath, 'documentation/') === 0) {
            $this->requireAuth();
            $this->requirePermission('clients.view');
            $pdo = Database::getConnection();
            $documentQuery = $pdo->prepare('SELECT client_id FROM documentation_files WHERE fichier_path=:path LIMIT 1');
            $documentQuery->execute(['path' => $relativePath]);
            $clientId = (int) $documentQuery->fetchColumn();
            $clientQuery = $clientId > 0 ? $pdo->prepare('SELECT * FROM clients WHERE id=:id LIMIT 1') : null;
            if ($clientQuery) $clientQuery->execute(['id' => $clientId]);
            $client = $clientQuery ? ($clientQuery->fetch(PDO::FETCH_ASSOC) ?: null) : null;
            if (!$client || !TenantGuard::canAccessRecord('clients', $client)) {
                http_response_code(404);
                echo 'Fichier introuvable.';
                return;
            }
        }

        $uploadsRoot = realpath((string) UPLOADS_PATH);
        $absolutePath = realpath((string) UPLOADS_PATH . '/' . $relativePath);
        if ($uploadsRoot === false || $absolutePath === false || !is_file($absolutePath)) {
            http_response_code(404);
            echo 'Fichier introuvable.';
            return;
        }

        $rootPrefix = rtrim(str_replace('\\', '/', $uploadsRoot), '/') . '/';
        $normalizedPath = str_replace('\\', '/', $absolutePath);
        if (strpos($normalizedPath, $rootPrefix) !== 0) {
            http_response_code(403);
            echo 'Accès refusé.';
            return;
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $mime = $this->detectMimeType($absolutePath, $extension);
        $inlineExtensions = ['jpg','jpeg','png','webp','gif','svg','avif','mp4','webm','pdf'];
        $disposition = in_array($extension, $inlineExtensions, true) ? 'inline' : 'attachment';
        $safeName = preg_replace('/[\r\n"\\]+/', '-', $downloadName) ?: 'fichier';

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"; filename*=UTF-8\'\'' . rawurlencode($safeName));
        header('Content-Length: ' . filesize($absolutePath));
        header('Cache-Control: private, max-age=3600');
        readfile($absolutePath);
        exit;
    }

    private function detectMimeType(string $path, string $extension): string {
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($path);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }
        $fallbacks = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif','svg'=>'image/svg+xml','avif'=>'image/avif','mp4'=>'video/mp4','webm'=>'video/webm','pdf'=>'application/pdf'];
        return $fallbacks[$extension] ?? 'application/octet-stream';
    }
}
