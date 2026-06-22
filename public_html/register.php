<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) redirect('index.php');

$errors = [];
$old    = ['username' => '', 'email' => '', 'display_name' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['username']     = trim($_POST['username']     ?? '');
    $old['email']        = trim($_POST['email']        ?? '');
    $old['display_name'] = trim($_POST['display_name'] ?? '');
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';
    $emailNotify = !empty($_POST['email_notify']) ? 1 : 0;

    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $old['username']))      $errors[] = 'Username: 3–30 chars, letters/numbers/underscores only.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))              $errors[] = 'Please enter a valid email.';
    if ($old['display_name'] === '' || mb_strlen($old['display_name']) > 60) $errors[] = 'Display name required (max 60 chars).';
    if (strlen($password) < 8)                                          $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $password2)                                       $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $st = db()->prepare('SELECT username,email FROM users WHERE username=? OR email=?');
        $st->execute([$old['username'], $old['email']]);
        foreach ($st as $row) {
            if (strcasecmp($row['username'], $old['username']) === 0) $errors[] = 'That username is taken.';
            if (strcasecmp($row['email'],    $old['email'])    === 0) $errors[] = 'An account with that email already exists.';
        }
    }

    if (!$errors) {
        $avatar = null;
        try {
            if (!empty($_FILES['avatar']['name'])) {
                $type = $_FILES['avatar']['type'];
                $size = $_FILES['avatar']['size'];
                if ($size > MAX_IMAGE_BYTES) throw new RuntimeException('Avatar must be under 5 MB.');
                if (!in_array($type, ['image/jpeg','image/png','image/webp','image/gif'])) throw new RuntimeException('Invalid image type.');
                $ext  = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$type];
                $file = 'uploads/avatars/' . bin2hex(random_bytes(8)) . '.' . $ext;
                move_uploaded_file($_FILES['avatar']['tmp_name'], __DIR__ . '/' . $file);
                $avatar = $file;
            }
        } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }
    }

    if (!$errors) {
        $emailToken = bin2hex(random_bytes(32));
        db()->prepare(
            'INSERT INTO users (username,email,password_hash,display_name,avatar,email_notify,email_token,created_at) VALUES (?,?,?,?,?,?,?,NOW())'
        )->execute([$old['username'], $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['display_name'], $avatar, $emailNotify, $emailToken]);
        $_SESSION['user_id'] = (int)db()->lastInsertId();
        session_regenerate_id(true);
        flash('success', 'Welcome to ' . SITE_NAME . ', ' . $old['display_name'] . '! 🌿');
        redirect('profile.php?u=' . urlencode($old['username']));
    }
}

$pageTitle = 'Join Free';
include __DIR__ . '/includes/header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center px-4 py-12">
  <div class="w-full max-w-md">
    <div class="text-center mb-8">
      <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white">Create your account</h1>
      <p class="text-slate-400 text-sm mt-2">Join the <?= e(SITE_NAME) ?> community</p>
    </div>

    <div class="panel">
      <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post" enctype="multipart/form-data" class="space-y-4">
        <?= csrf_field() ?>

        <div class="grid grid-cols-2 gap-4">
          <div class="field">
            <label class="label" for="username">Username <span class="text-red-500">*</span></label>
            <input type="text" id="username" name="username" required maxlength="30" autocomplete="username"
                   class="input" placeholder="spice_wizard" value="<?= e($old['username']) ?>">
          </div>
          <div class="field">
            <label class="label" for="display_name">Display name <span class="text-red-500">*</span></label>
            <input type="text" id="display_name" name="display_name" required maxlength="60"
                   class="input" placeholder="Your name" value="<?= e($old['display_name']) ?>">
          </div>
        </div>

        <div class="field">
          <label class="label" for="email">Email <span class="text-red-500">*</span></label>
          <input type="email" id="email" name="email" required autocomplete="email"
                 class="input" placeholder="you@example.com" value="<?= e($old['email']) ?>">
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div class="field">
            <label class="label" for="password">Password <span class="text-red-500">*</span></label>
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                   class="input" placeholder="Min 8 chars">
          </div>
          <div class="field">
            <label class="label" for="password2">Confirm password <span class="text-red-500">*</span></label>
            <input type="password" id="password2" name="password2" required minlength="8" autocomplete="new-password"
                   class="input" placeholder="Repeat password">
          </div>
        </div>

        <div class="field">
          <label class="label" for="avatar">Profile picture <span class="text-xs font-normal text-slate-400">Optional · max 5 MB</span></label>
          <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" class="input py-1.5">
        </div>

        <label class="flex items-start gap-3 cursor-pointer">
          <input type="checkbox" name="email_notify" value="1" class="mt-0.5 rounded text-brand-600 border-slate-300" <?= !empty($_POST['email_notify']) ? 'checked' : '' ?>>
          <span class="text-sm text-slate-500 dark:text-slate-400">
            Email me when new recipes are posted or my buddies share something 🍽️ <span class="text-xs">(unsubscribe anytime)</span>
          </span>
        </label>

        <button type="submit" class="btn btn-primary w-full mt-2">🌿 Create account</button>
      </form>
    </div>

    <p class="text-center text-sm text-slate-500 dark:text-slate-400 mt-6">
      Already a member? <a href="<?= e(url('login.php')) ?>" class="font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 transition-colors">Sign in</a>
    </p>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
