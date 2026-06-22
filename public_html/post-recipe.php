<?php
require_once __DIR__ . '/includes/bootstrap.php';
ensure_recipe_time_columns();
ensure_recipe_pending_status();
$me  = require_login();
$uid = (int)$me['id'];

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['delete_id'])) {
    csrf_check();
    $rid = (int)$_POST['delete_id'];
    $st  = db()->prepare("SELECT * FROM recipes WHERE id=?"); $st->execute([$rid]); $rec = $st->fetch();
    if ($rec && ((int)$rec['user_id'] === $uid || is_admin())) {
        delete_upload($rec['image']);
        foreach (db()->query("SELECT media FROM recipe_steps WHERE recipe_id=$rid") as $r) delete_upload($r['media']);
        db()->prepare("DELETE FROM recipe_ingredients WHERE recipe_id=?")->execute([$rid]);
        db()->prepare("DELETE FROM recipe_steps WHERE recipe_id=?")->execute([$rid]);
        db()->prepare("DELETE FROM recipes WHERE id=?")->execute([$rid]);
        flash('success','Recipe deleted.');
    }
    redirect('profile.php?u=' . urlencode($me['username']) . '&tab=recipes');
}

$editId  = (int)($_GET['id'] ?? 0);
$recipe  = null; $rIngs = []; $rSteps = [];
if ($editId) {
    $st = db()->prepare("SELECT * FROM recipes WHERE id=? AND status!='removed'"); $st->execute([$editId]); $recipe = $st->fetch();
    if (!$recipe || ((int)$recipe['user_id'] !== $uid && !is_admin())) { flash('error','Cannot edit this recipe.'); redirect('recipes.php'); }
    $stI = db()->prepare("SELECT ri.quantity,i.name FROM recipe_ingredients ri JOIN ingredients i ON i.id=ri.ingredient_id WHERE ri.recipe_id=? ORDER BY ri.sort_order,ri.id"); $stI->execute([$editId]); $rIngs = $stI->fetchAll();
    $stS = db()->prepare("SELECT * FROM recipe_steps WHERE recipe_id=? ORDER BY step_no"); $stS->execute([$editId]); $rSteps = $stS->fetchAll();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['delete_id'])) {
    csrf_check();
    $editId   = (int)($_POST['edit_id'] ?? 0);
    $title    = trim($_POST['title']   ?? '');
    $story    = trim($_POST['story']   ?? '');
    $youtube  = trim($_POST['youtube'] ?? '');
    $verdict  = trim($_POST['verdict'] ?? '');
    $catName  = trim($_POST['category'] ?? '');
    $cuiName  = trim($_POST['cuisine']  ?? '');
    $oriName  = trim($_POST['origin']   ?? '');
    $prepTime = max(0,(int)($_POST['prep_time'] ?? 0)) ?: null;
    $cookTime = max(0,(int)($_POST['cook_time'] ?? 0)) ?: null;
    $ingNames = $_POST['ing_name'] ?? [];
    $ingQtys  = $_POST['ing_qty']  ?? [];
    $stepTexts= $_POST['step_text'] ?? [];

    if (!$title || mb_strlen($title) > 150) $errors[] = 'Recipe name required (max 150 chars).';
    if ($youtube && !youtube_id($youtube)) $errors[] = 'Invalid YouTube link.';

    $ingRows = [];
    foreach ((array)$ingNames as $i => $name) {
        $name = trim((string)$name); if ($name) $ingRows[] = ['name'=>$name,'qty'=>trim((string)($ingQtys[$i]??''))];
    }
    if (!$ingRows) $errors[] = 'Add at least one ingredient.';

    ksort($stepTexts); $stepRows = [];
    foreach ($stepTexts as $i => $text) { $text = trim((string)$text); if ($text) $stepRows[] = ['text'=>$text,'idx'=>$i,'keep'=>trim((string)($_POST['keep_media'][$i]??''))]; }
    if (!$stepRows) $errors[] = 'Add at least one step.';

    $mainImage = $recipe['image'] ?? null;
    if (!$errors) {
        try { $up = handle_upload('main_image','image','recipes'); if ($up) { if($mainImage) delete_upload($mainImage); $mainImage=$up['file']; } elseif (!$editId) $errors[]='Cover image required.'; } catch (RuntimeException $ex) { $errors[]=$ex->getMessage(); }
    }

    if (!$errors) {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $catId = $catName ? find_or_create('categories',$catName,$uid) : null;
            $cuiId = $cuiName ? find_or_create('cuisines',$cuiName,$uid) : null;
            $oriId = $oriName ? find_or_create('origins',$oriName,$uid) : null;
            if ($editId) {
                $pdo->prepare("UPDATE recipes SET title=?,image=?,story=?,youtube_url=?,prep_time=?,cook_time=?,category_id=?,cuisine_id=?,origin_id=?,verdict=? WHERE id=?")->execute([$title,$mainImage,$story?:null,$youtube?:null,$prepTime,$cookTime,$catId,$cuiId,$oriId,$verdict?:null,$editId]);
                $recipeId = $editId;
                $pdo->prepare("DELETE FROM recipe_ingredients WHERE recipe_id=?")->execute([$recipeId]);
                $pdo->prepare("DELETE FROM recipe_steps WHERE recipe_id=?")->execute([$recipeId]);
            } else {
                $slug = slugify($title);
                $stC = $pdo->prepare("SELECT COUNT(*) FROM recipes WHERE slug LIKE ?"); $stC->execute([$slug.'%']); if ($stC->fetchColumn()) $slug.='-'.substr(bin2hex(random_bytes(3)),0,5);
                $status = is_admin() ? 'published' : 'pending';
                $pdo->prepare("INSERT INTO recipes (user_id,title,slug,image,story,youtube_url,prep_time,cook_time,category_id,cuisine_id,origin_id,verdict,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())")->execute([$uid,$title,$slug,$mainImage,$story?:null,$youtube?:null,$prepTime,$cookTime,$catId,$cuiId,$oriId,$verdict?:null,$status]);
                $recipeId = (int)$pdo->lastInsertId();
            }
            $seen = [];
            foreach ($ingRows as $order => $row) {
                $ingId = find_or_create('ingredients',$row['name'],$uid);
                if ($ingId && !isset($seen[$ingId])) { $seen[$ingId]=true; $pdo->prepare("INSERT INTO recipe_ingredients (recipe_id,ingredient_id,quantity,sort_order) VALUES (?,?,?,?)")->execute([$recipeId,$ingId,mb_substr($row['qty'],0,80),$order]); }
            }
            foreach ($stepRows as $n => $row) {
                $media=$row['keep']?:null; $mType=null;
                if (!empty($_FILES['step_media']['name'][$row['idx']])) {
                    $_FILES['__sm']=['name'=>$_FILES['step_media']['name'][$row['idx']],'type'=>$_FILES['step_media']['type'][$row['idx']],'tmp_name'=>$_FILES['step_media']['tmp_name'][$row['idx']],'error'=>$_FILES['step_media']['error'][$row['idx']],'size'=>$_FILES['step_media']['size'][$row['idx']]];
                    $up2=handle_upload('__sm','media','steps'); if($up2){$media=$up2['file'];$mType=$up2['type'];}
                } elseif ($media) { $mType=preg_match('/\.(mp4|webm|mov)$/i',$media)?'video':'image'; }
                $pdo->prepare("INSERT INTO recipe_steps (recipe_id,step_no,instruction,media,media_type) VALUES (?,?,?,?,?)")->execute([$recipeId,$n+1,$row['text'],$media,$mType]);
            }
            $pdo->commit();
            if (!$editId) {
                if (is_admin()) send_recipe_notification_emails($recipeId,$uid);
                flash($status==='pending'?'info':'success',$status==='pending'?'Recipe submitted — pending admin approval! 🌿':'Your recipe is live! 🎉');
            } else flash('success','Recipe updated!');
            redirect('recipe.php?id='.$recipeId);
        } catch (Throwable $ex) { $pdo->rollBack(); $errors[]=$ex->getMessage(); }
    }
}

$v = fn(string $key, string $fb='') => e($_POST[$key] ?? ($recipe[$key] ?? $fb));
$pageTitle = $recipe ? 'Edit Recipe' : 'Post a New Recipe';
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-2"><?= $recipe ? '✏️ Edit Recipe' : '🍳 Post a New Recipe' ?></h1>
  <p class="text-slate-400 text-sm mb-6">Fields marked <span class="text-red-500">*</span> are required.</p>

  <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" class="space-y-6">
    <?= csrf_field() ?>
    <?php if ($recipe): ?><input type="hidden" name="edit_id" value="<?= (int)$recipe['id'] ?>"><?php endif; ?>

    <!-- Section 1 -->
    <div class="panel space-y-4">
      <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">1. Recipe & Story</h2>
      <div class="field">
        <label class="label">Recipe name <span class="text-red-500">*</span></label>
        <input type="text" name="title" required maxlength="150" class="input" placeholder="e.g. Paneer Tikka Quesadilla" value="<?= $v('title') ?>">
      </div>
      <div class="field">
        <label class="label">Cover photo <?= $recipe ? '<span class="text-slate-400 font-normal text-xs">Leave blank to keep current</span>' : '<span class="text-red-500">*</span>' ?></label>
        <?php if ($recipe && $recipe['image']): ?><img src="<?= e(url($recipe['image'])) ?>" class="w-32 h-24 object-cover rounded-xl mb-2"><?php endif; ?>
        <input type="file" name="main_image" accept="image/jpeg,image/png,image/webp,image/gif" <?= $recipe ? '' : 'required' ?> class="input py-1.5">
        <p class="text-xs text-slate-400 mt-1">JPG, PNG, WEBP or GIF · max 5 MB</p>
      </div>
      <div class="field">
        <label class="label">Story / description <span class="text-xs font-normal text-slate-400">Optional</span></label>
        <textarea name="story" maxlength="3000" rows="3" class="input resize-none" placeholder="The story behind this dish…"><?= $v('story') ?></textarea>
      </div>
      <div class="field">
        <label class="label">YouTube video link <span class="text-xs font-normal text-slate-400">Optional</span></label>
        <input type="url" name="youtube" maxlength="255" class="input" placeholder="https://www.youtube.com/watch?v=…" value="<?= e($_POST['youtube'] ?? ($recipe['youtube_url'] ?? '')) ?>">
      </div>
    </div>

    <!-- Section 2: Ingredients -->
    <div class="panel space-y-3">
      <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">2. Ingredients <span class="text-red-500">*</span></h2>
      <div id="ing-list" class="space-y-2">
        <?php $prefIng = []; if (isset($_POST['ing_name'])) { foreach ((array)$_POST['ing_name'] as $i=>$n) if(trim($n)) $prefIng[]=['name'=>$n,'quantity'=>$_POST['ing_qty'][$i]??'']; } elseif ($rIngs) $prefIng=$rIngs; if(!$prefIng) $prefIng=[['name'=>'','quantity'=>'']]; ?>
        <?php foreach ($prefIng as $row): ?>
          <div class="flex gap-2 ing-row">
            <input type="text" class="input flex-1" name="ing_name[]" placeholder="Ingredient" value="<?= e($row['name']) ?>" maxlength="100">
            <input type="text" class="input w-32 flex-shrink-0" name="ing_qty[]"  placeholder="Qty" value="<?= e($row['quantity']) ?>" maxlength="80">
            <button type="button" class="btn btn-ghost btn-sm text-red-400 hover:text-red-600 flex-shrink-0 remove-ing">✕</button>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" id="add-ing" class="btn btn-ghost btn-sm">+ Add ingredient</button>
    </div>

    <!-- Section 3: Info -->
    <div class="panel space-y-4">
      <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">3. General Info <span class="text-xs font-normal text-slate-400">Optional</span></h2>
      <div class="grid grid-cols-2 gap-4">
        <div class="field"><label class="label">Category</label><input type="text" name="category" class="input" placeholder="e.g. Main Course" value="<?= e($_POST['category'] ?? '') ?>"></div>
        <div class="field"><label class="label">Cuisine</label><input type="text" name="cuisine" class="input" placeholder="e.g. Indo-Mexican" value="<?= e($_POST['cuisine'] ?? '') ?>"></div>
        <div class="field"><label class="label">Origin</label><input type="text" name="origin" class="input" placeholder="e.g. Mumbai" value="<?= e($_POST['origin'] ?? '') ?>"></div>
        <div class="grid grid-cols-2 gap-2">
          <div class="field"><label class="label">Prep (min)</label><input type="number" name="prep_time" min="0" max="9999" class="input" value="<?= e($_POST['prep_time'] ?? ($recipe['prep_time'] ?? '')) ?>"></div>
          <div class="field"><label class="label">Cook (min)</label><input type="number" name="cook_time" min="0" max="9999" class="input" value="<?= e($_POST['cook_time'] ?? ($recipe['cook_time'] ?? '')) ?>"></div>
        </div>
      </div>
    </div>

    <!-- Section 4: Steps -->
    <div class="panel space-y-3">
      <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">4. Step-by-Step Method <span class="text-red-500">*</span></h2>
      <div id="step-list" class="space-y-4">
        <?php $prefSteps=[]; if(isset($_POST['step_text'])){foreach((array)$_POST['step_text'] as $i=>$t) if(trim($t)) $prefSteps[]=['instruction'=>$t,'media'=>$_POST['keep_media'][$i]??null,'media_type'=>null];}elseif($rSteps) $prefSteps=$rSteps; if(!$prefSteps) $prefSteps=[['instruction'=>'','media'=>null,'media_type'=>null]]; ?>
        <?php foreach ($prefSteps as $i => $s): ?>
          <div class="step-block rounded-2xl border border-slate-200 dark:border-slate-700 p-4 space-y-2">
            <div class="flex items-center justify-between"><span class="text-xs font-bold uppercase tracking-widest text-brand-600 step-label">Step <?= $i+1 ?></span><button type="button" class="btn btn-ghost btn-sm text-red-400 remove-step">Remove</button></div>
            <textarea name="step_text[<?= $i ?>]" rows="3" class="input resize-none" placeholder="Describe this step…"><?= e($s['instruction']) ?></textarea>
            <?php if (!empty($s['media'])): ?><p class="text-xs text-slate-400">📎 <?= e(basename($s['media'])) ?><input type="hidden" class="keep-media" name="keep_media[<?= $i ?>]" value="<?= e($s['media']) ?>"></p><?php endif; ?>
            <input type="file" name="step_media[<?= $i ?>]" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" class="input py-1.5 text-xs">
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" id="add-step" class="btn btn-ghost btn-sm">+ Add step</button>
    </div>

    <!-- Section 5: Verdict -->
    <div class="panel space-y-3">
      <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">5. Verdict & Secrets <span class="text-xs font-normal text-slate-400">Optional</span></h2>
      <textarea name="verdict" maxlength="3000" rows="4" class="input resize-none" placeholder="Secret tips, trivia or special instructions…"><?= $v('verdict') ?></textarea>
    </div>

    <div class="flex gap-3 justify-center pb-4">
      <button type="submit" class="btn btn-primary btn-lg"><?= $recipe ? '💾 Save changes' : '🚀 Post Recipe' ?></button>
      <?php if ($recipe): ?>
        <form method="post" class="inline" onsubmit="return confirm('Delete this recipe?')">
          <?= csrf_field() ?><input type="hidden" name="delete_id" value="<?= (int)$recipe['id'] ?>">
          <button type="submit" class="btn btn-danger btn-lg">🗑 Delete</button>
        </form>
      <?php endif; ?>
    </div>
  </form>
</div>
<script>
// Ingredients
document.getElementById('add-ing').addEventListener('click',()=>{
  const row=document.querySelector('.ing-row').cloneNode(true);
  row.querySelectorAll('input').forEach(i=>i.value='');
  document.getElementById('ing-list').appendChild(row);
});
document.getElementById('ing-list').addEventListener('click',e=>{
  if(e.target.classList.contains('remove-ing')&&document.querySelectorAll('.ing-row').length>1) e.target.closest('.ing-row').remove();
});
// Steps
let stepIdx=<?= count($prefSteps) ?>;
document.getElementById('add-step').addEventListener('click',()=>{
  const tmpl=document.querySelector('.step-block').cloneNode(true);
  tmpl.querySelector('textarea').value='';tmpl.querySelector('textarea').name='step_text['+stepIdx+']';
  const fi=tmpl.querySelector('input[type=file]'); if(fi) fi.name='step_media['+stepIdx+']';
  tmpl.querySelector('.step-label').textContent='Step '+(document.querySelectorAll('.step-block').length+1);
  document.getElementById('step-list').appendChild(tmpl); stepIdx++;
});
document.getElementById('step-list').addEventListener('click',e=>{
  if(e.target.classList.contains('remove-step')&&document.querySelectorAll('.step-block').length>1){
    e.target.closest('.step-block').remove();
    document.querySelectorAll('.step-label').forEach((l,i)=>l.textContent='Step '+(i+1));
  }
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
