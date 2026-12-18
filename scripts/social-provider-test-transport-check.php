<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require __DIR__ . '/fixtures/SocialProviderTestTransport.php';
$transport = new SocialProviderTestTransport();
$payload = ['text' => 'fixture only'];
$linkedin = $transport->publish('linkedin', ['w_member_social'], $payload);
if (($linkedin['transport'] ?? '') !== 'fixture' || ($linkedin['status'] ?? '') !== 'Simulated') throw new RuntimeException('LinkedIn fixture failed.');
foreach ([
    static function () use ($transport, $payload) { $transport->publish('linkedin', [], $payload); },
    static function () use ($transport, $payload) { $transport->publish('tiktok', ['video.publish'], $payload, false); },
    static function () use ($transport, $payload) { $transport->publish('tiktok', [], $payload, true); },
] as $mustFail) {
    try { $mustFail(); throw new RuntimeException('A provider gate did not reject the fixture.'); }
    catch (RuntimeException $exception) { if ($exception->getMessage() === 'A provider gate did not reject the fixture.') throw $exception; }
}
$tiktok = $transport->publish('tiktok', ['video.publish'], $payload, true);
if (($tiktok['transport'] ?? '') !== 'fixture' || ($tiktok['status'] ?? '') !== 'Simulated') throw new RuntimeException('TikTok fixture failed.');
echo "OK: LinkedIn and TikTok are simulated without network requests; scopes and enablement are required.\n";
