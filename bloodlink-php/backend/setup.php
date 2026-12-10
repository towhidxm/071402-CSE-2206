<?php
/**
 * Safe installer: creates missing MySQL tables and seeds demo data only when
 * the account table is empty. Existing application data is never dropped.
 * Open: http://localhost/bloodlink-php/setup.php
 */
require_once __DIR__ . '/config.php';
if (PHP_SAPI !== 'cli' && (BLOODLINK_ENV === 'production' || !in_array((string) ($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true))) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/includes/badhon_schema.php';

header('Content-Type: text/html; charset=utf-8');

function run_sql_file(mysqli $conn, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Cannot read ' . $path);
    }
    if (!$conn->multi_query($sql)) {
        throw new RuntimeException($conn->error);
    }
    while ($conn->more_results()) {
        $conn->next_result();
        if ($res = $conn->store_result()) {
            $res->free();
        }
    }
}

$ok = false;
$error = '';
$info = [];
$demoDataLoaded = false;

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $root = new mysqli(DB_HOST, DB_USER, DB_PASS);
    $root->set_charset('utf8mb4');
    run_sql_file($root, __DIR__ . '/sql/schema.sql');
    $root->close();

    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $db->set_charset('utf8mb4');
    ensure_badhon_member_schema($db);
    seed_badhon_members($db);
    sync_badhon_member_zones($db);
    $badhonMemberCount = (int) $db->query('SELECT COUNT(*) FROM badhon_member')->fetch_row()[0];
    $emergencyZoneCount = (int) $db->query('SELECT COUNT(*) FROM emergency_zone')->fetch_row()[0];
    $existingAccounts = (int) $db->query('SELECT COUNT(*) FROM account')->fetch_row()[0];
    if ($existingAccounts === 0) {
    $db->begin_transaction();
    $hash = password_hash('password123', PASSWORD_DEFAULT);

    $stmt = $db->prepare('INSERT INTO account (account_type, email, password_hash) VALUES (?, ?, ?)');
    $accounts = [
        ['Personal Account', 'rahim@example.com'],
        ['Personal Account', 'karim@example.com'],
        ['Personal Account', 'nabila@example.com'],
        ['Institutional Account', 'cityhospital@example.com'],
        ['Institutional Account', 'medicalcollege@example.com'],
    ];
    foreach ($accounts as [$type, $email]) {
        $stmt->bind_param('sss', $type, $email, $hash);
        $stmt->execute();
    }
    $stmt->close();

    $stmt = $db->prepare(
        'INSERT INTO personal_user
        (name, phone_number, email, country, district, police_station, blood_group,
         gender, date_of_birth, available_for_donation, current_school_college_university,
         last_blood_donation_date, account_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $users = [
        ['Rahim Ahmed', '01710000001', 'rahim@example.com', 'Bangladesh', 'Dhaka', 'Dhanmondi', 'O+', 'Male', '2000-05-12', 1, 'University of Dhaka', '2026-01-15', 1],
        ['Karim Hasan', '01710000002', 'karim@example.com', 'Bangladesh', 'Dhaka', 'Mirpur', 'A+', 'Male', '1999-08-20', 1, 'Bangladesh University of Engineering and Technology', '2025-12-10', 2],
    ];
    foreach ($users as $u) {
        $stmt->bind_param('sssssssssissi', $u[0], $u[1], $u[2], $u[3], $u[4], $u[5], $u[6], $u[7], $u[8], $u[9], $u[10], $u[11], $u[12]);
        $stmt->execute();
    }
    $stmt->close();
    $db->query(
        "INSERT INTO personal_user
        (name, phone_number, email, country, district, police_station, blood_group,
         gender, date_of_birth, available_for_donation, current_school_college_university,
         last_blood_donation_date, account_id)
        VALUES
        ('Nabila Sultana', '01710000003', 'nabila@example.com', 'Bangladesh', 'Khulna', 'Sonadanga', 'B+',
         'Female', '2001-02-14', 1, 'Khulna University', NULL, 3)"
    );

    $stmt = $db->prepare(
        'INSERT INTO institution
        (institution_name, hospital_registration_number, official_email, contact_number,
         country, district, police_station, map_location, account_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insts = [
        ['City General Hospital', 'HOSP-DHK-001', 'cityhospital@example.com', '01910000001', 'Bangladesh', 'Dhaka', 'Dhanmondi', 'Dhaka City', 4],
        ['Khulna Medical College Hospital', 'HOSP-KHL-002', 'medicalcollege@example.com', '01910000002', 'Bangladesh', 'Khulna', 'Sonadanga', 'Khulna City', 5],
    ];
    foreach ($insts as $i) {
        $stmt->bind_param('ssssssssi', $i[0], $i[1], $i[2], $i[3], $i[4], $i[5], $i[6], $i[7], $i[8]);
        $stmt->execute();
    }
    $stmt->close();

    $db->query(
        "INSERT INTO patient
        (patient_name, blood_group, country, district, hospital_location, hospital_map_lat, hospital_map_lng, police_station, required_bags, description, required_date, status, added_by_user_id, institution_id)
        VALUES
        ('Md. Hasan', 'O+', 'Bangladesh', 'Dhaka', 'City General Hospital', 23.7464660, 90.3760150, 'Dhanmondi', 2, 'Emergency surgery patient', '2026-09-28 10:00:00', 'Open', 1, 1),
        ('Sadia Rahman', 'A+', 'Bangladesh', 'Khulna', 'Khulna Medical College Hospital', 22.8456410, 89.5403280, 'Sonadanga', 1, 'Scheduled operation', '2026-09-29 09:00:00', 'Matched', 3, 2),
        ('Jahidul Islam', 'B+', 'Bangladesh', 'Dhaka', 'City General Hospital', 23.7464660, 90.3760150, 'Dhanmondi', 1, 'Accident patient', '2026-09-30 14:00:00', 'Open', 1, 1)"
    );

    $db->query(
        "INSERT INTO blood_request
        (patient_id, requester_id, donor_id, institution_id, request_date, required_date, blood_group, status, accepted_at, rejected_at)
        VALUES
        (1, 1, 2, 1, '2026-09-25 08:00:00', '2026-09-28 10:00:00', 'O+', 'Accepted', '2026-09-25 09:00:00', NULL),
        (2, 3, 1, 2, '2026-09-25 09:30:00', '2026-09-29 09:00:00', 'A+', 'Pending', NULL, NULL),
        (3, 1, 3, 1, '2026-09-25 10:00:00', '2026-09-30 14:00:00', 'B+', 'Rejected', NULL, '2026-09-25 11:00:00')"
    );

    $db->query(
        "INSERT INTO message (request_id, sender_id, receiver_id, message_text, sent_at) VALUES
        (1, 1, 2, 'Thank you for accepting the request.', '2026-09-25 09:10:00'),
        (1, 2, 1, 'I will arrive before the required time.', '2026-09-25 09:15:00'),
        (1, 1, 2, 'The hospital has confirmed the donation schedule.', '2026-09-25 09:20:00')"
    );

    $db->query(
        "INSERT INTO notification (institution_id, request_id, notification_type, notification_message, created_at, is_read) VALUES
        (1, 1, 'Donor Accepted', 'The donor accepted the blood request.', '2026-09-25 09:01:00', 1),
        (2, 2, 'New Blood Request', 'A new blood request is associated with your institution.', '2026-09-25 09:31:00', 0),
        (1, 3, 'Request Rejected', 'A blood request has been rejected.', '2026-09-25 11:01:00', 0)"
    );

    $db->query(
        "INSERT INTO user_notification (user_id, request_id, notification_type, notification_message, created_at, is_read) VALUES
        (2, 1, 'New Blood Request', 'Rahim Ahmed sent you a blood request for patient Md. Hasan (O+, 2 bag(s)).', '2026-09-25 08:01:00', 1),
        (1, 1, 'Request Accepted', 'Karim Hasan accepted your blood request.', '2026-09-25 09:01:00', 1),
        (1, 2, 'New Blood Request', 'Nabila Sultana sent you a blood request for patient Sadia Rahman (A+, 1 bag(s)).', '2026-09-25 09:31:00', 0)"
    );

    $db->query(
        "INSERT INTO donation
        (request_id, donor_id, patient_id, institution_id, donation_date, blood_group, blood_quantity, status, hospital_approved_at)
        VALUES (1, 2, 1, 1, '2026-09-28 09:00:00', 'O+', 450.0, 'Completed', '2026-09-28 10:30:00')"
    );

        run_sql_file($db, __DIR__ . '/sql/demo_data.sql');
        $db->commit();
        $demoDataLoaded = true;
    }

    $db->close();
    $ok = true;
    $info = [
        'Database' => DB_NAME,
        'Host' => DB_HOST,
        'Existing accounts found' => (string) $existingAccounts,
        'Demo data' => $demoDataLoaded
            ? '12 extra donors, 2 institutions, 12 patients, requests, chats and notifications added'
            : 'Skipped; existing data was preserved',
        'Badhan members' => (string) $badhonMemberCount,
        'Emergency zones' => (string) $emergencyZoneCount,
        'phpMyAdmin' => 'http://localhost/phpmyadmin',
        'Demo password' => 'password123',
    ];
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>BloodLink MySQL Setup</title>
<style>
body{font-family:Segoe UI,Arial,sans-serif;background:#f6f7fb;padding:40px;color:#20242c}
.card{max-width:640px;margin:auto;background:#fff;border-radius:16px;padding:28px;border:1px solid #e8eaf0}
h1{color:#e63946}
.ok{background:#e2f7ed;color:#238b5e;padding:12px;border-radius:8px}
.err{background:#ffe7e9;color:#c92332;padding:12px;border-radius:8px}
a{color:#e63946}
code{background:#fafbfc;padding:2px 6px;border-radius:4px}
</style>
</head>
<body>
<div class="card">
  <h1>BloodLink · MySQL setup</h1>
  <?php if ($ok): ?>
    <p class="ok">Database tables are ready. Existing data was preserved.</p>
    <ul>
      <?php foreach ($info as $k => $v): ?>
        <li><strong><?= htmlspecialchars($k) ?>:</strong> <?= htmlspecialchars((string) $v) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($demoDataLoaded): ?>
      <p>Personal: <code>rahim@example.com</code> · <code>karim@example.com</code> · <code>nabila@example.com</code></p>
      <p>Hospital: <code>cityhospital@example.com</code> · <code>medicalcollege@example.com</code></p>
    <?php endif; ?>
    <p><a href="login.php">Open login</a></p>
    <p style="color:#7c8493;font-size:13px">This installer is safe to reopen: it will not delete existing accounts, patients, requests, messages, or other saved data.</p>
  <?php else: ?>
    <p class="err"><?= htmlspecialchars($error) ?></p>
    <p>Check WAMP: Apache + MySQL both green. Default user is <code>root</code> with empty password in <code>backend/config.php</code>.</p>
  <?php endif; ?>
</div>
</body>
</html>
