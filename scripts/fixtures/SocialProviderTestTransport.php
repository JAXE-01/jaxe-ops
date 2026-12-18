<?php
/** Deterministic provider stand-in for tests; never performs HTTP requests. */
final class SocialProviderTestTransport {
    public function publish(string $provider, array $scopes, array $payload, bool $productEnabled = false): array {
        if ($provider === 'linkedin' && !in_array('w_member_social', $scopes, true)) {
            throw new RuntimeException('LinkedIn recipe requires w_member_social.');
        }
        if ($provider === 'tiktok' && (!$productEnabled || !in_array('video.publish', $scopes, true))) {
            throw new RuntimeException('TikTok recipe requires product enablement and video.publish.');
        }
        if (!in_array($provider, ['linkedin', 'tiktok'], true)) {
            throw new RuntimeException('Only LinkedIn and TikTok are supported by this test transport.');
        }
        return [
            'transport' => 'fixture',
            'provider' => $provider,
            'external_post_id' => 'test-' . $provider . '-' . substr(hash('sha256', json_encode($payload)), 0, 16),
            'status' => 'Simulated',
        ];
    }
}
