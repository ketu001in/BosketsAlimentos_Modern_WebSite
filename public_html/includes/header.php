<?php
$me      = current_user();
$pageTitle = $pageTitle ?? SITE_NAME;
$pageDesc  = $pageDesc  ?? SITE_NAME . ' — ' . SITE_TAGLINE . '. 100% vegetarian fusion recipes, food stories and community.';
$pageImage = $pageImage ?? '';
$pageUrl   = base_url() . ($_SERVER['REQUEST_URI'] ?? '/');

// Unread counts
$bellCount = 0;
$msgCount  = 0;
if ($me) {
    $st = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $st->execute([(int)$me['id']]);
    $bellCount = (int)$st->fetchColumn();

    if (function_exists('ensure_messages_table')) ensure_messages_table();
    try {
        $st2 = db()->prepare("SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read = 0");
        $st2->execute([(int)$me['id']]);
        $msgCount = (int)$st2->fetchColumn();
    } catch (Throwable $e) { $msgCount = 0; }
}
?>
<!DOCTYPE html>
<html lang="en" x-data="{ darkMode: localStorage.getItem('ba-theme') === 'dark' }"
      :class="{ 'dark': darkMode }" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · <?= e(SITE_NAME) ?></title>
<meta name="description" content="<?= e(mb_strimwidth($pageDesc, 0, 160, '…')) ?>">
<meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
<meta property="og:type"      content="<?= e($ogType ?? 'website') ?>">
<meta property="og:title"     content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e(mb_strimwidth($pageDesc, 0, 200, '…')) ?>">
<meta property="og:url"       content="<?= e($pageUrl) ?>">
<?php if ($pageImage): ?><meta property="og:image" content="<?= e(url($pageImage)) ?>"><?php endif; ?>
<meta name="twitter:card" content="<?= $pageImage ? 'summary_large_image' : 'summary' ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/app.min.css')) ?>?v=1">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='50' r='44' fill='none' stroke='%231f6e43' stroke-width='6'/%3E%3Cpath d='M50 26 C39 40 39 58 50 74 C61 58 61 40 50 26 Z' fill='%233fa796'/%3E%3C/svg%3E">
<script>window.BA = { base: <?= json_encode(base_url()) ?>, csrf: <?= json_encode($me ? csrf_token() : '') ?>, loggedIn: <?= $me ? 'true' : 'false' ?> };</script>
<?php if (!empty($schemaJson)) echo $schemaJson; ?>
</head>
<body class="bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased min-h-screen flex flex-col"
      x-data="appShell()" @keydown.escape="closeMobileMenu(); closeSearch()">

<!-- ── Top navigation ──────────────────────────────────────────────────── -->
<header class="sticky top-0 z-50 bg-white/95 dark:bg-slate-950/95 backdrop-blur-sm border-b border-slate-100 dark:border-slate-800 shadow-sm">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">

      <!-- Brand -->
      <a href="<?= e(url('index.php')) ?>" class="flex items-center gap-3 flex-shrink-0 group">
        <svg viewBox="0 0 100 100" width="38" height="38" aria-hidden="true">
          <circle cx="50" cy="50" r="46.5" fill="none" stroke="#1f6e43" stroke-width="2.6" class="group-hover:stroke-brand-500 transition-colors"/>
          <circle cx="50" cy="50" r="39" fill="none" stroke="#1f6e43" stroke-width=".9" stroke-dasharray="2 4.2" opacity=".6"/>
          <text x="37.5" y="61.5" font-family="'Playfair Display',Georgia,serif" font-size="34" fill="#1f6e43" text-anchor="middle">B</text>
          <text x="61.5" y="61.5" font-family="'Playfair Display',Georgia,serif" font-size="34" fill="#0d2a1f" text-anchor="middle">A</text>
          <path d="M50 67.5 C47 71 47 75 50 78.5 C53 75 53 71 50 67.5 Z" fill="#3fa796"/>
        </svg>
        <div class="hidden sm:block">
          <span class="font-display text-lg font-semibold text-slate-900 dark:text-white leading-none">
            Bosket's <em class="not-italic text-brand-600">Alimentos</em>
          </span>
          <p class="text-[10px] text-slate-400 tracking-widest uppercase leading-none mt-0.5">100% Veg · Fusion Food</p>
        </div>
      </a>

      <!-- Desktop nav -->
      <nav class="hidden md:flex items-center gap-1" aria-label="Primary">
        <a href="<?= e(url('recipes.php')) ?>" class="nav-link">Recipes</a>
        <a href="<?= e(url('forum.php')) ?>"   class="nav-link">Forum</a>
        <a href="<?= e(url('about.php')) ?>"   class="nav-link">About</a>
        <a href="<?= e(url('contact.php')) ?>" class="nav-link">Contact</a>
        <?php if ($me): ?>
          <a href="<?= e(url('profile.php?u=' . urlencode($me['username']) . '&tab=wall')) ?>" class="nav-link">
            <?= e(mb_strlen($me['display_name'] ?: $me['username']) > 12 ? preg_split('/\s+/', $me['display_name'] ?: $me['username'])[0] : ($me['display_name'] ?: $me['username'])) ?>'s Wall
          </a>
        <?php endif; ?>
      </nav>

      <!-- Right actions -->
      <div class="flex items-center gap-2">
        <!-- Search toggle -->
        <button @click="toggleSearch()" class="p-2 rounded-xl text-slate-500 hover:text-brand-700 hover:bg-brand-50 dark:hover:bg-brand-950 transition-all" aria-label="Search">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </button>

        <!-- Dark mode -->
        <button @click="toggleDark()" class="p-2 rounded-xl text-slate-500 hover:text-brand-700 hover:bg-brand-50 dark:hover:bg-brand-950 transition-all" aria-label="Toggle dark mode">
          <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
          <svg x-show="darkMode"  class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        </button>

        <?php if ($me): ?>
          <!-- Messages -->
          <a href="<?= e(url('messages.php')) ?>" class="relative p-2 rounded-xl text-slate-500 hover:text-brand-700 hover:bg-brand-50 dark:hover:bg-brand-950 transition-all" aria-label="Messages">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            <?php if ($msgCount > 0): ?><span class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-accent-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center"><?= $msgCount > 9 ? '9+' : $msgCount ?></span><?php endif; ?>
          </a>

          <!-- Bell -->
          <a href="<?= e(url('notifications.php')) ?>" class="relative p-2 rounded-xl text-slate-500 hover:text-brand-700 hover:bg-brand-50 dark:hover:bg-brand-950 transition-all" aria-label="Notifications">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            <?php if ($bellCount > 0): ?><span class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center"><?= $bellCount > 9 ? '9+' : $bellCount ?></span><?php endif; ?>
          </a>

          <!-- Post recipe (desktop) -->
          <a href="<?= e(url('post-recipe.php')) ?>" class="hidden md:inline-flex btn btn-primary btn-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Post Recipe
          </a>

          <!-- Avatar dropdown -->
          <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button @click="open = !open" class="flex items-center gap-2 p-1 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-all">
              <?= avatar_html($me, 34) ?>
              <svg class="w-4 h-4 text-slate-400 hidden md:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div x-show="open" x-transition:enter="transition ease-out duration-100"
                 x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-75"
                 x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                 class="absolute right-0 mt-2 w-52 bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-800 py-1 z-50" style="display:none">
              <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800">
                <p class="text-sm font-semibold text-slate-900 dark:text-white truncate"><?= e($me['display_name'] ?: $me['username']) ?></p>
                <p class="text-xs text-slate-500 truncate">@<?= e($me['username']) ?></p>
              </div>
              <a href="<?= e(url('profile.php?u=' . urlencode($me['username']))) ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-brand-700 dark:hover:text-brand-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                My Profile
              </a>
              <a href="<?= e(url('feed.php')) ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-brand-700 dark:hover:text-brand-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                My Feed
              </a>
              <a href="<?= e(url('buddies.php')) ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-brand-700 dark:hover:text-brand-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                My Buddies
              </a>
              <a href="<?= e(url('settings.php')) ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-brand-700 dark:hover:text-brand-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Settings
              </a>
              <?php if (is_admin()): ?>
              <div class="border-t border-slate-100 dark:border-slate-800 mt-1 pt-1">
                <a href="<?= e(url('admin/index.php')) ?>" class="flex items-center gap-2 px-4 py-2 text-sm font-semibold text-brand-700 dark:text-brand-400 hover:bg-brand-50 dark:hover:bg-brand-950">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                  Admin Panel
                </a>
              </div>
              <?php endif; ?>
              <div class="border-t border-slate-100 dark:border-slate-800 mt-1 pt-1">
                <a href="<?= e(url('logout.php')) ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                  Sign Out
                </a>
              </div>
            </div>
          </div>

        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>"    class="btn btn-ghost btn-sm hidden sm:inline-flex">Sign in</a>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Join Free</a>
        <?php endif; ?>

        <!-- Mobile menu button -->
        <button @click="toggleMobileMenu()" class="md:hidden p-2 rounded-xl text-slate-500 hover:text-brand-700 hover:bg-brand-50 dark:hover:bg-brand-950 transition-all ml-1" aria-label="Menu">
          <svg x-show="!mobileOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
          <svg x-show="mobileOpen"  class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
    </div>
  </div>

  <!-- Search bar (slides in) -->
  <div x-show="searchOpen" x-transition:enter="transition ease-out duration-200"
       x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
       x-transition:leave="transition ease-in duration-150"
       x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2"
       class="border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-950 px-4 py-3" style="display:none">
    <div class="max-w-2xl mx-auto relative">
      <svg class="absolute left-3.5 top-3 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      <input type="search" id="site-search" placeholder="Search recipes by name…" autocomplete="off"
             class="input pl-9 pr-4" @input.debounce.300ms="doSearch($event.target.value)" aria-label="Search recipes">
      <div id="search-results" class="absolute top-full left-0 right-0 mt-1 bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-800 overflow-hidden z-50 hidden"></div>
    </div>
  </div>

  <!-- Mobile menu -->
  <div x-show="mobileOpen" x-transition:enter="transition ease-out duration-200"
       x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
       class="md:hidden border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-950 px-4 pb-4" style="display:none">
    <nav class="flex flex-col gap-1 pt-3">
      <a href="<?= e(url('recipes.php')) ?>" class="nav-link py-2.5 px-3 rounded-xl hover:bg-brand-50 dark:hover:bg-brand-950">Recipes</a>
      <a href="<?= e(url('forum.php')) ?>"   class="nav-link py-2.5 px-3 rounded-xl hover:bg-brand-50 dark:hover:bg-brand-950">Forum</a>
      <a href="<?= e(url('about.php')) ?>"   class="nav-link py-2.5 px-3 rounded-xl hover:bg-brand-50 dark:hover:bg-brand-950">About Us</a>
      <a href="<?= e(url('contact.php')) ?>" class="nav-link py-2.5 px-3 rounded-xl hover:bg-brand-50 dark:hover:bg-brand-950">Contact</a>
      <?php if ($me): ?>
        <hr class="border-slate-100 dark:border-slate-800 my-1">
        <a href="<?= e(url('post-recipe.php')) ?>" class="btn btn-primary w-full mt-1">+ Post a Recipe</a>
      <?php else: ?>
        <hr class="border-slate-100 dark:border-slate-800 my-1">
        <a href="<?= e(url('login.php')) ?>"    class="btn btn-outline w-full">Sign in</a>
        <a href="<?= e(url('register.php')) ?>" class="btn btn-primary w-full mt-1">Join Free</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<!-- Flash messages -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
  <?php foreach (take_flashes() as $f): ?>
    <div class="mt-3 flash flash-<?= e($f['type']) ?>" role="alert"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
</div>

<main class="flex-1">
<?php
// Alpine.js app shell script (inline so it's available immediately)
?>
<script>
function appShell() {
  return {
    darkMode: localStorage.getItem('ba-theme') === 'dark',
    mobileOpen: false,
    searchOpen: false,
    toggleDark() {
      this.darkMode = !this.darkMode;
      localStorage.setItem('ba-theme', this.darkMode ? 'dark' : 'light');
    },
    toggleMobileMenu() { this.mobileOpen = !this.mobileOpen; this.searchOpen = false; },
    closeMobileMenu()   { this.mobileOpen = false; },
    toggleSearch()      { this.searchOpen = !this.searchOpen; this.mobileOpen = false;
      if (this.searchOpen) setTimeout(() => document.getElementById('site-search')?.focus(), 50); },
    closeSearch()       { this.searchOpen = false; },
    async doSearch(q) {
      const box = document.getElementById('search-results');
      if (!q || q.length < 2) { box.classList.add('hidden'); return; }
      const res = await fetch(BA.base + '/api/search.php?q=' + encodeURIComponent(q));
      const data = await res.json();
      if (!data.results?.length) { box.innerHTML = '<p class="px-4 py-3 text-sm text-slate-400">No recipes found.</p>'; }
      else {
        box.innerHTML = data.results.map(r =>
          `<a href="${BA.base}/recipe.php?id=${r.id}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800">
            ${r.image ? `<img src="${BA.base}/${r.image}" class="w-10 h-10 rounded-lg object-cover flex-shrink-0">` : '<div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-700 flex-shrink-0"></div>'}
            <div><p class="text-sm font-medium text-slate-900 dark:text-white">${r.title}</p><p class="text-xs text-slate-400">${r.category ?? ''}</p></div>
          </a>`
        ).join('');
      }
      box.classList.remove('hidden');
    },
  };
}
</script>
