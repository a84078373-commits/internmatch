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
    header('Location: ../student/dashboard.php');
    exit;
}

$error = '';
$role = $_POST['role'] ?? 'student';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? 'student';
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $email = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $companyName = trim($_POST['company_name'] ?? '');
    $major = trim($_POST['major'] ?? '');

    if (!in_array($role, ['student', 'company'], true)) {
        $error = 'Invalid role';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters';
    } elseif ($role === 'company' && $companyName === '') {
        $error = 'Company name is required';
    } else {
        $pdo = Database::connection();

        $exists = $pdo->prepare(
            'SELECT id
             FROM users
             WHERE email = ?'
        );
        $exists->execute([$email]);

        if ($exists->fetch()) {
            $error = 'Email already registered';
        } else {
            $pdo->beginTransaction();

            try {
                // Create user
                $pdo->prepare(
                    'INSERT INTO users (
                         email,
                         password_hash,
                         role,
                         first_name,
                         last_name
                     ) VALUES (?, ?, ?, ?, ?)'
                )->execute([
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role,
                    $first,
                    $last,
                ]);
                $uid = (int) $pdo->lastInsertId();

                if ($role === 'student') {
                    $pdo->prepare(
                        'INSERT INTO students (
                             user_id,
                             university,
                             major
                         ) VALUES (?, ?, ?)'
                    )->execute([
                        $uid,
                        'University of Hail',
                        $major ?: null,
                    ]);
                    $profileId = (int) $pdo->lastInsertId();

                    set_auth_user([
                        'id' => $uid,
                        'email' => $email,
                        'role' => $role,
                        'first_name' => $first,
                        'last_name' => $last,
                        'profile_id' => $profileId,
                    ]);

                    $pdo->commit();
                    header('Location: ../student/dashboard.php');
                    exit;
                } else {
                    $pdo->prepare(
                        'INSERT INTO companies (
                             user_id,
                             company_name,
                             logo_initials,
                             is_verified
                         ) VALUES (?, ?, ?, 0)'
                    )->execute([
                        $uid,
                        $companyName,
                        strtoupper(mb_substr($companyName, 0, 2)),
                    ]);
                    $profileId = (int) $pdo->lastInsertId();

                    set_auth_user([
                        'id' => $uid,
                        'email' => $email,
                        'role' => $role,
                        'first_name' => $first,
                        'last_name' => $last,
                        'profile_id' => $profileId,
                        'company_name' => $companyName,
                    ]);

                    $pdo->commit();
                    header('Location: ../company/dashboard.php');
                    exit;
                }
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Registration failed';
            }
        }
    }
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Register | InternMatch</title>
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
<body class="">
  <div id="toast" class="toast"></div>

  <main class="auth-page">
    <aside class="auth-visual">
      <div class="brand auth-brand">InternMatch<span class="brand-dot">.</span></div>
      <div class="auth-tagline"><?= __('brand_tagline') ?></div>
      <div class="auth-copy">
        <h1><?= __('create_your_account') ?></h1>
        <p><?= __('register_subtitle') ?></p>
      </div>
    </aside>

    <section class="auth-form-side">
      <form class="auth-card register-card" method="post">
        <h2><?= __('create_your_account') ?></h2>
        <p class="auth-subtitle"><?= __('register_subtitle') ?></p>

        <?php if ($error): ?>
          <div class="demo-hint panel panel-pad" style="margin-bottom:14px;color:var(--danger)">
            <?= h($error) ?>
          </div>
        <?php endif; ?>

        <div class="role-label"><?= __('join_as') ?></div>
        <div class="role-tabs">
          <?php
          $roles = [
              ['student', 'school', 'Student'],
              ['company', 'business_center', 'Company'],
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

        <div class="register-grid">
          <div class="field">
            <label><?= __('first_name') ?></label>
            <div class="input-wrap">
              <span class="material-symbols-rounded">person</span>
              <input
                class="input"
                name="first_name"
                value="<?= h($_POST['first_name'] ?? '') ?>"
                required
              >
            </div>
          </div>
          <div class="field">
            <label><?= __('last_name') ?></label>
            <div class="input-wrap">
              <span class="material-symbols-rounded">person</span>
              <input
                class="input"
                name="last_name"
                value="<?= h($_POST['last_name'] ?? '') ?>"
                required
              >
            </div>
          </div>
        </div>

        <div class="field" id="company-field" style="<?= $role === 'company' ? '' : 'display:none' ?>">
          <label><?= __('company_name') ?></label>
          <div class="input-wrap">
            <span class="material-symbols-rounded">apartment</span>
            <input class="input" name="company_name" value="<?= h($_POST['company_name'] ?? '') ?>">
          </div>
        </div>

        <div class="field" id="major-field" style="<?= $role === 'student' ? '' : 'display:none' ?>">
          <label><?= __('major') ?></label>
          <div class="input-wrap">
            <span class="material-symbols-rounded">school</span>
            <input class="input" name="major" value="<?= h($_POST['major'] ?? '') ?>">
          </div>
        </div>

        <div class="field">
          <label>Email</label>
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
            <input class="input" type="password" name="password" minlength="8" required>
            <button class="password-toggle" type="button">
              <span class="material-symbols-rounded">visibility</span>
            </button>
          </div>
        </div>

        <button class="btn btn-primary btn-block" type="submit">
          <?= __('create_account_btn') ?>
          <span class="material-symbols-rounded">arrow_forward</span>
        </button>

        <p class="auth-switch">
          <?= __('already_account') ?>
          <a class="text-link" href="login.php"><?= __('log_in') ?></a>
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
        const role = document.querySelector('input[name=role]:checked').value;
        document.getElementById('company-field').style.display = role === 'company' ? '' : 'none';
        document.getElementById('major-field').style.display = role === 'student' ? '' : 'none';
      });
    });
  </script>
</body>
</html>
