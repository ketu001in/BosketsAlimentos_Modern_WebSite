<?php
/**
 * One-time installer — run once, then DELETE from server immediately.
 */
require_once __DIR__ . '/config.php';

error_reporting(E_ALL);
ini_set('display_errors', '1');

function pdo_raw(): PDO {
    return new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
}

$messages = []; $fatal = null; $installed = false;
try { $pdo = pdo_raw(); } catch (PDOException $ex) { $fatal = 'DB connection failed: '.$ex->getMessage(); }
$alreadyInstalled = !$fatal && (bool)$pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();

if (!$fatal && $_SERVER['REQUEST_METHOD']==='POST' && !$alreadyInstalled) {
    $adminUser  = trim($_POST['admin_user']  ?? 'admin');
    $adminEmail = trim($_POST['admin_email'] ?? '');
    $adminPass  = $_POST['admin_pass']  ?? '';
    $withDemo   = !empty($_POST['demo']);

    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $adminUser)) $fatal='Username: 3-30 chars, letters/numbers/underscores.';
    elseif (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) $fatal='Valid admin email required.';
    elseif (strlen($adminPass)<8) $fatal='Password must be 8+ characters.';

    if (!$fatal) {
        $pdo->exec('SET NAMES utf8mb4');
        $tables = [
            "CREATE TABLE IF NOT EXISTS users (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(30) NOT NULL UNIQUE, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, display_name VARCHAR(60) NOT NULL, bio TEXT NULL, avatar VARCHAR(255) NULL, is_admin TINYINT(1) NOT NULL DEFAULT 0, is_banned TINYINT(1) NOT NULL DEFAULT 0, email_notify TINYINT(1) NOT NULL DEFAULT 0, email_token VARCHAR(64) NULL, created_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS buddies (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, requester_id INT UNSIGNED NOT NULL, addressee_id INT UNSIGNED NOT NULL, status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending', created_at DATETIME NOT NULL, responded_at DATETIME NULL, UNIQUE KEY uq_pair(requester_id,addressee_id), KEY idx_addressee(addressee_id,status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS ingredients (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, created_by INT UNSIGNED NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS categories  (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, created_by INT UNSIGNED NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS cuisines    (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, created_by INT UNSIGNED NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS origins     (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, created_by INT UNSIGNED NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS recipes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, title VARCHAR(150) NOT NULL, slug VARCHAR(170) NOT NULL UNIQUE, image VARCHAR(255) NULL, story TEXT NULL, youtube_url VARCHAR(255) NULL, prep_time SMALLINT UNSIGNED NULL, cook_time SMALLINT UNSIGNED NULL, category_id INT UNSIGNED NULL, cuisine_id INT UNSIGNED NULL, origin_id INT UNSIGNED NULL, verdict TEXT NULL, status ENUM('pending','published','removed') NOT NULL DEFAULT 'published', is_featured TINYINT(1) NOT NULL DEFAULT 0, views INT UNSIGNED NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY idx_user(user_id), KEY idx_status(status,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS recipe_ingredients (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, recipe_id INT UNSIGNED NOT NULL, ingredient_id INT UNSIGNED NOT NULL, quantity VARCHAR(80) NULL, sort_order INT NOT NULL DEFAULT 0, KEY idx_recipe(recipe_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS recipe_steps (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, recipe_id INT UNSIGNED NOT NULL, step_no INT NOT NULL, instruction TEXT NOT NULL, media VARCHAR(255) NULL, media_type ENUM('image','video') NULL, KEY idx_recipe(recipe_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS wall_posts (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, body TEXT NULL, image VARCHAR(255) NULL, shared_recipe_id INT UNSIGNED NULL, status ENUM('visible','removed') NOT NULL DEFAULT 'visible', created_at DATETIME NOT NULL, KEY idx_user(user_id,status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS forum_categories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, description VARCHAR(200) NULL, created_by INT UNSIGNED NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS forum_topics (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, category_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, title VARCHAR(180) NOT NULL, body TEXT NOT NULL, views INT UNSIGNED NOT NULL DEFAULT 0, status ENUM('visible','removed') NOT NULL DEFAULT 'visible', created_at DATETIME NOT NULL, KEY idx_cat(category_id,status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS comments (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, target_type ENUM('recipe','wall','topic') NOT NULL, target_id INT UNSIGNED NOT NULL, body TEXT NOT NULL, status ENUM('visible','removed') NOT NULL DEFAULT 'visible', created_at DATETIME NOT NULL, KEY idx_target(target_type,target_id,status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS reactions (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, target_type ENUM('recipe','wall','topic') NOT NULL, target_id INT UNSIGNED NOT NULL, reaction ENUM('like','love','yum','wow') NOT NULL, created_at DATETIME NOT NULL, UNIQUE KEY uq_user_target(user_id,target_type,target_id), KEY idx_target(target_type,target_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS notifications (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, actor_id INT UNSIGNED NULL, type VARCHAR(30) NOT NULL, target_type VARCHAR(20) NULL, target_id INT UNSIGNED NULL, message VARCHAR(255) NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY idx_user_read(user_id,is_read)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS messages (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, sender_id INT UNSIGNED NOT NULL, recipient_id INT UNSIGNED NOT NULL, body TEXT NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY idx_pair(sender_id,recipient_id,id), KEY idx_inbox(recipient_id,is_read)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS password_resets (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at DATETIME NOT NULL, KEY idx_token(token_hash)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS contact_messages (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, name VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL, subject VARCHAR(150) NOT NULL, message TEXT NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY idx_read(is_read)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS oauth_accounts (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, provider VARCHAR(20) NOT NULL, provider_uid VARCHAR(190) NOT NULL, email VARCHAR(190) NULL, created_at DATETIME NOT NULL, UNIQUE KEY uq_provider(provider,provider_uid), KEY idx_user(user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS announcements (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(200) NOT NULL, body TEXT NOT NULL, created_by INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL, is_deleted TINYINT(1) NOT NULL DEFAULT 0, KEY idx_active(is_deleted,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS announcement_reads (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, announcement_id INT UNSIGNED NOT NULL, is_dismissed TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, UNIQUE KEY uq_user_ann(user_id,announcement_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS gallery (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, image VARCHAR(255) NOT NULL, caption VARCHAR(200) NULL, sort_order INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, created_by INT UNSIGNED NOT NULL, KEY idx_sort(sort_order,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS star_recipe (id TINYINT UNSIGNED NOT NULL DEFAULT 1, recipe_id INT UNSIGNED NULL, label VARCHAR(60) NOT NULL DEFAULT 'Star Recipe', mode ENUM('auto','manual') NOT NULL DEFAULT 'auto', updated_at DATETIME NULL, updated_by INT UNSIGNED NULL, PRIMARY KEY(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
        foreach ($tables as $sql) $pdo->exec($sql);
        $messages[] = '✅ '.count($tables).' tables created.';

        // Upload folders
        foreach (['uploads','uploads/recipes','uploads/avatars','uploads/steps','uploads/gallery'] as $d) {
            $path = __DIR__.'/'.$d;
            if (!is_dir($path)) mkdir($path,0755,true);
            if (!file_exists($path.'/index.html')) file_put_contents($path.'/index.html','');
        }
        $messages[] = '✅ Upload folders created.';

        // Admin account
        $pdo->prepare("INSERT INTO users (username,email,password_hash,display_name,bio,is_admin,email_token,created_at) VALUES (?,?,?,?,?,1,?,NOW())")
            ->execute([$adminUser,$adminEmail,password_hash($adminPass,PASSWORD_DEFAULT),'Site Admin','Keeper of the kitchen. 🌿',bin2hex(random_bytes(32))]);
        $adminId = (int)$pdo->lastInsertId();
        $messages[] = '✅ Admin account "'.$adminUser.'" created.';

        // Star recipe default row
        $pdo->exec("INSERT IGNORE INTO star_recipe (id) VALUES (1)");

        // Seed master lists
        $seed = fn($table,$items) => array_map(fn($n) => $pdo->prepare("INSERT IGNORE INTO `$table` (name) VALUES (?)")->execute([$n]), $items);
        $seed('categories',['Breakfast','Main Course','Snack','Dessert','Starter','Beverage','Soup','Salad','Street Food','Hi-Tea','Baking','Rice','Bread','Sandwich','Pizza']);
        $seed('cuisines',['Indian','Mexican','Italian','Japanese','Korean','Thai','Mediterranean','Indo-Mexican','Indo-Italian','Indo-Japanese','Indo-Korean','Global Fusion','Gujarati','South Indian','Mughlai','Rajasthani','Punjabi']);
        $seed('origins',['India','Mexico','Italy','Japan','Korea','Thailand','Middle East','Gujarat','South India','Punjab','Mumbai Street Food','Home Kitchen Experiment']);
        $seed('forum_categories',['Fusion Experiments','Recipe Help & Substitutions','Kitchen Gear & Techniques','Veg Lifestyle & Nutrition','Food Stories & Memories']);
        $messages[] = '✅ Master lists seeded.';

        $installed = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Install · Bosket's Alimentos</title>
<style>body{font-family:system-ui,sans-serif;background:#f0faf5;color:#1a2e1f;margin:0;padding:40px 20px}.box{max-width:560px;margin:0 auto;background:#fff;border-radius:20px;padding:36px;box-shadow:0 8px 40px rgba(20,61,40,.12)}.ok{background:#e6f2ec;color:#1f6e43;padding:12px 16px;border-radius:10px;margin:8px 0}.err{background:#fdecea;color:#c0392b;padding:12px 16px;border-radius:10px;margin:8px 0}.warn{background:#fef3cd;color:#856404;padding:14px 16px;border-radius:10px;margin-top:16px;font-weight:600}label{display:block;font-weight:600;margin-top:16px;font-size:14px}input{width:100%;padding:11px;border:1.5px solid #e2e8e1;border-radius:10px;margin-top:6px;box-sizing:border-box;font-size:15px}.btn{display:inline-block;background:#1f6e43;color:#fff;border:0;border-radius:999px;padding:13px 34px;font-size:16px;font-weight:600;cursor:pointer;margin-top:22px;width:100%}h1{color:#143d28;margin:0 0 4px}p.sub{color:#5b6b62;font-size:14px;margin:0 0 24px}</style>
</head>
<body>
<div class="box">
  <h1>🌿 Bosket's Alimentos</h1>
  <p class="sub">Modern Edition — One-time installer</p>

  <?php if ($fatal): ?>
    <div class="err"><?= htmlspecialchars($fatal) ?></div>
  <?php elseif ($installed): ?>
    <?php foreach ($messages as $m): ?><div class="ok"><?= htmlspecialchars($m) ?></div><?php endforeach; ?>
    <div class="warn">🚨 DELETE install.php from hPanel File Manager NOW — anyone who opens it could reinstall your site.</div>
    <div style="text-align:center;margin-top:24px"><a href="index.php" style="background:#1f6e43;color:#fff;text-decoration:none;padding:13px 34px;border-radius:999px;font-weight:600;font-size:16px">Open your website →</a></div>
  <?php elseif ($alreadyInstalled): ?>
    <div class="ok">✅ Already installed — you're good to go.</div>
    <div class="warn">🚨 Please delete install.php from the server now.</div>
    <div style="text-align:center;margin-top:24px"><a href="index.php" style="background:#1f6e43;color:#fff;text-decoration:none;padding:13px 34px;border-radius:999px;font-weight:600">Open website →</a></div>
  <?php else: ?>
    <div class="ok">✅ Database connection works (<?= htmlspecialchars(DB_NAME) ?>).</div>
    <form method="post">
      <label>Admin username<input type="text" name="admin_user" required pattern="[a-zA-Z0-9_]{3,30}" value="admin"></label>
      <label>Admin email<input type="email" name="admin_email" required placeholder="you@yourdomain.com"></label>
      <label>Admin password (min 8 chars)<input type="password" name="admin_pass" required minlength="8"></label>
      <button class="btn" type="submit">🚀 Install Bosket's Alimentos</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
