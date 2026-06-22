<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$admin = require_admin();

function admin_nav(string $active): void {
    $items = [
        'index'         => ['index.php',         'Dashboard',    '📊'],
        'content'       => ['content.php',        'Content',      '📋'],
        'users'         => ['users.php',          'Users',        '👥'],
        'announcements' => ['announcements.php',  'Announcements','📢'],
        'gallery'       => ['gallery.php',        'Gallery',      '🖼️'],
        'messages'      => ['messages.php',       'Messages',     '💬'],
    ];
    echo '<nav class="flex flex-wrap gap-1 mb-8 p-1 bg-slate-100 dark:bg-slate-800/50 rounded-2xl">';
    foreach ($items as $key => [$href, $label, $icon]) {
        $active_class = $key === $active
            ? 'bg-white dark:bg-slate-900 text-brand-700 dark:text-brand-400 shadow-sm font-semibold'
            : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200';
        echo '<a href="' . e(url('admin/' . $href)) . '" class="flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm transition-all ' . $active_class . '">';
        echo '<span>' . $icon . '</span><span>' . $label . '</span>';
        echo '</a>';
    }
    echo '</nav>';
}
