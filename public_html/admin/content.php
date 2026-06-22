<?php
require_once __DIR__ . '/_admin.php';
ensure_recipe_pending_status();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $pdo    = db();

    switch ($action) {
        case 'approve':
            $pdo->prepare("UPDATE recipes SET status='published' WHERE id=?")->execute([$id]);
            $st=$pdo->prepare("SELECT user_id,title FROM recipes WHERE id=?"); $st->execute([$id]); $rec=$st->fetch();
            if ($rec) { push_notification((int)$rec['user_id'],(int)$admin['id'],'recipe_approved','recipe',$id,'Your recipe "'.mb_strimwidth($rec['title'],0,60,'…').'" is now live! 🎉'); send_recipe_notification_emails($id,(int)$rec['user_id']); }
            flash('success','Recipe approved and live.');
            break;
        case 'reject':
            $reason = trim($_POST['reason'] ?? '');
            $pdo->prepare("UPDATE recipes SET status='removed' WHERE id=?")->execute([$id]);
            $st=$pdo->prepare("SELECT user_id,title FROM recipes WHERE id=?"); $st->execute([$id]); $rec=$st->fetch();
            if ($rec) { $msg='Your recipe "'.mb_strimwidth($rec['title'],0,60,'…').'" was not approved.'.($reason?' Reason: '.$reason:''); push_notification((int)$rec['user_id'],(int)$admin['id'],'recipe_rejected','recipe',$id,$msg); }
            flash('info','Recipe rejected.');
            break;
        case 'hide_recipe':    $pdo->prepare("UPDATE recipes SET status='removed'  WHERE id=?")->execute([$id]); flash('success','Recipe hidden.'); break;
        case 'restore_recipe': $pdo->prepare("UPDATE recipes SET status='published' WHERE id=?")->execute([$id]); flash('success','Recipe restored.'); break;
        case 'delete_recipe':
            $st=$pdo->prepare("SELECT image FROM recipes WHERE id=?"); $st->execute([$id]); if($img=$st->fetchColumn()) delete_upload($img);
            foreach($pdo->query("SELECT media FROM recipe_steps WHERE recipe_id=$id") as $r) delete_upload($r['media']);
            $pdo->prepare("DELETE FROM recipe_ingredients WHERE recipe_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM recipe_steps WHERE recipe_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM recipes WHERE id=?")->execute([$id]);
            flash('success','Recipe deleted.');
            break;
        case 'hide_comment':    $pdo->prepare("UPDATE comments SET status='removed'  WHERE id=?")->execute([$id]); flash('success','Comment hidden.'); break;
        case 'restore_comment': $pdo->prepare("UPDATE comments SET status='visible' WHERE id=?")->execute([$id]); flash('success','Comment restored.'); break;
        case 'delete_comment':  $pdo->prepare("DELETE FROM comments WHERE id=?")->execute([$id]); flash('success','Deleted.'); break;
        case 'hide_topic':    $pdo->prepare("UPDATE forum_topics SET status='removed'  WHERE id=?")->execute([$id]); break;
        case 'restore_topic': $pdo->prepare("UPDATE forum_topics SET status='visible' WHERE id=?")->execute([$id]); break;
    }
    redirect('admin/content.php?tab=' . ($_POST['_tab'] ?? 'pending'));
}

$tab = $_GET['tab'] ?? 'pending';
$pending  = db()->query("SELECT r.*,u.username,u.display_name,c.name AS category_name FROM recipes r JOIN users u ON u.id=r.user_id LEFT JOIN categories c ON c.id=r.category_id WHERE r.status='pending' ORDER BY r.created_at")->fetchAll();
$recipes  = db()->query("SELECT r.id,r.title,r.status,r.views,r.created_at,u.username FROM recipes r JOIN users u ON u.id=r.user_id WHERE r.status!='pending' ORDER BY r.created_at DESC LIMIT 100")->fetchAll();
$comments = db()->query("SELECT c.id,c.body,c.target_type,c.target_id,c.status,c.created_at,u.username FROM comments c JOIN users u ON u.id=c.user_id ORDER BY c.created_at DESC LIMIT 80")->fetchAll();
$topics   = db()->query("SELECT t.id,t.title,t.status,t.views,t.created_at,u.username,(SELECT COUNT(*) FROM comments c WHERE c.target_type='topic' AND c.target_id=t.id) replies FROM forum_topics t JOIN users u ON u.id=t.user_id ORDER BY t.created_at DESC LIMIT 60")->fetchAll();

$pageTitle = 'Admin · Content';
include dirname(__DIR__) . '/includes/header.php';
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-6">📋 Content Moderation</h1>
  <?php admin_nav('content'); ?>

  <!-- Tabs -->
  <div class="flex flex-wrap gap-1 mb-6 border-b border-slate-200 dark:border-slate-800">
    <?php foreach (['pending'=>['Pending',count($pending)],'recipes'=>['Recipes',null],'comments'=>['Comments',null],'forum'=>['Forum',null]] as $k=>[$label,$badge]): ?>
      <a href="?tab=<?= $k ?>" class="mod-tab <?= $tab===$k ? 'active' : '' ?>">
        <?= $label ?><?php if($badge!==null&&$badge>0): ?><span class="mod-badge ml-2"><?= $badge ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($tab==='pending'): ?>
    <?php if (!$pending): ?>
      <div class="text-center py-16 text-slate-400"><p class="text-4xl mb-3">✅</p><p>No recipes pending approval.</p></div>
    <?php else: ?>
      <div class="space-y-4">
        <?php foreach ($pending as $r): ?>
          <div class="panel flex flex-col md:flex-row gap-4">
            <?php if($r['image']): ?><img src="<?= e(url($r['image'])) ?>" class="w-full md:w-32 h-28 object-cover rounded-xl flex-shrink-0"><?php endif; ?>
            <div class="flex-1 min-w-0">
              <h3 class="font-semibold text-slate-900 dark:text-white"><?= e($r['title']) ?></h3>
              <p class="text-xs text-slate-400 mt-1">by @<?= e($r['username']) ?><?= $r['category_name'] ? ' · ' . e($r['category_name']) : '' ?> · <?= e(time_ago($r['created_at'])) ?></p>
              <?php if(trim($r['story']??'')): ?><p class="text-sm text-slate-500 dark:text-slate-400 mt-2 line-clamp-2"><?= e($r['story']) ?></p><?php endif; ?>
              <div class="flex flex-wrap gap-2 mt-3" x-data="{reject:false}">
                <a href="<?= e(url('recipe.php?id='.(int)$r['id'])) ?>" target="_blank" class="btn btn-ghost btn-sm">Preview ↗</a>
                <form method="post"><input type="hidden" name="_tab" value="pending"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button name="action" value="approve" class="btn btn-primary btn-sm">✅ Approve</button></form>
                <button @click="reject=!reject" class="btn btn-danger btn-sm">❌ Reject</button>
                <div x-show="reject" x-transition class="w-full mt-2" style="display:none">
                  <form method="post" class="flex flex-col gap-2"><input type="hidden" name="_tab" value="pending"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject"><textarea name="reason" rows="2" class="input text-sm resize-none" placeholder="Reason (optional — sent to author)"></textarea><button type="submit" class="btn btn-danger btn-sm self-start">Confirm rejection</button></form>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php elseif ($tab==='recipes'): ?>
    <div class="panel p-0 overflow-hidden">
      <table class="w-full text-sm">
        <thead><tr class="bg-slate-50 dark:bg-slate-800 text-left"><th class="px-4 py-3 text-slate-600 dark:text-slate-300">Recipe</th><th class="px-4 py-3">Author</th><th class="px-4 py-3">Views</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Actions</th></tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          <?php foreach ($recipes as $r): ?>
            <tr>
              <td class="px-4 py-3"><a href="<?= e(url('recipe.php?id='.(int)$r['id'])) ?>" class="font-medium text-slate-900 dark:text-white hover:text-brand-700 transition-colors"><?= e(mb_strimwidth($r['title'],0,60,'…')) ?></a></td>
              <td class="px-4 py-3 text-slate-400 text-xs">@<?= e($r['username']) ?></td>
              <td class="px-4 py-3 text-slate-400"><?= number_format((int)$r['views']) ?></td>
              <td class="px-4 py-3"><?= $r['status']==='published' ? '<span class="pill pill-green">live</span>' : '<span class="pill pill-red">hidden</span>' ?></td>
              <td class="px-4 py-3">
                <form method="post" class="flex gap-2"><?= csrf_field() ?><input type="hidden" name="_tab" value="recipes"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <?php if($r['status']==='published'): ?><button name="action" value="hide_recipe" class="btn btn-ghost btn-sm">Hide</button><?php else: ?><button name="action" value="restore_recipe" class="btn btn-ghost btn-sm">Restore</button><?php endif; ?>
                  <button name="action" value="delete_recipe" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  <?php elseif ($tab==='comments'): ?>
    <div class="panel p-0 overflow-hidden">
      <table class="w-full text-sm">
        <thead><tr class="bg-slate-50 dark:bg-slate-800 text-left"><th class="px-4 py-3">Comment</th><th class="px-4 py-3">Author</th><th class="px-4 py-3">On</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Actions</th></tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          <?php foreach ($comments as $c): ?>
            <tr>
              <td class="px-4 py-3 text-slate-600 dark:text-slate-300 max-w-xs truncate"><?= e(mb_strimwidth($c['body'],0,80,'…')) ?></td>
              <td class="px-4 py-3 text-slate-400 text-xs">@<?= e($c['username']) ?></td>
              <td class="px-4 py-3 text-slate-400 text-xs"><?= ucfirst($c['target_type']) ?> #<?= (int)$c['target_id'] ?></td>
              <td class="px-4 py-3"><?= $c['status']==='visible' ? '<span class="pill pill-green">visible</span>' : '<span class="pill pill-red">hidden</span>' ?></td>
              <td class="px-4 py-3">
                <form method="post" class="flex gap-2"><?= csrf_field() ?><input type="hidden" name="_tab" value="comments"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                  <?php if($c['status']==='visible'): ?><button name="action" value="hide_comment" class="btn btn-ghost btn-sm">Hide</button><?php else: ?><button name="action" value="restore_comment" class="btn btn-ghost btn-sm">Restore</button><?php endif; ?>
                  <button name="action" value="delete_comment" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  <?php elseif ($tab==='forum'): ?>
    <div class="panel p-0 overflow-hidden">
      <table class="w-full text-sm">
        <thead><tr class="bg-slate-50 dark:bg-slate-800 text-left"><th class="px-4 py-3">Topic</th><th class="px-4 py-3">Author</th><th class="px-4 py-3">Replies</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Actions</th></tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          <?php foreach ($topics as $t): ?>
            <tr>
              <td class="px-4 py-3"><a href="<?= e(url('forum-topic.php?id='.(int)$t['id'])) ?>" class="font-medium text-slate-900 dark:text-white hover:text-brand-700"><?= e(mb_strimwidth($t['title'],0,60,'…')) ?></a></td>
              <td class="px-4 py-3 text-slate-400 text-xs">@<?= e($t['username']) ?></td>
              <td class="px-4 py-3 text-slate-400"><?= (int)$t['replies'] ?></td>
              <td class="px-4 py-3"><?= $t['status']==='visible' ? '<span class="pill pill-green">visible</span>' : '<span class="pill pill-red">hidden</span>' ?></td>
              <td class="px-4 py-3">
                <form method="post" class="flex gap-2"><?= csrf_field() ?><input type="hidden" name="_tab" value="forum"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                  <?php if($t['status']==='visible'): ?><button name="action" value="hide_topic" class="btn btn-ghost btn-sm">Hide</button><?php else: ?><button name="action" value="restore_topic" class="btn btn-ghost btn-sm">Restore</button><?php endif; ?>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
