<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) redirect('index.php');
$token  = trim($_GET['token'] ?? '');
$errors = []; $done = false;
$hash   = hash('sha256', $token);
$st = db()->prepare("SELECT pr.*,u.username FROM password_resets pr JOIN users u ON u.id=pr.user_id WHERE pr.token_hash=? AND pr.used_at IS NULL AND pr.expires_at > NOW()");
$st->execute([$hash]); $reset = $st->fetch();
if (!$token || !$reset) { flash('error','Invalid or expired reset link.'); redirect('forgot-password.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = $_POST['password'] ?? ''; $new2 = $_POST['password2'] ?? '';
    if (strlen($new) < 8) $errors[] = 'Password must be 8+ characters.';
    elseif ($new !== $new2) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),(int)$reset['user_id']]);
        db()->prepare("UPDATE password_resets SET used_at=NOW() WHERE token_hash=?")->execute([$hash]);
        flash('success','Password changed. Please sign in.'); redirect('login.php');
    }
}
$pageTitle = 'Set New Password';
include __DIR__ . '/includes/header.php';
?>
<div class="min-h-[70vh] flex items-center justify-center px-4 py-12">
  <div class="w-full max-w-sm">
    <div class="text-center mb-8">
      <h1 class="font-display text-2xl font-semibold text-slate-900 dark:text-white">Set new password</h1>
      <p class="text-slate-400 text-sm mt-2">For account <strong class="text-slate-700 dark:text-slate-200">@<?= e($reset['username']) ?></strong></p>
    </div>
    <div class="panel">
      <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
      <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div class="field"><label class="label">New password</label><input type="password" name="password" required minlength="8" class="input" placeholder="Min 8 characters"></div>
        <div class="field"><label class="label">Confirm password</label><input type="password" name="password2" required minlength="8" class="input"></div>
        <button type="submit" class="btn btn-primary w-full">Set password</button>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
