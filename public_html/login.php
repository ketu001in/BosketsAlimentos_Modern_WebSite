<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) redirect('index.php');

$errors = [];
$old    = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($password === '') $errors[] = 'Password is required.';

    if (!$errors) {
        $st = db()->prepare('SELECT * FROM users WHERE email=? AND is_banned=0');
        $st->execute([$email]);
        $user = $st->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            session_regenerate_id(true);
            $after = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            flash('success', 'Welcome back, ' . ($user['display_name'] ?: $user['username']) . '! 🌿');
            redirect($after ?: 'index.php');
        }
        $errors[] = 'Incorrect email or password.';
        $old['email'] = $email;
    }
}

$pageTitle = 'Sign In';
include __DIR__ . '/includes/header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center px-4 py-12">
  <div class="w-full max-w-sm">
    <!-- Logo -->
    <div class="text-center mb-8">
      <svg class="mx-auto mb-4" viewBox="0 0 100 100" width="56" height="56">
        <circle cx="50" cy="50" r="46.5" fill="none" stroke="#1f6e43" stroke-width="2.6"/>
        <text x="37.5" y="61.5" font-family="'Playfair Display',Georgia,serif" font-size="34" fill="#1f6e43" text-anchor="middle">B</text>
        <text x="61.5" y="61.5" font-family="'Playfair Display',Georgia,serif" font-size="34" fill="#0d2a1f" text-anchor="middle">A</text>
        <path d="M50 67.5 C47 71 47 75 50 78.5 C53 75 53 71 50 67.5 Z" fill="#3fa796"/>
      </svg>
      <h1 class="font-display text-2xl font-semibold text-slate-900 dark:text-white">Welcome back</h1>
      <p class="text-slate-400 text-sm mt-1">Sign in to your <?= e(SITE_NAME) ?> account</p>
    </div>

    <div class="panel">
      <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div class="field">
          <label class="label" for="email">Email address</label>
          <input type="email" id="email" name="email" required autocomplete="email"
                 class="input <?= $errors ? 'input-error' : '' ?>"
                 placeholder="you@example.com" value="<?= e($old['email']) ?>">
        </div>
        <div class="field">
          <div class="flex items-center justify-between mb-1.5">
            <label class="label mb-0" for="password">Password</label>
            <a href="<?= e(url('forgot-password.php')) ?>" class="text-xs text-brand-600 hover:text-brand-700 dark:text-brand-400 transition-colors">Forgot password?</a>
          </div>
          <input type="password" id="password" name="password" required autocomplete="current-password"
                 class="input" placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary w-full mt-2">Sign in</button>
      </form>
    </div>

    <p class="text-center text-sm text-slate-500 dark:text-slate-400 mt-6">
      Don't have an account?
      <a href="<?= e(url('register.php')) ?>" class="font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 transition-colors">Join free</a>
    </p>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
