<?php
declare(strict_types=1);

require_once __DIR__ . '/pages/includes/bootstrap.php';

// Bootstrap
start_app_session();
init_language();

$lang = $GLOBALS['lang'] ?? [];
$currentLang = $GLOBALS['currentLang'] ?? 'ar';
$direction = $GLOBALS['direction'] ?? 'rtl';
$user = current_user();

function h(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function icon(string $name, string $extra = ''): string
{
    return '<span class="material-symbols-rounded ' . h($extra) . '">' . h($name) . '</span>';
}

// Dashboard link by role
$dash = 'pages/auth/login.php';

if ($user) {
    $dash = match ($user['role']) {
        'company' => 'pages/company/dashboard.php',
        'admin' => 'pages/admin/dashboard.php',
        default => 'pages/student/dashboard.php',
    };
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>InternMatch | <?= __('brand_tagline') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Symbols+Rounded" rel="stylesheet" />
  <?= lang_font_links() ?>
  <link rel="stylesheet" href="assets/css/styles.css" />
  <style>

.footer-grid { grid-template-columns: 1.6fr repeat(2, 1fr); }
  <?= rtl_css() ?>
  </style>
</head>
<body class="">
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<main class="page" id="home">
  <header class="topbar">
    <div class="shell topbar-inner">
      <a class="brand" href="index.php">InternMatch<span class="brand-dot">.</span></a>
      <button class="mobile-nav-toggle" type="button" aria-label="Open navigation"><span class="material-symbols-rounded">menu</span></button>
      <nav class="nav">
        <a class="nav-link active" href="#home"><?= __('home') ?></a>
        <a class="nav-link" href="#how"><?= __('how_it_works') ?></a>
        <a class="nav-link" href="#about"><?= __('about_us') ?></a>
        <a href="gg">rrr</a>
      </nav>
      <div class="nav-actions">
        <?= lang_switcher_html() ?>
        <?php if ($user): ?>
          <a class="btn btn-primary btn-sm" href="<?= h($dash) ?>"><?= __('go_dashboard') ?></a>
        <?php else: ?>
          <a class="btn btn-outline btn-sm" href="pages/auth/login.php"><?= __('log_in') ?></a>
          <a class="btn btn-primary btn-sm" href="pages/auth/register.php"><?= __('sign_up') ?></a>
        <?php endif; ?>
      </div>
    </div>
  </header>
  <section class="hero">
    <div class="shell hero-inner">
      <div class="hero-content">
        <div class="eyebrow">Smart match. Better future.</div>
        <h1><?= __('hero_title') ?></h1>
        <p class="hero-copy"><?= __('hero_copy') ?></p>
        <div class="audience-row">
          <div class="audience">
            <span class="audience-icon"><span class="material-symbols-rounded">school</span></span>
            <div><strong><?= __('for_students') ?></strong><span><?= __('discover_grow') ?></span></div>
          </div>
          <div class="audience">
            <span class="audience-icon"><span class="material-symbols-rounded">business_center</span></span>
            <div><strong><?= __('for_companies') ?></strong><span><?= __('find_hire') ?></span></div>
          </div>
          <div class="audience">
            <span class="audience-icon"><span class="material-symbols-rounded">account_balance</span></span>
            <div><strong><?= __('for_universities') ?></strong><span><?= __('monitor_support') ?></span></div>
          </div>
        </div>
        <div class="hero-actions">
          <a class="btn btn-primary" href="pages/auth/register.php"><?= __('get_started') ?> <span class="material-symbols-rounded">arrow_forward</span></a>
          <a class="btn btn-outline" href="#how"><span class="material-symbols-rounded">play_circle</span> <?= __('how_it_works') ?></a>
        </div>
      </div>
      <div class="hero-visual">
        <div class="hero-circle"></div>
        <div class="dot-grid"></div>
        <div class="rings"></div>
        <div class="hero-arch"></div>
        <div class="match-card">
          <h4>Top matches for you</h4>
          <div class="mini-match">
            <span class="logo-tile fig">TN</span>
            <div><strong>Frontend Intern</strong><span>TechNova</span></div>
            <span class="match-pill">95%</span>
          </div>
          <div class="mini-match">
            <span class="logo-tile ms">M</span>
            <div><strong>Data Analyst Intern</strong><span>Microsoft</span></div>
            <span class="match-pill">92%</span>
          </div>
          <div class="mini-match">
            <span class="logo-tile purple-logo">stc</span>
            <div><strong>SE Intern</strong><span>stc</span></div>
            <span class="match-pill">88%</span>
          </div>
        </div>
        <div class="stat-float">
          <div class="hero-stat">
            <span class="material-symbols-rounded">business_center</span>
            <strong>Live</strong>
            <span><?= __('internships') ?></span>
          </div>
          <div class="hero-stat">
            <span class="material-symbols-rounded">groups</span>
            <strong>AI</strong>
            <span>Matching</span>
          </div>
          <div class="hero-stat">
            <span class="material-symbols-rounded">school</span>
            <strong>UoH</strong>
            <span>Supported</span>
          </div>
        </div>
      </div>
    </div>
  </section>
  <section class="benefit-band">
    <div class="shell">
      <div class="benefit-title"><?= __('why_internmatch') ?></div>
      <div class="benefits">
        <div class="benefit">
          <div class="benefit-icon"><span class="material-symbols-rounded">psychology</span></div>
          <h3><?= __('ai_matching') ?></h3>
          <p><?= __('ai_matching_desc') ?></p>
        </div>
        <div class="benefit">
          <div class="benefit-icon"><span class="material-symbols-rounded">verified_user</span></div>
          <h3><?= __('verified_ops') ?></h3>
          <p><?= __('verified_ops_desc') ?></p>
        </div>
        <div class="benefit">
          <div class="benefit-icon"><span class="material-symbols-rounded">trending_up</span></div>
          <h3><?= __('track_journey') ?></h3>
          <p><?= __('track_journey_desc') ?></p>
        </div>
        <div class="benefit">
          <div class="benefit-icon"><span class="material-symbols-rounded">account_balance</span></div>
          <h3><?= __('uni_support') ?></h3>
          <p><?= __('uni_support_desc') ?></p>
        </div>
      </div>
    </div>
  </section>
  <section class="section section-soft" id="how">
    <div class="shell">
      <div class="section-heading">
        <div class="eyebrow"><?= __('simple_design') ?></div>
        <h2><?= __('three_steps') ?></h2>
      </div>
      <div class="steps">
        <article class="step-card">
          <span class="step-number">01</span>
          <div class="feature-icon"><span class="material-symbols-rounded">person_add</span></div>
          <h3><?= __('step1_title') ?></h3>
          <p><?= __('step1_desc') ?></p>
        </article>
        <article class="step-card">
          <span class="step-number">02</span>
          <div class="feature-icon gold"><span class="material-symbols-rounded">upload_file</span></div>
          <h3><?= __('step2_title') ?></h3>
          <p><?= __('step2_desc') ?></p>
        </article>
        <article class="step-card">
          <span class="step-number">03</span>
          <div class="feature-icon purple"><span class="material-symbols-rounded">auto_awesome</span></div>
          <h3><?= __('step3_title') ?></h3>
          <p><?= __('step3_desc') ?></p>
        </article>
      </div>
    </div>
  </section>
  <section class="section" id="about">
    <div class="shell cta-band">
      <h2><?= __('cta_title') ?></h2>
      <a class="btn btn-gold" href="pages/auth/register.php">
        <?= __('create_account') ?>
        <span class="material-symbols-rounded">arrow_forward</span>
      </a>
    </div>
  </section>

  <footer class="footer">
    <div class="shell">
      <div class="footer-grid">
        <div>
          <div class="brand">InternMatch<span class="brand-dot">.</span></div>
          <p>University of Hail graduation project.</p>
        </div>
        <div>
          <h4><?= __('platform') ?></h4>
          <a href="pages/auth/login.php"><?= __('log_in') ?></a>
          <a href="pages/auth/register.php"><?= __('sign_up') ?></a>
        </div>
        <div>
          <h4><?= __('contact') ?></h4>
          <a href="mailto:hello@internmatch.sa">hello@internmatch.sa</a>
        </div>
      </div>
      <div class="footer-bottom">
        <span>© 2026 InternMatch · Dr. Lamia Al-Harbi</span>
        <span><?= __('demo_password') ?></span>
      </div>
    </div>
  </footer>
</main>

<?= lang_js_bootstrap() ?>
<script>
  function toast(msg) {
    let el = document.getElementById('toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'toast';
      el.className = 'toast';
      document.body.appendChild(el);
    }
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(window.__t);
    window.__t = setTimeout(() => el.classList.remove('show'), 2800);
  }

  document.querySelectorAll('.password-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = btn.parentElement.querySelector('input');
      input.type = input.type === 'password' ? 'text' : 'password';
      const icon = input.type === 'password' ? 'visibility' : 'visibility_off';
      btn.innerHTML = `<span class="material-symbols-rounded">${icon}</span>`;
    });
  });

  document.querySelector('.mobile-nav-toggle')?.addEventListener('click', () => {
    document.querySelector('.nav')?.classList.toggle('open');
  });
</script>
</body>
</html>
