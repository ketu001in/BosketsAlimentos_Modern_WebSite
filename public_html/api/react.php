<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
header('Content-Type: application/json');
if (!is_logged_in()) { echo json_encode(['ok'=>false,'error'=>'Login required']); exit; }
$data = json_decode(file_get_contents('php://input'), true);
csrf_check();
$uid    = (int)current_user()['id'];
$type   = in_array($data['target_type'] ?? '', ['recipe','wall','topic','comment']) ? $data['target_type'] : null;
$tid    = (int)($data['target_id'] ?? 0);
$react  = in_array($data['reaction'] ?? '', ['like','love','yum','wow']) ? $data['reaction'] : null;
if (!$type || !$tid || !$react) { echo json_encode(['ok'=>false,'error'=>'Invalid']); exit; }

$st = db()->prepare("SELECT reaction FROM reactions WHERE user_id=? AND target_type=? AND target_id=?");
$st->execute([$uid,$type,$tid]);
$existing = $st->fetchColumn();
if ($existing === $react) {
    db()->prepare("DELETE FROM reactions WHERE user_id=? AND target_type=? AND target_id=?")->execute([$uid,$type,$tid]);
    $mine = '';
} else {
    db()->prepare("INSERT INTO reactions (user_id,target_type,target_id,reaction,created_at) VALUES (?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE reaction=VALUES(reaction),created_at=NOW()")->execute([$uid,$type,$tid,$react]);
    $mine = $react;
}
$counts = [];
$st = db()->prepare("SELECT reaction,COUNT(*) n FROM reactions WHERE target_type=? AND target_id=? GROUP BY reaction");
$st->execute([$type,$tid]);
foreach ($st as $r) $counts[$r['reaction']] = (int)$r['n'];
echo json_encode(['ok'=>true,'mine'=>$mine,'counts'=>$counts]);
