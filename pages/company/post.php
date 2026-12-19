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
require_once __DIR__ . '/../includes/services/RecommendationEngine.php';

$msg = '';
$error = '';

// Handle POST — create internship
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $loc = trim($_POST['location'] ?? '');

    if ($title === '' || $desc === '' || $loc === '') {
        $error = 'Please fill required fields';
    } else {
        $pdo->prepare(
            'INSERT INTO internships (
                 company_id,
                 title,
                 description,
                 requirements,
                 location,
                 work_type,
                 category,
                 duration_weeks,
                 status
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $companyId,
            $title,
            $desc,
            $_POST['requirements'] ?? null,
            $loc,
            $_POST['work_type'] ?? 'onsite',
            $_POST['category'] ?? 'software',
            (int) ($_POST['duration_weeks'] ?? 12),
            'active',
        ]);
        $iid = (int) $pdo->lastInsertId();

        // Link skills
        $skills = array_filter(
            array_map('trim', explode(',', $_POST['skills'] ?? ''))
        );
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
            'INSERT IGNORE INTO internship_skills (
                 internship_id,
                 skill_id
             ) VALUES (?, ?)'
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

            $link->execute([$iid, $sid]);
        }

        // Refresh recommendations
        foreach ($pdo->query('SELECT id FROM students')->fetchAll() as $s) {
            RecommendationEngine::generateForStudent((int) $s['id']);
        }

        header('Location: dashboard.php');
        exit;
    }
}

$active = 'post';
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Post Internship | InternMatch</title>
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
            <h1><?= __('post_internship_title') ?></h1>
            <p><?= __('publish_opportunity') ?></p>
          </div>
        </div>

        <?php if ($error): ?>
          <div class="demo-hint panel panel-pad" style="color:var(--danger);margin-bottom:14px">
            <?= h($error) ?>
          </div>
        <?php endif; ?>

        <form class="panel panel-pad" method="post" style="max-width:760px">
          <div class="field">
            <label><?= __('title') ?></label>
            <input class="input" style="padding-left:14px" name="title" required>
          </div>

          <div class="field">
            <label><?= __('description') ?></label>
            <textarea class="input" style="height:120px;padding:12px 14px" name="description" required></textarea>
          </div>

          <div class="field">
            <label><?= __('requirements') ?></label>
            <textarea class="input" style="height:90px;padding:12px 14px" name="requirements"></textarea>
          </div>

          <div class="register-grid">
            <div class="field">
              <label><?= __('location') ?></label>
              <input class="input" style="padding-left:14px" name="location" required>
            </div>
            <div class="field">
              <label><?= __('work_type') ?></label>
              <select class="select" name="work_type" style="height:48px">
                <option value="onsite"><?= __('onsite') ?></option>
                <option value="hybrid"><?= __('hybrid') ?></option>
                <option value="remote"><?= __('remote') ?></option>
              </select>
            </div>
          </div>

          <div class="register-grid">
            <div class="field">
              <label><?= __('category') ?></label>
              <select class="select" name="category" style="height:48px">
                <option value="software"><?= __('software') ?></option>
                <option value="data"><?= __('data') ?></option>
                <option value="design"><?= __('design') ?></option>
              </select>
            </div>
            <div class="field">
              <label><?= __('duration_weeks') ?></label>
              <input class="input" style="padding-left:14px" name="duration_weeks" type="number" value="12">
            </div>
          </div>

          <div class="field">
            <label><?= __('required_skills') ?></label>
            <input class="input" style="padding-left:14px" name="skills" placeholder="JavaScript, React, Git">
          </div>

          <button class="btn btn-primary" type="submit"><?= __('publish_internship') ?></button>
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
