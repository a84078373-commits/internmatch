<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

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

// Auth
if (!$user || ($user['role'] ?? '') !== 'company') {
    header('Location: ../auth/login.php');
    exit;
}

$pdo = Database::connection();
$companyId = (int) $user['profile_id'];

// Handle POST — update application status
if (isset($_POST['app_id'], $_POST['status'])) {
    $allowed = [
        'pending',
        'review',
        'shortlisted',
        'accepted',
        'rejected',
    ];

    if (in_array($_POST['status'], $allowed, true)) {
        $chk = $pdo->prepare(
            'SELECT a.id
             FROM applications a
             JOIN internships i ON i.id = a.internship_id
             WHERE a.id = ?
               AND i.company_id = ?'
        );
        $chk->execute([
            (int) $_POST['app_id'],
            $companyId,
        ]);

        if ($chk->fetch()) {
            $pdo->prepare(
                'UPDATE applications
                 SET status = ?
                 WHERE id = ?'
            )->execute([
                $_POST['status'],
                (int) $_POST['app_id'],
            ]);
        }
    }
}

// Stats
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM internships
     WHERE company_id = ?
       AND status = 'active'"
);
$stmt->execute([$companyId]);
$activeRoles = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM applications a
     JOIN internships i ON i.id = a.internship_id
     WHERE i.company_id = ?'
);
$stmt->execute([$companyId]);
$applicants = (int) $stmt->fetchColumn();

// Candidates
$stmt = $pdo->prepare(
    'SELECT
         a.id AS application_id,
         a.status,
         u.first_name,
         u.last_name,
         s.major,
         i.title,
         r.match_score
     FROM applications a
     JOIN internships i ON i.id = a.internship_id
     JOIN students s ON s.id = a.student_id
     JOIN users u ON u.id = s.user_id
     LEFT JOIN recommendations r
         ON r.student_id = a.student_id
        AND r.internship_id = a.internship_id
     WHERE i.company_id = ?
     ORDER BY r.match_score DESC, a.applied_at DESC
     LIMIT 10'
);
$stmt->execute([$companyId]);
$candidates = $stmt->fetchAll();

// Jobs
$stmt = $pdo->prepare(
    'SELECT
         i.*,
         (
             SELECT COUNT(*)
             FROM applications a
             WHERE a.internship_id = i.id
         ) AS applicants,
         (
             SELECT COUNT(*)
             FROM applications a
             WHERE a.internship_id = i.id
               AND a.status = \'shortlisted\'
         ) AS shortlisted
     FROM internships i
     WHERE i.company_id = ?
     ORDER BY i.posted_at DESC'
);
$stmt->execute([$companyId]);
$jobs = $stmt->fetchAll();

$active = 'company';
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Company Dashboard | InternMatch</title>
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
      <div class="sidebar-caption"><?= __('employer_portal') ?></div>
      <nav class="side-nav">
        <a class="side-link <?= $active === 'company' ? 'active' : '' ?>" href="dashboard.php">
          <span class="material-symbols-rounded">space_dashboard</span>
          <span><?= __('dashboard') ?></span>
        </a>
        <a class="side-link <?= $active === 'post' ? 'active' : '' ?>" href="post.php">
          <span class="material-symbols-rounded">add_box</span>
          <span><?= __('post_internship') ?></span>
        </a>
        <div class="side-divider"></div>
        <a class="side-link" href="../auth/logout.php">
          <span class="material-symbols-rounded">logout</span>
          <span><?= __('log_out') ?></span>
        </a>
      </nav>
    </aside>

    <section class="app-main">
      <header class="app-header">
        <?= lang_switcher_html() ?>
        <div class="greeting">
          <strong><?= __('welcome_back_company') ?>، <?= h($user['company_name'] ?? __('company')) ?></strong>
          <span><?= __('review_pipeline') ?></span>
        </div>
        <div class="user-menu">
          <div class="avatar company"><?= h(mb_strtoupper(mb_substr($user['company_name'] ?? 'CO', 0, 2))) ?></div>
          <div class="user-meta">
            <strong><?= h($user['company_name'] ?? '') ?></strong>
            <span><?= __('company_account') ?></span>
          </div>
        </div>
      </header>

      <div class="app-content">
        <div class="content-head">
          <div>
            <h1><?= __('company_dashboard') ?></h1>
            <p><?= __('manage_roles') ?></p>
          </div>
          <a class="btn btn-primary" href="post.php"><?= __('post_internship_title') ?></a>
        </div>

        <div class="panel welcome-card">
          <div>
            <h2><?= __('meet_candidates') ?></h2>
            <p>You have <b><?= $applicants ?></b> applicants across <b><?= $activeRoles ?></b> active roles.</p>
          </div>
          <a class="btn btn-gold" href="#candidates"><?= __('explore_talent') ?></a>
        </div>

        <div class="grid grid-4" style="margin-top:20px">
          <div class="panel metric-card">
            <div class="metric-icon"><span class="material-symbols-rounded">business_center</span></div>
            <div class="metric"><strong><?= $activeRoles ?></strong><span><?= __('active_roles') ?></span></div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon gold"><span class="material-symbols-rounded">group</span></div>
            <div class="metric"><strong><?= $applicants ?></strong><span><?= __('applicants') ?></span></div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon purple"><span class="material-symbols-rounded">workspace_premium</span></div>
            <div class="metric"><strong><?= count($jobs) ?></strong><span><?= __('posted_roles') ?></span></div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon blue"><span class="material-symbols-rounded">schedule</span></div>
            <div class="metric"><strong><?= count($candidates) ?></strong><span><?= __('recent_candidates') ?></span></div>
          </div>
        </div>

        <div class="grid grid-2" style="margin-top:20px">
          <div class="panel panel-pad" id="candidates">
            <div class="panel-title"><h3><?= __('candidates') ?></h3></div>
            <?php foreach ($candidates as $c): ?>
              <div class="candidate">
                <div class="candidate-avatar"><?= h(mb_strtoupper(mb_substr($c['first_name'], 0, 1) . mb_substr($c['last_name'], 0, 1))) ?></div>
                <div>
                  <strong><?= h($c['first_name'] . ' ' . $c['last_name']) ?></strong>
                  <span><?= h($c['major'] . ' · ' . $c['title']) ?></span>
                </div>
                <div style="text-align:right">
                  <div class="score"><?= (int) round((float) ($c['match_score'] ?? 0)) ?>%</div>
                  <form method="post" style="margin-top:6px">
                    <input type="hidden" name="app_id" value="<?= (int) $c['application_id'] ?>">
                    <select class="select" name="status" style="height:32px;font-size:10px" onchange="this.form.submit()">
                      <?php foreach (['pending', 'review', 'shortlisted', 'accepted', 'rejected'] as $s): ?>
                        <option value="<?= $s ?>" <?= $c['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
            <?php if (!$candidates): ?>
              <p class="empty"><?= __('no_applications_yet') ?></p>
            <?php endif; ?>
          </div>

          <div class="panel panel-pad">
            <div class="panel-title">
              <h3><?= __('active_internships') ?></h3>
              <a class="text-link" href="post.php"><?= __('post_new') ?></a>
            </div>
            <?php foreach ($jobs as $j): ?>
              <div class="job-row">
                <div>
                  <h4><?= h($j['title']) ?></h4>
                  <p><?= h($j['location']) ?></p>
                </div>
                <div class="job-stat"><strong><?= (int) $j['applicants'] ?></strong><span><?= __('applicants') ?></span></div>
                <div class="job-stat"><strong><?= (int) $j['shortlisted'] ?></strong><span>Shortlisted</span></div>
                <span class="status status-accepted"><?= h($j['status']) ?></span>
                <span></span>
              </div>
            <?php endforeach; ?>
            <?php if (!$jobs): ?>
              <div class="empty"><p><?= __('no_internships_yet') ?></p></div>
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
