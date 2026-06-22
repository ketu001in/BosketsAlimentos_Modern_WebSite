<?php
/** Shared helpers — DB migrations, uploads, taxonomy, email, misc. */

// ── DB Migrations (idempotent ensure_* pattern) ───────────────────────────

function ensure_messages_table(): void {
    static $done = false; if ($done) return; $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS messages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        sender_id INT UNSIGNED NOT NULL, recipient_id INT UNSIGNED NOT NULL,
        body TEXT NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        KEY idx_pair(sender_id,recipient_id,id), KEY idx_inbox(recipient_id,is_read)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensure_notifications_table(): void {
    static $done = false; if ($done) return; $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL, actor_id INT UNSIGNED NULL,
        type VARCHAR(30) NOT NULL, target_type VARCHAR(20) NULL, target_id INT UNSIGNED NULL,
        message VARCHAR(255) NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL, KEY idx_user_read(user_id,is_read)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensure_recipe_pending_status(): void {
    static $done = false; if ($done) return; $done = true;
    $col = db()->query("SHOW COLUMNS FROM recipes LIKE 'status'")->fetch();
    if ($col && strpos($col['Type'], 'pending') === false)
        db()->exec("ALTER TABLE recipes MODIFY COLUMN status ENUM('pending','published','removed') NOT NULL DEFAULT 'published'");
}

function ensure_recipe_time_columns(): void {
    static $done = false; if ($done) return; $done = true;
    if (!db()->query("SHOW COLUMNS FROM recipes LIKE 'prep_time'")->fetch())
        db()->exec("ALTER TABLE recipes ADD COLUMN prep_time SMALLINT UNSIGNED NULL AFTER youtube_url");
    if (!db()->query("SHOW COLUMNS FROM recipes LIKE 'cook_time'")->fetch())
        db()->exec("ALTER TABLE recipes ADD COLUMN cook_time SMALLINT UNSIGNED NULL AFTER prep_time");
}

function ensure_email_notify_columns(): void {
    static $done = false; if ($done) return; $done = true;
    if (!db()->query("SHOW COLUMNS FROM users LIKE 'email_notify'")->fetch())
        db()->exec("ALTER TABLE users ADD COLUMN email_notify TINYINT(1) NOT NULL DEFAULT 0 AFTER is_banned");
    if (!db()->query("SHOW COLUMNS FROM users LIKE 'email_token'")->fetch())
        db()->exec("ALTER TABLE users ADD COLUMN email_token VARCHAR(64) NULL AFTER email_notify");
}

function ensure_gallery_table(): void {
    static $done = false; if ($done) return; $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS gallery (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        image VARCHAR(255) NOT NULL, caption VARCHAR(200) NULL,
        sort_order INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, created_by INT UNSIGNED NOT NULL,
        KEY idx_sort(sort_order,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensure_announcements_tables(): void {
    static $done = false; if ($done) return; $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS announcements (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL, body TEXT NOT NULL,
        created_by INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL, is_deleted TINYINT(1) NOT NULL DEFAULT 0,
        KEY idx_active(is_deleted,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS announcement_reads (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL, announcement_id INT UNSIGNED NOT NULL,
        is_dismissed TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL,
        UNIQUE KEY uq_user_ann(user_id,announcement_id), KEY idx_user(user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensure_star_recipe_table(): void {
    static $done = false; if ($done) return; $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS star_recipe (
        id TINYINT UNSIGNED NOT NULL DEFAULT 1,
        recipe_id INT UNSIGNED NULL, label VARCHAR(60) NOT NULL DEFAULT 'Star Recipe',
        mode ENUM('auto','manual') NOT NULL DEFAULT 'auto',
        updated_at DATETIME NULL, updated_by INT UNSIGNED NULL, PRIMARY KEY(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("INSERT IGNORE INTO star_recipe (id) VALUES (1)");
}

// ── Counts / notifications ────────────────────────────────────────────────

function unread_count(int $uid): int {
    try {
        $st = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
        $st->execute([$uid]); return (int)$st->fetchColumn();
    } catch (Throwable $e) { return 0; }
}

function unread_messages_count(int $uid): int {
    try {
        ensure_messages_table();
        $st = db()->prepare("SELECT COUNT(*) FROM messages WHERE recipient_id=? AND is_read=0");
        $st->execute([$uid]); return (int)$st->fetchColumn();
    } catch (Throwable $e) { return 0; }
}

function unread_announcements_count(int $uid): int {
    try {
        ensure_announcements_tables();
        $st = db()->prepare("SELECT COUNT(*) FROM announcements a WHERE a.is_deleted=0 AND NOT EXISTS (SELECT 1 FROM announcement_reads r WHERE r.announcement_id=a.id AND r.user_id=?)");
        $st->execute([$uid]); return (int)$st->fetchColumn();
    } catch (Throwable $e) { return 0; }
}

function push_notification(int $userId, ?int $actorId, string $type, ?string $targetType, ?int $targetId, string $message): void {
    try {
        ensure_notifications_table();
        db()->prepare("INSERT INTO notifications (user_id,actor_id,type,target_type,target_id,message,created_at) VALUES (?,?,?,?,?,?,NOW())")
            ->execute([$userId, $actorId, $type, $targetType, $targetId, $message]);
    } catch (Throwable $e) {}
}

// ── Comments ──────────────────────────────────────────────────────────────

function comments_for(string $type, int $id): array {
    $st = db()->prepare("SELECT c.*,u.username,u.display_name,u.avatar FROM comments c JOIN users u ON u.id=c.user_id WHERE c.target_type=? AND c.target_id=? AND c.status='visible' ORDER BY c.created_at");
    $st->execute([$type, $id]);
    return $st->fetchAll();
}

// ── Upload helpers ────────────────────────────────────────────────────────

function handle_upload(string $field, string $type, string $subdir): ?array {
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload error: ' . $f['error']);
    $mime = mime_content_type($f['tmp_name']);
    $isVideo = str_starts_with($mime, 'video/');
    $limit   = $isVideo ? MAX_VIDEO_BYTES : MAX_IMAGE_BYTES;
    if ($f['size'] > $limit) throw new RuntimeException(($isVideo ? 'Video' : 'Image') . ' exceeds size limit.');
    $allowed = $isVideo
        ? ['video/mp4','video/webm','video/quicktime']
        : ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($mime, $allowed)) throw new RuntimeException('File type not allowed: ' . $mime);
    $ext  = pathinfo($f['name'], PATHINFO_EXTENSION) ?: ($isVideo ? 'mp4' : 'jpg');
    $name = bin2hex(random_bytes(8)) . '.' . strtolower($ext);
    $dir  = UPLOAD_DIR . '/' . $subdir . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    move_uploaded_file($f['tmp_name'], $dir . $name);
    return ['file' => 'uploads/' . $subdir . '/' . $name, 'type' => $isVideo ? 'video' : 'image'];
}

function delete_upload(?string $path): void {
    if (!$path) return;
    $abs = dirname(__DIR__) . '/' . ltrim($path, '/');
    if (file_exists($abs) && str_contains($abs, '/uploads/')) @unlink($abs);
}

// ── Taxonomy ──────────────────────────────────────────────────────────────

function find_or_create(string $table, string $name, int $uid): ?int {
    $name = mb_substr(trim($name), 0, 100);
    if ($name === '') return null;
    $st = db()->prepare("SELECT id FROM `$table` WHERE name=?");
    $st->execute([$name]);
    if ($id = $st->fetchColumn()) return (int)$id;
    db()->prepare("INSERT INTO `$table` (name,created_by) VALUES (?,?)")->execute([$name, $uid]);
    return (int)db()->lastInsertId();
}

// ── Slug / YouTube ────────────────────────────────────────────────────────

function slugify(string $text): string {
    return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $text), '-'));
}

function youtube_id(string $url): string {
    preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m);
    return $m[1] ?? '';
}

function youtube_embed_html(?string $url, string $title): string {
    if (!$url) return '';
    $id = youtube_id($url);
    if (!$id) return '';
    return '<div class="aspect-video rounded-2xl overflow-hidden mb-6">'
         . '<iframe src="https://www.youtube.com/embed/' . htmlspecialchars($id) . '" title="' . htmlspecialchars($title) . '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen class="w-full h-full"></iframe>'
         . '</div>';
}

function mins_to_iso8601(int $mins): string {
    if ($mins <= 0) return 'PT0M';
    $h = intdiv($mins, 60); $m = $mins % 60;
    return 'PT' . ($h ? $h . 'H' : '') . ($m ? $m . 'M' : '');
}

// ── Email ─────────────────────────────────────────────────────────────────

function send_mail(string $to, string $subject, string $body): void {
    $from = (defined('MAIL_FROM') && MAIL_FROM) ? MAIL_FROM : 'noreply@bosketsalimentos.com';
    $headers = implode("\r\n", ['From: ' . SITE_NAME . ' <' . $from . '>', 'Reply-To: ' . $from, 'X-Mailer: PHP/' . PHP_VERSION]);
    @mail($to, $subject, $body, $headers);
}

function send_recipe_notification_emails(int $recipeId, int $authorId): void {
    ensure_email_notify_columns();
    $st = db()->prepare("SELECT r.title,r.image,r.story FROM recipes r WHERE r.id=?");
    $st->execute([$recipeId]); $recipe = $st->fetch(); if (!$recipe) return;
    $adminSt = db()->prepare("SELECT is_admin FROM users WHERE id=?");
    $adminSt->execute([$authorId]); $isAdmin = (bool)$adminSt->fetchColumn();
    if ($isAdmin) {
        $rows = db()->query("SELECT id,email,display_name,email_token FROM users WHERE email_notify=1 AND email_token IS NOT NULL AND id!=$authorId")->fetchAll();
    } else {
        $st = db()->prepare("SELECT u.id,u.email,u.display_name,u.email_token FROM users u JOIN buddies b ON (b.requester_id=u.id AND b.addressee_id=?) OR (b.addressee_id=u.id AND b.requester_id=?) WHERE b.status='accepted' AND u.email_notify=1 AND u.email_token IS NOT NULL");
        $st->execute([$authorId,$authorId]); $rows = $st->fetchAll();
    }
    if (!$rows) return;
    $recipeUrl = base_url() . '/recipe.php?id=' . $recipeId;
    $siteName  = SITE_NAME;
    $from      = (defined('MAIL_FROM') && MAIL_FROM) ? MAIL_FROM : 'noreply@bosketsalimentos.com';
    $subject   = ($isAdmin ? 'New recipe on ' . $siteName : 'Your buddy posted a recipe') . ': ' . $recipe['title'];
    foreach ($rows as $u) {
        $unsubUrl = base_url() . '/unsubscribe.php?token=' . urlencode($u['email_token']);
        $name = htmlspecialchars($u['display_name'] ?: 'there');
        $imgHtml = $recipe['image'] ? '<img src="' . base_url() . '/' . ltrim($recipe['image'],'/') . '" style="width:100%;height:200px;object-fit:cover;display:block">' : '';
        $body = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f0f4f2;padding:20px">'
              . '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:14px;overflow:hidden">'
              . '<div style="background:#1f6e43;padding:22px 28px"><span style="color:#fff;font-size:18px;font-weight:700">' . htmlspecialchars($siteName) . '</span></div>'
              . $imgHtml
              . '<div style="padding:22px 28px"><p style="color:#333;margin:0 0 12px">Hi ' . $name . ',</p>'
              . '<p style="color:#333">' . ($isAdmin ? 'A new recipe is live:' : 'Your buddy posted:') . '</p>'
              . '<h2 style="color:#1f6e43;margin:8px 0 16px">' . htmlspecialchars($recipe['title']) . '</h2>'
              . '<a href="' . htmlspecialchars($recipeUrl) . '" style="display:inline-block;background:#3fa796;color:#fff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:700">View Recipe →</a>'
              . '</div><div style="padding:12px 28px;background:#f8f8f8;font-size:12px;color:#999">'
              . 'You subscribed to notifications. <a href="' . htmlspecialchars($unsubUrl) . '" style="color:#3fa796">Unsubscribe</a>'
              . '</div></div></body></html>';
        $hdrs = implode("\r\n", ['MIME-Version: 1.0','Content-Type: text/html; charset=UTF-8','From: ' . $siteName . ' <' . $from . '>']);
        @mail($u['email'], $subject, $body, $hdrs);
    }
}
