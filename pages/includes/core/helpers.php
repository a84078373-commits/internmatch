<?php

function app_config(): array
{
    static $config;
    if (!$config) {
        $config = require __DIR__ . '/../config/app.php';
    }
    return $config;
}

function json_response(mixed $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 400, array $extra = []): void
{
    json_response(array_merge(['success' => false, 'message' => $message], $extra), $status);
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function require_fields(array $data, array $fields): void
{
    foreach ($fields as $field) {
        if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
            json_error("Missing required field: {$field}", 422);
        }
    }
}

function start_app_session(): void
{
    $config = app_config();
    if (session_status() === PHP_SESSION_NONE) {
        session_name($config['app']['session_name']);
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }
}

function current_user(): ?array
{
    start_app_session();
    return $_SESSION['user'] ?? null;
}

function require_auth(?array $roles = null): array
{
    $user = current_user();
    if (!$user) {
        json_error('Authentication required', 401);
    }
    if ($roles !== null && !in_array($user['role'], $roles, true)) {
        json_error('Forbidden for this role', 403);
    }
    return $user;
}

function set_auth_user(array $user): void
{
    start_app_session();
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'email' => $user['email'],
        'role' => $user['role'],
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
        'profile_id' => isset($user['profile_id']) ? (int) $user['profile_id'] : null,
        'company_name' => $user['company_name'] ?? null,
        'title' => $user['title'] ?? null,
    ];
}

function clear_auth(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function initials(string $first, string $last = ''): string
{
    $a = mb_substr(trim($first), 0, 1);
    $b = mb_substr(trim($last), 0, 1);
    return mb_strtoupper($a . $b);
}

function work_type_label(string $type): string
{
    return match ($type) {
        'remote' => 'Remote Internship',
        'hybrid' => 'Hybrid Internship',
        default => 'On-site Internship',
    };
}

function status_label(string $status): string
{
    // Prefer i18n keys when language helper is available
    if (function_exists('__')) {
        $map = [
            'pending' => 'pending',
            'review' => 'in_review',
            'shortlisted' => 'shortlisted',
            'accepted' => 'accepted',
            'rejected' => 'rejected',
            'active' => 'active',
            'closed' => 'closed',
            'draft' => 'draft',
        ];
        if (isset($map[$status])) {
            $key = $map[$status];
            // rejected/closed/draft may need fallbacks
            $translated = __($key);
            if ($translated !== $key) {
                return $translated;
            }
        }
    }

    return match ($status) {
        'pending' => 'Pending',
        'review' => 'In review',
        'shortlisted' => 'Shortlisted',
        'accepted' => 'Accepted',
        'rejected' => 'Not selected',
        'active' => 'Active',
        'closed' => 'Closed',
        'draft' => 'Draft',
        default => ucfirst($status),
    };
}

function progress_from_status(string $status): int
{
    return match ($status) {
        'pending' => 1,
        'review' => 1,
        'shortlisted' => 2,
        'accepted' => 3,
        'rejected' => 2,
        default => 1,
    };
}

function relative_time(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 3600) {
        return max(1, (int) floor($diff / 60)) . 'm ago';
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return (int) floor($diff / 86400) . ' days ago';
    }
    return date('M j, Y', $ts);
}
