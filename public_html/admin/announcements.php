<?php
require_once __DIR__ . '/_admin.php';
ensure_announcements_tables();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($_POST['action'] === 'create') {
        $title = trim($_POST['title'] ?? ''); $body = trim($_POST['body'] ?? '');
        if ($title) { db()->prepare("INSERT INTO announcements (title,body,created_by,created_at) VALUES (?,?,?,NOW())")->execute([$title,$body,(int)$admin['id']]); flash('success','Announcement sent to all users.'); }
        else flash('error','Title required.');
    }
    if ($_POST['action'] === 'hard_delete') {
        $id = (int)($_POST['id'] ?? 0);
        db()->prepare("DELETE FROM announcement_reads WHERE announcement_id=?")->execute([$id]);
        db()->prepare("DELETE FROM announcements WHERE id=?")->execute([$id]);
        flash('success','Announcement deleted from DB.');
    }
    redirect('admin/announcements.php');
}

$announcements = db()->query("SELECT a.*,u.username,(SELECT COUNT(*) FROM announcement_reads r WHERE r.announcement_id=a.id) AS read_count,(SELECT COUNT(*) FROM users WHERE is_banned=0) AS total_users FROM announcements a JOIN users u ON u.id=a.created_by WHERE a.is_deleted=0 ORDER BY a.created_at DESC LIMIT 100")->fetchAll();
$pageTitle = 'Admin · Announcements';
include dirname(__DIR__) . '/includes/header.php';
?>
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-6">📢 Announcements</h1>
  <?php admin_nav('announcements'); ?>

  <div class="panel mb-8">
    <h2 class="font-semibold text-slate-900 dark:text-white mb-4">Send new announcement</h2>
    <form method="post" class="space-y-4">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="field"><label class="label">Title <span class="text-red-500">*</span></label><input type="text" name="title" required maxlength="200" class="input" placeholder="e.g. Welcome to our new gallery!"></div>
      <div class="field"><label class="label">Message body <span class="text-xs font-normal text-slate-400">Shown when user clicks the announcement</span></label><textarea name="body" maxlength="3000" rows="4" class="input resize-none" placeholder="Full details…"></textarea></div>
      <button type="submit" class="btn btn-primary">📢 Send to all users</button>
    </form>
  </div>

  <h2 class="font-semibold text-slate-900 dark:text-white mb-4">History (<?= count($announcements) ?>)</h2>
  <?php if (!$announcements): ?>
    <div class="text-center py-12 text-slate-400"><p class="text-4xl mb-3">📭</p><p>No announcements sent yet.</p></div>
  <?php else: ?>
    <div class="space-y-4">
      <?php foreach ($announcements as $a): ?>
        <div class="panel">
          <div class="flex items-start justify-between gap-3">
            <div>
              <p class="font-semibold text-slate-900 dark:text-white"><?= e($a['title']) ?></p>
              <p class="text-xs text-slate-400 mt-0.5">Sent <?= e(time_ago($a['created_at'])) ?> by @<?= e($a['username']) ?> · <?= (int)$a['read_count'] ?>/<?= (int)$a['total_users'] ?> read</p>
              <?php if (trim($a['body'])): ?><p class="text-sm text-slate-500 dark:text-slate-400 mt-2 line-clamp-2"><?= e($a['body']) ?></p><?php endif; ?>
            </div>
            <form method="post" class="flex-shrink-0"><?= csrf_field() ?><input type="hidden" name="action" value="hard_delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-danger btn-sm" onclick="return confirm('Permanently delete from DB?')">🗑 Delete</button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
