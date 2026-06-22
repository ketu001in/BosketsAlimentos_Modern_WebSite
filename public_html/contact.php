<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me     = current_user();
$sent   = false;
$errors = [];
$old    = ['name' => $me ? ($me['display_name'] ?: $me['username']) : '', 'email' => $me['email'] ?? '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (trim($_POST['website'] ?? '') !== '') { $sent = true; } else {
        foreach (['name','email','subject','message'] as $f) $old[$f] = trim($_POST[$f] ?? '');
        if ($old['name'] === '' || mb_strlen($old['name']) > 80)       $errors[] = 'Name required (max 80 chars).';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))          $errors[] = 'Valid email required.';
        if ($old['subject'] === '' || mb_strlen($old['subject']) > 150) $errors[] = 'Subject required (max 150 chars).';
        if ($old['message'] === '' || mb_strlen($old['message']) > 5000)$errors[] = 'Message required (max 5000 chars).';
        $now = time();
        $_SESSION['contact_times'] = array_filter($_SESSION['contact_times'] ?? [], fn($t) => $t > $now - 900);
        if (count($_SESSION['contact_times']) >= 3) $errors[] = 'Please wait a few minutes before sending another message.';
        if (!$errors) {
            $_SESSION['contact_times'][] = $now;
            try {
                db()->exec("CREATE TABLE IF NOT EXISTS contact_messages (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, name VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL, subject VARCHAR(150) NOT NULL, message TEXT NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY idx_read(is_read)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                db()->prepare("INSERT INTO contact_messages (user_id,name,email,subject,message,created_at) VALUES (?,?,?,?,?,NOW())")->execute([$me['id'] ?? null, $old['name'], $old['email'], $old['subject'], $old['message']]);
            } catch (Throwable $e) {}
            $sent = true;
        }
    }
}

$pageTitle = 'Contact Us';
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
  <div class="text-center mb-10">
    <h1 class="font-display text-4xl font-semibold text-slate-900 dark:text-white mb-3">Contact us</h1>
    <p class="text-slate-400 max-w-md mx-auto">A question, an idea, a partnership, or something on the site that doesn't taste right — write to us. We read everything.</p>
  </div>

  <?php if ($sent): ?>
    <div class="panel text-center py-12">
      <div class="text-5xl mb-4">💌</div>
      <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-2">Message received — thank you!</h2>
      <p class="text-slate-400 text-sm mb-6">We'll get back to you at the email you provided, usually within a couple of days.</p>
      <a href="<?= e(url('index.php')) ?>" class="btn btn-primary">Back to homepage</a>
    </div>
  <?php else: ?>
    <div class="panel">
      <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= e($err) ?></div>
      <?php endforeach; ?>
      <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="grid grid-cols-2 gap-4">
          <div class="field">
            <label class="label" for="name">Your name</label>
            <input type="text" id="name" name="name" required maxlength="80" class="input" value="<?= e($old['name']) ?>">
          </div>
          <div class="field">
            <label class="label" for="email">Email</label>
            <input type="email" id="email" name="email" required class="input" value="<?= e($old['email']) ?>">
          </div>
        </div>
        <div class="field">
          <label class="label" for="subject">Subject</label>
          <input type="text" id="subject" name="subject" required maxlength="150" class="input"
                 placeholder="e.g. Feedback on the recipe page" value="<?= e($old['subject']) ?>">
        </div>
        <div class="field">
          <label class="label" for="message">Message</label>
          <textarea id="message" name="message" required rows="6" maxlength="5000" class="input resize-none"
                    placeholder="Tell us what's on your mind…"><?= e($old['message']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary w-full">Send message</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
