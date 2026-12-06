<?php
/** Removes expired editorial sources and replaces published images with small previews. */
class EditorialAssetRetentionService {
    private const FILE_COLUMNS = [
        ['table' => 'livrable_items', 'id' => 'id', 'deliverable' => 'id', 'column' => 'pieces_jointes'],
        ['table' => 'briefs', 'id' => 'id', 'deliverable' => 'livrable_item_id', 'column' => 'pieces_jointes'],
        ['table' => 'taches_pipeline', 'id' => 'id', 'deliverable' => 'livrable_item_id', 'column' => 'fichiers_livres'],
    ];

    public function run(bool $apply = false): array {
        $db = Database::getConnection();
        $assets = [];
        foreach (self::FILE_COLUMNS as $source) {
            $sql = 'SELECT ' . $source['id'] . ' AS row_id, ' . $source['deliverable'] . ' AS deliverable_id, ' . $source['column'] . ' AS payload FROM ' . $source['table'] . ' WHERE ' . $source['column'] . ' IS NOT NULL';
            foreach ($db->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $files = json_decode((string) ($row['payload'] ?? ''), true);
                if (!is_array($files)) continue;
                foreach ($files as $fileIndex => $file) {
                    if (!is_array($file) || empty($file['path'])) continue;
                    $path = $this->safeRelativePath((string) $file['path']);
                    if ($path === null) continue;
                    if (!isset($assets[$path])) $assets[$path] = ['path' => $path, 'uploaded_at' => $file['uploaded_at'] ?? null, 'preview_only' => !empty($file['preview_only']), 'refs' => [], 'deliverables' => []];
                    elseif (empty($file['preview_only'])) $assets[$path]['preview_only'] = false;
                    $assets[$path]['refs'][] = ['table' => $source['table'], 'id' => (int) $row['row_id'], 'column' => $source['column'], 'index' => $fileIndex];
                    if (!empty($row['deliverable_id'])) $assets[$path]['deliverables'][] = (int) $row['deliverable_id'];
                    if (!empty($file['uploaded_at']) && (empty($assets[$path]['uploaded_at']) || $file['uploaded_at'] < $assets[$path]['uploaded_at'])) $assets[$path]['uploaded_at'] = $file['uploaded_at'];
                }
            }
        }

        $summary = ['mode' => $apply ? 'apply' : 'preview', 'scanned' => count($assets), 'psd_expired' => 0, 'images_to_preview' => 0, 'kept_unpublished' => 0, 'skipped' => 0, 'deleted' => 0, 'previews_created' => 0, 'errors' => []];
        $now = new DateTimeImmutable('now');
        foreach ($assets as $asset) {
            $path = $asset['path'];
            if (!empty($asset['preview_only'])) continue;
            $absolute = UPLOADS_PATH . '/' . $path;
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $uploadedAt = $asset['uploaded_at'] ? strtotime((string) $asset['uploaded_at']) : (is_file($absolute) ? filemtime($absolute) : false);
            if (!$uploadedAt || !is_file($absolute)) { $summary['skipped']++; continue; }
            $ageDays = (int) floor(($now->getTimestamp() - $uploadedAt) / 86400);
            $isSource = in_array($extension, ['psd', 'psb'], true);
            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true);
            if ($isSource && $ageDays < 30) continue;
            if (!$isSource && (!$isImage || $ageDays < 60)) continue;
            $publication = $this->publicationInfoForDeliverables(array_values(array_unique($asset['deliverables'])));
            if (!$isSource && empty($publication['published'])) { $summary['kept_unpublished']++; continue; }
            if ($isSource) $summary['psd_expired']++; else $summary['images_to_preview']++;
            if (!$apply) continue;

            $replacementPath = null;
            if (!$isSource) {
                $replacementPath = $this->createPreview($absolute, $path);
                if ($replacementPath === null) { $summary['skipped']++; $summary['errors'][] = 'Vignette impossible : ' . $path; continue; }
                $summary['previews_created']++;
            }
            try {
                $this->replaceReferences($asset['refs'], $path, $replacementPath, $publication['urls'], $isSource);
                if (!@unlink($absolute)) throw new RuntimeException('Suppression physique impossible.');
                $summary['deleted']++;
            } catch (Throwable $exception) {
                $summary['errors'][] = $path . ' : ' . $exception->getMessage();
                if ($replacementPath !== null && is_file(UPLOADS_PATH . '/' . $replacementPath)) @unlink(UPLOADS_PATH . '/' . $replacementPath);
            }
        }
        return $summary;
    }

    private function safeRelativePath(string $path): ?string {
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($path === '' || strpos($path, '../') !== false || strpos($path, "\0") !== false || strpos($path, '.trash/') === 0 || strpos($path, 'calendrier/') !== 0) return null;
        return $path;
    }

    private function publicationInfoForDeliverables(array $deliverableIds): array {
        if (!$deliverableIds) return ['published' => false, 'urls' => []];
        $db = Database::getConnection();
        $placeholders = implode(',', array_fill(0, count($deliverableIds), '?'));
        $contents = $db->prepare('SELECT id FROM contenus WHERE livrable_item_id IN (' . $placeholders . ')');
        $contents->execute($deliverableIds);
        $contentIds = array_map('intval', $contents->fetchAll(PDO::FETCH_COLUMN));
        if (!$contentIds) return ['published' => false, 'urls' => []];
        $contentSlots = implode(',', array_fill(0, count($contentIds), '?'));
        $urls = []; $published = false;
        try {
            $stmt = $db->prepare("SELECT external_post_url FROM social_publication_targets spt JOIN social_publications sp ON sp.id=spt.publication_id WHERE sp.content_id IN ($contentSlots) AND spt.status='Published' AND spt.remote_deleted_at IS NULL");
            $stmt->execute($contentIds);
            $socialRows = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $published = (bool) $socialRows;
            $urls = array_merge($urls, $socialRows);
        } catch (Throwable $exception) { /* Optional social module on legacy installations. */ }
        try {
            $stmt = $db->prepare("SELECT note FROM calendrier_contenus WHERE contenu_id IN ($contentSlots) AND statut='Publie'");
            $stmt->execute($contentIds);
            $manualNotes = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $published = $published || (bool) $manualNotes;
            foreach ($manualNotes as $note) {
                if (preg_match_all('~https?://[^\\s<>"\']+~iu', (string) $note, $matches)) $urls = array_merge($urls, $matches[0]);
            }
        } catch (Throwable $exception) { /* Keep whatever public links the social API supplied. */ }
        return ['published' => $published, 'urls' => array_values(array_unique(array_filter($urls, static function ($url) { return filter_var($url, FILTER_VALIDATE_URL) !== false; })))];
    }

    private function createPreview(string $source, string $relativePath): ?string {
        if (!function_exists('imagecreatetruecolor')) return null;
        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        if ($extension === 'png' && function_exists('imagecreatefrompng')) $image = @imagecreatefrompng($source);
        elseif (in_array($extension, ['jpg', 'jpeg'], true) && function_exists('imagecreatefromjpeg')) $image = @imagecreatefromjpeg($source);
        elseif ($extension === 'webp' && function_exists('imagecreatefromwebp')) $image = @imagecreatefromwebp($source);
        else return null;
        if (!$image) return null;
        $width = imagesx($image); $height = imagesy($image);
        if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000 || $width * $height > 50000000) { imagedestroy($image); return null; }
        $scale = min(1, 480 / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale)); $newHeight = max(1, (int) round($height * $scale));
        $thumb = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($thumb, 255, 255, 255); imagefill($thumb, 0, 0, $white);
        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        $yearMonth = date('Y/m'); $previewDir = UPLOADS_PATH . '/calendrier/previews/' . $yearMonth;
        if (!is_dir($previewDir) && !mkdir($previewDir, 0775, true) && !is_dir($previewDir)) { imagedestroy($image); imagedestroy($thumb); return null; }
        $previewName = hash('sha256', $relativePath) . '.jpg';
        $ok = imagejpeg($thumb, $previewDir . '/' . $previewName, 72);
        imagedestroy($image); imagedestroy($thumb);
        return $ok ? 'calendrier/previews/' . $yearMonth . '/' . $previewName : null;
    }

    private function replaceReferences(array $refs, string $oldPath, ?string $previewPath, array $urls, bool $remove): void {
        $db = Database::getConnection(); $db->beginTransaction();
        try {
            $records = [];
            foreach ($refs as $ref) $records[$ref['table'] . ':' . $ref['id'] . ':' . $ref['column']] = $ref;
            foreach ($records as $ref) {
                $stmt = $db->prepare('SELECT `' . $ref['column'] . '` FROM `' . $ref['table'] . '` WHERE id=? FOR UPDATE');
                $stmt->execute([$ref['id']]); $files = json_decode((string) $stmt->fetchColumn(), true);
                if (!is_array($files)) continue;
                $next = [];
                foreach ($files as $file) {
                    if (!is_array($file) || (string) ($file['path'] ?? '') !== $oldPath) { $next[] = $file; continue; }
                    if ($remove) continue;
                    $file['path'] = $previewPath; $file['preview_only'] = true; $file['preview_created_at'] = date('Y-m-d H:i:s'); $file['publication_urls'] = $urls;
                    $file['size'] = is_file(UPLOADS_PATH . '/' . $previewPath) ? (int) filesize(UPLOADS_PATH . '/' . $previewPath) : 0;
                    $next[] = $file;
                }
                $update = $db->prepare('UPDATE `' . $ref['table'] . '` SET `' . $ref['column'] . '`=? WHERE id=?');
                $update->execute([json_encode(array_values($next), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $ref['id']]);
            }
            $db->commit();
        } catch (Throwable $exception) { if ($db->inTransaction()) $db->rollBack(); throw $exception; }
    }
}
