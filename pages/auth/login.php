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

// Auth — already logged in
if ($user) {
    $to = match ($user['role']) {
        'company' => '../company/dashboard.php',
        'admin' => '../admin/dashboard.php',
        default => '../student/dashboard.php',
    };
    header('Location: ' . $to);
    exit;
}

$error = '';
$role = $_POST['role'] ?? 'student';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'student';

    $pdo = Database::connection();
    $stmt = $pdo->prepare(
        'SELECT *
         FROM users
         WHERE email = ?'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if (
        !$row
        || !(int) $row['is_active']
        || !password_verify($password, $row['password_hash'])
    ) {
        $error = __('invalid_credentials');
    } elseif ($role !== $row['role']) {
        $error = __('role_mismatch');
    } else {
        // Load role profile
        $profileId = null;
        $companyName = null;
        $title = null;

        if ($row['role'] === 'student') {
            $p = $pdo->prepare(
                'SELECT id
                 FROM students
                 WHERE user_id = ?'
            );
            $p->execute([$row['id']]);
            $profileId = (int) ($p->fetch()['id'] ?? 0);
        } elseif ($row['role'] === 'company') {
            $p = $pdo->prepare(
                'SELECT id, company_name
                 FROM companies
                 WHERE user_id = ?'
            );
            $p->execute([$row['id']]);
            $c = $p->fetch();
            $profileId = (int) ($c['id'] ?? 0);
            $companyName = $c['company_name'] ?? null;
        } else {
            $p = $pdo->prepare(
                'SELECT id, title
                 FROM admins
                 WHERE user_id = ?'
            );
            $p->execute([$row['id']]);
            $a = $p->fetch();
            $profileId = (int) ($a['id'] ?? 0);
            $title = $a['title'] ?? 'Admin';
        }

        set_auth_user([
            'id' => $row['id'],
            'email' => $row['email'],
            'role' => $row['role'],
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'profile_id' => $profileId,
            'company_name' => $companyName,
            'title' => $title,
        ]);

        $to = match ($row['role']) {
            'company' => '../company/dashboard.php',
            'admin' => '../admin/dashboard.php',
            default => '../student/dashboard.php',
        };
        header('Location: ' . $to);
        exit;
    }
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login | InternMatch</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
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

  <main class="auth-page">
    <aside class="auth-visual">
      <div class="brand auth-brand">InternMatch<span class="brand-dot">.</span></div>
      <div class="auth-tagline"><?= __('brand_tagline') ?></div>
      <div class="auth-copy">
        <h1><?= __('login_subtitle') ?></h1>
        <p><?= __('hero_copy') ?></p>
      </div>
    </aside>

    <section class="auth-form-side">
      <form class="auth-card" method="post" action="">
        <div style="display:flex;justify-content:flex-end;margin-bottom:12px">
          <?= lang_switcher_html() ?>
        </div>

        <h2><?= __('welcome_back') ?></h2>
        <p class="auth-subtitle"><?= __('login_subtitle') ?></p>

        <?php if ($error): ?>
          <div class="demo-hint panel panel-pad" style="margin-bottom:14px;color:var(--danger)">
            <?= h($error) ?>
          </div>
        <?php endif; ?>

        <div class="role-label"><?= __('logging_as') ?></div>
        <div class="role-tabs">
          <?php
          $roles = [
              ['student', 'school', 'Student'],
              ['company', 'business_center', 'Company'],
              ['admin', 'account_balance', 'University'],
          ];
          foreach ($roles as [$id, $ic, $label]):
              $active = $role === $id ? 'active' : '';
              $checked = $role === $id ? 'checked' : '';
          ?>
            <label class="role-tab <?= $active ?>">
              <input type="radio" name="role" value="<?= $id ?>" <?= $checked ?> hidden>
              <span class="material-symbols-rounded"><?= $ic ?></span>
              <span><?= $label ?></span>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="field">
          <label><?= __('email') ?></label>
          <div class="input-wrap">
            <span class="material-symbols-rounded">mail</span>
            <input
              class="input"
              type="email"
              name="email"
              value="<?= h($_POST['email'] ?? '') ?>"
              required
            >
          </div>
        </div>

        <div class="field">
          <label><?= __('password') ?></label>
          <div class="input-wrap">
            <span class="material-symbols-rounded">lock</span>
            <input class="input" type="password" name="password" required>
            <button class="password-toggle" type="button">
              <span class="material-symbols-rounded">visibility</span>
            </button>
          </div>
        </div>

        <div class="demo-hint panel panel-pad" style="margin-bottom:16px;padding:12px 14px;font-size:11px;color:var(--muted)">
          <?= __('demo_accounts') ?> <b>password123</b>
        </div>

        <button class="btn btn-primary btn-block" type="submit">
          <?= __('log_in') ?>
          <span class="material-symbols-rounded">arrow_forward</span>
        </button>

        <p class="auth-switch">
          <?= __('no_account') ?>
          <a class="text-link" href="register.php"><?= __('sign_up') ?></a>
        </p>
        <p class="auth-switch">
          <a class="text-link" href="../../index.php"><?= __('back_home') ?></a>
        </p>
      </form>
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

    document.querySelectorAll('input[name=role]').forEach((radio) => {
      radio.addEventListener('change', () => {
        document.querySelectorAll('.role-tab').forEach((tab) => {
          tab.classList.toggle('active', tab.querySelector('input').checked);
        });
      });
    });
  </script>
</body>
</html>
