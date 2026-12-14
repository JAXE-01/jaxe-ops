<?php
class MatrixHistory {
    public static function record(PDO $pdo, array $event): void {
        $stmt = $pdo->prepare('INSERT INTO matrix_history_events (tenant_id,client_id,matrix_id,idea_id,project_id,deliverable_id,event_type,actor_id,actor_label,before_snapshot,after_snapshot) VALUES (:tenant,:client,:matrix,:idea,:project,:deliverable,:type,:actor,:actor_label,:before_snapshot,:after_snapshot)');
        $encode = static function ($value) {
            if ($value === null) return null;
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        };
        $stmt->execute([
            'tenant' => (int) ($event['tenant_id'] ?? TenantContext::tenantId() ?? 0),
            'client' => !empty($event['client_id']) ? (int) $event['client_id'] : null,
            'matrix' => !empty($event['matrix_id']) ? (int) $event['matrix_id'] : null,
            'idea' => !empty($event['idea_id']) ? (int) $event['idea_id'] : null,
            'project' => !empty($event['project_id']) ? (int) $event['project_id'] : null,
            'deliverable' => !empty($event['deliverable_id']) ? (int) $event['deliverable_id'] : null,
            'type' => (string) ($event['event_type'] ?? 'updated'),
            'actor' => !empty($event['actor_id']) ? (int) $event['actor_id'] : null,
            'actor_label' => $event['actor_label'] ?? null,
            'before_snapshot' => $encode($event['before'] ?? null),
            'after_snapshot' => $encode($event['after'] ?? null),
        ]);
    }

    public static function forMatrix(PDO $pdo, int $tenantId, int $matrixId, int $limit = 100): array {
        $stmt = $pdo->prepare('SELECT id,event_type,idea_id,project_id,deliverable_id,actor_label,before_snapshot,after_snapshot,created_at FROM matrix_history_events WHERE tenant_id=:tenant AND matrix_id=:matrix ORDER BY created_at DESC,id DESC LIMIT ' . max(1, min(250, $limit)));
        $stmt->execute(['tenant' => $tenantId, 'matrix' => $matrixId]);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($events as &$event) {
            $event['before'] = json_decode((string) ($event['before_snapshot'] ?? ''), true) ?: null;
            $event['after'] = json_decode((string) ($event['after_snapshot'] ?? ''), true) ?: null;
            unset($event['before_snapshot'], $event['after_snapshot']);
        }
        unset($event);
        return $events;
    }
}
