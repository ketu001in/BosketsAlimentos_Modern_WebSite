<?php
require_once __DIR__ . '/_admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    if ($id === (int)$admin['id'] && in_array($action,['ban','demote'])) { flash('error','Cannot modify your own admin account.'); redirect('admin/users.php'); }
    match($action) {
        'ban'    => db()->prepare("UPDATE users SET is_banned=1 WHERE id=?")->execute([$id]),
        'unban'  => db()->prepare("UPDATE users SET is_banned=0 WHERE id=?")->execute([$id]),
        'promote'=> db()->prepare("UPDATE users SET is_admin=1  WHERE id=?")->execute([$id]),
        'demote' => db()->prepare("UPDATE users SET is_admin=0  WHERE id=?")->execute([$id]),
        default  => null,
    };
    flash('success','User updated.');
    redirect('admin/users.php');
}

$q    = trim($_GET['q'] ?? '');
$users = $q
    ? db()->prepare("SELECT * FROM users WHERE username LIKE ? OR email LIKE ? OR display_name LIKE ? ORDER BY created_at DESC LIMIT 80")->execute(['%'.$q.'%','%'.$q.'%','%'.$q.'%']) ? db()->prepare("SELECT * FROM users WHERE username LIKE ? OR email LIKE ? OR display_name LIKE ? ORDER BY created_at DESC LIMIT 80") : null
    : null;
if ($q) { $stU = db()->prepare("SELECT * FROM users WHERE username LIKE ? OR email LIKE ? OR display_name LIKE ? ORDER BY created_at DESC LIMIT 80"); $stU->execute(['%'.$q.'%','%'.$q.'%','%'.$q.'%']); $users = $stU->fetchAll(); }
else     { $users = db()->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 100")->fetchAll(); }

$pageTitle = 'Admin · Users';
include dirname(__DIR__) . '/includes/header.php';
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-6">👥 Users</h1>
  <?php admin_nav('users'); ?>

  <form method="get" class="flex gap-3 mb-6 max-w-sm">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name or email…" class="input flex-1">
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($q): ?><a href="admin/users.php" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
  </form>

  <div class="panel p-0 overflow-hidden">
    <table class="w-full text-sm">
      <thead><tr class="bg-slate-50 dark:bg-slate-800 text-left"><th class="px-4 py-3">User</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Joined</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Actions</th></tr></thead>
      <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
        <?php foreach ($users as $u): ?>
          <tr>
            <td class="px-4 py-3">
              <div class="flex items-center gap-3">
                <?= avatar_html($u, 32) ?>
                <div>
                  <a href="<?= e(url('profile.php?u='.urlencode($u['username']))) ?>" class="font-medium text-slate-900 dark:text-white hover:text-brand-700 transition-colors"><?= e($u['display_name']?:$u['username']) ?></a>
                  <p class="text-xs text-slate-400">@<?= e($u['username']) ?></p>
                </div>
              </div>
            </td>
            <td class="px-4 py-3 text-slate-400 text-xs"><?= e($u['email']) ?></td>
            <td class="px-4 py-3 text-slate-400 text-xs"><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
            <td class="px-4 py-3"><?= $u['is_admin'] ? '<span class="pill bg-brand-100 text-brand-800 dark:bg-brand-900 dark:text-brand-200">Admin</span>' : '<span class="pill pill-gray">Member</span>' ?></td>
            <td class="px-4 py-3"><?= $u['is_banned'] ? '<span class="pill pill-red">Banned</span>' : '<span class="pill pill-green">Active</span>' ?></td>
            <td class="px-4 py-3">
              <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                <form method="post" class="flex gap-2">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <?php if ($u['is_banned']): ?><button name="action" value="unban" class="btn btn-ghost btn-sm">Unban</button>
                  <?php else:                 ?><button name="action" value="ban"   class="btn btn-danger btn-sm">Ban</button><?php endif; ?>
                  <?php if ($u['is_admin']):  ?><button name="action" value="demote"  class="btn btn-ghost btn-sm">Demote</button>
                  <?php else:                 ?><button name="action" value="promote" class="btn btn-ghost btn-sm">Promote</button><?php endif; ?>
                </form>
              <?php else: ?><span class="text-xs text-slate-400">You</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
