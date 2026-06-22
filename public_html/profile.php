<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me  = current_user();
$username = trim($_GET['u'] ?? '');
if (!$username) redirect('index.php');
$st = db()->prepare("SELECT * FROM users WHERE username=? AND is_banned=0");
$st->execute([$username]); $user = $st->fetch();
if (!$user) { flash('error','User not found.'); redirect('index.php'); }
$uid = (int)$user['id'];

// Buddy status
$buddyStatus = '';
if ($me && (int)$me['id'] !== $uid) {
    $st2 = db()->prepare("SELECT status FROM buddies WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?)");
    $st2->execute([(int)$me['id'],$uid,$uid,(int)$me['id']]); $buddyStatus = $st2->fetchColumn() ?: '';
}

$tab = $_GET['tab'] ?? 'wall';
$recipes = db()->prepare("SELECT r.*,c.name AS category_name,cu.name AS cuisine_name FROM recipes r LEFT JOIN categories c ON c.id=r.category_id LEFT JOIN cuisines cu ON cu.id=r.cuisine_id WHERE r.user_id=? AND r.status='published' ORDER BY r.created_at DESC LIMIT 20");
$recipes->execute([$uid]); $recipes = $recipes->fetchAll();

$buddyCount = (int)db()->prepare("SELECT COUNT(*) FROM buddies WHERE (requester_id=? OR addressee_id=?) AND status='accepted'")->execute([$uid,$uid]) ? db()->query("SELECT COUNT(*) FROM buddies WHERE (requester_id=$uid OR addressee_id=$uid) AND status='accepted'")->fetchColumn() : 0;
$stBC = db()->prepare("SELECT COUNT(*) FROM buddies WHERE (requester_id=? OR addressee_id=?) AND status='accepted'"); $stBC->execute([$uid,$uid]); $buddyCount=(int)$stBC->fetchColumn();

$pageTitle = ($user['display_name'] ?: $user['username']) . "'s Profile";
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

  <!-- Profile header -->
  <div class="panel mb-6">
    <div class="flex items-start gap-5">
      <?= avatar_html($user, 80) ?>
      <div class="flex-1 min-w-0">
        <h1 class="font-display text-2xl font-semibold text-slate-900 dark:text-white"><?= e($user['display_name'] ?: $user['username']) ?></h1>
        <p class="text-slate-400 text-sm">@<?= e($user['username']) ?> · Joined <?= e(date('M Y', strtotime($user['created_at']))) ?></p>
        <?php if ($user['bio']): ?><p class="text-slate-600 dark:text-slate-300 text-sm mt-2 max-w-lg"><?= nl2br(e($user['bio'])) ?></p><?php endif; ?>
        <div class="flex items-center gap-4 mt-3 text-sm text-slate-500">
          <span><?= count($recipes) ?> recipes</span>
          <span><?= $buddyCount ?> buddies</span>
        </div>
      </div>
      <div class="flex gap-2 flex-shrink-0">
        <?php if ($me && (int)$me['id'] === $uid): ?>
          <a href="<?= e(url('settings.php')) ?>" class="btn btn-ghost btn-sm">Edit profile</a>
          <a href="<?= e(url('post-recipe.php')) ?>" class="btn btn-primary btn-sm">+ Post Recipe</a>
        <?php elseif ($me): ?>
          <?php if ($buddyStatus === 'accepted'): ?>
            <a href="<?= e(url('messages.php?with=' . $uid)) ?>" class="btn btn-outline btn-sm">💬 Message</a>
            <span class="pill pill-green">✓ Buddies</span>
          <?php elseif ($buddyStatus === 'pending'): ?>
            <span class="pill pill-gray">Request pending</span>
          <?php else: ?>
            <form method="post" action="<?= e(url('api/buddy.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="request">
              <input type="hidden" name="user_id" value="<?= $uid ?>">
              <button type="submit" class="btn btn-primary btn-sm">+ Add Buddy</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Tabs -->
  <div class="flex gap-1 mb-6 border-b border-slate-200 dark:border-slate-800">
    <a href="?u=<?= urlencode($username) ?>&tab=wall"    class="mod-tab <?= $tab==='wall'    ? 'active' : '' ?>">Wall</a>
    <a href="?u=<?= urlencode($username) ?>&tab=recipes" class="mod-tab <?= $tab==='recipes' ? 'active' : '' ?>">Recipes (<?= count($recipes) ?>)</a>
    <a href="?u=<?= urlencode($username) ?>&tab=buddies" class="mod-tab <?= $tab==='buddies' ? 'active' : '' ?>">Buddies</a>
  </div>

  <!-- Tab content -->
  <?php if ($tab === 'recipes'): ?>
    <?php if (!$recipes): ?>
      <p class="text-center text-slate-400 py-10">No recipes posted yet.</p>
    <?php else: ?>
      <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-4">
        <?php foreach ($recipes as $r): ?>
          <article class="card group">
            <a href="<?= e(url('recipe.php?id=' . (int)$r['id'])) ?>" class="block overflow-hidden">
              <?php if ($r['image']): ?><img src="<?= e(url($r['image'])) ?>" alt="<?= e($r['title']) ?>" class="recipe-card-img group-hover:scale-105 transition-transform duration-300"><?php else: ?><div class="recipe-card-img flex items-center justify-center text-3xl bg-brand-50 dark:bg-brand-950">🍽️</div><?php endif; ?>
            </a>
            <div class="p-3">
              <?php if ($r['category_name']): ?><p class="text-xs text-slate-400 mb-1"><?= e($r['category_name']) ?></p><?php endif; ?>
              <h3 class="font-semibold text-sm text-slate-900 dark:text-white group-hover:text-brand-700 transition-colors"><a href="<?= e(url('recipe.php?id='.(int)$r['id'])) ?>"><?= e($r['title']) ?></a></h3>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php elseif ($tab === 'buddies'): ?>
    <?php
    $bSt = db()->prepare("SELECT u.* FROM users u JOIN buddies b ON (b.requester_id=u.id AND b.addressee_id=?) OR (b.addressee_id=u.id AND b.requester_id=?) WHERE b.status='accepted' AND u.id!=? ORDER BY u.display_name");
    $bSt->execute([$uid,$uid,$uid]); $buddyList = $bSt->fetchAll();
    ?>
    <?php if (!$buddyList): ?><p class="text-center text-slate-400 py-10">No buddies yet.</p>
    <?php else: ?>
      <div class="grid sm:grid-cols-2 gap-3">
        <?php foreach ($buddyList as $b): ?>
          <a href="<?= e(url('profile.php?u=' . urlencode($b['username']))) ?>" class="flex items-center gap-3 p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 hover:border-brand-300 dark:hover:border-brand-700 transition-all">
            <?= avatar_html($b, 44) ?>
            <div><p class="font-semibold text-sm text-slate-900 dark:text-white"><?= e($b['display_name'] ?: $b['username']) ?></p><p class="text-xs text-slate-400">@<?= e($b['username']) ?></p></div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php else: /* Wall */ ?>
    <p class="text-center text-slate-400 py-10 text-sm">Wall posts coming soon.</p>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
