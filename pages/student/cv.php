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
$extracted = [];
$uploadOk = false;
$mlMeta = null;
$config = app_config();
$allowedExt = ['pdf', 'txt', 'doc', 'docx'];
$allowedMime = $config['app']['allowed_cv_types'] ?? [];

// Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['cv'])) {
    $file = $_FILES['cv'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) ?: '';

    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > $config['app']['max_upload_bytes']) {
        $msg = __('cv_upload_failed');
    } elseif (!in_array($ext, $allowedExt, true)) {
        $msg = __('cv_type_invalid');
    } else {
        if (!is_dir($config['app']['upload_dir'])) {
            mkdir($config['app']['upload_dir'], 0775, true);
        }

        $stored = 'cv_' . $studentId . '_' . time() . '.' . $ext;
        $dest = $config['app']['upload_dir'] . DIRECTORY_SEPARATOR . $stored;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $msg = __('cv_store_failed');
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($dest) ?: 'application/octet-stream';

            // Allow by extension; also accept if MIME matches whitelist when detectable
            if (
                $allowedMime
                && !in_array($mime, $allowedMime, true)
                && !in_array($ext, ['txt', 'pdf', 'doc', 'docx'], true)
            ) {
                @unlink($dest);
                $msg = __('cv_type_invalid');
            } else {
                $text = CvParser::extractText($dest, $mime, $file['name']);
                $extracted = CvParser::extractSkills($text, $dest);
                CvParser::syncSkillsToStudent($studentId, $extracted);

                $ins = $pdo->prepare(
                    'INSERT INTO cvs (
                         student_id,
                         original_name,
                         stored_name,
                         mime_type,
                         file_size,
                         extracted_text,
                         extracted_skills,
                         is_public
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $studentId,
                    $file['name'],
                    $stored,
                    $mime,
                    (int) $file['size'],
                    mb_substr($text, 0, 20000),
                    implode(', ', $extracted),
                    isset($_POST['is_public']) ? 1 : 0,
                ]);

                RecommendationEngine::generateForStudent($studentId);
                $msg = __('cv_uploaded');
                $uploadOk = true;
                $mlMeta = CvParser::$lastAnalysisMeta;
            }
        }
    }
}

// Load data
$cvs = $pdo->prepare(
    'SELECT *
     FROM cvs
     WHERE student_id = ?
     ORDER BY uploaded_at DESC'
);
$cvs->execute([$studentId]);
$myCvs = $cvs->fetchAll();

$peers = $pdo->query(
    'SELECT c.*,
            u.first_name,
            u.last_name,
            s.major
     FROM cvs c
     JOIN students s ON s.id = c.student_id
     JOIN users u ON u.id = s.user_id
     WHERE c.is_public = 1
     ORDER BY c.uploaded_at DESC
     LIMIT 20'
)->fetchAll();

$active = 'cv';
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= __('my_cv') ?> | InternMatch</title>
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
            <h1><?= __('my_cv') ?></h1>
            <p><?= __('cv_subtitle') ?></p>
          </div>
        </div>

        <?php if ($msg): ?>
          <script>
            document.addEventListener('DOMContentLoaded', () => {
              toast(<?= json_encode($msg, JSON_UNESCAPED_UNICODE) ?>);
            });
          </script>
        <?php endif; ?>

        <?php if ($uploadOk): ?>
          <div class="panel panel-pad" style="margin-bottom:20px;border-color:var(--green-100);background:linear-gradient(150deg,#fff,#eaf7f1)">
            <div class="panel-title">
              <h3><?= __('analysis_result') ?></h3>
              <?php if (!empty($mlMeta['method'])): ?>
                <span class="match-pill"><?= h($mlMeta['method'] === 'php-fallback' ? __('method_php') : __('method_ml_nlp')) ?></span>
              <?php endif; ?>
            </div>
            <p style="margin:0 0 10px;color:var(--muted);font-size:13px"><?= __('analysis_hint') ?></p>
            <?php if (!empty($mlMeta['summary'])): ?>
              <p style="margin:0 0 12px;font-size:13px"><?= h($mlMeta['summary']) ?></p>
            <?php endif; ?>
            <strong style="display:block;margin-bottom:8px;font-size:13px"><?= __('skills_detected') ?></strong>
            <?php if ($extracted): ?>
              <div class="skill-row">
                <?php foreach ($extracted as $sk): ?>
                  <span class="chip"><?= h($sk) ?></span>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p style="margin:0;color:var(--danger);font-size:13px"><?= __('no_skills_detected') ?></p>
            <?php endif; ?>
            <?php if (!empty($mlMeta['keywords'])): ?>
              <strong style="display:block;margin:14px 0 8px;font-size:13px"><?= __('nlp_keywords') ?></strong>
              <div class="skill-row">
                <?php foreach ($mlMeta['keywords'] as $kw): ?>
                  <span class="chip"><?= h($kw) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <p style="margin:14px 0 0">
              <a class="btn btn-primary btn-sm" href="recommendations.php"><?= __('recommendations') ?></a>
            </p>
          </div>
        <?php endif; ?>

        <div class="grid grid-2">
          <form class="panel panel-pad" method="post" enctype="multipart/form-data">
            <h3 style="margin-top:0;font:800 16px Manrope"><?= __('upload_cv') ?></h3>
            <p style="color:var(--muted);font-size:12px"><?= __('cv_formats') ?></p>
            <div class="field">
              <label><?= __('cv_file') ?></label>
              <input class="input" style="padding:10px 14px;height:auto" type="file" name="cv" accept=".pdf,.txt,.doc,.docx" required>
            </div>
            <label class="checkbox" style="margin-bottom:16px">
              <input type="checkbox" name="is_public" value="1"> <?= __('make_visible_peers') ?>
            </label>
            <button class="btn btn-primary" type="submit"><?= __('upload_analyze') ?></button>
          </form>
          <div class="panel panel-pad">
            <div class="panel-title"><h3><?= __('your_uploaded_cvs') ?></h3></div>
            <div class="activity-list">
              <?php foreach ($myCvs as $c): ?>
                <div class="activity">
                  <div class="activity-icon"><span class="material-symbols-rounded">description</span></div>
                  <div>
                    <strong><?= h($c['original_name']) ?></strong>
                    <span><?= h($c['extracted_skills'] ?: __('no_skills_yet')) ?> · <?= h($c['uploaded_at']) ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
              <?php if (!$myCvs): ?>
                <div class="empty"><p><?= __('no_cv_yet') ?></p></div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="panel panel-pad" style="margin-top:20px">
          <div class="panel-title"><h3><?= __('peer_cvs') ?></h3></div>
          <div class="activity-list">
            <?php foreach ($peers as $c): ?>
              <div class="activity">
                <div class="activity-icon"><span class="material-symbols-rounded">group</span></div>
                <div>
                  <strong><?= h($c['first_name'] . ' ' . $c['last_name']) ?> · <?= h($c['major']) ?></strong>
                  <span><?= h($c['extracted_skills'] ?: $c['original_name']) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
            <?php if (!$peers): ?>
              <p class="empty"><?= __('no_peer_cvs') ?></p>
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

