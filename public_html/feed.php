<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me  = require_login();
$uid = (int)$me['id'];

// Buddy IDs
$bSt = db()->prepare("SELECT CASE WHEN requester_id=? THEN addressee_id ELSE requester_id END FROM buddies WHERE (requester_id=? OR addressee_id=?) AND status='accepted'");
$bSt->execute([$uid,$uid,$uid]); $buddyIds = $bSt->fetchAll(PDO::FETCH_COLUMN);

$recipes = [];
if ($buddyIds) {
    $in = implode(',', array_map('intval', $buddyIds));
    $recipes = db()->query("SELECT r.*,u.username,u.display_name,u.avatar,c.name AS category_name,cu.name AS cuisine_name,(SELECT COUNT(*) FROM reactions x WHERE x.target_type='recipe' AND x.target_id=r.id) reaction_count,(SELECT COUNT(*) FROM comments x WHERE x.target_type='recipe' AND x.target_id=r.id AND x.status='visible') comment_count FROM recipes r JOIN users u ON u.id=r.user_id LEFT JOIN categories c ON c.id=r.category_id LEFT JOIN cuisines cu ON cu.id=r.cuisine_id WHERE r.user_id IN ($in) AND r.status='published' ORDER BY r.created_at DESC LIMIT 24")->fetchAll();
}

$pageTitle = 'My Feed';
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-6">My Feed</h1>
  <?php if (!$buddyIds): ?>
    <div class="text-center py-20">
      <p class="text-5xl mb-4">👋</p>
      <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-3">No buddies yet</h2>
      <p class="text-slate-400 mb-6">Connect with other members to see their recipes in your feed.</p>
      <a href="<?= e(url('buddies.php')) ?>" class="btn btn-primary">Find Buddies</a>
    </div>
  <?php elseif (!$recipes): ?>
    <div class="text-center py-20">
      <p class="text-5xl mb-4">🍳</p>
      <p class="text-slate-400">Your buddies haven't posted any recipes yet. Check back later!</p>
    </div>
  <?php else: ?>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($recipes as $r): ?>
        <article class="card group">
          <a href="<?= e(url('recipe.php?id='.(int)$r['id'])) ?>" class="block overflow-hidden">
            <?php if ($r['image']): ?><img src="<?= e(url($r['image'])) ?>" alt="<?= e($r['title']) ?>" class="recipe-card-img group-hover:scale-105 transition-transform duration-300"><?php else: ?><div class="recipe-card-img flex items-center justify-center text-4xl bg-brand-50 dark:bg-brand-950">🍽️</div><?php endif; ?>
          </a>
          <div class="p-4">
            <?php if ($r['category_name']): ?><p class="text-xs text-slate-400 mb-1"><?= e($r['category_name']) ?></p><?php endif; ?>
            <h3 class="font-display font-semibold text-slate-900 dark:text-white leading-snug mb-3 group-hover:text-brand-700 dark:group-hover:text-brand-400 transition-colors"><a href="<?= e(url('recipe.php?id='.(int)$r['id'])) ?>"><?= e($r['title']) ?></a></h3>
            <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800">
              <a href="<?= e(url('profile.php?u='.urlencode($r['username']))) ?>" class="flex items-center gap-2">
                <?= avatar_html($r, 26) ?><span class="text-xs text-slate-400"><?= e($r['display_name'] ?: $r['username']) ?></span>
              </a>
              <div class="flex gap-2 text-xs text-slate-400"><span>👍 <?= (int)$r['reaction_count'] ?></span><span>💬 <?= (int)$r['comment_count'] ?></span></div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
