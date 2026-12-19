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
if (!$user || ($user['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$pdo = Database::connection();

// Handle GET — toggle user active flag
if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];
    $pdo->prepare(
        'UPDATE users
         SET is_active = 1 - is_active
         WHERE id = ?
           AND role <> ?'
    )->execute([
        $id,
        'admin',
    ]);
    header('Location: dashboard.php');
    exit;
}

// Stats
$stats = [
    'students' => (int) $pdo->query(
        "SELECT COUNT(*)
         FROM users
         WHERE role = 'student'
           AND is_active = 1"
    )->fetchColumn(),
    'companies' => (int) $pdo->query(
        "SELECT COUNT(*)
         FROM users
         WHERE role = 'company'
           AND is_active = 1"
    )->fetchColumn(),
    'internships' => (int) $pdo->query(
        "SELECT COUNT(*)
         FROM internships
         WHERE status = 'active'"
    )->fetchColumn(),
    'accepted' => (int) $pdo->query(
        "SELECT COUNT(*)
         FROM applications
         WHERE status = 'accepted'"
    )->fetchColumn(),
];

$stats['placement_rate'] = $stats['students'] > 0
    ? (int) round($stats['accepted'] / max(1, $stats['students']) * 100)
    : 0;

// Programs
$programs = $pdo->query(
    "SELECT
         COALESCE(s.major, 'Undeclared') AS major,
         COUNT(*) AS total,
         SUM(
             CASE
                 WHEN EXISTS (
                     SELECT 1
                     FROM applications a
                     WHERE a.student_id = s.id
                       AND a.status = 'accepted'
                 ) THEN 1
                 ELSE 0
             END
         ) AS placed
     FROM students s
     GROUP BY COALESCE(s.major, 'Undeclared')
     ORDER BY total DESC"
)->fetchAll();

// Users
$users = $pdo->query(
    'SELECT
         id,
         email,
         role,
         first_name,
         last_name,
         is_active,
         created_at
     FROM users
     ORDER BY created_at DESC'
)->fetchAll();

$active = 'admin';
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>University Dashboard | InternMatch</title>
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
      <div class="sidebar-caption"><?= __('university_portal') ?></div>
      <nav class="side-nav">
        <a class="side-link active" href="dashboard.php">
          <span class="material-symbols-rounded">space_dashboard</span>
          <span><?= __('overview') ?></span>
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
          <strong><?= __('university_overview') ?></strong>
          <span><?= __('monitor_outcomes') ?></span>
        </div>
        <div class="user-menu">
          <div class="avatar admin"><?= h(mb_strtoupper(mb_substr($user['first_name'] ?? 'A', 0, 1) . mb_substr($user['last_name'] ?? '', 0, 1))) ?></div>
          <div class="user-meta">
            <strong><?= h(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></strong>
            <span><?= h($user['title'] ?? 'Admin') ?></span>
          </div>
        </div>
      </header>

      <div class="app-content">
        <div class="content-head">
          <div>
            <h1><?= __('university_overview') ?></h1>
            <p><?= __('students_companies_stats') ?></p>
          </div>
          <a class="btn btn-outline" href="#users-table">Export report</a>
        </div>

        <div class="grid grid-4">
          <div class="panel metric-card">
            <div class="metric-icon"><span class="material-symbols-rounded">school</span></div>
            <div class="metric"><strong><?= $stats['students'] ?></strong><span><?= __('students') ?></span></div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon gold"><span class="material-symbols-rounded">domain</span></div>
            <div class="metric"><strong><?= $stats['companies'] ?></strong><span><?= __('companies') ?></span></div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon purple"><span class="material-symbols-rounded">business_center</span></div>
            <div class="metric"><strong><?= $stats['internships'] ?></strong><span><?= __('internships') ?></span></div>
          </div>
          <div class="panel metric-card">
            <div class="metric-icon blue"><span class="material-symbols-rounded">workspace_premium</span></div>
            <div class="metric"><strong><?= $stats['placement_rate'] ?>%</strong><span><?= __('placement') ?></span></div>
          </div>
        </div>

        <div class="grid grid-2" style="margin-top:20px">
          <div class="panel panel-pad">
            <div class="panel-title"><h3><?= __('programs') ?></h3></div>
            <div class="university-list">
              <?php foreach ($programs as $p):
                  $rate = $p['total'] > 0 ? (int) round($p['placed'] / $p['total'] * 100) : 0;
              ?>
                <div class="university">
                  <span class="material-symbols-rounded">computer</span>
                  <div>
                    <strong><?= h($p['major']) ?></strong>
                    <span><?= (int) $p['total'] ?> students آ· <?= $rate ?>% placement</span>
                    <div class="bar" style="margin-top:7px"><i style="width:<?= $rate ?>%"></i></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="panel panel-pad">
            <div class="panel-title" id="users-table"><h3><?= __('user_management') ?></h3></div>
            <table class="data-table">
              <thead>
                <tr>
                  <th><?= __('name') ?></th>
                  <th><?= __('email') ?></th>
                  <th><?= __('role') ?></th>
                  <th><?= __('status') ?></th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($users as $u): ?>
                  <tr>
                    <td><?= h($u['first_name'] . ' ' . $u['last_name']) ?></td>
                    <td><?= h($u['email']) ?></td>
                    <td><?= h($u['role']) ?></td>
                    <td><?= $u['is_active'] ? __('active') : __('disabled') ?></td>
                    <td>
                      <?php if ($u['role'] !== 'admin'): ?>
                        <a class="btn btn-sm btn-outline" href="?toggle=<?= (int) $u['id'] ?>">
                          <?= $u['is_active'] ? 'Disable' : 'Enable' ?>
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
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
