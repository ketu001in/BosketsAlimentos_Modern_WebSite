<?php
require_once __DIR__ . '/includes/bootstrap.php';

$me = current_user();
$id = (int)($_GET['id'] ?? 0);

$st = db()->prepare(
    "SELECT r.*, u.username, u.display_name, u.avatar, u.bio,
            c.name AS category_name, cu.name AS cuisine_name, o.name AS origin_name
       FROM recipes r JOIN users u ON u.id=r.user_id
  LEFT JOIN categories c  ON c.id=r.category_id
  LEFT JOIN cuisines   cu ON cu.id=r.cuisine_id
  LEFT JOIN origins    o  ON o.id=r.origin_id
      WHERE r.id=? AND r.status='published'"
);
$st->execute([$id]);
$r = $st->fetch();
if (!$r) { flash('error','Recipe not found.'); redirect('recipes.php'); }

db()->prepare('UPDATE recipes SET views=views+1 WHERE id=?')->execute([$id]);

$st = db()->prepare('SELECT ri.quantity,i.name FROM recipe_ingredients ri JOIN ingredients i ON i.id=ri.ingredient_id WHERE ri.recipe_id=? ORDER BY ri.sort_order,ri.id');
$st->execute([$id]); $ingredients = $st->fetchAll();

$st = db()->prepare('SELECT * FROM recipe_steps WHERE recipe_id=? ORDER BY step_no');
$st->execute([$id]); $steps = $st->fetchAll();

$st = db()->prepare("SELECT c.*,u.username,u.display_name,u.avatar FROM comments c JOIN users u ON u.id=c.user_id WHERE c.target_type='recipe' AND c.target_id=? AND c.status='visible' ORDER BY c.created_at");
$st->execute([$id]); $comments = $st->fetchAll();

$isOwner = $me && (int)$me['id'] === (int)$r['user_id'];

// Reactions
$myReaction = '';
if ($me) {
    $st = db()->prepare("SELECT reaction FROM reactions WHERE user_id=? AND target_type='recipe' AND target_id=?");
    $st->execute([(int)$me['id'], $id]);
    $myReaction = $st->fetchColumn() ?: '';
}
$reactionCounts = [];
$st = db()->prepare("SELECT reaction,COUNT(*) n FROM reactions WHERE target_type='recipe' AND target_id=? GROUP BY reaction");
$st->execute([$id]);
foreach ($st as $row) $reactionCounts[$row['reaction']] = (int)$row['n'];

$pageTitle = $r['title'];
$pageDesc  = trim($r['story'] ?? '') ?: 'A 100% vegetarian recipe on ' . SITE_NAME;
$pageImage = $r['image'] ?: '';
$ogType    = 'article';

// Recipe JSON-LD
$schemaIngs   = array_map(fn($i) => trim(($i['quantity'] ?? '') . ' ' . $i['name']), $ingredients);
$schemaSteps  = array_map(fn($s) => ['@type' => 'HowToStep', 'text' => $s['instruction']], $steps);
$recipeSchema = ['@context' => 'https://schema.org/', '@type' => 'Recipe',
    'name' => $r['title'], 'description' => mb_strimwidth($pageDesc, 0, 300, '…'),
    'author' => ['@type' => 'Person', 'name' => $r['display_name'] ?: $r['username']],
    'datePublished' => date('Y-m-d', strtotime($r['created_at'])),
    'keywords' => '100% vegetarian, fusion food, ' . implode(', ', array_filter([$r['category_name'], $r['cuisine_name']])),
    'recipeIngredient' => $schemaIngs, 'recipeInstructions' => $schemaSteps ?: null];
if ($r['image'])         $recipeSchema['image']          = [url($r['image'])];
if ($r['category_name']) $recipeSchema['recipeCategory'] = $r['category_name'];
if ($r['cuisine_name'])  $recipeSchema['recipeCuisine']  = $r['cuisine_name'];
$schemaJson = '<script type="application/ld+json">' . json_encode(array_filter($recipeSchema), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . '</script>';
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

  <!-- Breadcrumb -->
  <nav class="flex items-center gap-2 text-sm text-slate-400 mb-6">
    <a href="<?= e(url('index.php')) ?>"   class="hover:text-brand-600 transition-colors">Home</a>
    <span>/</span>
    <a href="<?= e(url('recipes.php')) ?>" class="hover:text-brand-600 transition-colors">Recipes</a>
    <span>/</span>
    <span class="text-slate-600 dark:text-slate-300 truncate"><?= e($r['title']) ?></span>
  </nav>

  <div class="lg:grid lg:grid-cols-[1fr_340px] lg:gap-10">

    <!-- Left: main content -->
    <div>
      <!-- Hero image -->
      <?php if ($r['image']): ?>
        <div class="relative rounded-2xl overflow-hidden mb-6 cursor-zoom-in group" onclick="glbOpen('<?= e(url($r['image'])) ?>')">
          <div class="absolute inset-0 z-0">
            <img src="<?= e(url($r['image'])) ?>" aria-hidden="true" class="w-full h-full object-cover scale-110 blur-xl brightness-50 saturate-150">
          </div>
          <img src="<?= e(url($r['image'])) ?>" alt="<?= e($r['title']) ?>"
               class="relative z-10 w-full max-h-[440px] object-contain group-hover:scale-[1.02] transition-transform duration-300">
          <div class="absolute inset-0 z-20 flex items-end p-4 opacity-0 group-hover:opacity-100 transition-opacity">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-black/60 text-white text-xs rounded-full backdrop-blur-sm">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
              View full image
            </span>
          </div>
        </div>
      <?php endif; ?>

      <!-- Title & meta -->
      <h1 class="font-display text-3xl md:text-4xl font-semibold text-slate-900 dark:text-white leading-tight mb-4">
        <?= e($r['title']) ?>
      </h1>

      <!-- Tags -->
      <div class="flex flex-wrap gap-2 mb-5">
        <span class="pill pill-green">🌱 100% Veg</span>
        <?php if ($r['category_name']): ?><span class="pill pill-gray"><?= e($r['category_name']) ?></span><?php endif; ?>
        <?php if ($r['cuisine_name']):  ?><span class="pill pill-gray"><?= e($r['cuisine_name']) ?></span><?php endif; ?>
        <?php if ($r['origin_name']):   ?><span class="pill pill-gray">📍 <?= e($r['origin_name']) ?></span><?php endif; ?>
      </div>

      <!-- Author + meta -->
      <div class="flex items-center gap-3 mb-6 pb-6 border-b border-slate-100 dark:border-slate-800">
        <a href="<?= e(url('profile.php?u=' . urlencode($r['username']))) ?>"><?= avatar_html($r, 44) ?></a>
        <div>
          <a href="<?= e(url('profile.php?u=' . urlencode($r['username']))) ?>" class="font-semibold text-slate-900 dark:text-white hover:text-brand-700 dark:hover:text-brand-400 transition-colors">
            <?= e($r['display_name'] ?: $r['username']) ?>
          </a>
          <p class="text-xs text-slate-400"><?= e(time_ago($r['created_at'])) ?> · <?= number_format((int)$r['views']) ?> views</p>
        </div>
        <?php if ($isOwner || is_admin()): ?>
          <a href="<?= e(url('post-recipe.php?id=' . $id)) ?>" class="btn btn-ghost btn-sm ml-auto">Edit</a>
        <?php endif; ?>
      </div>

      <!-- YouTube embed -->
      <?php if (!empty($r['youtube_url']) && ($ytId = (function($u){ preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $u, $m); return $m[1] ?? ''; })($r['youtube_url']))): ?>
        <div class="aspect-video rounded-2xl overflow-hidden mb-6">
          <iframe src="https://www.youtube.com/embed/<?= e($ytId) ?>" frameborder="0"
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                  allowfullscreen class="w-full h-full"></iframe>
        </div>
      <?php endif; ?>

      <!-- Story -->
      <?php if (trim($r['story'] ?? '')): ?>
        <div class="prose prose-slate dark:prose-invert max-w-none mb-8">
          <p><?= nl2br(e($r['story'])) ?></p>
        </div>
      <?php endif; ?>

      <!-- Steps -->
      <?php if ($steps): ?>
        <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-4">Method</h2>
        <div class="space-y-4 mb-8" x-data="{ open: null }">
          <?php foreach ($steps as $i => $s): ?>
            <div class="rounded-2xl border border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
              <button @click="open = open === <?= $i ?> ? null : <?= $i ?>"
                      class="w-full flex items-center justify-between gap-3 px-5 py-4 text-left hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                <div class="flex items-center gap-3">
                  <span class="w-7 h-7 rounded-full bg-brand-700 text-white text-xs font-bold flex items-center justify-center flex-shrink-0"><?= $i + 1 ?></span>
                  <span class="font-semibold text-slate-900 dark:text-white text-sm">Step <?= $i + 1 ?></span>
                </div>
                <svg :class="open === <?= $i ?> ? 'rotate-180' : ''" class="w-4 h-4 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
              </button>
              <div x-show="open === <?= $i ?>" x-collapse class="px-5 pb-5">
                <p class="text-slate-600 dark:text-slate-300 text-sm leading-relaxed"><?= nl2br(e($s['instruction'])) ?></p>
                <?php if ($s['media']): ?>
                  <?php if ($s['media_type'] === 'video'): ?>
                    <video src="<?= e(url($s['media'])) ?>" controls class="mt-3 w-full rounded-xl max-h-56 object-cover"></video>
                  <?php else: ?>
                    <img src="<?= e(url($s['media'])) ?>" alt="Step <?= $i+1 ?>" class="mt-3 w-full rounded-xl max-h-56 object-cover">
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Verdict -->
      <?php if (trim($r['verdict'] ?? '')): ?>
        <div class="rounded-2xl bg-brand-50 dark:bg-brand-950/50 border border-brand-100 dark:border-brand-900 p-5 mb-8">
          <h3 class="font-display font-semibold text-brand-800 dark:text-brand-300 mb-2">Chef's verdict</h3>
          <p class="text-sm text-brand-700 dark:text-brand-400 leading-relaxed"><?= nl2br(e($r['verdict'])) ?></p>
        </div>
      <?php endif; ?>

      <!-- Reactions -->
      <div class="flex flex-wrap gap-2 mb-8 pb-8 border-b border-slate-100 dark:border-slate-800"
           data-react-bar data-type="recipe" data-id="<?= $id ?>">
        <?php foreach (['like' => '👍','love' => '❤️','yum' => '😋','wow' => '🤩'] as $reaction => $emoji): ?>
          <button data-react="<?= $reaction ?>"
                  class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border text-sm font-medium transition-all
                         <?= $myReaction === $reaction ? 'border-brand-400 bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300 ring-2 ring-brand-400' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-brand-300 hover:bg-brand-50 dark:hover:bg-brand-950' ?>">
            <?= $emoji ?> <span data-react-count><?= $reactionCounts[$reaction] ?? 0 ?></span>
          </button>
        <?php endforeach; ?>
        <button data-share data-share-url="<?= e(url('recipe.php?id='.$id)) ?>" data-share-title="<?= e($r['title']) ?>"
                class="btn btn-ghost btn-sm ml-auto">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
          Share
        </button>
      </div>

      <!-- Comments -->
      <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-4">
        Comments <span class="text-base text-slate-400 font-normal">(<?= count($comments) ?>)</span>
      </h2>

      <?php if (is_logged_in()): ?>
        <form data-comment-form data-type="recipe" data-id="<?= $id ?>" class="mb-6">
          <?= csrf_field() ?>
          <div class="flex gap-3">
            <?= avatar_html($me, 36) ?>
            <div class="flex-1">
              <textarea name="body" placeholder="Add a comment…" rows="2" maxlength="2000"
                        class="input resize-none text-sm"></textarea>
              <button type="submit" class="btn btn-primary btn-sm mt-2">Post</button>
            </div>
          </div>
        </form>
      <?php else: ?>
        <p class="text-sm text-slate-400 mb-6"><a href="<?= e(url('login.php')) ?>" class="text-brand-600 hover:underline">Sign in</a> to leave a comment.</p>
      <?php endif; ?>

      <div class="space-y-4" id="comment-list">
        <?php foreach ($comments as $c): ?>
          <div class="flex gap-3">
            <?= avatar_html($c, 36) ?>
            <div class="flex-1 bg-slate-50 dark:bg-slate-800/50 rounded-2xl px-4 py-3">
              <div class="flex items-baseline gap-2 mb-1">
                <a href="<?= e(url('profile.php?u=' . urlencode($c['username']))) ?>" class="text-sm font-semibold text-slate-900 dark:text-white hover:text-brand-700 transition-colors"><?= e($c['display_name'] ?: $c['username']) ?></a>
                <span class="text-xs text-slate-400"><?= e(time_ago($c['created_at'])) ?></span>
              </div>
              <p class="text-sm text-slate-600 dark:text-slate-300"><?= nl2br(e($c['body'])) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Right: ingredients sidebar -->
    <aside class="mt-8 lg:mt-0">
      <div class="panel lg:sticky lg:top-20">
        <h2 class="font-display font-semibold text-slate-900 dark:text-white mb-4">Ingredients</h2>
        <?php if ($ingredients): ?>
          <ul class="space-y-2">
            <?php foreach ($ingredients as $ing): ?>
              <li class="flex justify-between gap-3 text-sm py-2 border-b border-slate-100 dark:border-slate-800 last:border-0">
                <span class="text-slate-700 dark:text-slate-200 font-medium"><?= e($ing['name']) ?></span>
                <?php if ($ing['quantity']): ?>
                  <span class="text-slate-400 text-right flex-shrink-0"><?= e($ing['quantity']) ?></span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <?php if (!empty($r['prep_time']) || !empty($r['cook_time'])): ?>
          <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 grid grid-cols-2 gap-3">
            <?php if (!empty($r['prep_time'])): ?>
              <div class="text-center p-3 bg-slate-50 dark:bg-slate-800 rounded-xl">
                <p class="text-lg font-bold text-slate-900 dark:text-white"><?= (int)$r['prep_time'] ?>m</p>
                <p class="text-xs text-slate-400">Prep</p>
              </div>
            <?php endif; ?>
            <?php if (!empty($r['cook_time'])): ?>
              <div class="text-center p-3 bg-slate-50 dark:bg-slate-800 rounded-xl">
                <p class="text-lg font-bold text-slate-900 dark:text-white"><?= (int)$r['cook_time'] ?>m</p>
                <p class="text-xs text-slate-400">Cook</p>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</div>

<!-- Lightbox -->
<div id="recipe-lightbox" class="fixed inset-0 z-[9000] bg-black/92 hidden items-center justify-center cursor-zoom-out"
     onclick="if(event.target===this)glbClose()">
  <button onclick="glbClose()" class="absolute top-4 right-4 bg-white/10 text-white rounded-xl px-4 py-2 text-2xl hover:bg-white/20 transition-colors">&times;</button>
  <img src="" id="glb-img" alt="" class="max-w-[94vw] max-h-[94vh] object-contain rounded-xl shadow-2xl">
</div>

<!-- Share modal -->
<div id="share-modal" class="fixed inset-0 z-[9000] bg-black/60 hidden items-center justify-center p-4" onclick="if(event.target===this){this.classList.add('hidden');this.classList.remove('flex')}">
  <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 w-full max-w-sm shadow-2xl">
    <div class="flex items-center justify-between mb-4">
      <h3 class="font-semibold text-slate-900 dark:text-white">Share recipe</h3>
      <button id="share-modal-close" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xl leading-none">&times;</button>
    </div>
    <input id="share-url-input" type="text" readonly class="input text-sm mb-4" onclick="this.select()">
    <div class="grid grid-cols-2 gap-2 mb-3">
      <a id="share-wa" href="#" target="_blank" rel="noopener" class="btn btn-ghost border border-slate-200 dark:border-slate-700 text-sm">WhatsApp</a>
      <a id="share-fb" href="#" target="_blank" rel="noopener" class="btn btn-ghost border border-slate-200 dark:border-slate-700 text-sm">Facebook</a>
      <a id="share-x"  href="#" target="_blank" rel="noopener" class="btn btn-ghost border border-slate-200 dark:border-slate-700 text-sm">X / Twitter</a>
      <button id="share-copy" class="btn btn-ghost border border-slate-200 dark:border-slate-700 text-sm">🔗 Copy link</button>
    </div>
  </div>
</div>

<script>
function glbOpen(src){var lb=document.getElementById('recipe-lightbox');document.getElementById('glb-img').src=src;lb.classList.remove('hidden');lb.classList.add('flex');document.body.style.overflow='hidden';}
function glbClose(){var lb=document.getElementById('recipe-lightbox');lb.classList.add('hidden');lb.classList.remove('flex');document.body.style.overflow='';}
document.addEventListener('keydown',e=>{if(e.key==='Escape')glbClose();});

// Comment form
document.querySelector('[data-comment-form]')?.addEventListener('submit', async e => {
  e.preventDefault();
  const form = e.currentTarget;
  const body = form.querySelector('textarea').value.trim();
  if (!body) return;
  const btn = form.querySelector('button[type=submit]');
  btn.disabled = true;
  const res = await fetch(BA.base + '/api/comment.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json','X-CSRF':BA.csrf},
    body: JSON.stringify({target_type:'recipe',target_id:<?= $id ?>,body})
  }).then(r=>r.json());
  btn.disabled = false;
  if (res.ok) {
    document.getElementById('comment-list').insertAdjacentHTML('afterbegin', res.html);
    form.querySelector('textarea').value = '';
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
