<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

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

require_once __DIR__ . '/../includes/services/RecommendationEngine.php';

// Auth
if (!$user || ($user['role'] ?? '') !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}

$pdo = Database::connection();
$studentId = (int) $user['profile_id'];
RecommendationEngine::generateForStudent($studentId);

// Stats
$stMatches = $pdo->prepare(
    'SELECT COUNT(*)
     FROM recommendations
     WHERE student_id = ?'
);
$stMatches->execute([$studentId]);

$stApps = $pdo->prepare(
    'SELECT COUNT(*)
     FROM applications
     WHERE student_id = ?'
);
$stApps->execute([$studentId]);

$stSaved = $pdo->prepare(
    'SELECT COUNT(*)
     FROM saved_internships
     WHERE student_id = ?'
);
$stSaved->execute([$studentId]);

$stReview = $pdo->prepare(
    "SELECT COUNT(*)
     FROM applications
     WHERE student_id = ?
       AND status IN ('pending', 'review')"
);
$stReview->execute([$studentId]);

$stats = [
    'matches' => (int) $stMatches->fetchColumn(),
    'applications' => (int) $stApps->fetchColumn(),
    'saved' => (int) $stSaved->fetchColumn(),
    'in_review' => (int) $stReview->fetchColumn(),
];

// Load data
$st = $pdo->prepare(
    'SELECT *
     FROM students
     WHERE id = ?'
);
$st->execute([$studentId]);
$student = $st->fetch();

$avg = $pdo->prepare(
    'SELECT AVG(match_score) AS o,
            AVG(skill_score) AS s,
            AVG(experience_score) AS e,
            AVG(interest_score) AS i
     FROM recommendations
     WHERE student_id = ?'
);
$avg->execute([$studentId]);
$mb = $avg->fetch();

$top = $pdo->prepare(
    "SELECT r.match_score,
            r.explanation,
            i.*,
            c.company_name,
            c.logo_initials
     FROM recommendations r
     JOIN internships i ON i.id = r.internship_id
     JOIN companies c ON c.id = i.company_id
     WHERE r.student_id = ?
       AND i.status = 'active'
     ORDER BY r.match_score DESC
     LIMIT 3"
);
$top->execute([$studentId]);
$recs = $top->fetchAll();

$active = 'student';

function skills_for($pdo, $id)
{
    $s = $pdo->prepare(
        'SELECT sk.name
         FROM internship_skills isk
         JOIN skills sk ON sk.id = isk.skill_id
         WHERE isk.internship_id = ?'
    );
    $s->execute([$id]);

    return array_column($s->fetchAll(), 'name');
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Student Dashboard | InternMatch</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Symbols+Rounded" rel="stylesheet" />
  <?= lang_font_links() ?>
  <link rel="stylesheet" href="../../assets/css/styles.css" />
  <style>
  <?= rtl_css() ?>
  </style>
</head>
<body>
  <div id="toast" class="toast"></div>

  <main class="app-layout">
    <aside class="sidebar">
      <a class="brand sidebar-brand" href="../../index.php">InternMatch<span class="brand-dot">.</span></a>
      <div class="sidebar-caption"><?= __('student_portal') ?></div>
      <nav class="side-nav">
        <a class="side-link <?= $active === 'student' ? 'active' : '' ?>" href="dashboard.php">
          <span class="material-symbols-rounded">space_dashboard</span>
          <span><?= __('dashboard') ?></span>
        </a>
        <a class="side-link <?= $active === 'recommendations' ? 'active' : '' ?>" href="recommendations.php">
          <span class="material-symbols-rounded">auto_awesome</span>
          <span><?= __('recommendations') ?></span>
        </a>
        <a class="side-link <?= $active === 'applications' ? 'active' : '' ?>" href="applications.php">
          <span class="material-symbols-rounded">fact_check</span>
          <span><?= __('my_applications') ?></span>
        </a>
        <a class="side-link <?= $active === 'profile' ? 'active' : '' ?>" href="profile.php">
          <span class="material-symbols-rounded">person</span>
          <span><?= __('my_profile') ?></span>
        </a>
        <a class="side-link <?= $active === 'cv' ? 'active' : '' ?>" href="cv.php">
          <span class="material-symbols-rounded">description</span>
          <span><?= __('my_cv') ?></span>
        </a>
        <div class="side-divider"></div>
        <a class="side-link hide-mobile" href="../auth/logout.php">
          <span class="material-symbols-rounded">logout</span>
          <span><?= __('log_out') ?></span>
        </a>
      </nav>
    </aside>

    <section class="app-main">
      <header class="app-header">
        <?= lang_switcher_html() ?>
        <div class="greeting">
          <strong><?= __('good_day') ?>، <?= h($user['first_name'] ?? __('student')) ?>!</strong>
          <span><?= __('best_opportunities') ?></span>
        </div>
        <div class="user-menu">
          <div class="avatar"><?= h(mb_strtoupper(mb_substr($user['first_name'] ?? 'S', 0, 1) . mb_substr($user['last_name'] ?? '', 0, 1))) ?></div>
          <div class="user-meta">
            <strong><?= h(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></strong>
            <span><?= __('student') ?></span>
          </div>
        </div>
      </header>

      <div class="app-content">
        <div class="content-head">
          <div>
            <h1><?= __('student_dashboard') ?></h1>
            <p><?= __('quick_look') ?></p>
          </div>
          <a class="btn btn-primary" href="recommendations.php">
            <?= __('explore_matches') ?>
            <span class="material-symbols-rounded">arrow_forward</span>
          </a>
        </div>

        <div class="grid grid-4">
          <div class="panel metric-card">
            <div class="metric-icon"><span class="material-symbols-rounded">auto_awesome</span></div>
            <div class="metric">
              <strong><?= (int) $stats['matches'] ?></strong>
              <span><?= __('new_matches') ?></span>
            </div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon gold"><span class="material-symbols-rounded">send</span></div>
            <div class="metric">
              <strong><?= (int) $stats['applications'] ?></strong>
              <span><?= __('applications') ?></span>
              <span class="trend"><?= (int) $stats['in_review'] ?> <?= __('in_review') ?></span>
            </div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon purple"><span class="material-symbols-rounded">bookmark</span></div>
            <div class="metric">
              <strong><?= (int) $stats['saved'] ?></strong>
              <span><?= __('saved_roles') ?></span>
            </div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon blue"><span class="material-symbols-rounded">verified</span></div>
            <div class="metric">
              <strong><?= (int) ($student['profile_completion'] ?? 0) ?>%</strong>
              <span><?= __('profile_complete') ?></span>
            </div>
          </div>
        </div>

        <div class="grid dashboard-grid" style="margin-top:20px">
          <div class="main-column">
            <div class="panel recommend-banner">
              <div class="ai-orb"><span class="material-symbols-rounded">auto_awesome</span></div>
              <div>
                <h2><?= __('profile_ready') ?></h2>
                <p><?= __('profile_ready_desc') ?></p>
              </div>
            </div>
            <div class="panel panel-pad">
              <div class="panel-title">
                <h3><?= __('top_recommendations') ?></h3>
                <a class="text-link" href="recommendations.php"><?= __('view_all') ?></a>
              </div>
              <div class="internship-list">
                <?php foreach ($recs as $job):
                    $skills = skills_for($pdo, (int) $job['id']);
                ?>
                  <article class="internship-card">
                    <div class="company-logo logo-tile fig"><?= h($job['logo_initials'] ?: mb_substr($job['company_name'], 0, 1)) ?></div>
                    <div class="internship-info">
                      <span class="match-score"><?= (int) round((float) $job['match_score']) ?>% <?= __('match') ?></span>
                      <h3><?= h($job['title']) ?></h3>
                      <div class="company-line"><?= h($job['company_name']) ?></div>
                      <div class="job-meta">
                        <span><span class="material-symbols-rounded">location_on</span> <?= h($job['location']) ?></span>
                      </div>
                      <div class="skill-row">
                        <?php foreach ($skills as $sk): ?>
                          <span class="chip"><?= h($sk) ?></span>
                        <?php endforeach; ?>
                      </div>
                    </div>
                    <div class="card-actions">
                      <a class="btn btn-primary btn-sm" href="recommendations.php?view=<?= (int) $job['id'] ?>"><?= __('view_details') ?></a>
                    </div>
                  </article>
                <?php endforeach; ?>
                <?php if (!$recs): ?>
                  <div class="empty"><p><?= __('no_recommendations') ?></p></div>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <aside class="aside-column">
            <div class="panel panel-pad">
              <div class="panel-title">
                <h3><?= __('match_profile') ?></h3>
                <a class="text-link" href="profile.php"><?= __('edit_profile') ?></a>
              </div>
              <div class="ring-wrap">
                <div class="progress-ring" style="--p:<?= (int) round((float) ($mb['o'] ?? 0)) ?>">
                  <div>
                    <strong><?= (int) round((float) ($mb['o'] ?? 0)) ?>%</strong>
                    <span><?= __('overall') ?></span>
                  </div>
                </div>
                <div class="match-breakdown">
                  <div>
                    <div class="bar-label"><span><?= __('skills') ?></span><b><?= (int) round((float) ($mb['s'] ?? 0)) ?>%</b></div>
                    <div class="bar"><i style="width:<?= (int) round((float) ($mb['s'] ?? 0)) ?>%"></i></div>
                  </div>
                  <div>
                    <div class="bar-label"><span><?= __('experience') ?></span><b><?= (int) round((float) ($mb['e'] ?? 0)) ?>%</b></div>
                    <div class="bar"><i style="width:<?= (int) round((float) ($mb['e'] ?? 0)) ?>%"></i></div>
                  </div>
                  <div>
                    <div class="bar-label"><span><?= __('interests') ?></span><b><?= (int) round((float) ($mb['i'] ?? 0)) ?>%</b></div>
                    <div class="bar"><i style="width:<?= (int) round((float) ($mb['i'] ?? 0)) ?>%"></i></div>
                  </div>
                </div>
              </div>
            </div>
            <div class="panel panel-pad">
              <div class="panel-title"><h3><?= __('quick_actions') ?></h3></div>
              <div class="filter-stack">
                <a class="btn btn-outline btn-sm btn-block" href="cv.php"><?= __('upload_manage_cv') ?></a>
                <a class="btn btn-outline btn-sm btn-block" href="profile.php"><?= __('update_skills_profile') ?></a>
                <a class="btn btn-primary btn-sm btn-block" href="applications.php"><?= __('track_applications') ?></a>
              </div>
            </div>
          </aside>
        </div>
      </div>

    </section>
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
  </script>
</body>
</html>

