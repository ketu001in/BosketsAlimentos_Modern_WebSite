<?php
require_once __DIR__ . '/_admin.php';
ensure_gallery_table();
const GALLERY_MAX = 200;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'upload') {
        $count = (int)db()->query("SELECT COUNT(*) FROM gallery")->fetchColumn();
        if ($count >= GALLERY_MAX) { flash('error','Gallery full (max '.GALLERY_MAX.').'); }
        elseif (empty($_FILES['images']['name'][0])) { flash('error','Select at least one image.'); }
        else {
            $uploaded = 0; $files = $_FILES['images'];
            for ($i = 0; $i < count($files['name']) && ($count+$uploaded) < GALLERY_MAX; $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                $_FILES['__gal'] = ['name'=>$files['name'][$i],'type'=>$files['type'][$i],'tmp_name'=>$files['tmp_name'][$i],'error'=>$files['error'][$i],'size'=>$files['size'][$i]];
                try {
                    $up = handle_upload('__gal','image','gallery');
                    if ($up) { $caption = trim($_POST['captions'][$i] ?? ''); db()->prepare("INSERT INTO gallery (image,caption,sort_order,created_at,created_by) VALUES (?,?,(SELECT COALESCE(MAX(sort_order),0)+1 FROM gallery g2),NOW(),?)")->execute([$up['file'],$caption?:null,(int)$admin['id']]); $uploaded++; }
                } catch (RuntimeException $ex) { flash('error',$ex->getMessage()); }
            }
            if ($uploaded) flash('success',"$uploaded image(s) uploaded.");
        }
    }
    if ($action === 'update_caption') { db()->prepare("UPDATE gallery SET caption=? WHERE id=?")->execute([trim($_POST['caption']??'')?:null,(int)$_POST['id']]); flash('success','Caption updated.'); }
    if ($action === 'delete') { $id=(int)$_POST['id']; $st=db()->prepare("SELECT image FROM gallery WHERE id=?"); $st->execute([$id]); if($img=$st->fetchColumn()) delete_upload($img); db()->prepare("DELETE FROM gallery WHERE id=?")->execute([$id]); flash('success','Image deleted.'); }
    redirect('admin/gallery.php');
}

$images = db()->query("SELECT * FROM gallery ORDER BY sort_order,id")->fetchAll();
$count  = count($images);
$pageTitle = 'Admin · Gallery';
include dirname(__DIR__) . '/includes/header.php';
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-6">🖼️ Gallery</h1>
  <?php admin_nav('gallery'); ?>
  <p class="text-slate-400 text-sm mb-6">Images appear in the Gallery section on the About Us page. <strong class="text-slate-700 dark:text-slate-200"><?= $count ?> / <?= GALLERY_MAX ?></strong> images used.</p>

  <?php if ($count < GALLERY_MAX): ?>
    <div class="panel mb-8">
      <h2 class="font-semibold text-slate-900 dark:text-white mb-4">Upload images</h2>
      <form method="post" enctype="multipart/form-data" class="space-y-4">
        <?= csrf_field() ?><input type="hidden" name="action" value="upload">
        <div class="field"><label class="label">Select photos <span class="text-xs font-normal text-slate-400">JPG/PNG/WEBP · max 5 MB each · multiple OK</span></label>
          <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required class="input py-1.5">
        </div>
        <button type="submit" class="btn btn-primary">Upload</button>
      </form>
    </div>
  <?php endif; ?>

  <?php if (!$images): ?>
    <div class="text-center py-16 text-slate-400"><p class="text-5xl mb-3">📷</p><p>No images yet.</p></div>
  <?php else: ?>
    <div class="gallery-masonry">
      <?php foreach ($images as $img): ?>
        <div class="gallery-item group mb-4">
          <img src="<?= e(url($img['image'])) ?>" alt="" class="w-full block rounded-xl">
          <div class="mt-2 space-y-1.5">
            <form method="post" class="flex gap-2">
              <?= csrf_field() ?><input type="hidden" name="action" value="update_caption"><input type="hidden" name="id" value="<?= (int)$img['id'] ?>">
              <input type="text" name="caption" value="<?= e($img['caption']??'') ?>" placeholder="Caption" class="input text-xs py-1.5 flex-1">
              <button class="btn btn-ghost btn-sm" type="submit">✓</button>
            </form>
            <form method="post">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$img['id'] ?>">
              <button class="btn btn-danger btn-sm w-full text-xs" onclick="return confirm('Delete?')">🗑 Delete</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
