</main>

<footer class="bg-slate-900 dark:bg-slate-950 text-slate-400 mt-auto border-t border-slate-800">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-8">

      <!-- Brand -->
      <div class="md:col-span-2">
        <div class="flex items-center gap-3 mb-4">
          <svg viewBox="0 0 100 100" width="36" height="36" aria-hidden="true">
            <circle cx="50" cy="50" r="46" fill="none" stroke="#3fa796" stroke-width="3"/>
            <path d="M50 26 C39 40 39 58 50 74 C61 58 61 40 50 26 Z" fill="#3fa796"/>
          </svg>
          <span class="text-white font-display font-semibold text-lg">Bosket's <em class="not-italic text-brand-400">Alimentos</em></span>
        </div>
        <p class="text-sm leading-relaxed max-w-xs">
          <?= e(SITE_TAGLINE) ?> — a 100% vegetarian community where fusion food lovers share recipes, stories and conversations.
        </p>
        <p class="mt-4 text-xs text-slate-500">© <?= date('Y') ?> <?= e(SITE_NAME) ?>. Made with 💚</p>
      </div>

      <!-- Explore -->
      <div>
        <h4 class="text-white text-sm font-semibold mb-3 uppercase tracking-wider">Explore</h4>
        <ul class="space-y-2 text-sm">
          <li><a href="<?= e(url('recipes.php')) ?>" class="hover:text-brand-400 transition-colors">All Recipes</a></li>
          <li><a href="<?= e(url('forum.php')) ?>"   class="hover:text-brand-400 transition-colors">Forum</a></li>
          <li><a href="<?= e(url('about.php')) ?>"   class="hover:text-brand-400 transition-colors">About Us</a></li>
          <li><a href="<?= e(url('contact.php')) ?>" class="hover:text-brand-400 transition-colors">Contact Us</a></li>
          <li><a href="<?= e(url('privacy-policy.php')) ?>" class="hover:text-brand-400 transition-colors">Privacy Policy</a></li>
        </ul>
      </div>

      <!-- Community -->
      <div>
        <h4 class="text-white text-sm font-semibold mb-3 uppercase tracking-wider">Community</h4>
        <ul class="space-y-2 text-sm">
          <li><a href="<?= e(url('post-recipe.php')) ?>" class="hover:text-brand-400 transition-colors">Post a Recipe</a></li>
          <li><a href="<?= e(url('buddies.php')) ?>"     class="hover:text-brand-400 transition-colors">Find Buddies</a></li>
          <li><a href="<?= e(url('messages.php')) ?>"    class="hover:text-brand-400 transition-colors">Messages</a></li>
          <li><a href="<?= e(url('feed.php')) ?>"        class="hover:text-brand-400 transition-colors">My Feed</a></li>
          <li><a href="<?= e(url('register.php')) ?>"    class="hover:text-brand-400 transition-colors">Join Free</a></li>
        </ul>
      </div>
    </div>
  </div>
</footer>

<!-- Alpine.js -->
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<!-- Main JS -->
<script src="<?= e(url('assets/js/main.js')) ?>?v=1"></script>
</body>
</html>
