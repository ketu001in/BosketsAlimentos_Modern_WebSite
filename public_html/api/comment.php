<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
header('Content-Type: application/json');
if (!is_logged_in()) { echo json_encode(['ok'=>false,'error'=>'Login required']); exit; }
$data = json_decode(file_get_contents('php://input'), true);
csrf_check();
$me   = current_user();
$uid  = (int)$me['id'];
$type = in_array($data['target_type'] ?? '', ['recipe','wall','topic']) ? $data['target_type'] : null;
$tid  = (int)($data['target_id'] ?? 0);
$body = trim($data['body'] ?? '');
if (!$type || !$tid || $body === '') { echo json_encode(['ok'=>false,'error'=>'Invalid']); exit; }
$body = mb_substr($body, 0, 2000);
db()->prepare("INSERT INTO comments (user_id,target_type,target_id,body,status,created_at) VALUES (?,?,?,?,'visible',NOW())")->execute([$uid,$type,$tid,$body]);
$cid = (int)db()->lastInsertId();
ob_start();
?>
<div class="flex gap-3">
  <?= avatar_html($me, 36) ?>
  <div class="flex-1 bg-slate-50 dark:bg-slate-800/50 rounded-2xl px-4 py-3">
    <div class="flex items-baseline gap-2 mb-1">
      <span class="text-sm font-semibold text-slate-900 dark:text-white"><?= e($me['display_name'] ?: $me['username']) ?></span>
      <span class="text-xs text-slate-400">just now</span>
    </div>
    <p class="text-sm text-slate-600 dark:text-slate-300"><?= nl2br(e($body)) ?></p>
  </div>
</div>
<?php
$html = ob_get_clean();
echo json_encode(['ok'=>true,'html'=>$html,'id'=>$cid]);
