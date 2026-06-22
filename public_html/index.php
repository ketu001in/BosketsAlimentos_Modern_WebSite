<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pdo = db();

$latest = $pdo->query(
    "SELECT r.*, u.username, u.display_name, u.avatar,
            c.name AS category_name, cu.name AS cuisine_name,
            (SELECT COUNT(*) FROM reactions x WHERE x.target_type='recipe' AND x.target_id=r.id) reaction_count,
            (SELECT COUNT(*) FROM comments x WHERE x.target_type='recipe' AND x.target_id=r.id AND x.status='visible') comment_count
       FROM recipes r JOIN users u ON u.id=r.user_id
  LEFT JOIN categories c  ON c.id=r.category_id
  LEFT JOIN cuisines   cu ON cu.id=r.cuisine_id
      WHERE r.status='published'
   ORDER BY r.created_at DESC LIMIT 8"
)->fetchAll();

$hotTopics = $pdo->query(
    "SELECT t.id, t.title, t.created_at, u.username, u.display_name, u.avatar,
            (SELECT COUNT(*) FROM comments c WHERE c.target_type='topic' AND c.target_id=t.id AND c.status='visible') replies
       FROM forum_topics t JOIN users u ON u.id=t.user_id
      WHERE t.status='visible' ORDER BY t.created_at DESC LIMIT 4"
)->fetchAll();

$counts = [
    'recipes' => $pdo->query("SELECT COUNT(*) FROM recipes WHERE status='published'")->fetchColumn(),
    'members' => $pdo->query("SELECT COUNT(*) FROM users WHERE is_banned=0")->fetchColumn(),
    'topics'  => $pdo->query("SELECT COUNT(*) FROM forum_topics WHERE status='visible'")->fetchColumn(),
];

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>

<!-- ── Hero ─────────────────────────────────────────────────────────────── -->
<section class="relative overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800">
  <!-- Decorative blobs -->
  <div class="absolute inset-0 overflow-hidden pointer-events-none">
    <div class="absolute -top-40 -right-40 w-96 h-96 bg-brand-700/30 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-32 -left-32 w-80 h-80 bg-accent-500/20 rounded-full blur-3xl"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-brand-800/20 rounded-full blur-3xl"></div>
  </div>

  <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 md:py-28">
    <div class="max-w-3xl">
      <!-- Badge -->
      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-700/50 border border-brand-600/40 text-brand-200 text-xs font-semibold uppercase tracking-wider mb-6">
        <span class="w-1.5 h-1.5 rounded-full bg-brand-400 animate-pulse"></span>
        100% Vegetarian Fusion Food
      </span>

      <h1 class="font-display text-4xl md:text-5xl lg:text-6xl font-semibold text-white leading-tight text-balance mb-6">
        A world of <em class="not-italic text-accent-400">truly fusion</em> food
      </h1>
      <p class="text-brand-200 text-lg md:text-xl leading-relaxed mb-8 max-w-xl">
        Welcome to <?= e(SITE_NAME) ?> — where cuisines collide deliciously. Post recipes, swap food stories, debate in the forum and cook alongside your buddies.
      </p>

      <div class="flex flex-wrap gap-3">
        <?php if (is_logged_in()): ?>
          <a href="<?= e(url('post-recipe.php')) ?>" class="btn btn-accent btn-lg">Post a Recipe</a>
          <a href="<?= e(url('feed.php')) ?>"        class="btn btn-lg border border-brand-600 text-white hover:bg-brand-800">My Feed</a>
        <?php else: ?>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-accent btn-lg">Join free — start cooking</a>
          <a href="<?= e(url('recipes.php')) ?>"  class="btn btn-lg border border-brand-600 text-white hover:bg-brand-800">Browse recipes</a>
        <?php endif; ?>
      </div>

      <!-- Stats -->
      <div class="flex flex-wrap gap-6 mt-10 pt-8 border-t border-brand-800">
        <div>
          <p class="font-display text-3xl font-semibold text-white"><?= number_format((int)$counts['recipes']) ?></p>
          <p class="text-brand-300 text-sm">fusion recipes</p>
        </div>
        <div>
          <p class="font-display text-3xl font-semibold text-white"><?= number_format((int)$counts['members']) ?></p>
          <p class="text-brand-300 text-sm">hungry members</p>
        </div>
        <div>
          <p class="font-display text-3xl font-semibold text-white"><?= number_format((int)$counts['topics']) ?></p>
          <p class="text-brand-300 text-sm">forum discussions</p>
        </div>
        <div>
          <p class="font-display text-3xl font-semibold text-white">100%</p>
          <p class="text-brand-300 text-sm">vegetarian</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── Latest Recipes ─────────────────────────────────────────────────── -->
<section class="section bg-slate-50 dark:bg-slate-900/50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="section-head">
      <h2 class="section-title">Fresh from the kitchen</h2>
      <a href="<?= e(url('recipes.php')) ?>" class="text-sm font-semibold text-brand-600 dark:text-brand-400 hover:text-brand-700 dark:hover:text-brand-300 transition-colors">
        All recipes →
      </a>
    </div>

    <?php if (!$latest): ?>
      <div class="text-center py-20 text-slate-400">
        <p class="text-5xl mb-4">🍳</p>
        <p>No recipes yet — <a href="<?= e(url('post-recipe.php')) ?>" class="text-brand-600 hover:underline">be the first to post one!</a></p>
      </div>
    <?php else: ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <?php foreach ($latest as $r): ?>
          <article class="card group">
            <!-- Image -->
            <a href="<?= e(url('recipe.php?id=' . (int)$r['id'])) ?>" class="block overflow-hidden">
              <?php if ($r['image']): ?>
                <img src="<?= e(url($r['image'])) ?>" alt="<?= e($r['title']) ?>"
                     class="recipe-card-img group-hover:scale-105 transition-transform duration-300">
              <?php else: ?>
                <div class="recipe-card-img bg-brand-50 dark:bg-brand-950 flex items-center justify-center text-4xl">🍽️</div>
              <?php endif; ?>
            </a>

            <div class="p-4">
              <!-- Meta -->
              <?php if ($r['category_name'] || $r['cuisine_name']): ?>
                <p class="text-xs text-slate-400 mb-1.5 font-medium">
                  <?= e(implode(' · ', array_filter([$r['category_name'], $r['cuisine_name']]))) ?>
                </p>
              <?php endif; ?>

              <!-- Title -->
              <h3 class="font-display font-semibold text-slate-900 dark:text-white leading-snug mb-3 group-hover:text-brand-700 dark:group-hover:text-brand-400 transition-colors">
                <a href="<?= e(url('recipe.php?id=' . (int)$r['id'])) ?>"><?= e($r['title']) ?></a>
              </h3>

              <!-- Footer -->
              <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <a href="<?= e(url('profile.php?u=' . urlencode($r['username']))) ?>" class="flex items-center gap-2 min-w-0">
                  <?= avatar_html($r, 28) ?>
                  <span class="text-xs text-slate-500 dark:text-slate-400 truncate"><?= e($r['display_name'] ?: $r['username']) ?></span>
                </a>
                <div class="flex items-center gap-2.5 text-xs text-slate-400 flex-shrink-0">
                  <span title="Reactions">👍 <?= (int)$r['reaction_count'] ?></span>
                  <span title="Comments">💬 <?= (int)$r['comment_count'] ?></span>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ── Forum highlights ───────────────────────────────────────────────── -->
<?php if ($hotTopics): ?>
<section class="section">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="section-head">
      <h2 class="section-title">From the forum</h2>
      <a href="<?= e(url('forum.php')) ?>" class="text-sm font-semibold text-brand-600 dark:text-brand-400 hover:text-brand-700 transition-colors">Visit forum →</a>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <?php foreach ($hotTopics as $t): ?>
        <a href="<?= e(url('forum-topic.php?id=' . (int)$t['id'])) ?>"
           class="flex items-start gap-3 p-4 rounded-2xl border border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 hover:border-brand-300 dark:hover:border-brand-700 hover:shadow-card transition-all group">
          <?= avatar_html($t, 40) ?>
          <div class="min-w-0 flex-1">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white group-hover:text-brand-700 dark:group-hover:text-brand-400 transition-colors line-clamp-2 leading-snug">
              <?= e($t['title']) ?>
            </h3>
            <p class="text-xs text-slate-400 mt-1">
              by <?= e($t['display_name'] ?: $t['username']) ?> · <?= e(time_ago($t['created_at'])) ?>
              · <?= (int)$t['replies'] ?> <?= $t['replies'] == 1 ? 'reply' : 'replies' ?>
            </p>
          </div>
          <svg class="w-4 h-4 text-slate-300 dark:text-slate-600 flex-shrink-0 mt-0.5 group-hover:text-brand-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── Join CTA (guests only) ─────────────────────────────────────────── -->
<?php if (!is_logged_in()): ?>
<section class="section bg-gradient-to-r from-brand-50 to-accent-50/30 dark:from-brand-950/40 dark:to-slate-900">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <h2 class="section-title mb-3">Bring your taste buds. We'll bring the community.</h2>
    <p class="text-slate-500 dark:text-slate-400 max-w-lg mx-auto mb-8">
      Create a free account to post recipes, build your wall of food stories, make buddies and join the tastiest forum on the internet.
    </p>
    <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-lg">
      Join <?= e(SITE_NAME) ?> free
    </a>
  </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
