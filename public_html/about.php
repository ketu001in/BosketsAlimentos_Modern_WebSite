<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Gallery from DB
$gallery = [];
try {
    $gallery = db()->query("SELECT image, caption FROM gallery ORDER BY sort_order, id LIMIT 200")->fetchAll();
} catch (Throwable $e) {}

$pageTitle = 'About Us';
$pageDesc  = "The story of Bosket's Alimentos — curated fusion vegetarian cuisine and a professional platform for home chefs.";
include __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="relative overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 py-20 text-center">
  <div class="absolute inset-0 opacity-10">
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[600px] h-[600px] bg-brand-400 rounded-full blur-3xl"></div>
  </div>
  <div class="relative max-w-3xl mx-auto px-4">
    <svg class="mx-auto mb-6" viewBox="0 0 100 100" width="72" height="72">
      <circle cx="50" cy="50" r="46.5" fill="none" stroke="rgba(255,255,255,.8)" stroke-width="2.2"/>
      <circle cx="50" cy="50" r="39" fill="none" stroke="rgba(255,255,255,.4)" stroke-width=".8" stroke-dasharray="2 4.2"/>
      <text x="37.5" y="61.5" font-family="'Playfair Display',Georgia,serif" font-size="34" fill="white" text-anchor="middle">B</text>
      <text x="61.5" y="61.5" font-family="'Playfair Display',Georgia,serif" font-size="34" fill="#f2bca8" text-anchor="middle">A</text>
      <path d="M50 67.5 C47 71 47 75 50 78.5 C53 75 53 71 50 67.5 Z" fill="#8ccdc1"/>
    </svg>
    <h1 class="font-display text-4xl md:text-5xl font-semibold text-white mb-4">Bosket's Alimentos</h1>
    <p class="font-display italic text-brand-200 text-xl">A World of Truly Fusion Food</p>
  </div>
</section>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">

  <div class="panel">
    <h2 class="font-display text-2xl font-semibold text-slate-900 dark:text-white mb-4">Our Story</h2>
    <p class="text-slate-600 dark:text-slate-300 leading-relaxed mb-4">Welcome to Bosket's Alimentos, where passion meets the plate and tradition finds a new voice.</p>
    <p class="text-slate-600 dark:text-slate-300 leading-relaxed mb-4">Our journey began with a simple but profound love for food. Founded by <strong class="text-slate-900 dark:text-white">Boskey ("Bos")</strong> and <strong class="text-slate-900 dark:text-white">Ketul ("Ket")</strong>, a creative and food-enthusiast couple, our story is one of exploration, heritage, and culinary innovation.</p>
    <p class="text-slate-600 dark:text-slate-300 leading-relaxed">Moving from the vibrant, flavor-rich state of Gujarat to the bustling gastronomic hub of Bangalore, we brought with us a deep appreciation for authentic regional cuisines. Our relentless passion for cooking and experimenting soon caught the attention of Bangalore's culinary community, leading us to win several prestigious culinary titles.</p>
  </div>

  <div class="panel">
    <h2 class="font-display text-2xl font-semibold text-slate-900 dark:text-white mb-4">Our Culinary Canvas</h2>
    <p class="text-slate-600 dark:text-slate-300 leading-relaxed">At the heart of Bosket's Alimentos is our unique USP: <strong class="text-brand-700 dark:text-brand-400">Curated Fusion Vegetarian Cuisine</strong>. We draw deep inspiration from traditional Gujarati recipes and other regional Indian delicacies, carefully deconstructing and reimagining them. By adding meaningful, contemporary twists, we create entirely unique and original fusion dishes.</p>
  </div>

  <!-- Big Idea -->
  <div class="rounded-3xl p-8 md:p-12 text-center bg-gradient-to-br from-brand-900 to-brand-700">
    <p class="text-brand-300 text-xs font-bold uppercase tracking-widest mb-3">The Big Idea</p>
    <blockquote class="font-display italic text-2xl md:text-3xl text-white leading-relaxed max-w-2xl mx-auto mb-4">
      "Empowering culinary creativity by providing a professional platform for <em class="text-accent-300 not-italic">Home Chefs</em> to shine."
    </blockquote>
    <p class="text-brand-200 max-w-xl mx-auto text-sm leading-relaxed">Bosket's Alimentos is more than our own culinary venture — it is a movement to connect passionate Home Chefs across India, giving them a professional stage to showcase their creativity.</p>
  </div>

  <!-- Vision + Mission -->
  <div class="grid md:grid-cols-2 gap-6">
    <div class="panel border-t-4 border-brand-600">
      <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-3">Our Vision</h2>
      <p class="text-slate-600 dark:text-slate-300 text-sm leading-relaxed">To revolutionize the vegetarian culinary landscape by making innovative fusion food an everyday delight, while establishing India's premier community-driven platform that celebrates and elevates undiscovered home culinary talent.</p>
    </div>
    <div class="panel border-t-4 border-accent-500">
      <h2 class="font-display text-xl font-semibold text-slate-900 dark:text-white mb-3">Our Mission</h2>
      <p class="text-slate-600 dark:text-slate-300 text-sm leading-relaxed">To curate extraordinary, heritage-inspired vegetarian fusion experiences, and to empower passionate home chefs by providing them with the professional tools, platform, and visibility needed to turn their culinary art into a celebrated profession.</p>
    </div>
  </div>

  <p class="text-center font-display italic text-slate-400">© Bosket's Alimentos. Bringing tradition and innovation to the table.</p>
</div>

<!-- Gallery -->
<?php if ($gallery): ?>
<section class="bg-slate-50 dark:bg-slate-900/50 py-16">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
    <h2 class="section-title text-center mb-10">Our Gallery</h2>
    <div class="gallery-masonry">
      <?php foreach ($gallery as $img): ?>
        <div class="gallery-item group" onclick="glbOpen('<?= e(url($img['image'])) ?>', '<?= e(addslashes($img['caption'] ?? '')) ?>')">
          <img src="<?= e(url($img['image'])) ?>" alt="<?= e($img['caption'] ?? '') ?>" loading="lazy"
               class="w-full block rounded-xl transition-transform duration-300 group-hover:scale-[1.03]">
          <?php if ($img['caption']): ?>
            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent px-3 py-4 rounded-b-xl opacity-0 group-hover:opacity-100 transition-opacity">
              <p class="text-white text-xs"><?= e($img['caption']) ?></p>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<div class="glb fixed inset-0 z-[9500] bg-black/93 hidden items-center justify-center cursor-zoom-out" id="glb" onclick="if(event.target===this)glbClose()">
  <button onclick="glbClose()" class="absolute top-4 right-4 bg-white/10 text-white rounded-xl px-4 py-2 text-2xl hover:bg-white/20">&times;</button>
  <img src="" id="glb-img" alt="" class="max-w-[94vw] max-h-[94vh] object-contain rounded-xl shadow-2xl">
</div>
<script>
function glbOpen(src,alt){var lb=document.getElementById('glb');document.getElementById('glb-img').src=src;document.getElementById('glb-img').alt=alt||'';lb.classList.remove('hidden');lb.classList.add('flex');document.body.style.overflow='hidden';}
function glbClose(){document.getElementById('glb').classList.remove('flex');document.getElementById('glb').classList.add('hidden');document.body.style.overflow='';}
document.addEventListener('keydown',e=>{if(e.key==='Escape')glbClose();});
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
