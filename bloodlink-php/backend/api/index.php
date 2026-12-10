<?php
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/controllers/NotificationController.php';
require_once dirname(__DIR__) . '/services/DonorMatchingService.php';
require_once dirname(__DIR__) . '/services/AdminDashboardService.php';

$notificationController = new NotificationController();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$route = '';
if (!empty($_SERVER['PATH_INFO'])) {
    $route = '/' . trim((string) $_SERVER['PATH_INFO'], '/');
} else {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $route = $uri;
    if ($scriptDir !== '' && str_starts_with($uri, $scriptDir)) {
        $route = substr($uri, strlen($scriptDir));
    }
    $route = '/' . trim($route, '/');
    if (str_starts_with($route, '/index.php')) {
        $route = substr($route, strlen('/index.php')) ?: '/';
        $route = '/' . trim($route, '/');
    }
}
if ($route === '') {
    $route = '/';
}

// General API abuse control; authentication endpoints have tighter limits below.
rate_limit('api-global', 120, 60, client_ip());
if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !($route === '/auth/logout' && $method === 'GET')) {
    verify_csrf();
}
if ($method === 'POST' && $route === '/auth/register') {
    rate_limit('register-ip', 10, 3600, client_ip());
}

function match_id(string $pattern, string $route, ?int &$id): bool
{
    $regex = '#^' . str_replace('{id}', '(\d+)', $pattern) . '$#';
    if (preg_match($regex, $route, $m)) {
        $id = (int) $m[1];
        return true;
    }
    return false;
}

function ensure_manual_institution_schema(): void
{
    require_once dirname(__DIR__) . '/includes/patient_schema.php';
    ensure_optional_patient_institution_schema(db());
}

$id = 0;

try {
    if ($method === 'GET' && $route === '/auth/csrf') {
        json_out(['csrf_token' => csrf_token()]);
    } elseif ($method === 'POST' && $route === '/auth/register') {
        api_register();
    } elseif ($method === 'POST' && $route === '/auth/login') {
        api_login();
    } elseif ($method === 'POST' && $route === '/auth/password-reset/request') {
        api_password_reset_request();
    } elseif ($method === 'POST' && $route === '/auth/password-reset/complete') {
        api_password_reset_complete();
    } elseif ($method === 'POST' && $route === '/auth/logout') {
        audit_log('LOGOUT', (int) ($_SESSION['account_id'] ?? 0));
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        json_out(['ok' => true]);
    } elseif ($method === 'GET' && $route === '/auth/me') {
        require_login();
        if (($_SESSION['account_type'] ?? '') === 'Personal Account') {
            json_out(['account_type' => 'Personal Account', 'profile' => current_user()]);
        }
        json_out(['account_type' => 'Institutional Account', 'profile' => current_institution()]);
    } elseif ($method === 'GET' && $route === '/dashboard') {
        api_dashboard();
    } elseif ($method === 'GET' && $route === '/profile') {
        json_out(require_personal());
    } elseif ($method === 'GET' && match_id('/users/{id}/profile', $route, $id)) {
        api_view_user_profile($id);
    } elseif ($method === 'PUT' && $route === '/profile') {
        api_profile_update();
    } elseif ($method === 'POST' && $route === '/profile/photo') {
        api_profile_photo_upload();
    } elseif ($method === 'GET' && $route === '/institutions') {
        require_login();
        json_out(q_all('SELECT institution_id, institution_name, district FROM institution ORDER BY institution_name'));
    } elseif ($method === 'GET' && $route === '/locations/districts') {
        require_once dirname(__DIR__) . '/includes/bd_locations.php';
        $locations = bd_location_data();
        uksort($locations, 'strnatcasecmp');
        $districts = [];
        foreach (array_keys($locations) as $districtName) {
            $districts[] = [
                'district_id' => count($districts) + 1,
                'district_name' => $districtName,
            ];
        }
        json_out($districts);
    } elseif ($method === 'GET' && $route === '/locations/police-stations') {
        require_once dirname(__DIR__) . '/includes/bd_locations.php';
        $district = trim((string) ($_GET['district'] ?? ''));
        if ($district === '') {
            json_out([]);
        }
        $locations = bd_location_data();
        if (!isset($locations[$district])) {
            json_out([]);
        }
        $result = [];
        $districtNames = array_keys($locations);
        usort($districtNames, 'strnatcasecmp');
        $stationId = 0;
        foreach ($districtNames as $districtName) {
            $districtStations = $locations[$districtName];
            usort($districtStations, 'strnatcasecmp');
            foreach ($districtStations as $stationName) {
                $stationId++;
                if ($districtName === $district) {
                    $result[] = [
                        'police_station_id' => $stationId,
                        'station_name' => $stationName,
                        'district_name' => $district,
                    ];
                }
            }
        }
        json_out($result);
    } elseif ($method === 'GET' && $route === '/patients') {
        $user = require_personal();
        ensure_manual_institution_schema();
        json_out(q_all(
            'SELECT p.*, COALESCE(i.institution_name, p.manual_institution_name) AS institution_name
             FROM patient p
             LEFT JOIN institution i ON i.institution_id = p.institution_id
             WHERE p.added_by_user_id = ? ORDER BY p.patient_id DESC',
            'i',
            [(int) $user['user_id']]
        ));
    } elseif ($method === 'POST' && $route === '/patients') {
        api_add_patient();
    } elseif ($method === 'PUT' && match_id('/patients/{id}', $route, $id)) {
        api_update_patient($id);
    } elseif ($method === 'GET' && $route === '/donors/search') {
        api_search_donors();
    } elseif ($method === 'GET' && $route === '/admin/overview') {
        api_admin_overview();
    } elseif ($method === 'GET' && $route === '/admin/accounts') {
        api_admin_accounts();
    } elseif ($method === 'POST' && match_id('/admin/accounts/{id}/status', $route, $id)) {
        api_admin_account_status($id);
    } elseif ($method === 'GET' && $route === '/admin/institutions') {
        api_admin_institutions();
    } elseif ($method === 'GET' && $route === '/admin/requests') {
        api_admin_requests();
    } elseif ($method === 'GET' && $route === '/admin/donations') {
        api_admin_donations();
    } elseif ($method === 'GET' && $route === '/admin/audit') {
        api_admin_audit();
    } elseif ($method === 'GET' && $route === '/admin/health') {
        api_admin_health();
    } elseif ($method === 'POST' && $route === '/requests') {
        api_create_request();
    } elseif ($method === 'GET' && $route === '/requests') {
        api_list_requests();
    } elseif ($method === 'POST' && match_id('/requests/{id}/respond', $route, $id)) {
        api_respond_request($id);
    } elseif ($method === 'GET' && $route === '/donations') {
        api_donations();
    } elseif ($method === 'GET' && $route === '/messages/conversations') {
        api_conversations();
    } elseif ($method === 'GET' && match_id('/messages/{id}', $route, $id)) {
        api_get_messages($id);
    } elseif ($method === 'POST' && match_id('/messages/{id}/seen', $route, $id)) {
        api_mark_messages_seen($id);
    } elseif ($method === 'POST' && match_id('/messages/{id}', $route, $id)) {
        api_send_message($id);
    } elseif ($method === 'DELETE' && match_id('/messages/{id}', $route, $id)) {
        api_delete_message($id);
    } elseif ($method === 'GET' && $route === '/emergency/zones') {
        api_emergency_zones();
    } elseif ($method === 'POST' && $route === '/emergency/activate') {
        api_emergency();
    } elseif ($method === 'POST' && $route === '/account/password') {
        api_change_password();
    } elseif ($method === 'DELETE' && $route === '/account') {
        api_delete_account();
    } elseif ($method === 'GET' && $route === '/institution/dashboard') {
        api_inst_dashboard();
    } elseif ($method === 'POST' && match_id('/institution/notifications/{id}/read', $route, $id)) {
        $notificationController->markInstitutionRead($id);
    } elseif ($method === 'POST' && match_id('/institution/donations/{id}/approve', $route, $id)) {
        api_approve_donation($id);
    } elseif ($method === 'GET' && $route === '/notifications') {
        $notificationController->userIndex();
    } elseif ($method === 'POST' && match_id('/notifications/{id}/read', $route, $id)) {
        $notificationController->markUserRead($id);
    } elseif ($method === 'POST' && $route === '/notifications/read-all') {
        $notificationController->markAllUserRead();
    } else {
        json_out(['error' => 'Not found'], 404);
    }
} catch (Throwable $e) {
    error_log('BloodLink API error [' . $route . ']: ' . $e->getMessage());
    json_out(['error' => 'Internal server error'], 500);
}

function api_register(): void
{
    $data = json_input();
    $accountType = $data['account_type'] ?? '';
    $email = strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');

    if (!in_array($accountType, ['Personal Account', 'Institutional Account'], true)) {
        json_out(['error' => 'Invalid account type'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 || strlen($password) < 6 || strlen($password) > 1024) {
        json_out(['error' => 'Email required and password must be at least 6 characters'], 400);
    }
    if (q_one('SELECT 1 FROM account WHERE email = ?', 's', [$email])) {
        json_out(['error' => 'Email already registered'], 400);
    }

    $connection = db();
    $connection->begin_transaction();
    try {
    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($accountType === 'Personal Account') {
        foreach (['name', 'phone_number', 'country', 'district', 'police_station', 'blood_group', 'gender', 'date_of_birth'] as $field) {
            if (empty($data[$field])) {
                json_out(['error' => "$field is required"], 400);
            }
        }
        if (!text_fits($data['name'], 150) || !is_valid_phone($data['phone_number'])
            || !is_valid_blood_group($data['blood_group'])
            || !in_array($data['gender'], ['Male', 'Female', 'Other'], true)
            || !is_valid_calendar_date($data['date_of_birth']) || $data['date_of_birth'] > date('Y-m-d')
            || !text_fits($data['country'], 100) || !text_fits($data['district'], 100)
            || !text_fits($data['police_station'], 100)
            || !text_fits($data['current_school_college_university'] ?? '', 255, true)) {
            json_out(['error' => 'One or more personal account fields are invalid'], 400);
        }
        if (q_one('SELECT 1 FROM personal_user WHERE phone_number = ?', 's', [$data['phone_number']])) {
            json_out(['error' => 'Phone number already used'], 400);
        }
        $accountId = q_exec(
            'INSERT INTO account (account_type, email, password_hash) VALUES (?, ?, ?)',
            'sss',
            [$accountType, $email, $hash]
        );
        $avail = !empty($data['available_for_donation']) ? 1 : 0;
        $school = $data['current_school_college_university'] ?? null;
        q_exec(
            'INSERT INTO personal_user
            (name, phone_number, email, country, district, police_station, blood_group,
             gender, date_of_birth, available_for_donation, current_school_college_university, account_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'sssssssssisi',
            [
                $data['name'],
                $data['phone_number'],
                $email,
                $data['country'],
                $data['district'],
                $data['police_station'],
                $data['blood_group'],
                $data['gender'],
                $data['date_of_birth'],
                $avail,
                $school,
                $accountId,
            ]
        );
        $profile = q_one('SELECT * FROM personal_user WHERE account_id = ?', 'i', [$accountId]);
    } else {
        foreach (['institution_name', 'hospital_registration_number', 'contact_number', 'country', 'district', 'police_station'] as $field) {
            if (empty($data[$field])) {
                json_out(['error' => "$field is required"], 400);
            }
        }
        if (!text_fits($data['institution_name'], 255) || !text_fits($data['hospital_registration_number'], 100)
            || !is_valid_phone($data['contact_number']) || !text_fits($data['country'], 100)
            || !text_fits($data['district'], 100) || !text_fits($data['police_station'], 100)
            || !text_fits($data['map_location'] ?? '', 500, true)) {
            json_out(['error' => 'One or more institution fields are invalid'], 400);
        }
        if (q_one('SELECT 1 FROM institution WHERE hospital_registration_number = ?', 's', [$data['hospital_registration_number']])) {
            json_out(['error' => 'Registration number already used'], 400);
        }
        $accountId = q_exec(
            'INSERT INTO account (account_type, email, password_hash) VALUES (?, ?, ?)',
            'sss',
            [$accountType, $email, $hash]
        );
        $map = $data['map_location'] ?? null;
        q_exec(
            'INSERT INTO institution
            (institution_name, hospital_registration_number, official_email, contact_number,
             country, district, police_station, map_location, account_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'ssssssssi',
            [
                $data['institution_name'],
                $data['hospital_registration_number'],
                $email,
                $data['contact_number'],
                $data['country'],
                $data['district'],
                $data['police_station'],
                $map,
                $accountId,
            ]
        );
        $profile = q_one('SELECT * FROM institution WHERE account_id = ?', 'i', [$accountId]);
    }

    $account = q_one('SELECT * FROM account WHERE account_id = ?', 'i', [$accountId]);
    $connection->commit();
    } catch (Throwable $e) {
        $connection->rollback();
        if ($e instanceof mysqli_sql_exception && $e->getCode() === 1062) {
            json_out(['error' => 'Some account details already exist'], 409);
        }
        throw $e;
    }
    $redirect = start_session_user($account, $profile);
    audit_log('ACCOUNT_REGISTERED', (int) $accountId, ['account_type' => $accountType]);
    json_out([
        'ok' => true,
        'message' => 'Registration successful. You are now logged in.',
        'redirect' => $redirect,
        'auto_login' => true,
    ]);
}

function api_login(): void
{
    $data = json_input();
    $email = strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');
    rate_limit('login-ip', 10, 900, client_ip());
    rate_limit('login-account-ip', 5, 900, client_ip() . "\0" . $email);
    $account = q_one('SELECT * FROM account WHERE email = ?', 's', [$email]);
    if (!$account || !password_verify($password, $account['password_hash'])) {
        audit_log('LOGIN_FAILED', 0, ['email_hash' => hash('sha256', $email)]);
        json_out(['error' => 'Invalid email or password'], 401);
    }
    if (($account['account_status'] ?? 'Suspended') !== 'Active') {
        audit_log('LOGIN_BLOCKED_SUSPENDED', (int) $account['account_id']);
        json_out(['error' => 'This account is suspended. Contact BloodLink support.'], 403);
    }
    if ($account['account_type'] === 'Personal Account') {
        $profile = q_one('SELECT * FROM personal_user WHERE account_id = ?', 'i', [(int) $account['account_id']]);
    } else {
        $profile = q_one('SELECT * FROM institution WHERE account_id = ?', 'i', [(int) $account['account_id']]);
    }
    $redirect = start_session_user($account, $profile);
    audit_log('LOGIN_SUCCESS', (int) $account['account_id']);
    json_out([
        'ok' => true,
        'account_type' => $account['account_type'],
        'display_name' => $_SESSION['display_name'] ?? '',
        'redirect' => $redirect,
    ]);
}

function password_reset_generic_response(): void
{
    json_out([
        'ok' => true,
        'message' => 'If an account exists for that email, a verification code will arrive shortly.',
    ]);
}

function password_reset_smtp_read($socket): int
{
    $code = 0;
    do {
        $line = @fgets($socket, 515);
        if ($line === false) {
            throw new RuntimeException('Gmail SMTP connection ended unexpectedly');
        }
        if (!preg_match('/^(\d{3})([ -])/', $line, $matches)) {
            throw new RuntimeException('Invalid Gmail SMTP response');
        }
        $code = (int) $matches[1];
    } while ($matches[2] === '-');
    $metadata = stream_get_meta_data($socket);
    if (!empty($metadata['timed_out'])) {
        throw new RuntimeException('Gmail SMTP connection timed out');
    }
    return $code;
}

function password_reset_smtp_command($socket, string $command, array $expectedCodes): void
{
    password_reset_smtp_write($socket, $command . "\r\n");
    $code = password_reset_smtp_read($socket);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException('Gmail SMTP rejected a password reset email command');
    }
}

function password_reset_smtp_write($socket, string $data): void
{
    $offset = 0;
    $length = strlen($data);
    while ($offset < $length) {
        $written = @fwrite($socket, substr($data, $offset));
        if ($written === false || $written === 0) {
            throw new RuntimeException('Could not write to Gmail SMTP connection');
        }
        $offset += $written;
    }
}

function send_password_reset_email(string $email, string $code): bool
{
    $sender = defined('BLOODLINK_GMAIL_ADDRESS') ? BLOODLINK_GMAIL_ADDRESS : '';
    $appPassword = defined('BLOODLINK_GMAIL_APP_PASSWORD') ? BLOODLINK_GMAIL_APP_PASSWORD : '';
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || $appPassword === '') {
        return false;
    }

    $socket = false;
    try {
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => 'smtp.gmail.com',
            'SNI_enabled' => true,
        ]]);
        $socket = @stream_socket_client('ssl://smtp.gmail.com:465', $errorNumber, $errorMessage, 15, STREAM_CLIENT_CONNECT, $context);
        if ($socket === false) {
            throw new RuntimeException('Could not connect to Gmail SMTP');
        }
        @stream_set_timeout($socket, 15);
        if (password_reset_smtp_read($socket) !== 220) {
            throw new RuntimeException('Gmail SMTP is unavailable');
        }
        password_reset_smtp_command($socket, 'EHLO bloodlink.local', [250]);
        password_reset_smtp_command($socket, 'AUTH LOGIN', [334]);
        password_reset_smtp_command($socket, base64_encode($sender), [334]);
        password_reset_smtp_command($socket, base64_encode($appPassword), [235]);
        password_reset_smtp_command($socket, 'MAIL FROM:<' . $sender . '>', [250]);
        password_reset_smtp_command($socket, 'RCPT TO:<' . $email . '>', [250, 251]);
        password_reset_smtp_command($socket, 'DATA', [354]);

        $headers = [
            'From: BloodLink <' . $sender . '>',
            'To: ' . $email,
            'Subject: Your BloodLink password reset code',
            'Date: ' . date(DATE_RFC2822),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        $body = implode("\r\n", $headers) . "\r\n\r\n"
            . "Hello,\r\n\r\nYour BloodLink password reset code is: {$code}\r\n\r\n"
            . "This code expires in 10 minutes and can only be used once. If you did not request a password reset, you can ignore this email.\r\n\r\nBloodLink";
        $body = preg_replace('/(?m)^\./', '..', $body) ?? $body;
        password_reset_smtp_write($socket, $body . "\r\n.\r\n");
        if (password_reset_smtp_read($socket) !== 250) {
            throw new RuntimeException('Gmail SMTP could not deliver the reset email');
        }
        @fwrite($socket, "QUIT\r\n");
        return true;
    } catch (Throwable $error) {
        error_log('BloodLink password reset email delivery failed: ' . $error->getMessage());
        return false;
    } finally {
        if (is_resource($socket)) {
            @fclose($socket);
        }
    }
}

function api_password_reset_request(): void
{
    $data = json_input();
    $email = strtolower(trim((string) ($data['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        json_out(['error' => 'Enter a valid account email address'], 400);
    }

    $sender = defined('BLOODLINK_GMAIL_ADDRESS') ? BLOODLINK_GMAIL_ADDRESS : '';
    $appPassword = defined('BLOODLINK_GMAIL_APP_PASSWORD') ? BLOODLINK_GMAIL_APP_PASSWORD : '';
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || $appPassword === '' || !function_exists('stream_socket_client') || !extension_loaded('openssl')) {
        json_out(['error' => 'Password reset email is not configured. Set BLOODLINK_GMAIL_ADDRESS and BLOODLINK_GMAIL_APP_PASSWORD in the server environment.'], 503);
    }

    $now = time();
    $recentAttempts = $_SESSION['password_reset_request_times'] ?? [];
    if (!is_array($recentAttempts)) {
        $recentAttempts = [];
    }
    $recentAttempts = array_values(array_filter($recentAttempts, static fn($sentAt) => is_int($sentAt) && $sentAt > $now - 900));
    if (count($recentAttempts) >= 10) {
        password_reset_generic_response();
    }
    $recentAttempts[] = $now;
    $_SESSION['password_reset_request_times'] = $recentAttempts;

    $account = q_one('SELECT account_id FROM account WHERE email = ?', 's', [$email]);
    $emailHash = hash('sha256', $email);
    $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    q_exec('DELETE FROM password_reset_code WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
    $emailRequests = q_count(
        'SELECT COUNT(*) AS c FROM password_reset_code
         WHERE email_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)',
        's',
        [$emailHash]
    );
    $ipRequests = q_count(
        'SELECT COUNT(*) AS c FROM password_reset_code
         WHERE request_ip_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)',
        's',
        [$ipHash]
    );
    if ($emailRequests >= 3 || $ipRequests >= 12) {
        password_reset_generic_response();
    }

    $code = $account ? sprintf('%06d', random_int(0, 999999)) : null;
    $codeHash = $code !== null ? password_hash($code, PASSWORD_DEFAULT) : null;
    $accountId = $account ? (int) $account['account_id'] : null;
    if ($accountId !== null) {
        q_exec(
            'UPDATE password_reset_code SET consumed_at = NOW()
             WHERE account_id = ? AND consumed_at IS NULL',
            'i',
            [$accountId]
        );
        q_exec(
            'INSERT INTO password_reset_code
             (account_id, email_hash, request_ip_hash, code_hash, expires_at)
             VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))',
            'isss',
            [$accountId, $emailHash, $ipHash, $codeHash]
        );
    } else {
        q_exec(
            'INSERT INTO password_reset_code (email_hash, request_ip_hash)
             VALUES (?, ?)',
            'ss',
            [$emailHash, $ipHash]
        );
    }

    if ($accountId !== null && $code !== null && !send_password_reset_email($email, $code)) {
        error_log('BloodLink password reset code was not delivered; the reset request was retained for retry limits.');
    }

    password_reset_generic_response();
}

function api_password_reset_complete(): void
{
    $data = json_input();
    $email = strtolower(trim((string) ($data['email'] ?? '')));
    $code = trim((string) ($data['code'] ?? ''));
    $password = (string) ($data['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        json_out(['error' => 'Enter a valid account email address'], 400);
    }
    if (!preg_match('/^\d{6}$/', $code)) {
        json_out(['error' => 'Enter the 6-digit verification code'], 400);
    }
    if (strlen($password) < 8) {
        json_out(['error' => 'New password must be at least 8 characters'], 400);
    }

    $account = q_one('SELECT account_id FROM account WHERE email = ?', 's', [$email]);
    if (!$account) {
        json_out(['error' => 'The verification code is invalid or expired'], 400);
    }

    $connection = db();
    $connection->begin_transaction();
    try {
        $reset = q_one(
            'SELECT *, (expires_at > NOW()) AS is_valid
             FROM password_reset_code
             WHERE account_id = ? AND consumed_at IS NULL
             ORDER BY created_at DESC, reset_id DESC
             LIMIT 1 FOR UPDATE',
            'i',
            [(int) $account['account_id']]
        );
        if (!$reset || !(int) $reset['is_valid'] || (int) $reset['attempt_count'] >= 5) {
            $connection->commit();
            json_out(['error' => 'The verification code is invalid or expired'], 400);
        }

        if (!password_verify($code, (string) $reset['code_hash'])) {
            $nextAttempt = (int) $reset['attempt_count'] + 1;
            q_exec(
                'UPDATE password_reset_code
                 SET attempt_count = ?, consumed_at = IF(? >= 5, NOW(), consumed_at)
                 WHERE reset_id = ?',
                'iii',
                [$nextAttempt, $nextAttempt, (int) $reset['reset_id']]
            );
            $connection->commit();
            json_out(['error' => 'The verification code is invalid or expired'], 400);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        q_exec('UPDATE account SET password_hash = ? WHERE account_id = ?', 'si', [$passwordHash, (int) $account['account_id']]);
        q_exec(
            'UPDATE password_reset_code SET consumed_at = NOW()
             WHERE account_id = ? AND consumed_at IS NULL',
            'i',
            [(int) $account['account_id']]
        );
        $connection->commit();
    } catch (Throwable $error) {
        $connection->rollback();
        throw $error;
    }

    audit_log('PASSWORD_CHANGED', (int) $account['account_id'], ['method' => 'reset']);
    json_out(['ok' => true, 'message' => 'Password updated. Sign in with your new password.']);
}

function api_dashboard(): void
{
    $user = require_personal();
    ensure_manual_institution_schema();
    $uid = (int) $user['user_id'];
    expire_chat_history();
    json_out([
        'stats' => [
            'donations' => q_count("SELECT COUNT(*) AS c FROM donation WHERE donor_id = ? AND status = 'Completed' AND hospital_approved_at IS NOT NULL", 'i', [$uid]),
            'requests' => q_count('SELECT COUNT(*) AS c FROM blood_request WHERE requester_id = ? OR donor_id = ?', 'ii', [$uid, $uid]),
            'pending' => q_count("SELECT COUNT(*) AS c FROM blood_request WHERE donor_id = ? AND status = 'Pending'", 'i', [$uid]),
            'matches' => q_count("SELECT COUNT(*) AS c FROM blood_request WHERE (requester_id = ? OR donor_id = ?) AND status IN ('Accepted','Completed')", 'ii', [$uid, $uid]),
            'available' => (bool) $user['available_for_donation'],
        ],
        'recent_requests' => q_all(
            "SELECT br.request_id, p.patient_name, p.hospital_location, br.blood_group,
                    COALESCE(i.institution_name, p.manual_institution_name) AS institution_name,
                    br.required_date, br.status
             FROM blood_request br
             JOIN patient p ON p.patient_id = br.patient_id
             LEFT JOIN institution i ON i.institution_id = br.institution_id
             WHERE br.requester_id = ? OR br.donor_id = ?
             ORDER BY br.request_date DESC LIMIT 5",
            'ii',
            [$uid, $uid]
        ),
        'unread_messages' => q_count(
            "SELECT COUNT(*) AS c FROM message m
             JOIN blood_request br ON br.request_id = m.request_id
             LEFT JOIN donation d ON d.request_id = br.request_id
             WHERE m.receiver_id = ? AND m.seen_at IS NULL
               AND m.deleted_for_receiver_at IS NULL AND m.deleted_globally_at IS NULL
               AND br.status IN ('Accepted','Completed')
               AND COALESCE(d.donation_date, br.required_date) > NOW()",
            'i',
            [$uid]
        ),
        'unread_notifications' => notification_service()->unreadUserNotificationCount($uid),
        'user' => $user,
        'db_path' => 'MySQL database: ' . DB_NAME . ' @ ' . DB_HOST,
    ]);
}

function api_view_user_profile(int $userId): void
{
    require_login();
    $profile = q_one(
        'SELECT p.name, p.profile_picture, p.district,
                p.blood_group, p.available_for_donation,
                p.current_school_college_university, p.last_blood_donation_date
         FROM personal_user p JOIN account a ON a.account_id = p.account_id AND a.account_status = \'Active\'
         WHERE p.user_id = ?',
        'i',
        [$userId]
    );
    if (!$profile) {
        json_out(['error' => 'User profile not found'], 404);
    }
    json_out($profile);
}

function api_profile_update(): void
{
    $user = require_personal();
    $data = json_input();
    $fields = [
        'name' => $data['name'] ?? $user['name'],
        'phone_number' => $data['phone_number'] ?? $user['phone_number'],
        'country' => $data['country'] ?? $user['country'],
        'district' => $data['district'] ?? $user['district'],
        'police_station' => $data['police_station'] ?? $user['police_station'],
        'blood_group' => $data['blood_group'] ?? $user['blood_group'],
        'gender' => $data['gender'] ?? $user['gender'],
        'date_of_birth' => $data['date_of_birth'] ?? $user['date_of_birth'],
        'current_school_college_university' => $data['current_school_college_university'] ?? $user['current_school_college_university'],
    ];
    $availability = $data['available_for_donation'] ?? $user['available_for_donation'];
    if (!text_fits($fields['name'], 150) || !is_valid_phone($fields['phone_number'])
        || !text_fits($fields['country'], 100) || !text_fits($fields['district'], 100)
        || !text_fits($fields['police_station'], 100) || !is_valid_blood_group($fields['blood_group'])
        || !in_array($fields['gender'], ['Male', 'Female', 'Other'], true)
        || !is_valid_calendar_date($fields['date_of_birth']) || $fields['date_of_birth'] > date('Y-m-d')
        || !text_fits($fields['current_school_college_university'] ?? '', 255, true)
        || !in_array($availability, [true, false, 0, 1, '0', '1'], true)) {
        json_out(['error' => 'One or more profile fields are invalid'], 400);
    }
    if (q_one('SELECT 1 FROM personal_user WHERE phone_number = ? AND user_id <> ?', 'si', [$fields['phone_number'], (int) $user['user_id']])) {
        json_out(['error' => 'Phone number already used'], 409);
    }
    $avail = (int) (bool) $availability;
    q_exec(
        'UPDATE personal_user SET
            name = ?, phone_number = ?, country = ?, district = ?, police_station = ?,
            blood_group = ?, gender = ?, date_of_birth = ?, available_for_donation = ?,
            current_school_college_university = ?
         WHERE user_id = ?',
        'ssssssssisi',
        [
            $fields['name'],
            $fields['phone_number'],
            $fields['country'],
            $fields['district'],
            $fields['police_station'],
            $fields['blood_group'],
            $fields['gender'],
            $fields['date_of_birth'],
            $avail,
            $fields['current_school_college_university'],
            (int) $user['user_id'],
        ]
    );
    $_SESSION['display_name'] = $fields['name'];
    audit_log('PROFILE_UPDATED', (int) $_SESSION['account_id']);
    json_out(current_user());
}

function api_profile_photo_upload(): void
{
    $user = require_personal();
    $file = $_FILES['profile_picture'] ?? null;
    if (!is_array($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        json_out(['error' => 'Choose a profile image to upload'], 400);
    }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        json_out(['error' => 'Invalid uploaded file'], 400);
    }
    if ((int) $file['size'] > 5 * 1024 * 1024) {
        json_out(['error' => 'Image must be 5 MB or smaller'], 400);
    }

    $image = @getimagesize($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $mime = is_array($image) ? ($image['mime'] ?? '') : '';
    if (!isset($allowed[$mime])) {
        json_out(['error' => 'Use a JPEG, PNG, or WebP image'], 400);
    }
    if (($image[0] ?? 0) > 6000 || ($image[1] ?? 0) > 6000) {
        json_out(['error' => 'Image dimensions must be 6000 by 6000 pixels or smaller'], 400);
    }

    $relativeDir = 'static/uploads/profile';
    $uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        json_out(['error' => 'Profile image storage is unavailable'], 500);
    }

    $filename = 'user-' . (int) $user['user_id'] . '-' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        json_out(['error' => 'Could not save the profile image'], 500);
    }
    audit_log('PROFILE_PHOTO_UPDATED', (int) $_SESSION['account_id']);

    $previous = (string) ($user['profile_picture'] ?? '');
    $profilePicture = $relativeDir . '/' . $filename;
    q_exec('UPDATE personal_user SET profile_picture = ? WHERE user_id = ?', 'si', [$profilePicture, (int) $user['user_id']]);

    if (str_starts_with($previous, $relativeDir . '/')) {
        $previousFile = $uploadDir . DIRECTORY_SEPARATOR . basename($previous);
        if (is_file($previousFile)) {
            unlink($previousFile);
        }
    }

    json_out(['ok' => true, 'profile_picture' => $profilePicture]);
}

function validated_patient_payload(array $data): array
{
    foreach (['patient_name', 'blood_group', 'country', 'district', 'required_date', 'required_time', 'police_station', 'required_bags'] as $field) {
        if (!isset($data[$field]) || $data[$field] === '') json_out(['error' => "$field is required"], 400);
    }
    if (!text_fits($data['patient_name'], 150) || !is_valid_blood_group($data['blood_group'])
        || !text_fits($data['country'], 100) || !text_fits($data['district'], 100)
        || !text_fits($data['police_station'], 100)) {
        json_out(['error' => 'One or more patient fields are invalid', 'code' => 'INVALID_PATIENT'], 400);
    }
    $bags = filter_var($data['required_bags'], FILTER_VALIDATE_INT);
    if ($bags === false || $bags < 1 || $bags > 2147483647) {
        json_out(['error' => 'required_bags must be a positive whole number', 'code' => 'INVALID_REQUIRED_BAGS'], 400);
    }
    $requiredDate = parse_required_datetime($data['required_date'], $data['required_time']);
    if ($requiredDate === null || !is_future_datetime($requiredDate)) {
        json_out(['error' => 'Choose a valid future date and time', 'code' => 'INVALID_REQUIRED_DATE'], 400);
    }
    $institutionId = 0;
    $manualInstitutionName = trim(is_string($data['manual_institution_name'] ?? '') ? $data['manual_institution_name'] : '');
    if (isset($data['institution_id']) && $data['institution_id'] !== '') {
        $institutionId = filter_var($data['institution_id'], FILTER_VALIDATE_INT);
        if ($institutionId === false || $institutionId < 1) json_out(['error' => 'Select a valid institution'], 400);
        $institution = q_one('SELECT institution_id, institution_name FROM institution WHERE institution_id = ?', 'i', [$institutionId]);
        if (!$institution) json_out(['error' => 'Institution not found'], 400);
        $institutionName = (string) $institution['institution_name'];
        $manualInstitutionName = '';
    } else {
        if (!text_fits($manualInstitutionName, 255)) json_out(['error' => 'Choose an institution or enter its name'], 400);
        $institutionName = $manualInstitutionName;
    }
    $hospitalLocation = trim(is_string($data['hospital_location'] ?? '') ? $data['hospital_location'] : '');
    if ($hospitalLocation === '') $hospitalLocation = $institutionName . ', ' . $data['district'] . ', ' . $data['police_station'];
    if (!text_fits($hospitalLocation, 500) || !valid_coordinates($data['hospital_map_lat'] ?? null, $data['hospital_map_lng'] ?? null)) {
        json_out(['error' => 'Hospital location or coordinates are invalid'], 400);
    }
    $description = $data['description'] ?? null;
    if ($description !== null && !text_fits($description, 10000, true)) json_out(['error' => 'Description is too long or invalid'], 400);
    return [
        'patient_name' => trim($data['patient_name']), 'blood_group' => $data['blood_group'],
        'country' => $data['country'], 'district' => $data['district'], 'police_station' => $data['police_station'],
        'required_bags' => $bags, 'required_date' => $requiredDate, 'institution_id' => $institutionId,
        'manual_institution_name' => $manualInstitutionName !== '' ? $manualInstitutionName : null,
        'institution_name' => $institutionName, 'hospital_location' => $hospitalLocation, 'description' => $description,
        'hospital_map_lat' => ($data['hospital_map_lat'] ?? '') !== '' ? (string) $data['hospital_map_lat'] : null,
        'hospital_map_lng' => ($data['hospital_map_lng'] ?? '') !== '' ? (string) $data['hospital_map_lng'] : null,
    ];
}

function api_add_patient(): void
{
    $user = require_personal();
    ensure_manual_institution_schema();
    $patient = validated_patient_payload(json_input());
    $pid = q_exec(
        "INSERT INTO patient
        (patient_name, blood_group, country, district, hospital_location, hospital_map_lat, hospital_map_lng,
         police_station, required_bags, description, required_date, status, added_by_user_id, institution_id, manual_institution_name)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Open', ?, NULLIF(?, 0), ?)",
        'ssssssssissiis',
        [
            $patient['patient_name'],
            $patient['blood_group'],
            $patient['country'],
            $patient['district'],
            $patient['hospital_location'],
            $patient['hospital_map_lat'],
            $patient['hospital_map_lng'],
            $patient['police_station'],
            $patient['required_bags'],
            $patient['description'],
            $patient['required_date'],
            (int) $user['user_id'],
            $patient['institution_id'],
            $patient['manual_institution_name'],
        ]
    );
    audit_log('PATIENT_CREATED', (int) $_SESSION['account_id'], ['patient_id' => $pid]);
    json_out(['ok' => true, 'patient_id' => $pid]);
}

function api_update_patient(int $patientId): void
{
    $user = require_personal();
    ensure_manual_institution_schema();
    $patient = validated_patient_payload(json_input());
    $db = db();
    $db->begin_transaction();
    try {
        $existing = q_one('SELECT patient_id, status FROM patient WHERE patient_id = ? AND added_by_user_id = ? FOR UPDATE', 'ii', [$patientId, (int) $user['user_id']]);
        if (!$existing) {
            $db->rollback();
            json_out(['error' => 'Patient not found'], 404);
        }
        if (in_array($existing['status'], ['Completed', 'Cancelled'], true)) {
            $db->rollback();
            json_out(['error' => 'Completed or cancelled patients cannot be edited'], 409);
        }
        if (q_one("SELECT request_id FROM blood_request WHERE patient_id = ? AND status = 'Accepted' LIMIT 1", 'i', [$patientId])) {
            $db->rollback();
            json_out(['error' => 'Patient details cannot be changed while a donor commitment is active'], 409);
        }
        q_exec(
        'UPDATE patient SET patient_name = ?, blood_group = ?, country = ?, district = ?, hospital_location = ?,
         hospital_map_lat = ?, hospital_map_lng = ?, police_station = ?, required_bags = ?, description = ?,
         required_date = ?, institution_id = NULLIF(?, 0), manual_institution_name = ?
         WHERE patient_id = ? AND added_by_user_id = ?',
        'ssssssssissisii',
        [
            $patient['patient_name'], $patient['blood_group'], $patient['country'], $patient['district'], $patient['hospital_location'],
            $patient['hospital_map_lat'], $patient['hospital_map_lng'], $patient['police_station'], $patient['required_bags'], $patient['description'], $patient['required_date'],
            $patient['institution_id'], $patient['manual_institution_name'],
            $patientId, (int) $user['user_id'],
        ]
        );
        q_exec(
            "UPDATE blood_request SET blood_group = ?, required_date = ?, institution_id = NULLIF(?, 0) WHERE patient_id = ? AND status = 'Pending'",
            'ssii', [$patient['blood_group'], $patient['required_date'], $patient['institution_id'], $patientId]
        );
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    audit_log('PATIENT_UPDATED', (int) $_SESSION['account_id'], ['patient_id' => $patientId]);
    json_out(['ok' => true, 'patient_id' => $patientId]);
}

function api_search_donors(): void
{
    $user = require_personal();
    $blood = str_replace(' ', '+', trim((string) ($_GET['blood_group'] ?? '')));
    if (!is_valid_blood_group($blood)) {
        json_out(['error' => 'Select a valid blood group', 'code' => 'INVALID_BLOOD_GROUP'], 400);
    }
    $mode = strtoupper(trim((string) ($_GET['matching_mode'] ?? DonorMatchingService::MODE_EXACT)));
    if ($mode !== DonorMatchingService::MODE_EXACT) {
        json_out(['error' => 'Only exact blood-group matching is enabled', 'code' => 'UNSUPPORTED_MATCHING_MODE'], 400);
    }
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
    $limit = filter_var($_GET['limit'] ?? 50, FILTER_VALIDATE_INT);
    if ($page === false || $page < 1 || $page > 100000 || $limit === false || $limit < 1 || $limit > 100) {
        json_out(['error' => 'Invalid pagination parameters', 'code' => 'INVALID_PAGINATION'], 400);
    }
    $offset = ($page - 1) * $limit;
    $district = trim((string) ($_GET['district'] ?? ''));
    $station = trim((string) ($_GET['police_station'] ?? ''));
    $sql = 'SELECT p.user_id, p.name, p.blood_group, p.district, p.police_station,
                   p.available_for_donation, p.current_school_college_university
            FROM personal_user p
            JOIN account a ON a.account_id = p.account_id AND a.account_type = \'Personal Account\' AND a.account_status = \'Active\'
            WHERE p.blood_group = ? AND p.available_for_donation = 1 AND p.user_id <> ?';
    $types = 'si';
    $params = [$blood, (int) $user['user_id']];
    if (!empty($_GET['country'])) {
        $sql .= ' AND p.country = ?';
        $types .= 's';
        $params[] = $_GET['country'];
    }
    if (!empty($_GET['district'])) {
        $sql .= ' AND p.district = ?';
        $types .= 's';
        $params[] = $_GET['district'];
    }
    if (!empty($_GET['police_station'])) {
        $sql .= ' AND p.police_station LIKE ?';
        $types .= 's';
        $params[] = '%' . $_GET['police_station'] . '%';
    }
    if (!empty($_GET['institution_name'])) {
        $sql .= ' AND p.current_school_college_university LIKE ?';
        $types .= 's';
        $params[] = '%' . $_GET['institution_name'] . '%';
    }
    // SQL applies location priority before pagination; stable name/id tie-breaks keep pages deterministic.
    $sql .= ' ORDER BY CASE WHEN ? <> \'\' AND LOWER(p.police_station) = LOWER(?) THEN 0
                           WHEN ? <> \'\' AND LOWER(p.district) = LOWER(?) THEN 1 ELSE 2 END,
                      p.name, p.user_id LIMIT ? OFFSET ?';
    $types .= 'ssss';
    array_push($params, $station, $station, $district, $district);
    $params[] = $limit + 1;
    $params[] = $offset;
    $types .= 'ii';
    $items = q_all($sql, $types, $params);
    $hasMore = count($items) > $limit;
    if ($hasMore) array_pop($items);
    foreach ($items as &$item) {
        $ranked = DonorMatchingService::score($item, $blood, $district, $station);
        unset($ranked['police_station']);
        $item = $ranked;
    }
    unset($item);
    header('X-Page: ' . $page);
    header('X-Limit: ' . $limit);
    header('X-Has-More: ' . ($hasMore ? 'true' : 'false'));
    json_out($items);
}

function api_admin_overview(): void
{
    require_admin();
    json_out(AdminDashboardService::overview());
}

function api_admin_accounts(): void
{
    require_admin();
    try { json_out(AdminDashboardService::accounts($_GET)); }
    catch (InvalidArgumentException $error) { json_out(['error' => $error->getMessage()], 400); }
}

function api_admin_account_status(int $accountId): void
{
    require_admin();
    rate_limit('admin-account-action', 10, 300, (string) $_SESSION['account_id']);
    $data = json_input();
    $status = is_string($data['status'] ?? null) ? trim($data['status']) : '';
    $reasonValue = $data['reason'] ?? '';
    if (!is_string($reasonValue)) json_out(['error' => 'Reason must be text'], 400);
    $reason = trim($reasonValue);
    try {
        AdminDashboardService::suspendAccount($accountId, (int) $_SESSION['account_id'], $status, $reason);
    } catch (InvalidArgumentException $error) {
        json_out(['error' => $error->getMessage()], 400);
    } catch (OutOfBoundsException $error) {
        json_out(['error' => $error->getMessage()], 404);
    } catch (DomainException $error) {
        json_out(['error' => $error->getMessage()], 409);
    }
    json_out(['ok' => true, 'account_id' => $accountId, 'account_status' => $status]);
}

function api_admin_institutions(): void
{
    require_admin();
    try { json_out(AdminDashboardService::institutions($_GET)); }
    catch (InvalidArgumentException $error) { json_out(['error' => $error->getMessage()], 400); }
}

function api_admin_requests(): void
{
    require_admin();
    try { json_out(AdminDashboardService::requests($_GET)); }
    catch (InvalidArgumentException $error) { json_out(['error' => $error->getMessage()], 400); }
}

function api_admin_donations(): void
{
    require_admin();
    try { json_out(AdminDashboardService::donations($_GET)); }
    catch (InvalidArgumentException $error) { json_out(['error' => $error->getMessage()], 400); }
}

function api_admin_audit(): void
{
    require_admin();
    try { json_out(AdminDashboardService::audit($_GET)); }
    catch (InvalidArgumentException $error) { json_out(['error' => $error->getMessage()], 400); }
}

function api_admin_health(): void
{
    require_admin();
    json_out(AdminDashboardService::health());
}

function api_create_request(): void
{
    $user = require_personal();
    ensure_manual_institution_schema();
    $data = json_input();
    $patientId = (int) ($data['patient_id'] ?? 0);
    $donorId = (int) ($data['donor_id'] ?? 0);
    if (!$patientId || !$donorId) {
        json_out(['error' => 'patient_id and donor_id are required'], 400);
    }
    if ($donorId === (int) $user['user_id']) {
        json_out(['error' => 'Cannot request yourself'], 400);
    }
    $db = db();
    $db->begin_transaction();
    try {
        $patient = q_one('SELECT * FROM patient WHERE patient_id = ? FOR UPDATE', 'i', [$patientId]);
        if (!$patient) {
            $db->rollback();
            json_out(['error' => 'Patient not found'], 404);
        }
        if ((int) $patient['added_by_user_id'] !== (int) $user['user_id']) {
            $db->rollback();
            json_out(['error' => 'You can only request for your own patients'], 403);
        }
        if (!in_array($patient['status'], ['Open', 'Matched'], true)) {
            $db->rollback();
            json_out(['error' => 'Patient request is no longer open'], 409);
        }
        if (!is_valid_blood_group($patient['blood_group']) || !is_future_datetime((string) $patient['required_date'])) {
            $db->rollback();
            json_out(['error' => 'Patient request is invalid or expired'], 409);
        }
        $donor = q_one("SELECT p.* FROM personal_user p JOIN account a ON a.account_id = p.account_id AND a.account_status = 'Active' WHERE p.user_id = ? FOR UPDATE", 'i', [$donorId]);
        if (!$donor || (int) $donor['available_for_donation'] !== 1) {
            $db->rollback();
            json_out(['error' => 'Donor not available'], 400);
        }
        if (!is_valid_blood_group($donor['blood_group']) || $donor['blood_group'] !== $patient['blood_group']) {
            $db->rollback();
            json_out(['error' => 'Donor blood group does not match this request'], 409);
        }
        if (q_one("SELECT request_id FROM blood_request WHERE patient_id = ? AND requester_id = ? AND donor_id = ? AND status IN ('Pending','Accepted') LIMIT 1", 'iii', [$patientId, (int) $user['user_id'], $donorId])) {
            $db->rollback();
            json_out(['error' => 'An active request already exists for this donor'], 409);
        }
        $requestId = q_exec(
        "INSERT INTO blood_request
        (patient_id, requester_id, donor_id, institution_id, required_date, blood_group, status)
        VALUES (?, ?, ?, NULLIF(?, 0), ?, ?, 'Pending')",
        'iiiiss',
        [
            $patientId,
            (int) $user['user_id'],
            $donorId,
            (int) ($patient['institution_id'] ?? 0),
            $patient['required_date'],
            $patient['blood_group'],
        ]
        );
        if (!empty($patient['institution_id'])) {
            notify_institution((int) $patient['institution_id'], $requestId, 'New Blood Request', 'New blood request for patient ' . $patient['patient_name'] . ' (' . $patient['blood_group'] . ').');
        }
        notify_user($donorId, $requestId, 'New Blood Request', $user['name'] . ' sent you a blood request for patient ' . $patient['patient_name'] . ' (' . $patient['blood_group'] . ', ' . ($patient['required_bags'] ?? 1) . ' bag(s)).');
        q_exec("UPDATE patient SET status = 'Matched' WHERE patient_id = ?", 'i', [$patientId]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    audit_log('BLOOD_REQUEST_CREATED', (int) $_SESSION['account_id'], ['request_id' => $requestId, 'patient_id' => $patientId]);
    json_out(['ok' => true, 'request_id' => $requestId]);
}

function api_list_requests(): void
{
    $user = require_personal();
    ensure_manual_institution_schema();
    $kind = $_GET['kind'] ?? 'sent';
    $where = $kind === 'received' ? 'br.donor_id = ?' : 'br.requester_id = ?';
    json_out(q_all(
        "SELECT br.*, p.patient_name, p.hospital_location,
                COALESCE(i.institution_name, p.manual_institution_name) AS institution_name,
                ru.name AS requester_name, du.name AS donor_name
         FROM blood_request br
         JOIN patient p ON p.patient_id = br.patient_id
         LEFT JOIN institution i ON i.institution_id = br.institution_id
         JOIN personal_user ru ON ru.user_id = br.requester_id
         JOIN personal_user du ON du.user_id = br.donor_id
         WHERE $where
         ORDER BY br.request_date DESC",
        'i',
        [(int) $user['user_id']]
    ));
}

function api_respond_request(int $requestId): void
{
    $user = require_personal();
    ensure_manual_institution_schema();
    $data = json_input();
    $action = $data['action'] ?? '';
    if (!in_array($action, ['accept', 'reject'], true)) {
        json_out(['error' => 'action must be accept or reject'], 400);
    }
    $db = db();
    $db->begin_transaction();
    try {
        $br = q_one('SELECT * FROM blood_request WHERE request_id = ? FOR UPDATE', 'i', [$requestId]);
        if (!$br) {
            $db->rollback();
            json_out(['error' => 'Request not found'], 404);
        }
        if ((int) $br['donor_id'] !== (int) $user['user_id']) {
            $db->rollback();
            json_out(['error' => 'Only the donor can respond'], 403);
        }
        if ($br['status'] !== 'Pending') {
            $db->rollback();
            json_out(['error' => 'Request is not pending'], 409);
        }
        $patient = q_one('SELECT * FROM patient WHERE patient_id = ? FOR UPDATE', 'i', [(int) $br['patient_id']]);
        $donor = q_one('SELECT * FROM personal_user WHERE user_id = ? FOR UPDATE', 'i', [(int) $br['donor_id']]);
        if (!$patient || !$donor || (int) $patient['added_by_user_id'] !== (int) $br['requester_id']
            || $patient['blood_group'] !== $br['blood_group'] || $donor['blood_group'] !== $br['blood_group']) {
            $db->rollback();
            json_out(['error' => 'Request records are inconsistent'], 409);
        }
        if (!is_future_datetime((string) $br['required_date'])) {
            $db->rollback();
            json_out(['error' => 'Request has expired'], 409);
        }
        if ($action === 'accept') {
            if (!in_array($patient['status'], ['Open', 'Matched'], true)) {
                $db->rollback();
                json_out(['error' => 'Patient request is no longer open'], 409);
            }
            if ((int) $donor['available_for_donation'] !== 1) {
                $db->rollback();
                json_out(['error' => 'Donor is no longer available'], 409);
            }
            if (!request_transition_allowed('Pending', 'Accepted')) {
                $db->rollback();
                json_out(['error' => 'Invalid request transition'], 409);
            }
            q_exec("UPDATE blood_request SET status = 'Accepted', accepted_at = NOW() WHERE request_id = ? AND status = 'Pending'", 'i', [$requestId]);
            q_exec(
            "INSERT INTO donation
            (request_id, donor_id, patient_id, institution_id, donation_date, blood_group, blood_quantity, status)
            VALUES (?, ?, ?, NULLIF(?, 0), ?, ?, 450.0, 'Scheduled')",
            'iiiiss',
            [
                $requestId,
                (int) $br['donor_id'],
                (int) $br['patient_id'],
                (int) ($br['institution_id'] ?? 0),
                $br['required_date'],
                $br['blood_group'],
            ]
            );
            q_exec("UPDATE patient SET status = 'Matched' WHERE patient_id = ? AND status = 'Open'", 'i', [(int) $br['patient_id']]);
            if (!empty($br['institution_id'])) notify_institution((int) $br['institution_id'], $requestId, 'Donor Accepted', 'The donor accepted the blood request.');
            notify_user((int) $br['requester_id'], $requestId, 'Request Accepted', $user['name'] . ' accepted your blood request.');
        } else {
            if (!request_transition_allowed('Pending', 'Rejected')) {
                $db->rollback();
                json_out(['error' => 'Invalid request transition'], 409);
            }
            q_exec("UPDATE blood_request SET status = 'Rejected', rejected_at = NOW() WHERE request_id = ? AND status = 'Pending'", 'i', [$requestId]);
            if (!empty($br['institution_id'])) notify_institution((int) $br['institution_id'], $requestId, 'Request Rejected', 'A blood request has been rejected.');
            notify_user((int) $br['requester_id'], $requestId, 'Request Rejected', $user['name'] . ' rejected your blood request.');
            $active = q_count("SELECT COUNT(*) AS c FROM blood_request WHERE patient_id = ? AND status IN ('Pending','Accepted')", 'i', [(int) $br['patient_id']]);
            q_exec("UPDATE patient SET status = ? WHERE patient_id = ? AND status NOT IN ('Completed','Cancelled')", 'si', [$active > 0 ? 'Matched' : 'Open', (int) $br['patient_id']]);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    audit_log($action === 'accept' ? 'BLOOD_REQUEST_ACCEPTED' : 'BLOOD_REQUEST_REJECTED', (int) $_SESSION['account_id'], ['request_id' => $requestId]);
    json_out(['ok' => true]);
}

function api_donations(): void
{
    $user = require_personal();
    ensure_manual_institution_schema();
    json_out(q_all(
        "SELECT d.*, p.patient_name,
                COALESCE(i.institution_name, p.manual_institution_name) AS institution_name
         FROM donation d
         JOIN patient p ON p.patient_id = d.patient_id
         LEFT JOIN institution i ON i.institution_id = d.institution_id
         WHERE d.donor_id = ? AND d.status = 'Completed' AND d.hospital_approved_at IS NOT NULL
         ORDER BY d.donation_date DESC",
        'i',
        [(int) $user['user_id']]
    ));
}

function expire_chat_history(): void
{
    q_exec(
        'DELETE m FROM message m
         JOIN blood_request br ON br.request_id = m.request_id
         LEFT JOIN donation d ON d.request_id = br.request_id
         WHERE COALESCE(d.donation_date, br.required_date) <= NOW()'
    );
}

function message_chat_request(int $requestId, int $userId): array
{
    $br = q_one(
        'SELECT br.*, COALESCE(d.donation_date, br.required_date) AS chat_expires_at,
                (COALESCE(d.donation_date, br.required_date) > NOW()) AS chat_open
         FROM blood_request br
         LEFT JOIN donation d ON d.request_id = br.request_id
         WHERE br.request_id = ?',
        'i',
        [$requestId]
    );
    if (!$br || !in_array($userId, [(int) $br['requester_id'], (int) $br['donor_id']], true)) {
        json_out(['error' => 'Conversation not found'], 404);
    }
    if (!in_array($br['status'], ['Accepted', 'Completed'], true)) {
        json_out(['error' => 'Chat opens after the donor accepts the blood request'], 403);
    }
    if (!(int) $br['chat_open']) {
        expire_chat_history();
        json_out(['error' => 'This chat has ended and its history has expired.'], 410);
    }
    return $br;
}

function api_conversations(): void
{
    $user = require_personal();
    $uid = (int) $user['user_id'];
    expire_chat_history();
    $rows = q_all(
        "SELECT br.request_id, br.status, br.blood_group,
                COALESCE(d.donation_date, br.required_date) AS chat_expires_at,
                CASE WHEN br.requester_id = $uid THEN du.name ELSE ru.name END AS other_name,
                CASE WHEN br.requester_id = $uid THEN br.donor_id ELSE br.requester_id END AS other_user_id,
                (SELECT IF(m.deleted_globally_at IS NULL, m.message_text, 'This message was deleted')
                   FROM message m WHERE m.request_id = br.request_id
                     AND ((m.sender_id = $uid AND m.deleted_for_sender_at IS NULL)
                       OR (m.receiver_id = $uid AND m.deleted_for_receiver_at IS NULL))
                   ORDER BY m.sent_at DESC, m.message_id DESC LIMIT 1) AS last_message,
                (SELECT m.sent_at FROM message m WHERE m.request_id = br.request_id
                     AND ((m.sender_id = $uid AND m.deleted_for_sender_at IS NULL)
                       OR (m.receiver_id = $uid AND m.deleted_for_receiver_at IS NULL))
                   ORDER BY m.sent_at DESC, m.message_id DESC LIMIT 1) AS last_at,
                (SELECT COUNT(*) FROM message m WHERE m.request_id = br.request_id
                     AND m.receiver_id = $uid AND m.seen_at IS NULL
                     AND m.deleted_for_receiver_at IS NULL AND m.deleted_globally_at IS NULL) AS unread_count
         FROM blood_request br
         JOIN personal_user ru ON ru.user_id = br.requester_id
         JOIN personal_user du ON du.user_id = br.donor_id
         LEFT JOIN donation d ON d.request_id = br.request_id
         WHERE br.status IN ('Accepted','Completed')
           AND (br.requester_id = $uid OR br.donor_id = $uid)
           AND COALESCE(d.donation_date, br.required_date) > NOW()
         ORDER BY last_at IS NULL, last_at DESC, br.request_id DESC"
    );
    foreach ($rows as &$r) {
        $r['initials'] = initials($r['other_name'] ?? null);
    }
    json_out($rows);
}

function api_get_messages(int $requestId): void
{
    $user = require_personal();
    $uid = (int) $user['user_id'];
    expire_chat_history();
    $br = message_chat_request($requestId, $uid);
    q_exec(
        'UPDATE message SET delivered_at = COALESCE(delivered_at, NOW())
         WHERE request_id = ? AND receiver_id = ?
           AND deleted_for_receiver_at IS NULL AND deleted_globally_at IS NULL',
        'ii',
        [$requestId, $uid]
    );
    $msgs = q_all(
        'SELECT m.*, s.name AS sender_name FROM message m
         JOIN personal_user s ON s.user_id = m.sender_id
         WHERE m.request_id = ?
           AND ((m.sender_id = ? AND m.deleted_for_sender_at IS NULL)
             OR (m.receiver_id = ? AND m.deleted_for_receiver_at IS NULL))
         ORDER BY m.sent_at, m.message_id',
        'iii',
        [$requestId, $uid, $uid]
    );
    json_out([
        'request' => [
            'request_id' => $requestId,
            'status' => $br['status'],
            'chat_expires_at' => $br['chat_expires_at'],
        ],
        'messages' => $msgs,
        'me' => $uid,
    ]);
}

function api_mark_messages_seen(int $requestId): void
{
    $user = require_personal();
    $uid = (int) $user['user_id'];
    message_chat_request($requestId, $uid);
    q_exec(
        'UPDATE message SET delivered_at = COALESCE(delivered_at, NOW()), seen_at = COALESCE(seen_at, NOW())
         WHERE request_id = ? AND receiver_id = ? AND seen_at IS NULL
           AND deleted_for_receiver_at IS NULL AND deleted_globally_at IS NULL',
        'ii',
        [$requestId, $uid]
    );
    json_out(['ok' => true]);
}

function api_send_message(int $requestId): void
{
    $user = require_personal();
    $uid = (int) $user['user_id'];
    $br = message_chat_request($requestId, $uid);
    $text = trim((string) (json_input()['message_text'] ?? ''));
    if ($text === '') {
        json_out(['error' => 'Write a message first.'], 400);
    }
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($length > 2000) {
        json_out(['error' => 'Messages can be up to 2,000 characters.'], 400);
    }
    $receiverId = $uid === (int) $br['requester_id'] ? (int) $br['donor_id'] : (int) $br['requester_id'];
    $mid = q_exec(
        'INSERT INTO message (request_id, sender_id, receiver_id, message_text) VALUES (?, ?, ?, ?)',
        'iiis',
        [$requestId, $uid, $receiverId, $text]
    );
    audit_log('MESSAGE_SENT', (int) $_SESSION['account_id'], ['request_id' => $requestId, 'message_id' => $mid]);
    json_out(['ok' => true, 'message_id' => $mid, 'sent_at' => date('Y-m-d H:i:s')]);
}

function api_delete_message(int $requestId): void
{
    $user = require_personal();
    $uid = (int) $user['user_id'];
    message_chat_request($requestId, $uid);
    $data = json_input();
    $messageId = (int) ($data['message_id'] ?? 0);
    $scope = (string) ($data['scope'] ?? '');
    if ($messageId < 1 || !in_array($scope, ['me', 'everyone'], true)) {
        json_out(['error' => 'Select how to delete this message.'], 400);
    }
    $message = q_one(
        'SELECT * FROM message WHERE message_id = ? AND request_id = ?
           AND (sender_id = ? OR receiver_id = ?)',
        'iiii',
        [$messageId, $requestId, $uid, $uid]
    );
    if (!$message) {
        json_out(['error' => 'Message not found.'], 404);
    }
    if ($scope === 'everyone') {
        if ((int) $message['sender_id'] !== $uid) {
            json_out(['error' => 'Only the sender can delete this message for everyone.'], 403);
        }
        q_exec(
            'UPDATE message SET message_text = ?, deleted_globally_at = COALESCE(deleted_globally_at, NOW())
             WHERE message_id = ? AND request_id = ? AND sender_id = ?',
            'siii',
            ['', $messageId, $requestId, $uid]
        );
    } elseif ((int) $message['sender_id'] === $uid) {
        q_exec(
            'UPDATE message SET deleted_for_sender_at = COALESCE(deleted_for_sender_at, NOW())
             WHERE message_id = ? AND request_id = ? AND sender_id = ?',
            'iii',
            [$messageId, $requestId, $uid]
        );
    } else {
        q_exec(
            'UPDATE message SET deleted_for_receiver_at = COALESCE(deleted_for_receiver_at, NOW())
             WHERE message_id = ? AND request_id = ? AND receiver_id = ?',
            'iii',
            [$messageId, $requestId, $uid]
        );
    }
    audit_log('MESSAGE_DELETED', (int) $_SESSION['account_id'], ['request_id' => $requestId, 'message_id' => $messageId, 'scope' => $scope]);
    json_out(['ok' => true]);
}

function badhon_zone_options(): array
{
    $rows = q_all(
        'SELECT DISTINCT z.zone_name
         FROM emergency_zone z
         JOIN badhon_member m ON m.zone_id = z.zone_id
         WHERE m.active_status = 1
         ORDER BY z.zone_name'
    );
    return array_map(static fn(array $row): string => (string) $row['zone_name'], $rows);
}

function api_emergency_zones(): void
{
    require_personal();
    json_out(badhon_zone_options());
}

function api_emergency(): void
{
    require_personal();
    $zone = trim((string) (json_input()['zone'] ?? ''));
    if ($zone === '') {
        json_out(['error' => 'Select a Badhan zone'], 400);
    }
    if (!in_array($zone, badhon_zone_options(), true)) {
        json_out(['error' => 'Select a valid Badhan zone'], 400);
    }
    $members = q_all(
        'SELECT m.member_id, m.member_name, m.designation, m.phone_number, m.unit_zone, z.zone_name
         FROM badhon_member m
         JOIN emergency_zone z ON z.zone_id = m.zone_id
         WHERE m.active_status = 1 AND z.zone_name = ?
         ORDER BY m.member_name',
        's',
        [$zone]
    );
    json_out(['ok' => true, 'badhon_members' => $members]);
}

function api_change_password(): void
{
    require_login();
    $data = json_input();
    $new = (string) ($data['new_password'] ?? '');
    if (strlen($new) < 6) {
        json_out(['error' => 'New password must be at least 6 characters'], 400);
    }
    $account = q_one('SELECT * FROM account WHERE account_id = ?', 'i', [(int) $_SESSION['account_id']]);
    if (!$account || !password_verify((string) ($data['current_password'] ?? ''), $account['password_hash'])) {
        json_out(['error' => 'Current password is incorrect'], 400);
    }
    $hash = password_hash($new, PASSWORD_DEFAULT);
    q_exec('UPDATE account SET password_hash = ? WHERE account_id = ?', 'si', [$hash, (int) $_SESSION['account_id']]);
    audit_log('PASSWORD_CHANGED', (int) $_SESSION['account_id']);
    json_out(['ok' => true]);
}

function api_delete_account(): void
{
    require_login();
    if (is_admin_account((int) $_SESSION['account_id'])) {
        json_out(['error' => 'Administrator access must be revoked before this account can be deleted'], 409);
    }
    if (($_SESSION['account_type'] ?? '') === 'Personal Account') {
        $user = current_user();
        if (q_one('SELECT 1 FROM blood_request WHERE requester_id = ? OR donor_id = ? LIMIT 1', 'ii', [(int) $user['user_id'], (int) $user['user_id']])) {
            json_out(['error' => 'Cannot delete account with existing blood requests. Contact admin.'], 400);
        }
        q_exec('DELETE FROM personal_user WHERE user_id = ?', 'i', [(int) $user['user_id']]);
    } else {
        $inst = current_institution();
        if (q_one('SELECT 1 FROM patient WHERE institution_id = ? LIMIT 1', 'i', [(int) $inst['institution_id']])) {
            json_out(['error' => 'Cannot delete institution with linked patients/requests.'], 400);
        }
        q_exec('DELETE FROM institution WHERE institution_id = ?', 'i', [(int) $inst['institution_id']]);
    }
    q_exec('DELETE FROM account WHERE account_id = ?', 'i', [(int) $_SESSION['account_id']]);
    audit_log('ACCOUNT_DELETED', (int) $_SESSION['account_id']);
    session_destroy();
    json_out(['ok' => true]);
}

function api_inst_dashboard(): void
{
    $inst = require_institution();
    $iid = (int) $inst['institution_id'];
    json_out([
        'institution' => $inst,
        'stats' => [
            'patients' => q_count('SELECT COUNT(*) AS c FROM patient WHERE institution_id = ?', 'i', [$iid]),
            'requests' => q_count('SELECT COUNT(*) AS c FROM blood_request WHERE institution_id = ?', 'i', [$iid]),
            'pending_donations' => q_count("SELECT COUNT(*) AS c FROM donation WHERE institution_id = ? AND status = 'Scheduled'", 'i', [$iid]),
            'unread_notifications' => notification_service()->unreadInstitutionNotificationCount($iid),
        ],
        'notifications' => notification_service()->institutionNotifications($iid, 20),
        'donations' => q_all(
            'SELECT d.*, p.patient_name, u.name AS donor_name
             FROM donation d
             JOIN patient p ON p.patient_id = d.patient_id
             JOIN personal_user u ON u.user_id = d.donor_id
             WHERE d.institution_id = ?
             ORDER BY d.donation_date DESC',
            'i',
            [$iid]
        ),
    ]);
}

function api_approve_donation(int $donationId): void
{
    $inst = require_institution();
    $data = json_input();
    $action = $data['action'] ?? '';
    if (!in_array($action, ['approve', 'reject'], true)) {
        json_out(['error' => 'action must be approve or reject'], 400);
    }

    $db = db();
    $db->begin_transaction();
    try {
        $donation = q_one(
            'SELECT * FROM donation WHERE donation_id = ? AND institution_id = ? FOR UPDATE',
            'ii',
            [$donationId, (int) $inst['institution_id']]
        );
        if (!$donation) {
            $db->rollback();
            json_out(['error' => 'Donation not found'], 404);
        }
        if ($donation['status'] !== 'Scheduled') {
            $db->rollback();
            json_out(['error' => 'Only scheduled donations can be approved or rejected'], 409);
        }
        $request = q_one('SELECT * FROM blood_request WHERE request_id = ? FOR UPDATE', 'i', [(int) $donation['request_id']]);
        $patient = q_one('SELECT * FROM patient WHERE patient_id = ? FOR UPDATE', 'i', [(int) $donation['patient_id']]);
        $donor = q_one('SELECT * FROM personal_user WHERE user_id = ? FOR UPDATE', 'i', [(int) $donation['donor_id']]);
        if (!$request || !$patient || !$donor
            || (int) $request['patient_id'] !== (int) $donation['patient_id']
            || (int) $request['donor_id'] !== (int) $donation['donor_id']
            || (int) $request['institution_id'] !== (int) $donation['institution_id']
            || (int) $patient['added_by_user_id'] !== (int) $request['requester_id']
            || $request['blood_group'] !== $patient['blood_group']
            || $request['blood_group'] !== $donation['blood_group']
            || $request['status'] !== 'Accepted') {
            $db->rollback();
            json_out(['error' => 'Donation records are inconsistent'], 409);
        }
        if ($action === 'approve') {
            if (!request_transition_allowed('Accepted', 'Completed')) {
                $db->rollback();
                json_out(['error' => 'Invalid request transition'], 409);
            }
            q_exec("UPDATE donation SET status = 'Completed', donation_date = NOW(), hospital_approved_at = NOW() WHERE donation_id = ?", 'i', [$donationId]);
            q_exec("UPDATE blood_request SET status = 'Completed' WHERE request_id = ?", 'i', [(int) $donation['request_id']]);
            q_exec('UPDATE personal_user SET last_blood_donation_date = CURDATE() WHERE user_id = ?', 'i', [(int) $donation['donor_id']]);
            $completedMl = q_one("SELECT COALESCE(SUM(blood_quantity), 0) AS total FROM donation WHERE patient_id = ? AND status = 'Completed'", 'i', [(int) $donation['patient_id']]);
            $patientStatus = (float) ($completedMl['total'] ?? 0) >= ((int) $patient['required_bags'] * 450) ? 'Completed' : 'Matched';
            q_exec("UPDATE patient SET status = ? WHERE patient_id = ? AND status <> 'Cancelled'", 'si', [$patientStatus, (int) $donation['patient_id']]);
            if ($patientStatus === 'Completed') {
                $siblings = q_all("SELECT * FROM blood_request WHERE patient_id = ? AND request_id <> ? AND status IN ('Pending','Accepted') ORDER BY request_id FOR UPDATE", 'ii', [(int) $donation['patient_id'], (int) $request['request_id']]);
                foreach ($siblings as $sibling) {
                    if (!request_transition_allowed((string) $sibling['status'], 'Cancelled')) continue;
                    q_exec("UPDATE donation SET status = 'Rejected' WHERE request_id = ? AND status = 'Scheduled'", 'i', [(int) $sibling['request_id']]);
                    q_exec("UPDATE blood_request SET status = 'Cancelled' WHERE request_id = ? AND status IN ('Pending','Accepted')", 'i', [(int) $sibling['request_id']]);
                    notify_user((int) $sibling['requester_id'], (int) $sibling['request_id'], 'Request Cancelled', 'The patient request has been fulfilled by another donation.');
                    notify_user((int) $sibling['donor_id'], (int) $sibling['request_id'], 'Request Cancelled', 'The patient request has been fulfilled by another donation.');
                    if (!empty($sibling['institution_id'])) notify_institution((int) $sibling['institution_id'], (int) $sibling['request_id'], 'Request Cancelled', 'The patient request has been fulfilled by another donation.');
                }
            }
            notify_user((int) $request['requester_id'], (int) $request['request_id'], 'Donation Approved', 'The institution approved the scheduled donation.');
            notify_user((int) $donation['donor_id'], (int) $request['request_id'], 'Donation Approved', 'The institution approved your scheduled donation.');
        } else {
            q_exec("UPDATE donation SET status = 'Rejected' WHERE donation_id = ?", 'i', [$donationId]);
            q_exec("UPDATE blood_request SET status = 'Rejected', rejected_at = NOW() WHERE request_id = ? AND status = 'Accepted'", 'i', [(int) $request['request_id']]);
            $active = q_count("SELECT COUNT(*) AS c FROM blood_request WHERE patient_id = ? AND status IN ('Pending','Accepted')", 'i', [(int) $donation['patient_id']]);
            q_exec("UPDATE patient SET status = ? WHERE patient_id = ? AND status NOT IN ('Completed','Cancelled')", 'si', [$active > 0 ? 'Matched' : 'Open', (int) $donation['patient_id']]);
            notify_user((int) $request['requester_id'], (int) $request['request_id'], 'Donation Rejected', 'The institution rejected the scheduled donation.');
            notify_user((int) $donation['donor_id'], (int) $request['request_id'], 'Donation Rejected', 'The institution rejected your scheduled donation.');
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    audit_log($action === 'approve' ? 'DONATION_APPROVED' : 'DONATION_REJECTED', (int) $_SESSION['account_id'], ['donation_id' => $donationId]);
    json_out(['ok' => true]);
}


