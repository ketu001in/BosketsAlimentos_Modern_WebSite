<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) redirect('index.php');
$sent = false; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Valid email required.'; }
    else {
        $st = db()->prepare("SELECT id,email,username FROM users WHERE email=? AND is_banned=0"); $st->execute([$email]); $user = $st->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $hash  = hash('sha256', $token);
            db()->exec("CREATE TABLE IF NOT EXISTS password_resets (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at DATETIME NOT NULL, KEY idx_token(token_hash)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            db()->prepare("INSERT INTO password_resets (user_id,token_hash,expires_at,created_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR),NOW())")->execute([$user['id'],$hash]);
            $link = url('reset-password.php?token=' . urlencode($token));
            send_mail($user['email'], 'Reset your ' . SITE_NAME . ' password',
                "Hi {$user['username']},\n\nClick the link below to reset your password (valid for 1 hour):\n\n$link\n\nIf you did not request this, ignore this email.\n\n— " . SITE_NAME);
        }
        $sent = true; // always show success to prevent email enumeration
    }
}
$pageTitle = 'Reset Password';
include __DIR__ . '/includes/header.php';
?>
<div class="min-h-[70vh] flex items-center justify-center px-4 py-12">
  <div class="w-full max-w-sm">
    <div class="text-center mb-8">
      <h1 class="font-display text-2xl font-semibold text-slate-900 dark:text-white">Forgot password?</h1>
      <p class="text-slate-400 text-sm mt-2">We'll email you a reset link.</p>
    </div>
    <div class="panel">
      <?php if ($sent): ?>
        <div class="text-center py-4">
          <p class="text-3xl mb-3">📧</p>
          <p class="font-semibold text-slate-900 dark:text-white mb-2">Check your inbox</p>
          <p class="text-slate-400 text-sm">If an account exists for that email, a reset link has been sent.</p>
        </div>
      <?php else: ?>
        <?php foreach ($errors as $e): ?><div class="flash flash-error"><?= e($e) ?></div><?php endforeach; ?>
        <form method="post" class="space-y-4">
          <?= csrf_field() ?>
          <div class="field"><label class="label">Email address</label><input type="email" name="email" required class="input" placeholder="you@example.com" autocomplete="email"></div>
          <button type="submit" class="btn btn-primary w-full">Send reset link</button>
        </form>
      <?php endif; ?>
    </div>
    <p class="text-center text-sm text-slate-400 mt-5"><a href="<?= e(url('login.php')) ?>" class="text-brand-600 hover:underline">Back to sign in</a></p>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
