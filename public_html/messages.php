<?php
require_once __DIR__ . '/includes/bootstrap.php';
ensure_messages_table();
$me  = require_login();
$uid = (int)$me['id'];

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $to   = (int)($_POST['to']   ?? 0);
    $body = trim($_POST['body'] ?? '');
    if ($to && $body) {
        db()->prepare("INSERT INTO messages (sender_id,recipient_id,body,is_read,created_at) VALUES (?,?,?,0,NOW())")->execute([$uid,$to,$body]);
    }
    redirect('messages.php?with=' . $to);
}

// Active conversation
$with = (int)($_GET['with'] ?? 0);
$partner = null;
if ($with) {
    $st = db()->prepare("SELECT id,username,display_name,avatar FROM users WHERE id=? AND is_banned=0");
    $st->execute([$with]); $partner = $st->fetch();
    if ($partner) {
        db()->prepare("UPDATE messages SET is_read=1 WHERE sender_id=? AND recipient_id=?")->execute([$with,$uid]);
    }
}

// Conversations list
$convos = db()->query("SELECT u.id,u.username,u.display_name,u.avatar,(SELECT body FROM messages m WHERE (m.sender_id=u.id AND m.recipient_id=$uid) OR (m.sender_id=$uid AND m.recipient_id=u.id) ORDER BY m.created_at DESC LIMIT 1) AS last_msg,(SELECT created_at FROM messages m WHERE (m.sender_id=u.id AND m.recipient_id=$uid) OR (m.sender_id=$uid AND m.recipient_id=u.id) ORDER BY m.created_at DESC LIMIT 1) AS last_at,(SELECT COUNT(*) FROM messages m WHERE m.sender_id=u.id AND m.recipient_id=$uid AND m.is_read=0) AS unread FROM users u WHERE u.id IN (SELECT DISTINCT CASE WHEN sender_id=$uid THEN recipient_id ELSE sender_id END FROM messages WHERE sender_id=$uid OR recipient_id=$uid) ORDER BY last_at DESC")->fetchAll();

$thread = [];
if ($partner) {
    $st = db()->prepare("SELECT * FROM messages WHERE (sender_id=? AND recipient_id=?) OR (sender_id=? AND recipient_id=?) ORDER BY created_at");
    $st->execute([$uid,$with,$with,$uid]); $thread = $st->fetchAll();
}

$pageTitle = 'Messages';
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <h1 class="font-display text-3xl font-semibold text-slate-900 dark:text-white mb-6">Messages</h1>
  <div class="grid md:grid-cols-[280px_1fr] gap-5 h-[calc(100vh-220px)] min-h-[400px]">

    <!-- Conversation list -->
    <div class="panel p-0 overflow-y-auto">
      <?php if (!$convos): ?>
        <p class="text-center text-slate-400 text-sm p-6">No conversations yet.<br>Connect with buddies to start chatting!</p>
      <?php else: ?>
        <?php foreach ($convos as $c): ?>
          <a href="<?= e(url('messages.php?with=' . (int)$c['id'])) ?>"
             class="flex items-center gap-3 px-4 py-3 border-b border-slate-100 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors <?= $with === (int)$c['id'] ? 'bg-brand-50 dark:bg-brand-950/40' : '' ?>">
            <div class="relative flex-shrink-0">
              <?= avatar_html($c, 42) ?>
              <?php if ($c['unread'] > 0): ?><span class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center"><?= (int)$c['unread'] ?></span><?php endif; ?>
            </div>
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold text-slate-900 dark:text-white truncate"><?= e($c['display_name'] ?: $c['username']) ?></p>
              <p class="text-xs text-slate-400 truncate"><?= e(mb_strimwidth($c['last_msg'] ?? '', 0, 40, '…')) ?></p>
            </div>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Thread -->
    <div class="panel p-0 flex flex-col overflow-hidden">
      <?php if ($partner): ?>
        <div class="flex items-center gap-3 px-5 py-4 border-b border-slate-100 dark:border-slate-800">
          <?= avatar_html($partner, 38) ?>
          <a href="<?= e(url('profile.php?u=' . urlencode($partner['username']))) ?>" class="font-semibold text-slate-900 dark:text-white hover:text-brand-700 transition-colors"><?= e($partner['display_name'] ?: $partner['username']) ?></a>
        </div>
        <div class="flex-1 overflow-y-auto p-4 space-y-3" id="thread">
          <?php foreach ($thread as $msg): ?>
            <?php $mine = (int)$msg['sender_id'] === $uid; ?>
            <div class="flex <?= $mine ? 'justify-end' : 'justify-start' ?>">
              <div class="max-w-xs lg:max-w-sm <?= $mine ? 'bg-brand-700 text-white rounded-2xl rounded-br-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100 rounded-2xl rounded-bl-sm' ?> px-4 py-2.5 text-sm">
                <p><?= nl2br(e($msg['body'])) ?></p>
                <p class="text-[10px] mt-1 <?= $mine ? 'text-brand-200' : 'text-slate-400' ?>"><?= e(time_ago($msg['created_at'])) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <form method="post" class="px-4 py-3 border-t border-slate-100 dark:border-slate-800 flex gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="to" value="<?= (int)$partner['id'] ?>">
          <input type="text" name="body" placeholder="Type a message…" class="input flex-1 text-sm" required autocomplete="off">
          <button type="submit" class="btn btn-primary btn-sm">Send</button>
        </form>
        <script>document.getElementById('thread')?.scrollTo(0,9999);</script>
      <?php else: ?>
        <div class="flex items-center justify-center h-full text-slate-400">
          <div class="text-center"><p class="text-4xl mb-3">💬</p><p class="text-sm">Select a conversation</p></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
