<?php
require_once __DIR__ . '/includes/bootstrap.php';

$q        = trim($_GET['q']        ?? '');
$category = (int)($_GET['category'] ?? 0);
$cuisine  = (int)($_GET['cuisine']  ?? 0);
$origin   = (int)($_GET['origin']   ?? 0);
$page     = max(1, (int)($_GET['page'] ?? 1));

$where  = ["r.status='published'"];
$params = [];
if ($q)        { $where[] = '(r.title LIKE ? OR r.story LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($category) { $where[] = 'r.category_id=?'; $params[] = $category; }
if ($cuisine)  { $where[] = 'r.cuisine_id=?';  $params[] = $cuisine; }
if ($origin)   { $where[] = 'r.origin_id=?';   $params[] = $origin; }
$sql = implode(' AND ', $where);

$total  = (int)db()->prepare("SELECT COUNT(*) FROM recipes r WHERE $sql")->execute($params) ? db()->prepare("SELECT COUNT(*) FROM recipes r WHERE $sql")->execute($params) : 0;
$stC = db()->prepare("SELECT COUNT(*) FROM recipes r WHERE $sql"); $stC->execute($params); $total = (int)$stC->fetchColumn();
$pages  = max(1, (int)ceil($total / PER_PAGE));
$page   = min($page, $pages);
$offset = ($page - 1) * PER_PAGE;

$st = db()->prepare(
    "SELECT r.*, u.username, u.display_name, u.avatar,
            c.name AS category_name, cu.name AS cuisine_name,
            (SELECT COUNT(*) FROM reactions x WHERE x.target_type='recipe' AND x.target_id=r.id) reaction_count,
            (SELECT COUNT(*) FROM comments x WHERE x.target_type='recipe' AND x.target_id=r.id AND x.status='visible') comment_count
       FROM recipes r JOIN users u ON u.id=r.user_id
  LEFT JOIN categories c  ON c.id=r.category_id
  LEFT JOIN cuisines   cu ON cu.id=r.cuisine_id
      WHERE $sql ORDER BY r.created_at DESC LIMIT ? OFFSET ?"
);
$st->execute([...$params, PER_PAGE, $offset]);
$recipes = $st->fetchAll();

$categories = db()->query("SELECT id,name FROM categories ORDER BY name")->fetchAll();
$cuisines   = db()->query("SELECT id,name FROM cuisines   ORDER BY name")->fetchAll();

$pageTitle = $q ? 'Search: ' . $q : 'All Recipes';
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

  <!-- Page header -->
  <div class="flex items-center justify-between mb-6">
    <div>
      <h1 class="text-3xl font-display font-semibold text-slate-900 dark:text-white">
        <?= $q ? 'Results for "' . e($q) . '"' : 'All Recipes' ?>
      </h1>
      <p class="text-slate-400 text-sm mt-1"><?= number_format($total) ?> recipe<?= $total != 1 ? 's' : '' ?></p>
    </div>
    <?php if (is_logged_in()): ?>
      <a href="<?= e(url('post-recipe.php')) ?>" class="btn btn-primary hidden sm:inline-flex">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Post Recipe
      </a>
    <?php endif; ?>
  </div>

  <div class="lg:grid lg:grid-cols-[240px_1fr] lg:gap-8">

    <!-- Sidebar filters -->
    <aside>
      <div class="panel mb-6 lg:mb-0 lg:sticky lg:top-20">
        <h3 class="font-semibold text-slate-800 dark:text-white text-sm mb-4">Filter recipes</h3>
        <form method="get" class="space-y-4">
          <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>

          <div class="field">
            <label class="label">Category</label>
            <select name="category" class="input text-sm" onchange="this.form.submit()">
              <option value="">All categories</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $category === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label class="label">Cuisine</label>
            <select name="cuisine" class="input text-sm" onchange="this.form.submit()">
              <option value="">All cuisines</option>
              <?php foreach ($cuisines as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $cuisine === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <?php if ($category || $cuisine || $q): ?>
            <a href="<?= e(url('recipes.php')) ?>" class="btn btn-ghost w-full text-sm mt-2">Clear filters</a>
          <?php endif; ?>
        </form>
      </div>
    </aside>

    <!-- Recipe grid -->
    <div>
      <?php if (!$recipes): ?>
        <div class="text-center py-20">
          <p class="text-5xl mb-4">🔍</p>
          <p class="text-slate-500 dark:text-slate-400">No recipes found. <a href="<?= e(url('recipes.php')) ?>" class="text-brand-600 hover:underline">Clear filters</a></p>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
          <?php foreach ($recipes as $r): ?>
            <article class="card group">
              <a href="<?= e(url('recipe.php?id=' . (int)$r['id'])) ?>" class="block overflow-hidden">
                <?php if ($r['image']): ?>
                  <img src="<?= e(url($r['image'])) ?>" alt="<?= e($r['title']) ?>"
                       class="recipe-card-img group-hover:scale-105 transition-transform duration-300">
                <?php else: ?>
                  <div class="recipe-card-img bg-brand-50 dark:bg-brand-950 flex items-center justify-center text-4xl">🍽️</div>
                <?php endif; ?>
              </a>
              <div class="p-4">
                <?php if ($r['category_name'] || $r['cuisine_name']): ?>
                  <p class="text-xs text-slate-400 mb-1.5 font-medium"><?= e(implode(' · ', array_filter([$r['category_name'], $r['cuisine_name']]))) ?></p>
                <?php endif; ?>
                <h3 class="font-display font-semibold text-slate-900 dark:text-white leading-snug mb-3 group-hover:text-brand-700 dark:group-hover:text-brand-400 transition-colors">
                  <a href="<?= e(url('recipe.php?id=' . (int)$r['id'])) ?>"><?= e($r['title']) ?></a>
                </h3>
                <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                  <a href="<?= e(url('profile.php?u=' . urlencode($r['username']))) ?>" class="flex items-center gap-2 min-w-0">
                    <?= avatar_html($r, 26) ?>
                    <span class="text-xs text-slate-500 dark:text-slate-400 truncate"><?= e($r['display_name'] ?: $r['username']) ?></span>
                  </a>
                  <div class="flex items-center gap-2 text-xs text-slate-400 flex-shrink-0">
                    <span>👍 <?= (int)$r['reaction_count'] ?></span>
                    <span>💬 <?= (int)$r['comment_count'] ?></span>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
          <div class="flex items-center justify-center gap-2 mt-10">
            <?php
            $qs = http_build_query(array_filter(['q' => $q, 'category' => $category ?: null, 'cuisine' => $cuisine ?: null]));
            $base = url('recipes.php') . ($qs ? '?' . $qs . '&' : '?');
            ?>
            <?php if ($page > 1): ?>
              <a href="<?= e($base . 'page=' . ($page - 1)) ?>" class="btn btn-ghost btn-sm">← Prev</a>
            <?php endif; ?>
            <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
              <a href="<?= e($base . 'page=' . $p) ?>"
                 class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-ghost' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($page < $pages): ?>
              <a href="<?= e($base . 'page=' . ($page + 1)) ?>" class="btn btn-ghost btn-sm">Next →</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
