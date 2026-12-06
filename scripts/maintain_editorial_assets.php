<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require dirname(__DIR__) . '/config/config.php';
$apply = in_array('--apply', $argv, true);
$result = (new EditorialAssetRetentionService())->run($apply);
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . PHP_EOL;
if (!empty($result['errors'])) exit(1);
