<?php
require_once __DIR__ . '/includes/bootstrap.php';
ensure_email_notify_columns();
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $section = $_POST['section'] ?? '';

    if ($section === 'profile') {
        $dn    = trim($_POST['display_name'] ?? '');
        $bio   = mb_substr(trim($_POST['bio'] ?? ''), 0, 1000);
        $email = trim($_POST['email'] ?? '');
        if (!$dn || mb_strlen($dn) > 60)          { flash('error','Display name required (max 60).'); }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('error','Valid email required.'); }
        else {
            $conflict = db()->prepare("SELECT id FROM users WHERE email=? AND id!=?");
            $conflict->execute([$email,(int)$me['id']]);
            if ($conflict->fetch()) flash('error','Email taken.');
            else { db()->prepare("UPDATE users SET display_name=?,bio=?,email=? WHERE id=?")->execute([$dn,$bio,$email,(int)$me['id']]); flash('success','Profile updated.'); }
        }
    }

    if ($section === 'avatar') {
        try {
            $up = handle_upload('avatar','image','avatars');
            if ($up) { delete_upload($me['avatar']); db()->prepare("UPDATE users SET avatar=? WHERE id=?")->execute([$up['file'],(int)$me['id']]); flash('success','Avatar updated.'); }
            elseif (isset($_POST['remove_avatar'])) { delete_upload($me['avatar']); db()->prepare("UPDATE users SET avatar=NULL WHERE id=?")->execute([(int)$me['id']]); flash('success','Avatar removed.'); }
        } catch (RuntimeException $ex) { flash('error',$ex->getMessage()); }
    }

    if ($section === 'password') {
        $cur = $_POST['current'] ?? ''; $new = $_POST['new'] ?? ''; $new2 = $_POST['new2'] ?? '';
        if (!password_verify($cur,$me['password_hash']))  flash('error','Current password incorrect.');
        elseif (strlen($new) < 8)                         flash('error','New password must be 8+ chars.');
        elseif ($new !== $new2)                           flash('error','Passwords do not match.');
        else { db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),(int)$me['id']]); flash('success','Password changed.'); }
    }

    if ($section === 'notifications') {
        $notify = !empty($_POST['email_notify']) ? 1 : 0;
        if ($notify && !$me['email_token']) {
            db()->prepare("UPDATE users SET email_token=? WHERE id=?")->execute([bin2hex(random_bytes(32)),(int)$me['id']]);
        }
        db()->prepare("UPDATE users SET email_notify=? WHERE id=?")->execute([$notify,(int)$me['id']]);
        flash('success', $notify ? 'Email notifications enabled.' : 'Email notifications disabled.');
    }

    if ($section === 'delete') {
        if (!password_verify($_POST['confirm'] ?? '',$me['password_hash'])) { flash('error','Incorrect password.'); }
        else {
            $uid = (int)$me['id'];
            foreach (db()->query("SELECT image FROM recipes WHERE user_id=$uid") as $r) delete_upload($r['image']);
            delete_upload($me['avatar']);
            foreach (['recipes','wall_posts','comments','reactions','forum_topics','notifications','buddies'] as $tbl)
                db()->prepare("DELETE FROM $tbl WHERE " . ($tbl === 'buddies' ? 'requester_id=? OR addressee_id=?' : 'user_id=?'))->execute($tbl === 'buddies' ? [$uid,$uid] : [$uid]);
            db()->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
            session_destroy(); session_start();
            flash('info','Account deleted. Goodbye! 💚'); redirect('index.php');
        }
    }

    redirect('settings.php');
}

// Reload fresh user
$me = db()->prepare("SELECT * FROM users WHERE id=?")->execute([(int)$me['id']]) ? $me : $me;
$stMe = db()->prepare("SELECT * FROM users WHERE id=?"); $stMe->execute([(int)$_SESSION['user_id']]); $me = $stMe->fetch() ?: $me;

$pageTitle = 'Account Settings';
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white">Account Settings</h1>

  <!-- Profile -->
  <div class="panel">
    <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-5">👤 Profile</h2>
    <form method="post" class="space-y-4">
      <?= csrf_field() ?><input type="hidden" name="section" value="profile">
      <div class="grid grid-cols-2 gap-4">
        <div class="field">
          <label class="label">Display name</label>
          <input type="text" name="display_name" required maxlength="60" class="input" value="<?= e($me['display_name']) ?>">
        </div>
        <div class="field">
          <label class="label">Email</label>
          <input type="email" name="email" required class="input" value="<?= e($me['email']) ?>">
        </div>
      </div>
      <div class="field">
        <label class="label">Bio</label>
        <textarea name="bio" maxlength="1000" rows="3" class="input resize-none" placeholder="Your food philosophy…"><?= e($me['bio'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Save profile</button>
    </form>
  </div>

  <!-- Avatar -->
  <div class="panel">
    <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-5">🖼️ Profile Picture</h2>
    <form method="post" enctype="multipart/form-data" class="space-y-4">
      <?= csrf_field() ?><input type="hidden" name="section" value="avatar">
      <div class="flex items-center gap-4">
        <?= avatar_html($me, 72) ?>
        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" class="input py-1.5 flex-1">
      </div>
      <div class="flex gap-3">
        <button type="submit" class="btn btn-primary">Upload new</button>
        <?php if ($me['avatar']): ?><button type="submit" name="remove_avatar" value="1" class="btn btn-ghost">Remove</button><?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Password -->
  <div class="panel">
    <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-5">🔒 Change Password</h2>
    <form method="post" class="space-y-4">
      <?= csrf_field() ?><input type="hidden" name="section" value="password">
      <div class="field"><label class="label">Current password</label><input type="password" name="current" required class="input"></div>
      <div class="grid grid-cols-2 gap-4">
        <div class="field"><label class="label">New password</label><input type="password" name="new" required minlength="8" class="input"></div>
        <div class="field"><label class="label">Confirm new</label><input type="password" name="new2" required minlength="8" class="input"></div>
      </div>
      <button type="submit" class="btn btn-primary">Change password</button>
    </form>
  </div>

  <!-- Notifications -->
  <div class="panel">
    <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-5">🔔 Email Notifications</h2>
    <form method="post" class="space-y-4">
      <?= csrf_field() ?><input type="hidden" name="section" value="notifications">
      <label class="flex items-center gap-3 cursor-pointer">
        <input type="checkbox" name="email_notify" value="1" class="rounded text-brand-600 border-slate-300" <?= ($me['email_notify'] ?? 0) ? 'checked' : '' ?>>
        <span class="text-sm text-slate-600 dark:text-slate-300">Email me about new recipes and buddy activity</span>
      </label>
      <button type="submit" class="btn btn-primary">Save</button>
    </form>
  </div>

  <!-- Delete account -->
  <div class="panel border border-red-200 dark:border-red-900">
    <h2 class="font-display text-xl font-semibold text-red-600 dark:text-red-400 mb-2">⚠️ Delete Account</h2>
    <p class="text-slate-400 text-sm mb-5">Permanently removes your account and all content. Cannot be undone.</p>
    <form method="post" onsubmit="return confirm('Really delete your account? This cannot be undone.')">
      <?= csrf_field() ?><input type="hidden" name="section" value="delete">
      <div class="field mb-4"><label class="label">Confirm with your password</label><input type="password" name="confirm" required class="input input-error"></div>
      <button type="submit" class="btn btn-danger">Delete my account forever</button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
