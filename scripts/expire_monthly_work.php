<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require dirname(__DIR__) . '/config/config.php';

// A task is considered missed only after its calendar month plus a seven-day
// grace period. Blocked tasks are deliberately excluded: a dependency may
// still be preventing the assignee from acting.
$pdo = Database::getConnection();
$sql = "UPDATE taches_pipeline tp
        JOIN plans_mensuels pm ON pm.id = tp.plan_mensuel_id
        JOIN projets p ON p.id = tp.projet_id
        SET tp.statut = 'Echouee'
        WHERE tp.statut IN ('A faire','En cours')
          AND pm.periode_mois < DATE_FORMAT(CURDATE(), '%Y-%m-01')
          AND CURDATE() > DATE_ADD(LAST_DAY(pm.periode_mois), INTERVAL 7 DAY)
          AND COALESCE(p.statut,'Actif') NOT IN ('Suspendu','Archive')";
$changed = $pdo->exec($sql);
echo json_encode(['marked_non_realisees' => (int) $changed, 'grace_days' => 7], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
