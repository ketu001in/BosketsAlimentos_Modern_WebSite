<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me = current_user();
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare("SELECT t.*,u.username,u.display_name,u.avatar,fc.name AS cat_name FROM forum_topics t JOIN users u ON u.id=t.user_id JOIN forum_categories fc ON fc.id=t.category_id WHERE t.id=? AND t.status='visible'");
$st->execute([$id]); $topic = $st->fetch();
if (!$topic) { flash('error','Topic not found.'); redirect('forum.php'); }
db()->prepare("UPDATE forum_topics SET views=views+1 WHERE id=?")->execute([$id]);
$comments = comments_for('topic', $id);
$pageTitle = $topic['title'];
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <nav class="flex items-center gap-2 text-sm text-slate-400 mb-6">
    <a href="<?= e(url('forum.php')) ?>" class="hover:text-brand-600 transition-colors">Forum</a>
    <span>/</span><span class="text-slate-600 dark:text-slate-300 truncate"><?= e($topic['title']) ?></span>
  </nav>

  <!-- Topic -->
  <div class="panel mb-6">
    <div class="flex items-start gap-4">
      <?= avatar_html($topic, 48) ?>
      <div class="flex-1 min-w-0">
        <h1 class="font-display text-2xl font-semibold text-slate-900 dark:text-white mb-1"><?= e($topic['title']) ?></h1>
        <p class="text-xs text-slate-400">
          <a href="<?= e(url('profile.php?u=' . urlencode($topic['username']))) ?>" class="hover:text-brand-600"><?= e($topic['display_name'] ?: $topic['username']) ?></a>
          · <?= e(time_ago($topic['created_at'])) ?> · <?= e($topic['cat_name']) ?> · <?= number_format((int)$topic['views']) ?> views
        </p>
      </div>
    </div>
    <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 prose prose-slate dark:prose-invert max-w-none text-sm">
      <?= nl2br(e($topic['body'])) ?>
    </div>
  </div>

  <!-- Replies -->
  <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white mb-4">
    <?= count($comments) ?> <?= count($comments) === 1 ? 'reply' : 'replies' ?>
  </h2>

  <div class="space-y-4 mb-6" id="reply-list">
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

  <?php if ($me): ?>
    <form data-comment-form data-type="topic" data-id="<?= $id ?>" class="panel">
      <?= csrf_field() ?>
      <div class="flex gap-3">
        <?= avatar_html($me, 36) ?>
        <div class="flex-1">
          <textarea name="body" placeholder="Write a reply…" rows="3" class="input resize-none text-sm"></textarea>
          <button type="submit" class="btn btn-primary btn-sm mt-2">Post reply</button>
        </div>
      </div>
    </form>
    <script>
    document.querySelector('[data-comment-form]')?.addEventListener('submit', async e => {
      e.preventDefault(); const form = e.currentTarget;
      const body = form.querySelector('textarea').value.trim(); if (!body) return;
      const btn = form.querySelector('button[type=submit]'); btn.disabled=true;
      const res = await fetch(BA.base+'/api/comment.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':BA.csrf},body:JSON.stringify({target_type:'topic',target_id:<?=$id?>,body})}).then(r=>r.json());
      btn.disabled=false;
      if(res.ok){document.getElementById('reply-list').insertAdjacentHTML('beforeend',res.html);form.querySelector('textarea').value='';}
    });
    </script>
  <?php else: ?>
    <p class="panel text-center text-slate-400 text-sm"><a href="<?= e(url('login.php')) ?>" class="text-brand-600 hover:underline">Sign in</a> to reply.</p>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
