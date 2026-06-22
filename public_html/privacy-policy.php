<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Privacy Policy';
include __DIR__ . '/includes/header.php';
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
  <div class="text-center mb-10">
    <h1 class="font-display text-4xl font-semibold text-slate-900 dark:text-white mb-2">Privacy Policy</h1>
    <p class="text-slate-400 text-sm">Bosket's Alimentos · Effective date: June 20, 2026</p>
  </div>
  <div class="panel prose prose-slate dark:prose-invert max-w-none prose-headings:font-display prose-a:text-brand-600">
    <p class="lead">This Privacy Policy describes how <strong>Bosket's Alimentos</strong> collects, uses and protects your personal information when you use our website and Android app.</p>
    <h2>1. Who We Are</h2>
    <p>Bosket's Alimentos is a 100% vegetarian fusion food community founded by Boskey and Ketul, based in Bangalore, India. Contact: <a href="mailto:privacy@bosketsalimentos.com">privacy@bosketsalimentos.com</a></p>
    <h2>2. Information We Collect</h2>
    <p><strong>You provide:</strong> username, display name, email, password (bcrypt hashed), profile picture, recipes, comments, reactions, messages, wall posts, forum topics.</p>
    <p><strong>Automatically:</strong> session cookies, aggregate view counts, server access logs (IP address, 30-day retention).</p>
    <p><strong>Optional social login:</strong> name and email from Google or Facebook if you choose to use those sign-in methods.</p>
    <h2>3. How We Use Your Information</h2>
    <p>To operate your account, display community content, send in-app and optional email notifications, moderate content, respond to enquiries, and improve the platform. We do <strong>not</strong> sell or rent your data.</p>
    <h2>4. Cookies</h2>
    <p>We use only two essential cookies: <code>ba_sid</code> (session) and <code>ba-theme</code> (light/dark preference, local storage). No advertising or tracking cookies.</p>
    <h2>5. Android App</h2>
    <p>The app is a WebView wrapper. It does not independently access your camera, contacts, location or files. No ads are shown.</p>
    <h2>6. Data Sharing</h2>
    <p>Public content (recipes, profiles, comments) is visible to all visitors. We use Hostinger for hosting. Google/Facebook receive data only if you use social login. We comply with legal requirements.</p>
    <h2>7. Data Retention</h2>
    <p>Data is kept while your account is active. Deleting your account removes all personal data immediately. Contact messages are kept 12 months.</p>
    <h2>8. Your Rights</h2>
    <p>Access, rectify or delete your data via Account Settings. Opt out of email notifications at any time. Contact us to request a data export.</p>
    <h2>9. Security</h2>
    <p>Passwords are bcrypt-hashed. All traffic uses HTTPS. Admin access is restricted. Config files are protected from public access.</p>
    <h2>10. Children</h2>
    <p>Our platform is not directed at children under 13. Contact us to report any such accounts.</p>
    <h2>11. Changes</h2>
    <p>We will update the effective date when this policy changes. Continued use constitutes acceptance.</p>
    <h2>12. Contact</h2>
    <p>Bosket's Alimentos · Bangalore, India · <a href="mailto:privacy@bosketsalimentos.com">privacy@bosketsalimentos.com</a> · <a href="<?= e(url('contact.php')) ?>">Contact form</a></p>
    <p class="text-sm text-slate-400 mt-8">© <?= date('Y') ?> Bosket's Alimentos. This Privacy Policy was prepared exclusively by and for Bosket's Alimentos.</p>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
