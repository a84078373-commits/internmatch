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

// Load data
$st = $pdo->prepare(
    'SELECT s.*,
            u.first_name,
            u.last_name,
            u.phone
     FROM students s
     JOIN users u ON u.id = s.user_id
     WHERE s.id = ?'
);
$st->execute([$studentId]);
$profile = $st->fetch();

$sk = $pdo->prepare(
    'SELECT sk.name
     FROM student_skills ss
     JOIN skills sk ON sk.id = ss.skill_id
     WHERE ss.student_id = ?'
);
$sk->execute([$studentId]);
$skillStr = implode(', ', array_column($sk->fetchAll(), 'name'));
$msg = '';

// Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $skills = array_filter(array_map('trim', explode(',', $_POST['skills'] ?? '')));

    $updStudent = $pdo->prepare(
        'UPDATE students
         SET university = ?,
             major = ?,
             gpa = ?,
             graduation_year = ?,
             bio = ?,
             interests = ?,
             location = ?,
             profile_completion = ?
         WHERE id = ?'
    );
    $updStudent->execute([
        $_POST['university'] ?? 'University of Hail',
        $_POST['major'] ?? null,
        $_POST['gpa'] ?: null,
        $_POST['graduation_year'] ?: null,
        $_POST['bio'] ?? null,
        $_POST['interests'] ?? null,
        $_POST['location'] ?? null,
        min(100, 40 + count($skills) * 5),
        $studentId,
    ]);

    $updUser = $pdo->prepare(
        'UPDATE users
         SET first_name = ?,
             last_name = ?,
             phone = ?
         WHERE id = ?'
    );
    $updUser->execute([
        $_POST['first_name'],
        $_POST['last_name'],
        $_POST['phone'] ?? null,
        $user['id'],
    ]);

    $pdo->prepare(
        'DELETE FROM student_skills
         WHERE student_id = ?'
    )->execute([$studentId]);

    $find = $pdo->prepare(
        'SELECT id
         FROM skills
         WHERE LOWER(name) = LOWER(?)'
    );
    $ins = $pdo->prepare(
        'INSERT INTO skills (name, category)
         VALUES (?, ?)'
    );
    $link = $pdo->prepare(
        'INSERT INTO student_skills (student_id, skill_id, proficiency)
         VALUES (?, ?, ?)'
    );

    foreach ($skills as $name) {
        $find->execute([$name]);
        $row = $find->fetch();

        if (!$row) {
            $ins->execute([$name, 'software']);
            $sid = (int) $pdo->lastInsertId();
        } else {
            $sid = (int) $row['id'];
        }

        $link->execute([$studentId, $sid, 'intermediate']);
    }

    RecommendationEngine::generateForStudent($studentId);
    $user['first_name'] = $_POST['first_name'];
    $user['last_name'] = $_POST['last_name'];
    set_auth_user($user);
    $msg = 'Profile updated';

    $st->execute([$studentId]);
    $profile = $st->fetch();
    $skillStr = implode(', ', $skills);
}

$active = 'profile';
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Profile | InternMatch</title>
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
            <h1><?= __('my_profile') ?></h1>
            <p><?= __('keep_data_updated') ?></p>
          </div>
        </div>

        <?php if ($msg): ?>
          <script>
            document.addEventListener('DOMContentLoaded', () => {
              toast(<?= json_encode($msg) ?>);
            });
          </script>
        <?php endif; ?>

        <form class="panel panel-pad" method="post" style="max-width:760px">
          <div class="register-grid">
            <div class="field">
              <label><?= __('first_name') ?></label>
              <input class="input" style="padding-left:14px" name="first_name" value="<?= h($profile['first_name']) ?>" required>
            </div>
            <div class="field">
              <label><?= __('last_name') ?></label>
              <input class="input" style="padding-left:14px" name="last_name" value="<?= h($profile['last_name']) ?>" required>
            </div>
          </div>
          <div class="register-grid">
            <div class="field">
              <label><?= __('major') ?></label>
              <input class="input" style="padding-left:14px" name="major" value="<?= h($profile['major']) ?>">
            </div>
            <div class="field">
              <label><?= __('gpa') ?></label>
              <input class="input" style="padding-left:14px" name="gpa" type="number" step="0.01" value="<?= h($profile['gpa']) ?>">
            </div>
          </div>
          <div class="register-grid">
            <div class="field">
              <label><?= __('graduation_year') ?></label>
              <input class="input" style="padding-left:14px" name="graduation_year" value="<?= h($profile['graduation_year']) ?>">
            </div>
            <div class="field">
              <label><?= __('location') ?></label>
              <input class="input" style="padding-left:14px" name="location" value="<?= h($profile['location']) ?>">
            </div>
          </div>
          <div class="field">
            <label><?= __('university_label') ?></label>
            <input class="input" style="padding-left:14px" name="university" value="<?= h($profile['university']) ?>">
          </div>
          <div class="field">
            <label><?= __('phone') ?></label>
            <input class="input" style="padding-left:14px" name="phone" value="<?= h($profile['phone']) ?>">
          </div>
          <div class="field">
            <label><?= __('interests_label') ?></label>
            <input class="input" style="padding-left:14px" name="interests" value="<?= h($profile['interests']) ?>">
          </div>
          <div class="field">
            <label><?= __('skills_comma') ?></label>
            <input class="input" style="padding-left:14px" name="skills" value="<?= h($skillStr) ?>">
          </div>
          <div class="field">
            <label><?= __('bio') ?></label>
            <textarea class="input" style="height:110px;padding:12px 14px" name="bio"><?= h($profile['bio']) ?></textarea>
          </div>
          <button class="btn btn-primary" type="submit"><?= __('save_profile') ?></button>
        </form>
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

