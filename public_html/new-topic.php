<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title  = trim($_POST['title']   ?? '');
    $body   = trim($_POST['body']    ?? '');
    $catId  = (int)($_POST['cat_id'] ?? 0);
    if (!$title || mb_strlen($title) > 180) $errors[] = 'Title required (max 180 chars).';
    if (!$body)  $errors[] = 'Body required.';
    if (!$catId) $errors[] = 'Select a category.';
    if (!$errors) {
        db()->prepare("INSERT INTO forum_topics (category_id,user_id,title,body,views,status,created_at) VALUES (?,?,?,?,0,'visible',NOW())")->execute([$catId,(int)$me['id'],$title,$body]);
        $tid = (int)db()->lastInsertId();
        flash('success','Topic posted!'); redirect('forum-topic.php?id='.$tid);
    }
}

$cats = db()->query("SELECT id,name FROM forum_categories ORDER BY name")->fetchAll();
$pageTitle = 'New Forum Topic';
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-6">Start a new discussion</h1>
  <div class="panel">
    <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div class="field">
        <label class="label">Category <span class="text-red-500">*</span></label>
        <select name="cat_id" class="input" required>
          <option value="">Select a category…</option>
          <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="label">Title <span class="text-red-500">*</span></label>
        <input type="text" name="title" required maxlength="180" class="input" placeholder="What's your topic?" value="<?= e($_POST['title'] ?? '') ?>">
      </div>
      <div class="field">
        <label class="label">Your message <span class="text-red-500">*</span></label>
        <textarea name="body" required rows="8" class="input resize-none" placeholder="Share your thoughts, questions or ideas…"><?= e($_POST['body'] ?? '') ?></textarea>
      </div>
      <div class="flex gap-3">
        <button type="submit" class="btn btn-primary">Post topic</button>
        <a href="<?= e(url('forum.php')) ?>" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
