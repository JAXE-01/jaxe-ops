<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require dirname(__DIR__) . '/config/config.php';
try {
    $result = (new ValidationClientDigestService())->runDue(25);
    echo 'Traités: ' . (int) $result['processed']
        . ' · envoyés: ' . (int) $result['sent']
        . ' · échecs: ' . (int) $result['failed']
        . ' · à vérifier: ' . (int) $result['needs_review'] . PHP_EOL;
} catch (Throwable $exception) {
    error_log('[validation-client-digest-worker] ' . $exception->getMessage());
    fwrite(STDERR, 'Échec du traitement de la file de validation client.' . PHP_EOL);
    exit(1);
}
