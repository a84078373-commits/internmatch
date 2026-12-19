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
$filter = $_GET['status'] ?? 'all';

// Load data
$sql = 'SELECT a.*,
               i.title,
               c.company_name,
               c.logo_initials
        FROM applications a
        JOIN internships i ON i.id = a.internship_id
        JOIN companies c ON c.id = i.company_id
        WHERE a.student_id = ?';
$params = [$studentId];

if ($filter !== 'all') {
    $sql .= ' AND a.status = ?';
    $params[] = $filter;
}

$sql .= ' ORDER BY a.applied_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Stats
$stTotal = $pdo->prepare(
    'SELECT COUNT(*)
     FROM applications
     WHERE student_id = ?'
);
$stTotal->execute([$studentId]);
$total = (int) $stTotal->fetchColumn();

$stInProg = $pdo->prepare(
    "SELECT COUNT(*)
     FROM applications
     WHERE student_id = ?
       AND status IN ('pending', 'review', 'shortlisted')"
);
$stInProg->execute([$studentId]);
$inProg = (int) $stInProg->fetchColumn();

$stAccepted = $pdo->prepare(
    "SELECT COUNT(*)
     FROM applications
     WHERE student_id = ?
       AND status = 'accepted'"
);
$stAccepted->execute([$studentId]);
$accepted = (int) $stAccepted->fetchColumn();

$active = 'applications';
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Applications | InternMatch</title>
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
            <h1><?= __('my_applications') ?></h1>
            <p><?= __('track_every_step') ?></p>
          </div>
          <a class="btn btn-primary" href="recommendations.php"><?= __('find_internships') ?></a>
        </div>

        <div class="grid grid-4">
          <div class="panel metric-card">
            <div class="metric-icon"><span class="material-symbols-rounded">send</span></div>
            <div class="metric"><strong><?= $total ?></strong><span><?= __('total') ?></span></div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon gold"><span class="material-symbols-rounded">hourglass_top</span></div>
            <div class="metric"><strong><?= $inProg ?></strong><span><?= __('in_progress') ?></span></div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon purple"><span class="material-symbols-rounded">workspace_premium</span></div>
            <div class="metric"><strong><?= $accepted ?></strong><span><?= __('offers') ?></span></div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon blue"><span class="material-symbols-rounded">analytics</span></div>
            <div class="metric">
              <strong><?= $total ? round($accepted / $total * 100) . '%' : '0%' ?></strong>
              <span><?= __('acceptance') ?></span>
            </div>
          </div>
        </div>

        <div class="panel" style="margin-top:20px">
          <div class="panel-title" style="padding:18px 20px 0">
            <h3><?= __('application_history') ?></h3>
            <div class="tabs">
              <?php foreach ([['all', 'All'], ['pending', 'Pending'], ['review', 'In review'], ['shortlisted', 'Shortlisted'], ['accepted', 'Accepted']] as [$id, $label]): ?>
                <a class="tab <?= $filter === $id ? 'active' : '' ?>" href="?status=<?= $id ?>"><?= $label ?></a>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="application-table">
            <table class="data-table">
              <thead>
                <tr>
                  <th><?= __('opportunity') ?></th>
                  <th><?= __('applied') ?></th>
                  <th><?= __('status') ?></th>
                  <th><?= __('progress') ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $a):
                    $p = progress_from_status($a['status']);
                ?>
                  <tr>
                    <td>
                      <div class="table-job">
                        <div class="company-logo logo-tile fig"><?= h($a['logo_initials'] ?: '?') ?></div>
                        <div>
                          <strong><?= h($a['title']) ?></strong>
                          <span><?= h($a['company_name']) ?></span>
                        </div>
                      </div>
                    </td>
                    <td><?= h(date('M j, Y', strtotime($a['applied_at']))) ?></td>
                    <td>
                      <span class="status status-<?= h($a['status'] === 'pending' ? 'review' : $a['status']) ?>"><?= h(status_label($a['status'])) ?></span>
                    </td>
                    <td>
                      <div class="timeline">
                        <span class="timeline-step done">✓</span>
                        <i class="timeline-line <?= $p > 1 ? 'done' : '' ?>"></i>
                        <span class="timeline-step <?= $p > 1 ? 'done' : '' ?>"><?= $p > 1 ? '✓' : '2' ?></span>
                        <i class="timeline-line <?= $p > 2 ? 'done' : '' ?>"></i>
                        <span class="timeline-step <?= $p > 2 ? 'done' : '' ?>"><?= $p > 2 ? '✓' : '3' ?></span>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php if (!$rows): ?>
              <div class="empty"><p><?= __('no_apps_status') ?></p></div>
            <?php endif; ?>
          </div>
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

