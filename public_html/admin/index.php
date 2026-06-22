<?php
require_once __DIR__ . '/_admin.php';
$pdo = db();

$pending = (int)$pdo->query("SELECT COUNT(*) FROM recipes WHERE status='pending'")->fetchColumn();
$stats = [
    ['label'=>'Published Recipes', 'value'=>$pdo->query("SELECT COUNT(*) FROM recipes WHERE status='published'")->fetchColumn(), 'icon'=>'🍽️','color'=>'text-brand-700'],
    ['label'=>'Pending Approval',  'value'=>$pending, 'icon'=>'⏳','color'=>'text-orange-600'],
    ['label'=>'Members',           'value'=>$pdo->query("SELECT COUNT(*) FROM users WHERE is_banned=0")->fetchColumn(), 'icon'=>'👥','color'=>'text-blue-600'],
    ['label'=>'Forum Topics',      'value'=>$pdo->query("SELECT COUNT(*) FROM forum_topics WHERE status='visible'")->fetchColumn(), 'icon'=>'💬','color'=>'text-purple-600'],
    ['label'=>'Comments',          'value'=>$pdo->query("SELECT COUNT(*) FROM comments WHERE status='visible'")->fetchColumn(), 'icon'=>'✍️','color'=>'text-teal-600'],
    ['label'=>'Reactions',         'value'=>$pdo->query("SELECT COUNT(*) FROM reactions")->fetchColumn(), 'icon'=>'👍','color'=>'text-pink-600'],
];

$newRecipes  = $pdo->query("SELECT r.id,r.title,r.status,r.created_at,u.username FROM recipes r JOIN users u ON u.id=r.user_id ORDER BY r.created_at DESC LIMIT 8")->fetchAll();
$newMembers  = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 6")->fetchAll();

$pageTitle = 'Admin Dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-6">🛠 Admin Panel</h1>
  <?php admin_nav('index'); ?>

  <?php if ($pending > 0): ?>
    <div class="mb-6 p-4 bg-orange-50 dark:bg-orange-950/30 border border-orange-200 dark:border-orange-800 rounded-2xl flex items-center justify-between">
      <div class="flex items-center gap-3">
        <span class="text-2xl">⏳</span>
        <p class="font-semibold text-orange-800 dark:text-orange-300"><?= $pending ?> recipe<?= $pending > 1 ? 's' : '' ?> awaiting your approval</p>
      </div>
      <a href="<?= e(url('admin/content.php')) ?>" class="btn btn-sm bg-orange-600 text-white hover:bg-orange-700">Review now →</a>
    </div>
  <?php endif; ?>

  <!-- Stats grid -->
  <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
    <?php foreach ($stats as $s): ?>
      <div class="panel text-center py-5">
        <p class="text-3xl mb-1"><?= $s['icon'] ?></p>
        <p class="text-2xl font-bold <?= $s['color'] ?> font-display"><?= number_format((int)$s['value']) ?></p>
        <p class="text-xs text-slate-400 mt-0.5"><?= e($s['label']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="grid md:grid-cols-2 gap-6">
    <!-- Recent recipes -->
    <div class="panel">
      <h2 class="font-semibold text-slate-900 dark:text-white mb-4">Recent Recipes</h2>
      <div class="space-y-2">
        <?php foreach ($newRecipes as $r): ?>
          <div class="flex items-center justify-between gap-3 text-sm py-2 border-b border-slate-100 dark:border-slate-800 last:border-0">
            <a href="<?= e(url('recipe.php?id='.(int)$r['id'])) ?>" class="truncate text-slate-700 dark:text-slate-200 hover:text-brand-700 transition-colors"><?= e($r['title']) ?></a>
            <div class="flex items-center gap-2 flex-shrink-0">
              <span class="<?= $r['status']==='pending' ? 'pill bg-orange-100 text-orange-700' : 'pill pill-green' ?>"><?= $r['status'] ?></span>
              <span class="text-slate-400 text-xs">@<?= e($r['username']) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <!-- Newest members -->
    <div class="panel">
      <h2 class="font-semibold text-slate-900 dark:text-white mb-4">Newest Members</h2>
      <div class="space-y-3">
        <?php foreach ($newMembers as $u): ?>
          <div class="flex items-center gap-3">
            <?= avatar_html($u, 36) ?>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-slate-800 dark:text-white truncate"><?= e($u['display_name'] ?: $u['username']) ?></p>
              <p class="text-xs text-slate-400">@<?= e($u['username']) ?> · <?= e(time_ago($u['created_at'])) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
