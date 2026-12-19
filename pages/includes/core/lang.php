<?php
/**
 * InternMatch language loader
 * - Loads /lang/ar.php and /lang/en.php
 * - Exposes $lang, $currentLang, $direction
 * - Keeps __() for existing pages
 */

// pages/includes/core -> project root is 3 levels up
$GLOBALS['IM_LANG_ROOT'] = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'lang';

function init_language(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        if (function_exists('start_app_session')) {
            start_app_session();
        } else {
            session_start();
        }
    }

    $supported = ['ar', 'en'];

    if (isset($_GET['lang']) && in_array($_GET['lang'], $supported, true)) {
        $_SESSION['lang'] = $_GET['lang'];
        // Persist also in cookie (1 year) so language survives new sessions
        setcookie('im_lang', $_GET['lang'], [
            'expires' => time() + 365 * 24 * 60 * 60,
            'path' => '/',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);

        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $parts = parse_url($uri);
        $path = $parts['path'] ?? '/';
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
            unset($query['lang']);
        }
        $qs = http_build_query($query);
        header('Location: ' . $path . ($qs !== '' ? '?' . $qs : ''));
        exit;
    }

    if (empty($_SESSION['lang'])) {
        if (!empty($_COOKIE['im_lang']) && in_array($_COOKIE['im_lang'], $supported, true)) {
            $_SESSION['lang'] = $_COOKIE['im_lang'];
        } else {
            $_SESSION['lang'] = 'ar'; // default Arabic
        }
    }

    // Populate globals used by pages: $lang, $currentLang, $direction
    $current = current_lang();
    $GLOBALS['currentLang'] = $current;
    $GLOBALS['direction'] = $current === 'ar' ? 'rtl' : 'ltr';
    $GLOBALS['lang'] = load_lang_file($current);

    // Also expose in local scope for includes that expect $lang
    $GLOBALS['supportedLanguages'] = $supported;
}

function load_lang_file(string $code): array
{
    static $cache = [];
    if (isset($cache[$code])) {
        return $cache[$code];
    }

    $path = ($GLOBALS['IM_LANG_ROOT'] ?? dirname(__DIR__, 3) . '/lang') . '/' . $code . '.php';
    if (!is_file($path)) {
        $cache[$code] = [];
        return [];
    }
    $data = require $path;
    $cache[$code] = is_array($data) ? $data : [];
    return $cache[$code];
}

function current_lang(): string
{
    return $_SESSION['lang'] ?? 'ar';
}

function is_rtl(): bool
{
    return current_lang() === 'ar';
}

function html_lang_attrs(): string
{
    $lang = current_lang();
    $dir = $lang === 'ar' ? 'rtl' : 'ltr';
    return 'lang="' . $lang . '" dir="' . $dir . '"';
}

/**
 * Translate key. Supports both __('key') and $lang['key'].
 */
function __(string $key): string
{
    $lang = current_lang();
    $dict = load_lang_file($lang);
    if (isset($dict[$key])) {
        return $dict[$key];
    }
    // Fallback to English
    $en = load_lang_file('en');
    return $en[$key] ?? $key;
}

/**
 * Dual language switcher: العربية | English with active state.
 */
function lang_switcher_html(string $extraClass = ''): string
{
    $cur = current_lang();
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $parts = parse_url($uri);
    $path = $parts['path'] ?? '';
    $baseQuery = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $baseQuery);
        unset($baseQuery['lang']);
    }

    $mk = static function (string $code) use ($path, $baseQuery): string {
        $q = $baseQuery;
        $q['lang'] = $code;
        return htmlspecialchars($path . '?' . http_build_query($q), ENT_QUOTES, 'UTF-8');
    };

    $arActive = $cur === 'ar' ? ' is-active' : '';
    $enActive = $cur === 'en' ? ' is-active' : '';

    return '<div class="lang-switcher ' . htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8') . '" role="navigation" aria-label="Language">'
        . '<a class="lang-opt' . $arActive . '" href="' . $mk('ar') . '" hreflang="ar" lang="ar">العربية</a>'
        . '<span class="lang-sep" aria-hidden="true">|</span>'
        . '<a class="lang-opt' . $enActive . '" href="' . $mk('en') . '" hreflang="en" lang="en">English</a>'
        . '</div>';
}

function lang_font_links(): string
{
    return '<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet" />'
        . '<link rel="stylesheet" href="' . htmlspecialchars(lang_asset_url('assets/css/i18n.css'), ENT_QUOTES, 'UTF-8') . '" />';
}

function lang_asset_url(string $relative): string
{
    // Resolve relative to project root from any nested page
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    // pages/auth -> ../../assets, pages/student -> ../../assets, root -> ./assets
    if (str_contains($script, '/pages/')) {
        return '../../' . ltrim($relative, '/');
    }
    return './' . ltrim($relative, '/');
}

/**
 * Inject JS dictionary for client-side toasts/alerts.
 */
function lang_js_bootstrap(): string
{
    $keys = [
        'application_submitted', 'already_applied', 'upload_cv_first', 'internship_saved',
        'removed_saved', 'recs_refreshed', 'profile_updated', 'cv_uploaded', 'fill_required',
        'invalid_credentials', 'role_mismatch', 'save', 'saved', 'close', 'apply_now',
    ];
    $payload = [];
    foreach ($keys as $k) {
        $payload[$k] = __($k);
    }
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $lang = current_lang();
    $dir = is_rtl() ? 'rtl' : 'ltr';
    return '<script>'
        . 'window.IM_LANG=' . json_encode($lang) . ';'
        . 'window.IM_DIR=' . json_encode($dir) . ';'
        . 'window.I18N=' . $json . ';'
        . 'window.t=function(k){return (window.I18N&&window.I18N[k])||k;};'
        . '</script>';
}

/**
 * Kept for backward compatibility with pages that call <?= rtl_css() ?>
 * Prefer assets/css/i18n.css via lang_font_links().
 */
function rtl_css(): string
{
    // Injected at end of each page <style> — definitive RTL/LTR shell fix.
    // Flexbox + dir: DOM [sidebar][main] → LTR left / RTL right. No order hacks.
    return <<<'CSS'
.lang-switcher{display:inline-flex;align-items:center;gap:8px;padding:4px 10px;border:1px solid var(--border,#e5e9e6);border-radius:999px;background:#fff;font-weight:700;font-size:12px}
.lang-switcher .lang-opt{color:#697570;text-decoration:none}
.lang-switcher .lang-opt.is-active{color:var(--green-950,#063f32)}
.lang-switcher .lang-sep{color:#c5cdc8}
html[dir="rtl"] body{font-family:"Tajawal","Cairo","DM Sans",Tahoma,Arial,sans-serif}
.app-layout{display:flex!important;flex-direction:row;align-items:stretch;min-height:100vh;grid-template-columns:none!important}
.sidebar{flex:0 0 250px;width:250px;max-width:250px;order:0!important}
.app-main{flex:1 1 auto;min-width:0;order:0!important}
.side-link{text-align:start!important}
.global-search{margin-inline-start:auto!important;margin-left:0!important}
.global-search .material-symbols-rounded{inset-inline-start:14px;left:auto!important;right:auto!important}
.user-menu{margin-inline-start:3px;margin-left:0!important}
.nav{margin-inline-start:auto;margin-left:0!important}
.nav-actions,.mobile-nav-toggle{margin-inline-start:auto;margin-left:0!important}
.close-btn{margin-inline-start:auto;margin-left:0!important}
.dir-ltr,a[href^="mailto:"],a[href^="http"],.tech-ltr{direction:ltr;unicode-bidi:isolate}
@media (max-width:1050px){.sidebar{flex-basis:210px;width:210px;max-width:210px}}
@media (max-width:820px){
.app-layout{display:block!important}
.sidebar{position:fixed!important;z-index:50;inset-inline:0!important;left:0!important;right:0!important;bottom:0;top:auto;width:auto!important;max-width:none!important;height:68px;order:unset!important}
.app-main{padding-bottom:78px;order:unset!important}
}
CSS;
}

/** Legacy helper used by extract script / old code */
function lang_dictionary(): array
{
    return [
        'en' => load_lang_file('en'),
        'ar' => load_lang_file('ar'),
    ];
}
