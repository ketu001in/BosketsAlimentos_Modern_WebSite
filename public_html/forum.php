<?php
require_once __DIR__ . '/includes/bootstrap.php';
$categories = db()->query("SELECT fc.*,(SELECT COUNT(*) FROM forum_topics t WHERE t.category_id=fc.id AND t.status='visible') topic_count FROM forum_categories fc ORDER BY fc.name")->fetchAll();
$recent = db()->query("SELECT t.id,t.title,t.created_at,t.views,fc.name AS cat_name,u.username,u.display_name,u.avatar,(SELECT COUNT(*) FROM comments c WHERE c.target_type='topic' AND c.target_id=t.id AND c.status='visible') replies FROM forum_topics t JOIN users u ON u.id=t.user_id JOIN forum_categories fc ON fc.id=t.category_id WHERE t.status='visible' ORDER BY t.created_at DESC LIMIT 20")->fetchAll();
$pageTitle = 'Forum';
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <div class="flex items-center justify-between mb-8">
    <div>
      <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white">Forum</h1>
      <p class="text-slate-400 text-sm mt-1">Discuss, debate and discover with the community</p>
    </div>
    <?php if (is_logged_in()): ?>
      <a href="<?= e(url('new-topic.php')) ?>" class="btn btn-primary">+ New Topic</a>
    <?php endif; ?>
  </div>

  <div class="lg:grid lg:grid-cols-[1fr_280px] lg:gap-8">
    <div>
      <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-4">Recent Discussions</h2>
      <?php if (!$recent): ?>
        <div class="panel text-center py-12 text-slate-400">
          <p class="text-4xl mb-3">💭</p>
          <p>No discussions yet — <a href="<?= e(url('new-topic.php')) ?>" class="text-brand-600 hover:underline">start the first!</a></p>
        </div>
      <?php else: ?>
        <div class="space-y-3">
          <?php foreach ($recent as $t): ?>
            <a href="<?= e(url('forum-topic.php?id=' . (int)$t['id'])) ?>"
               class="flex items-start gap-3 p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 hover:border-brand-300 dark:hover:border-brand-700 hover:shadow-card transition-all group">
              <?= avatar_html($t, 42) ?>
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                  <h3 class="font-semibold text-slate-900 dark:text-white group-hover:text-brand-700 dark:group-hover:text-brand-400 transition-colors line-clamp-2 text-sm leading-snug"><?= e($t['title']) ?></h3>
                </div>
                <div class="flex items-center gap-3 mt-1.5 text-xs text-slate-400">
                  <span class="pill-gray pill"><?= e($t['cat_name']) ?></span>
                  <span>by <?= e($t['display_name'] ?: $t['username']) ?></span>
                  <span><?= e(time_ago($t['created_at'])) ?></span>
                  <span>💬 <?= (int)$t['replies'] ?></span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <aside>
      <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-4">Categories</h2>
      <div class="space-y-2">
        <?php foreach ($categories as $cat): ?>
          <a href="<?= e(url('forum.php?cat=' . (int)$cat['id'])) ?>"
             class="flex items-center justify-between p-3 bg-white dark:bg-slate-900 rounded-xl border border-slate-100 dark:border-slate-800 hover:border-brand-300 dark:hover:border-brand-700 transition-all group">
            <span class="text-sm font-medium text-slate-700 dark:text-slate-200 group-hover:text-brand-700 dark:group-hover:text-brand-400"><?= e($cat['name']) ?></span>
            <span class="pill-gray pill"><?= (int)$cat['topic_count'] ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </aside>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
