<?php
require_once __DIR__ . '/includes/bootstrap.php';
ensure_notifications_table();
ensure_announcements_tables();
$me  = require_login();
$uid = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all') {
        db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);
        $anns = db()->query("SELECT id FROM announcements WHERE is_deleted=0")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($anns as $aid) db()->prepare("INSERT IGNORE INTO announcement_reads (user_id,announcement_id,is_dismissed,created_at) VALUES (?,?,0,NOW())")->execute([$uid,$aid]);
        flash('success','All marked as read.');
    }
    if ($action === 'dismiss_ann') {
        $aid = (int)($_POST['id'] ?? 0);
        db()->prepare("INSERT INTO announcement_reads (user_id,announcement_id,is_dismissed,created_at) VALUES (?,?,1,NOW()) ON DUPLICATE KEY UPDATE is_dismissed=1")->execute([$uid,$aid]);
    }
    redirect('notifications.php');
}

$announcements = db()->query("SELECT a.*,COALESCE(r.is_dismissed,0) AS is_dismissed,CASE WHEN r.id IS NOT NULL THEN 1 ELSE 0 END AS is_read FROM announcements a LEFT JOIN announcement_reads r ON r.announcement_id=a.id AND r.user_id=$uid WHERE a.is_deleted=0 ORDER BY a.created_at DESC")->fetchAll();
$notifs = db()->query("SELECT n.*,u.username,u.display_name,u.avatar FROM notifications n LEFT JOIN users u ON u.id=n.actor_id WHERE n.user_id=$uid ORDER BY n.created_at DESC LIMIT 80")->fetchAll();
db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);

$pageTitle = 'Notifications';
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <div class="flex items-center justify-between mb-6">
    <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white">Notifications</h1>
    <form method="post">
      <?= csrf_field() ?>
      <button name="action" value="mark_all" class="btn btn-ghost btn-sm" title="Mark all as read">✓✓ Mark all read</button>
    </form>
  </div>

  <?php $unread = array_filter($announcements, fn($a) => !$a['is_dismissed']); ?>
  <?php if ($unread): ?>
    <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-3">📢 Announcements</h2>
    <?php foreach ($unread as $a): ?>
      <div class="panel mb-3 <?= !$a['is_read'] ? 'border-brand-300 dark:border-brand-700' : '' ?>">
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="font-semibold text-slate-900 dark:text-white"><?= e($a['title']) ?></p>
            <p class="text-xs text-slate-400 mt-0.5"><?= e(time_ago($a['created_at'])) ?></p>
            <?php if (trim($a['body'])): ?><p class="text-sm text-slate-600 dark:text-slate-300 mt-2"><?= nl2br(e($a['body'])) ?></p><?php endif; ?>
          </div>
          <form method="post" class="flex-shrink-0">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="dismiss_ann">
            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <button class="text-slate-300 hover:text-slate-500 dark:hover:text-slate-200 text-xl leading-none" title="Dismiss">✕</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <hr class="border-slate-100 dark:border-slate-800 my-6">
  <?php endif; ?>

  <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-3">Activity</h2>
  <?php if (!$notifs): ?>
    <div class="text-center py-16 text-slate-400">
      <p class="text-4xl mb-3">🕊️</p>
      <p>Nothing yet — reactions, comments and buddy requests will appear here.</p>
    </div>
  <?php else: ?>
    <div class="panel p-0 overflow-hidden divide-y divide-slate-100 dark:divide-slate-800">
      <?php foreach ($notifs as $n): ?>
        <a href="<?= e(url(notification_url($n))) ?>"
           class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
          <?= avatar_html($n, 40) ?>
          <div class="min-w-0 flex-1">
            <p class="text-sm text-slate-700 dark:text-slate-200"><?= e($n['message']) ?></p>
            <p class="text-xs text-slate-400 mt-0.5"><?= e(time_ago($n['created_at'])) ?></p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
