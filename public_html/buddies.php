<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me  = require_login();
$uid = (int)$me['id'];

// Handle buddy actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $target = (int)($_POST['user_id'] ?? 0);
    if ($target && $target !== $uid) {
        if ($action === 'request') {
            db()->prepare("INSERT IGNORE INTO buddies (requester_id,addressee_id,status,created_at) VALUES (?,?,'pending',NOW())")->execute([$uid,$target]);
            $uInfo = db()->prepare("SELECT display_name,username FROM users WHERE id=?"); $uInfo->execute([$target]); $ui = $uInfo->fetch();
            push_notification($target,$uid,'buddy_request',null,null,($me['display_name']?:$me['username']).' sent you a buddy request!');
            flash('success','Buddy request sent to '.($ui['display_name']?:$ui['username']).'!');
        }
        if ($action === 'accept') {
            db()->prepare("UPDATE buddies SET status='accepted',responded_at=NOW() WHERE requester_id=? AND addressee_id=?")->execute([$target,$uid]);
            push_notification($target,$uid,'buddy_accepted',null,null,($me['display_name']?:$me['username']).' accepted your buddy request!');
            flash('success','You are now buddies!');
        }
        if ($action === 'reject') {
            db()->prepare("UPDATE buddies SET status='rejected',responded_at=NOW() WHERE requester_id=? AND addressee_id=?")->execute([$target,$uid]);
            flash('info','Request declined.');
        }
        if ($action === 'remove') {
            db()->prepare("DELETE FROM buddies WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?)")->execute([$uid,$target,$target,$uid]);
            flash('info','Buddy removed.');
        }
    }
    redirect('buddies.php');
}

// Pending requests for me
$requests = db()->query("SELECT u.* FROM users u JOIN buddies b ON b.requester_id=u.id WHERE b.addressee_id=$uid AND b.status='pending'")->fetchAll();
// My accepted buddies
$myBuddies = db()->query("SELECT u.* FROM users u JOIN buddies b ON (b.requester_id=u.id AND b.addressee_id=$uid) OR (b.addressee_id=u.id AND b.requester_id=$uid) WHERE b.status='accepted' AND u.id!=$uid ORDER BY u.display_name")->fetchAll();
// Discover: recently active members, not already buddies
$buddyUserIds = array_merge([$uid], array_column($myBuddies,'id'), array_column($requests,'id'));
$notIn = implode(',', array_map('intval',$buddyUserIds));
$discover = db()->query("SELECT u.id,u.username,u.display_name,u.avatar,(SELECT COUNT(*) FROM recipes r WHERE r.user_id=u.id AND r.status='published') recipe_count FROM users u WHERE u.id NOT IN ($notIn) AND u.is_banned=0 ORDER BY u.created_at DESC LIMIT 12")->fetchAll();

$pageTitle = 'My Buddies';
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-6">My Buddies</h1>

  <?php if ($requests): ?>
    <div class="mb-8">
      <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-3">Pending requests (<?= count($requests) ?>)</h2>
      <div class="space-y-3">
        <?php foreach ($requests as $u): ?>
          <div class="panel flex items-center gap-4">
            <?= avatar_html($u,48) ?>
            <div class="flex-1"><p class="font-semibold text-slate-900 dark:text-white"><?= e($u['display_name']?:$u['username']) ?></p><p class="text-xs text-slate-400">@<?= e($u['username']) ?></p></div>
            <div class="flex gap-2">
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="accept"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="btn btn-primary btn-sm">✓ Accept</button></form>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="btn btn-ghost btn-sm">✕ Decline</button></form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($myBuddies): ?>
    <div class="mb-8">
      <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-3">Your buddies (<?= count($myBuddies) ?>)</h2>
      <div class="grid sm:grid-cols-2 gap-3">
        <?php foreach ($myBuddies as $u): ?>
          <div class="flex items-center gap-3 p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800">
            <a href="<?= e(url('profile.php?u='.urlencode($u['username']))) ?>"><?= avatar_html($u,46) ?></a>
            <div class="flex-1 min-w-0">
              <a href="<?= e(url('profile.php?u='.urlencode($u['username']))) ?>" class="font-semibold text-sm text-slate-900 dark:text-white hover:text-brand-700 transition-colors"><?= e($u['display_name']?:$u['username']) ?></a>
              <p class="text-xs text-slate-400">@<?= e($u['username']) ?></p>
            </div>
            <div class="flex gap-2 flex-shrink-0">
              <a href="<?= e(url('messages.php?with='.(int)$u['id'])) ?>" class="btn btn-ghost btn-sm" title="Message">💬</a>
              <form method="post"><input type="hidden" name="action" value="remove"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm text-red-400" title="Remove" onclick="return confirm('Remove buddy?')">✕</button></form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($discover): ?>
    <div>
      <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-3">Discover members</h2>
      <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3">
        <?php foreach ($discover as $u): ?>
          <div class="panel text-center py-5">
            <div class="flex justify-center mb-3"><?= avatar_html($u,56) ?></div>
            <a href="<?= e(url('profile.php?u='.urlencode($u['username']))) ?>" class="font-semibold text-slate-900 dark:text-white hover:text-brand-700 transition-colors text-sm"><?= e($u['display_name']?:$u['username']) ?></a>
            <p class="text-xs text-slate-400 mb-3">@<?= e($u['username']) ?> · <?= (int)$u['recipe_count'] ?> recipes</p>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="request"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="btn btn-outline btn-sm w-full">+ Add Buddy</button></form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
