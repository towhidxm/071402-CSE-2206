<?php
require_once __DIR__ . '/../config.php';

date_default_timezone_set('Asia/Dhaka');

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') || BLOODLINK_FORCE_HTTPS;
    session_name('bloodlink_session');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '1800');
    session_start();
    $now = time();
    if (!empty($_SESSION['account_id']) && (
        $now - (int) ($_SESSION['last_activity'] ?? $now) > 1800 ||
        $now - (int) ($_SESSION['authenticated_at'] ?? $now) > 43200
    )) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (!empty($_SESSION['account_id'])) $_SESSION['last_activity'] = $now;
}

function app_session_path(): string
{
    $path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (str_ends_with($path, '/api')) $path = dirname($path);
    return $path === '/' || $path === '.' ? '/' : rtrim($path, '/') . '/';
}

function security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(self)');
    header("Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; script-src 'self' 'unsafe-inline' https://unpkg.com https://www.gstatic.com; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://unpkg.com https://fonts.googleapis.com; font-src 'self' data: https://cdnjs.cloudflare.com https://fonts.gstatic.com; img-src 'self' data: blob: https:; connect-src 'self' https://nominatim.openstreetmap.org https://*.tile.openstreetmap.org https://www.gstatic.com; frame-src https://maps.google.com https://www.google.com");
}
security_headers();

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return (string) $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($submitted === '' || !hash_equals(csrf_token(), $submitted)) {
        json_out(['error' => 'Invalid CSRF token', 'code' => 'CSRF_INVALID'], 403);
    }
}

/** Atomic, bounded sliding-window limiter stored outside the document root. */
function rate_limit(string $scope, int $limit, int $windowSeconds, string $identity): void
{
    $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'bloodlink-rate-limits';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        error_log('BloodLink rate-limit storage is unavailable.');
        json_out(['error' => 'Service temporarily unavailable'], 503);
    }
    if (random_int(1, 128) === 1) {
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $oldFile) {
            if (@filemtime($oldFile) < time() - 86400) @unlink($oldFile);
        }
    }
    $path = $dir . DIRECTORY_SEPARATOR . hash('sha256', $scope . "\0" . $identity) . '.json';
    $handle = @fopen($path, 'c+');
    if (!$handle) {
        error_log('BloodLink rate-limit storage is unavailable.');
        json_out(['error' => 'Service temporarily unavailable'], 503);
    }
    try {
        flock($handle, LOCK_EX);
        $raw = stream_get_contents($handle);
        $now = time();
        $hits = json_decode($raw ?: '[]', true);
        $hits = is_array($hits) ? array_values(array_filter($hits, static fn($t) => is_int($t) && $t > $now - $windowSeconds)) : [];
        if (count($hits) >= $limit) {
            http_response_code(429);
            header('Retry-After: ' . max(1, $windowSeconds - ($now - min($hits))));
            json_out(['error' => 'Too many requests', 'code' => 'RATE_LIMITED'], 429);
        }
        $hits[] = $now;
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($hits));
        fflush($handle);
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

/** Write security events to the configured PHP/Apache error log; never pass secrets or chat bodies. */
function audit_log(string $action, int $actorAccountId = 0, array $metadata = []): void
{
    $event = [
        'type' => 'BLOODLINK_AUDIT',
        'action' => $action,
        'actor_account_id' => $actorAccountId ?: null,
        'metadata' => $metadata,
        'ip' => client_ip(),
        'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300),
        'at' => gmdate('c'),
    ];
    error_log((string) json_encode($event, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
}

function app_base(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if (str_ends_with($dir, '/api')) {
        $dir = dirname($dir);
    }
    if ($dir === '/' || $dir === '.' || $dir === '\\') {
        return '';
    }
    return rtrim($dir, '/');
}

function asset(string $path): string
{
    return app_base() . '/' . ltrim($path, '/');
}

function json_input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($data);
    exit;
}

function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset('utf8mb4');
        $conn->query("SET time_zone = '+06:00'");
    } catch (mysqli_sql_exception $e) {
        error_log('BloodLink database connection failed: ' . $e->getMessage());
        json_out(['error' => 'Database unavailable'], 500);
    }
    return $conn;
}

function supported_blood_groups(): array
{
    return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
}

function is_valid_blood_group($value): bool
{
    return is_string($value) && in_array($value, supported_blood_groups(), true);
}

function is_valid_phone($value, int $maxLength = 30): bool
{
    if (!is_string($value) || strlen($value) > $maxLength || !preg_match('/^[0-9+().\s-]+$/', $value)) return false;
    return preg_match('/\d{7,}/', $value) === 1;
}

function text_fits($value, int $maxLength, bool $allowEmpty = false): bool
{
    if (!is_string($value)) return false;
    $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    return $length <= $maxLength && ($allowEmpty || trim($value) !== '');
}

function is_valid_calendar_date($value): bool
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return false;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Asia/Dhaka'));
    $errors = DateTimeImmutable::getLastErrors();
    return $date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $date->format('Y-m-d') === $value;
}

function parse_required_datetime($date, $time): ?string
{
    if (!is_string($date) || !is_string($time) || !preg_match('/^\d{2}:\d{2}$/', $time) || !is_valid_calendar_date($date)) return null;
    $value = $date . ' ' . $time;
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $value, new DateTimeZone('Asia/Dhaka'));
    $errors = DateTimeImmutable::getLastErrors();
    if ($parsed === false || ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) || $parsed->format('Y-m-d H:i') !== $value) return null;
    return $parsed->format('Y-m-d H:i:s');
}

function is_future_datetime(string $value): bool
{
    try {
        return new DateTimeImmutable($value, new DateTimeZone('Asia/Dhaka')) >= new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
    } catch (Throwable $e) {
        return false;
    }
}

function request_transition_allowed(string $from, string $to): bool
{
    $transitions = [
        'Pending' => ['Accepted', 'Rejected', 'Cancelled', 'Expired'],
        'Accepted' => ['Completed', 'Rejected', 'Cancelled', 'Expired'],
        'Rejected' => [], 'Cancelled' => [], 'Expired' => [], 'Completed' => [],
    ];
    return in_array($to, $transitions[$from] ?? [], true);
}

function valid_coordinates($latitude, $longitude): bool
{
    $latEmpty = $latitude === null || $latitude === '';
    $lngEmpty = $longitude === null || $longitude === '';
    if ($latEmpty && $lngEmpty) return true;
    if ($latEmpty || $lngEmpty || !is_numeric($latitude) || !is_numeric($longitude)) return false;
    return (float) $latitude >= -90 && (float) $latitude <= 90 && (float) $longitude >= -180 && (float) $longitude <= 180;
}

function q_one(string $sql, string $types = '', array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function q_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function q_exec(string $sql, string $types = '', array $params = []): int
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $id = (int) $stmt->insert_id;
    $stmt->close();
    return $id;
}

function q_count(string $sql, string $types = '', array $params = []): int
{
    $row = q_one($sql, $types, $params);
    return (int) ($row['c'] ?? 0);
}

function current_user(): ?array
{
    if (($_SESSION['account_type'] ?? '') !== 'Personal Account') {
        return null;
    }
    return q_one('SELECT * FROM personal_user WHERE account_id = ?', 'i', [(int) $_SESSION['account_id']]);
}

function current_institution(): ?array
{
    if (($_SESSION['account_type'] ?? '') !== 'Institutional Account') {
        return null;
    }
    return q_one('SELECT * FROM institution WHERE account_id = ?', 'i', [(int) $_SESSION['account_id']]);
}

function require_login(): void
{
    if (empty($_SESSION['account_id'])) {
        json_out(['error' => 'Unauthorized'], 401);
    }
    $account = q_one('SELECT account_status FROM account WHERE account_id = ?', 'i', [(int) $_SESSION['account_id']]);
    if (!$account || ($account['account_status'] ?? 'Suspended') !== 'Active') {
        $_SESSION = [];
        session_destroy();
        json_out(['error' => 'Account is suspended or unavailable', 'code' => 'ACCOUNT_UNAVAILABLE'], 401);
    }
}

function is_admin_account(int $accountId): bool
{
    return $accountId > 0 && (bool) q_one('SELECT account_id FROM admin_account WHERE account_id = ?', 'i', [$accountId]);
}

function require_admin(): void
{
    require_login();
    if (!is_admin_account((int) $_SESSION['account_id'])) {
        json_out(['error' => 'Administrator access required'], 403);
    }
}

function page_require_admin(): void
{
    page_require_login();
    if (!is_admin_account((int) $_SESSION['account_id'])) {
        $to = ($_SESSION['account_type'] ?? '') === 'Institutional Account' ? '/institution.php' : '/app.php';
        header('Location: ' . app_base() . $to);
        exit;
    }
}

function require_personal(): array
{
    require_login();
    $user = current_user();
    if (!$user) {
        json_out(['error' => 'Personal account required'], 403);
    }
    return $user;
}

function require_institution(): array
{
    require_login();
    $inst = current_institution();
    if (!$inst) {
        json_out(['error' => 'Institutional account required'], 403);
    }
    return $inst;
}

function notification_service(): NotificationService
{
    require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
    require_once dirname(__DIR__) . '/services/NotificationService.php';
    static $service = null;
    if (!$service instanceof NotificationService) {
        $service = new NotificationService(new NotificationRepository(db()));
    }
    return $service;
}

/** Compatibility wrappers keep existing business-workflow call sites stable. */
function notify_institution(int $institutionId, int $requestId, string $type, string $message): void
{
    notification_service()->notifyInstitution($institutionId, $requestId, $type, $message);
}

function notify_user(int $userId, int $requestId, string $type, string $message): void
{
    notification_service()->notifyUser($userId, $requestId, $type, $message);
}

function start_session_user(array $account, ?array $profile): string
{
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['authenticated_at'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['account_id'] = (int) $account['account_id'];
    $_SESSION['account_type'] = $account['account_type'];
    $_SESSION['email'] = $account['email'];
    if (is_admin_account((int) $account['account_id'])) {
        $_SESSION['display_name'] = $profile['name'] ?? $profile['institution_name'] ?? $account['email'];
        return app_base() . '/admin.php';
    }
    if ($account['account_type'] === 'Personal Account') {
        $_SESSION['display_name'] = $profile['name'] ?? $account['email'];
        $_SESSION['user_id'] = $profile['user_id'] ?? null;
        return app_base() . '/app.php';
    }
    $_SESSION['display_name'] = $profile['institution_name'] ?? $account['email'];
    $_SESSION['institution_id'] = $profile['institution_id'] ?? null;
    return app_base() . '/institution.php';
}

function initials(?string $name): string
{
    $parts = preg_split('/\s+/', trim($name ?: '?'));
    if (count($parts) >= 2) {
        return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }
    return strtoupper(substr($name ?: '?', 0, 2));
}

function page_require_login(string $needType = ''): void
{
    if (empty($_SESSION['account_id'])) {
        header('Location: ' . app_base() . '/login.php');
        exit;
    }
    $account = q_one('SELECT account_status FROM account WHERE account_id = ?', 'i', [(int) $_SESSION['account_id']]);
    if (!$account || ($account['account_status'] ?? 'Suspended') !== 'Active') {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . app_base() . '/login.php?status=unavailable');
        exit;
    }
    if ($needType !== '' && ($_SESSION['account_type'] ?? '') !== $needType) {
        $to = ($_SESSION['account_type'] ?? '') === 'Institutional Account' ? '/institution.php' : '/app.php';
        header('Location: ' . app_base() . $to);
        exit;
    }
}

function page_guest_only(): void
{
    if (!empty($_SESSION['account_id'])) {
        if (is_admin_account((int) $_SESSION['account_id'])) {
            header('Location: ' . app_base() . '/admin.php');
            exit;
        }
        $to = ($_SESSION['account_type'] ?? '') === 'Institutional Account' ? '/institution.php' : '/app.php';
        header('Location: ' . app_base() . $to);
        exit;
    }
}
