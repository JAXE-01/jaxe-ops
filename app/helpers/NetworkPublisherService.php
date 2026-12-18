<?php
class NetworkPublisherService {
    public static function publish(string $provider, array $row, string $token, ?callable $persistUpload = null): array {
        return match ($provider) {
            'linkedin' => self::linkedIn($row, $token),
            'youtube' => self::youTube($row, $token, $persistUpload),
            default => throw new RuntimeException('Adaptateur ' . $provider . ' non activé.'),
        };
    }

    private static function linkedIn(array $row, string $token): array {
        if (trim((string) ($row['media_url'] ?? '')) !== '') throw new RuntimeException('LinkedIn est activé pour les publications texte.');
        $person = (string) ($row['external_account_id'] ?? '');
        if ($person === '') throw new RuntimeException('Identifiant LinkedIn manquant.');
        $version = trim((string) config_env_value('LINKEDIN_API_VERSION', '202608'));
        if (!preg_match('/^20\d{4}$/', $version)) $version = '202608';
        $payload = ['author'=>'urn:li:person:' . $person, 'commentary'=>(string) $row['adapted_caption'], 'visibility'=>'PUBLIC', 'distribution'=>['feedDistribution'=>'MAIN_FEED','targetEntities'=>[],'thirdPartyDistributionChannels'=>[]], 'lifecycleState'=>'PUBLISHED','isReshareDisabledByAuthor'=>false];
        [$data, $headers] = self::json('POST', 'https://api.linkedin.com/rest/posts', $payload, $token, ['LinkedIn-Version: ' . $version, 'X-Restli-Protocol-Version: 2.0.0']);
        $id = (string) ($headers['x-restli-id'] ?? $data['id'] ?? '');
        if ($id === '') throw new PublicationOutcomeUnknownException('LinkedIn n’a pas retourné l’identifiant de la demande. Vérifiez la destination avant toute reprise.');
        return ['external_post_id'=>$id, 'external_post_url'=>'https://www.linkedin.com/feed/update/' . rawurlencode($id) . '/', 'external_container_id'=>null];
    }

    /** Uploads YouTube videos in resumable 8 MiB chunks and persists the opaque session URI encrypted. */
    private static function youTube(array $row, string $token, ?callable $persistUpload): array {
        $path = UPLOADS_PATH . '/' . ltrim(str_replace('\\', '/', (string) ($row['media_path'] ?? '')), '/');
        if (!is_file($path) || ($row['media_mime'] ?? '') !== 'video/mp4') throw new RuntimeException('Fichier vidéo MP4 YouTube introuvable.');
        $size = (int) filesize($path);
        if ($size <= 0) throw new RuntimeException('Le fichier vidéo YouTube est vide.');
        $privacy = strtolower(trim((string) config_env_value('YOUTUBE_PRIVACY_STATUS', 'private')));
        if (!in_array($privacy, ['private','unlisted','public'], true)) $privacy = 'private';
        $metadata = json_encode(['snippet'=>['title'=>mb_substr((string) $row['master_title'], 0, 100), 'description'=>(string) $row['adapted_caption']], 'status'=>['privacyStatus'=>$privacy]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $session = CryptoService::decrypt((string) ($row['youtube_upload_session_encrypted'] ?? ''));
        $offset = max(0, min($size, (int) ($row['youtube_upload_offset'] ?? 0)));
        $timings = ['remote_init_ms'=>0, 'remote_transfer_ms'=>0, 'remote_bytes'=>$size, 'remote_chunks'=>0];
        if ($session === '') {
            $started = microtime(true);
            [$raw, $status, $headers] = self::request('POST', 'https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', $token, $metadata, [
                'Content-Type: application/json; charset=UTF-8', 'X-Upload-Content-Type: video/mp4', 'X-Upload-Content-Length: ' . $size,
            ], 60);
            $timings['remote_init_ms'] = (int) round((microtime(true) - $started) * 1000);
            $session = trim((string) ($headers['location'] ?? ''));
            $sessionHost = strtolower((string) parse_url($session, PHP_URL_HOST));
            if ($status < 200 || $status >= 300 || !filter_var($session, FILTER_VALIDATE_URL) || stripos($session, 'https://') !== 0 || !preg_match('/(^|\.)googleapis\.com$/', $sessionHost)) {
                throw new RuntimeException('YouTube n’a pas créé une session d’upload reprenable (HTTP ' . $status . ').');
            }
            if ($persistUpload) $persistUpload($session, 0);
        }
        $startedTransfer = microtime(true);
        $chunkSize = 8 * 1024 * 1024;
        $fh = fopen($path, 'rb');
        if (!$fh) throw new RuntimeException('Lecture de la vidéo impossible.');
        try {
            while ($offset < $size) {
                $length = min($chunkSize, $size - $offset);
                if (fseek($fh, $offset) !== 0) throw new RuntimeException('Impossible de reprendre la lecture du fichier vidéo.');
                $remaining = $length;
                $headers = [];
                $ch = curl_init($session);
                curl_setopt_array($ch, [
                    CURLOPT_UPLOAD=>true, CURLOPT_CUSTOMREQUEST=>'PUT', CURLOPT_INFILE=>$fh, CURLOPT_INFILESIZE=>$length,
                    CURLOPT_READFUNCTION=>static function ($curl, $stream, $requested) use (&$remaining) {
                        if ($remaining <= 0) return '';
                        $chunk = fread($stream, min($requested, $remaining));
                        if ($chunk === false) return '';
                        $remaining -= strlen($chunk);
                        return $chunk;
                    },
                    CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>300, CURLOPT_CONNECTTIMEOUT=>30, CURLOPT_FOLLOWLOCATION=>false,
                    CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
                    CURLOPT_HTTPHEADER=>['Authorization: Bearer ' . $token, 'Content-Type: video/mp4', 'Content-Length: ' . $length, 'Content-Range: bytes ' . $offset . '-' . ($offset + $length - 1) . '/' . $size],
                    CURLOPT_HEADERFUNCTION=>static function ($curl, $line) use (&$headers) { $n=strlen($line); if (strpos($line, ':') !== false) { [$k,$v]=explode(':',$line,2); $headers[strtolower(trim($k))]=trim($v); } return $n; },
                ]);
                $startedChunk = microtime(true);
                $raw = curl_exec($ch); $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $curlError = curl_error($ch); curl_close($ch);
                $timings['remote_transfer_ms'] += (int) round((microtime(true) - $startedChunk) * 1000);
                $timings['remote_chunks']++;
                if ($raw === false || ($status !== 308 && ($status < 200 || $status >= 300))) {
                    $serverRange = (string) ($headers['range'] ?? '');
                    if (preg_match('/bytes=0-(\d+)/', $serverRange, $m)) $offset = (int) $m[1] + 1;
                    if ($raw === false || $status >= 500) {
                        $offset = self::queryUploadOffset($session, $token, $size, $offset, $persistUpload);
                        if ($persistUpload) $persistUpload($session, $offset);
                        if ($offset >= $size) continue;
                        if ($curlError !== '') error_log('[youtube-upload] target=' . (int) ($row['id'] ?? 0) . ' recoverable_transport=' . mb_strimwidth($curlError, 0, 200));
                        continue;
                    }
                    throw new RuntimeException('YouTube a refusé un segment vidéo (HTTP ' . $status . ').');
                }
                if ($status === 308) {
                    $serverRange = (string) ($headers['range'] ?? '');
                    $offset = preg_match('/bytes=0-(\d+)/', $serverRange, $m) ? (int) $m[1] + 1 : ($offset + $length);
                    if ($persistUpload) $persistUpload($session, $offset);
                    continue;
                }
                if (in_array($status, [404, 410], true)) {
                    if ($persistUpload) $persistUpload('', 0);
                    throw new RuntimeException('La session YouTube a expiré. La nouvelle tentative créera une session de transfert distincte.');
                }
                $data = json_decode((string) $raw, true);
                $id = (string) ($data['id'] ?? '');
                if ($id === '') throw new PublicationOutcomeUnknownException('YouTube a reçu la vidéo sans confirmer son identifiant. Vérifiez la chaîne avant toute reprise.');
                $timings['remote_transfer_ms'] += 0;
                if ($persistUpload) $persistUpload('', 0);
                return ['external_post_id'=>$id, 'external_post_url'=>'https://www.youtube.com/watch?v=' . rawurlencode($id), 'external_container_id'=>null, 'timings'=>$timings + ['remote_total_ms'=>(int) round((microtime(true)-$startedTransfer)*1000)]];
            }
        } finally { fclose($fh); }
        throw new PublicationOutcomeUnknownException('La session YouTube est terminée mais aucun identifiant vidéo n’a été confirmé. Vérifiez la chaîne avant toute reprise.');
    }

    private static function queryUploadOffset(string $session, string $token, int $size, int $fallback, ?callable $persistUpload = null): int {
        [$raw, $status, $headers] = self::request('PUT', $session, $token, '', ['Content-Type: video/mp4', 'Content-Length: 0', 'Content-Range: bytes */' . $size], 60);
        if ($status === 308) { if (preg_match('/bytes=0-(\d+)/', (string) ($headers['range'] ?? ''), $m)) return min($size, (int) $m[1] + 1); return $fallback; }
        if ($status >= 200 && $status < 300) { $data=json_decode((string)$raw,true); $id=(string)($data['id']??''); if ($id!=='') throw new PublicationOutcomeUnknownException('YouTube a terminé le transfert durant la reprise; réconciliation requise pour la vidéo ' . $id . '.'); }
        if (in_array($status,[404,410],true)) { if ($persistUpload) $persistUpload('',0); throw new RuntimeException('La session YouTube a expiré; une nouvelle tentative démarrera une session distincte.'); }
        throw new PublicationOutcomeUnknownException('YouTube n’a pas permis de confirmer la position de reprise (HTTP ' . $status . ').');
    }

    private static function json(string $method, string $url, array $payload, string $token, array $extra): array {
        [$raw, $status, $headers] = self::request($method, $url, $token, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), array_merge(['Content-Type: application/json'], $extra), 60);
        $data=json_decode((string)$raw,true);
        if ($status >= 500) throw new PublicationOutcomeUnknownException('Le réseau a interrompu la réponse après la demande de publication. Vérifiez la destination avant toute reprise.');
        if ($status < 200 || $status >= 300) throw new RuntimeException('Le réseau a refusé la publication (HTTP ' . $status . ').');
        return [is_array($data)?$data:[], $headers];
    }

    private static function request(string $method, string $url, string $token, $body, array $headers, int $timeout): array {
        $responseHeaders=[]; $ch=curl_init($url);
        $options=[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>$timeout,CURLOPT_CONNECTTIMEOUT=>30,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_HTTPHEADER=>array_merge(['Authorization: Bearer '.$token,'Accept: application/json'],$headers),CURLOPT_HEADERFUNCTION=>static function($curl,$line)use(&$responseHeaders){$n=strlen($line);if(strpos($line,':')!==false){[$k,$v]=explode(':',$line,2);$responseHeaders[strtolower(trim($k))]=trim($v);}return$n;}];
        if ($body !== null && $method !== 'PUT') $options[CURLOPT_POSTFIELDS]=$body;
        elseif ($method === 'PUT' && $body !== null && $body !== '') $options[CURLOPT_POSTFIELDS]=$body;
        curl_setopt_array($ch,$options);$response=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);
        if ($response===false && $err!=='') error_log('[network-http] transport_error='.mb_strimwidth($err,0,180));
        return [$response,$status,$responseHeaders];
    }
}
