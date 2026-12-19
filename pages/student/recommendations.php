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
require_once __DIR__ . '/../includes/services/CvParser.php';

$msg = '';
$filter = $_GET['category'] ?? 'all';

// Actions
if (isset($_GET['apply'])) {
    $iid = (int) $_GET['apply'];

    $stCv = $pdo->prepare(
        'SELECT COUNT(*)
         FROM cvs
         WHERE student_id = ?'
    );
    $stCv->execute([$studentId]);
    $cvCount = (int) $stCv->fetchColumn();

    if ($cvCount === 0) {
        $msg = __('upload_cv_first');
    } else {
        try {
            $insApp = $pdo->prepare(
                'INSERT INTO applications (student_id, internship_id, status)
                 VALUES (?, ?, ?)'
            );
            $insApp->execute([$studentId, $iid, 'pending']);
            $msg = __('application_submitted');
        } catch (PDOException $e) {
            $msg = __('already_applied');
        }
    }
}

if (isset($_GET['save'])) {
    $insSave = $pdo->prepare(
        'INSERT IGNORE INTO saved_internships (student_id, internship_id)
         VALUES (?, ?)'
    );
    $insSave->execute([$studentId, (int) $_GET['save']]);
    $msg = __('internship_saved');
}

if (isset($_GET['unsave'])) {
    $delSave = $pdo->prepare(
        'DELETE FROM saved_internships
         WHERE student_id = ?
           AND internship_id = ?'
    );
    $delSave->execute([$studentId, (int) $_GET['unsave']]);
    $msg = __('removed_saved');
}

if (isset($_GET['refresh'])) {
    RecommendationEngine::generateForStudent($studentId);
    $msg = __('recs_refreshed');
}

// Load data
RecommendationEngine::generateForStudent($studentId);

$sql = "SELECT r.*,
               i.*,
               c.company_name,
               c.logo_initials,
               c.is_verified
        FROM recommendations r
        JOIN internships i ON i.id = r.internship_id
        JOIN companies c ON c.id = i.company_id
        WHERE r.student_id = ?
          AND i.status = 'active'";
$params = [$studentId];

if ($filter !== 'all') {
    $sql .= ' AND i.category = ?';
    $params[] = $filter;
}

$sql .= ' ORDER BY r.match_score DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$saved = $pdo->prepare(
    'SELECT internship_id
     FROM saved_internships
     WHERE student_id = ?'
);
$saved->execute([$studentId]);
$savedIds = array_map('intval', array_column($saved->fetchAll(), 'internship_id'));

$viewId = isset($_GET['view']) ? (int) $_GET['view'] : 0;
$view = null;

if ($viewId) {
    foreach ($items as $it) {
        if ((int) $it['id'] === $viewId) {
            $view = $it;
        }
    }
}

$active = 'recommendations';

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
  <title>Recommendations | InternMatch</title>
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
            <h1><?= __('ai_recommendations') ?></h1>
            <p><?= __('ranked_by') ?></p>
          </div>
          <a class="btn btn-outline" href="?refresh=1">
            <span class="material-symbols-rounded">refresh</span> <?= __('refresh') ?>
          </a>
        </div>

        <?php if ($msg): ?>
          <script>
            document.addEventListener('DOMContentLoaded', () => {
              toast(<?= json_encode($msg) ?>);
            });
          </script>
        <?php endif; ?>

        <div class="panel recommend-banner">
          <div class="ai-orb"><span class="material-symbols-rounded">psychology</span></div>
          <div>
            <h2><?= __('matches_potential') ?></h2>
            <p><?= __('found_matches') ?> (<b><?= count($items) ?></b>)</p>
          </div>
        </div>

        <div class="grid dashboard-grid" style="margin-top:20px">
          <section class="panel panel-pad">
            <div class="panel-title">
              <h3><?= __('recommended_internships') ?> <span class="match-pill"><?= count($items) ?> <?= __('matches_count') ?></span></h3>
            </div>
            <div class="internship-list">
              <?php foreach ($items as $job):
                  $skills = skills_for($pdo, (int) $job['id']);
                  $isSaved = in_array((int) $job['id'], $savedIds, true);
              ?>
                <article class="internship-card">
                  <div class="company-logo logo-tile fig"><?= h($job['logo_initials'] ?: '?') ?></div>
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
                    <p class="posted" style="margin-top:6px"><?= h($job['explanation'] ?? '') ?></p>
                  </div>
                  <div class="card-actions">
                    <a class="btn btn-primary btn-sm" href="?view=<?= (int) $job['id'] ?>&category=<?= h($filter) ?>"><?= __('view_details') ?></a>
                    <a class="posted" href="?<?= $isSaved ? 'unsave' : 'save' ?>=<?= (int) $job['id'] ?>"><?= $isSaved ? 'Saved' : 'Save' ?></a>
                  </div>
                </article>
              <?php endforeach; ?>
              <?php if (!$items): ?>
                <div class="empty"><p><?= __('no_matches_category') ?></p></div>
              <?php endif; ?>
            </div>
          </section>
          <aside class="aside-column">
            <div class="panel panel-pad">
              <div class="panel-title">
                <h3><?= __('filter') ?></h3>
                <a class="text-link" href="?category=all"><?= __('reset') ?></a>
              </div>
              <form method="get" class="filter-stack">
                <select class="select" name="category" onchange="this.form.submit()">
                  <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>><?= __('all_categories') ?></option>
                  <option value="design" <?= $filter === 'design' ? 'selected' : '' ?>><?= __('design') ?></option>
                  <option value="data" <?= $filter === 'data' ? 'selected' : '' ?>><?= __('data_analytics') ?></option>
                  <option value="software" <?= $filter === 'software' ? 'selected' : '' ?>><?= __('software') ?></option>
                </select>
              </form>
            </div>
          </aside>
        </div>
      </div>

    </section>
  </main>

  <?php if ($view):
      $vskills = skills_for($pdo, (int) $view['id']);
  ?>
    <div class="modal-backdrop" id="detail-modal">
      <article class="modal">
        <div class="modal-head">
          <div class="company-logo logo-tile fig"><?= h($view['logo_initials'] ?: '?') ?></div>
          <div>
            <span class="match-score"><?= (int) round((float) $view['match_score']) ?>% match</span>
            <h2><?= h($view['title']) ?></h2>
            <p><?= h($view['company_name']) ?> · <?= h($view['location']) ?></p>
          </div>
          <a class="close-btn" href="?category=<?= h($filter) ?>"><span class="material-symbols-rounded">close</span></a>
        </div>
        <div class="modal-section">
          <h3><?= __('about') ?></h3>
          <p><?= h($view['description']) ?></p>
          <h3>Skills</h3>
          <div class="skill-row">
            <?php foreach ($vskills as $sk): ?>
              <span class="chip">✓ <?= h($sk) ?></span>
            <?php endforeach; ?>
          </div>
          <h3><?= __('why_match') ?></h3>
          <p><?= h($view['explanation'] ?? '') ?></p>
        </div>
        <div class="modal-actions">
          <a class="btn btn-primary" href="?apply=<?= (int) $view['id'] ?>"><?= __('apply_now') ?></a>
          <a class="btn btn-outline" href="?category=<?= h($filter) ?>"><?= __('close') ?></a>
        </div>
      </article>
    </div>
  <?php endif; ?>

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

