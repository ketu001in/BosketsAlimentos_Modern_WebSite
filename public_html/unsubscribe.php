<?php
require_once __DIR__ . '/includes/bootstrap.php';
ensure_email_notify_columns();
$token = trim($_GET['token'] ?? '');
$done = $error = '';
if ($token) {
    $st = db()->prepare("SELECT id,display_name FROM users WHERE email_token=?"); $st->execute([$token]); $u = $st->fetch();
    if ($u) { db()->prepare("UPDATE users SET email_notify=0 WHERE id=?")->execute([$u['id']]); $done = $u['display_name'] ?: 'there'; }
    else $error = 'Invalid or expired unsubscribe link.';
} else $error = 'No token provided.';
$pageTitle = 'Unsubscribe';
include __DIR__ . '/includes/header.php';
?>
<div class="min-h-[60vh] flex items-center justify-center px-4 py-16 text-center">
  <div class="max-w-md">
    <?php if ($done): ?>
      <p class="text-5xl mb-4">💚</p>
      <h1 class="font-display text-2xl font-semibold text-slate-900 dark:text-white mb-3">You've been unsubscribed</h1>
      <p class="text-slate-400 mb-6">You won't receive recipe notification emails anymore. You can re-enable them in <a href="<?= e(url('settings.php')) ?>" class="text-brand-600 hover:underline">Account Settings</a>.</p>
    <?php else: ?>
      <p class="text-5xl mb-4">❌</p>
      <h1 class="font-display text-2xl font-semibold text-slate-900 dark:text-white mb-3">Unsubscribe failed</h1>
      <p class="text-slate-400 mb-6"><?= e($error) ?> Manage notifications in <a href="<?= e(url('settings.php')) ?>" class="text-brand-600 hover:underline">Account Settings</a>.</p>
    <?php endif; ?>
    <a href="<?= e(url('index.php')) ?>" class="btn btn-primary">Back to Homepage</a>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
