/* Bosket's Alimentos (Modern) — main.js
   Alpine.js handles most UI interactions.
   This file handles AJAX calls and non-Alpine behaviour. */

const BA = window.BA || { base: '', csrf: '', loggedIn: false };

// ── Reactions ──────────────────────────────────────────────────────────────
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-react]');
  if (!btn) return;
  if (!BA.loggedIn) { window.location.href = BA.base + '/login.php'; return; }
  const bar = btn.closest('[data-react-bar]');
  if (!bar) return;
  e.preventDefault();
  const res = await fetch(BA.base + '/api/react.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF': BA.csrf },
    body: JSON.stringify({ target_type: bar.dataset.type, target_id: +bar.dataset.id, reaction: btn.dataset.react }),
  }).then(r => r.json());
  if (!res.ok) return;
  bar.querySelectorAll('[data-react]').forEach(b => {
    b.classList.toggle('ring-2 ring-brand-400 dark:ring-brand-500', res.mine === b.dataset.react);
    const cnt = b.querySelector('[data-react-count]');
    if (cnt) cnt.textContent = res.counts[b.dataset.react] || 0;
  });
});

// ── Toast ──────────────────────────────────────────────────────────────────
function toast(msg, ok = true) {
  const t = document.createElement('div');
  t.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 z-[9999] px-5 py-3 rounded-2xl shadow-xl text-sm font-semibold '
    + (ok ? 'bg-brand-700 text-white' : 'bg-red-600 text-white');
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 3000);
}

// ── Client upload size check ────────────────────────────────────────────────
document.addEventListener('change', (e) => {
  const inp = e.target;
  if (inp.type !== 'file' || !inp.files.length) return;
  const f = inp.files[0];
  const isVideo = f.type.startsWith('video/');
  const limit = isVideo ? 25 * 1024 * 1024 : 5 * 1024 * 1024;
  if (f.size > limit) {
    toast(`${isVideo ? 'Videos' : 'Images'} must be ${isVideo ? '25' : '5'} MB or smaller.`, false);
    inp.value = '';
  }
});

// ── Share modal ─────────────────────────────────────────────────────────────
document.addEventListener('click', (e) => {
  const btn = e.target.closest('[data-share]');
  if (!btn) return;
  e.preventDefault();
  const url = btn.dataset.shareUrl || window.location.href;
  const title = encodeURIComponent((btn.dataset.shareTitle || document.title) + ' — ' + url);
  const modal = document.getElementById('share-modal');
  if (modal) {
    modal.querySelector('#share-url-input').value = url;
    modal.querySelector('#share-wa').href  = 'https://wa.me/?text=' + title;
    modal.querySelector('#share-fb').href  = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url);
    modal.querySelector('#share-x').href   = 'https://twitter.com/intent/tweet?text=' + title;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }
});

document.addEventListener('click', (e) => {
  if (e.target.closest('#share-modal-close') || (e.target.id === 'share-modal')) {
    const m = document.getElementById('share-modal');
    if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
  }
});

document.addEventListener('click', (e) => {
  if (e.target.id === 'share-copy') {
    const inp = document.getElementById('share-url-input');
    if (inp) navigator.clipboard.writeText(inp.value).then(() => toast('Link copied!'));
  }
});
