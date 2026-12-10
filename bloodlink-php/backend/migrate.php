<?php
/**
 * Ensures all project tables/feature columns exist and removes legacy location lookup tables.
 * Existing patients, donors, institutions, requests, and other BloodLink data are preserved.
 * Open: http://localhost/bloodlink-php/migrate.php
 */
require_once __DIR__ . '/config.php';
if (PHP_SAPI !== 'cli' && (BLOODLINK_ENV === 'production' || !in_array((string) ($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true))) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/includes/bd_locations.php';
require_once __DIR__ . '/includes/patient_schema.php';
require_once __DIR__ . '/includes/badhon_schema.php';

header('Content-Type: text/html; charset=utf-8');
$ok = false;
$error = '';
$info = [];

/** Create any missing project tables without dropping or changing existing records. */
function ensure_schema_tables(mysqli $db): void
{
    $schemaPath = __DIR__ . '/sql/schema.sql';
    $sql = file_get_contents($schemaPath);
    if ($sql === false) {
        throw new RuntimeException('Cannot read ' . $schemaPath);
    }

    // This connection already selected DB_NAME; avoid requiring CREATE DATABASE privileges here.
    $sql = preg_replace('/^CREATE DATABASE IF NOT EXISTS bloodlink[^;]*;\r?\n/m', '', $sql, 1);
    $sql = preg_replace('/^USE bloodlink;\r?\n/m', '', $sql, 1);
    if ($sql === null) {
        throw new RuntimeException('Could not prepare the project schema for migration');
    }
    if (!$db->multi_query($sql)) {
        throw new RuntimeException($db->error);
    }

    do {
        if ($result = $db->store_result()) {
            $result->free();
        }
        if (!$db->more_results()) {
            break;
        }
        if (!$db->next_result()) {
            throw new RuntimeException($db->error);
        }
    } while (true);
}

/** Remove the old lookup-only tables after the app has switched to the JSON location list. */
function remove_legacy_location_tables(mysqli $db): int
{
    $database = $db->real_escape_string(DB_NAME);
    $removed = 0;
    foreach (['bd_police_station', 'bd_district'] as $table) {
        $tableName = $db->real_escape_string($table);
        $exists = (int) $db->query(
            "SELECT COUNT(*) AS c FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = '$database' AND TABLE_NAME = '$tableName' AND TABLE_TYPE = 'BASE TABLE'"
        )->fetch_assoc()['c'];
        if ($exists > 0) {
            $db->query("DROP TABLE `$table`");
            $removed++;
        }
    }
    return $removed;
}

/** Adds admin membership, account suspension state, and append-only admin audit storage. */
function ensure_admin_schema(mysqli $db): void
{
    $columns = [
        'account_status' => "ENUM('Active','Suspended') NOT NULL DEFAULT 'Active'",
        'suspension_reason' => 'VARCHAR(500) NULL',
        'suspended_at' => 'DATETIME NULL',
        'suspended_by_account_id' => 'BIGINT UNSIGNED NULL',
    ];
    foreach ($columns as $name => $definition) {
        $result = $db->query("SHOW COLUMNS FROM account LIKE '$name'");
        $exists = $result->num_rows > 0;
        $result->free();
        if (!$exists) $db->query("ALTER TABLE account ADD COLUMN `$name` $definition");
    }
    $indexes = [
        'idx_account_status_created' => '(account_status, created_at)',
        'idx_account_created' => '(created_at, account_id)',
    ];
    foreach ($indexes as $name => $columnsSql) {
        $result = $db->query("SHOW INDEX FROM account WHERE Key_name = '$name'");
        $exists = $result->num_rows > 0;
        $result->free();
        if (!$exists) $db->query("ALTER TABLE account ADD KEY `$name` $columnsSql");
    }
    $constraint = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'account'
                                AND CONSTRAINT_NAME = 'fk_account_suspended_by'");
    $hasSuspendedByForeignKey = $constraint->num_rows > 0;
    $constraint->free();
    if (!$hasSuspendedByForeignKey) {
        $db->query('ALTER TABLE account ADD CONSTRAINT fk_account_suspended_by FOREIGN KEY (suspended_by_account_id) REFERENCES account(account_id) ON UPDATE CASCADE ON DELETE SET NULL');
    }
    foreach ([
        'blood_request' => [
            'idx_blood_request_status_date' => '(status, request_date)',
            'idx_blood_request_date_id' => '(request_date, request_id)',
        ],
        'donation' => [
            'idx_donation_status_date' => '(status, donation_date)',
            'idx_donation_date_id' => '(donation_date, donation_id)',
        ],
    ] as $table => $tableIndexes) {
        foreach ($tableIndexes as $name => $columnsSql) {
            $result = $db->query("SHOW INDEX FROM `$table` WHERE Key_name = '$name'");
            $exists = $result->num_rows > 0;
            $result->free();
            if (!$exists) $db->query("ALTER TABLE `$table` ADD KEY `$name` $columnsSql");
        }
    }
    $db->query("CREATE TABLE IF NOT EXISTS admin_account (
        account_id BIGINT UNSIGNED PRIMARY KEY,
        granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        granted_by_account_id BIGINT UNSIGNED NULL,
        CONSTRAINT fk_admin_account FOREIGN KEY (account_id) REFERENCES account(account_id)
            ON UPDATE CASCADE ON DELETE RESTRICT,
        CONSTRAINT fk_admin_granted_by FOREIGN KEY (granted_by_account_id) REFERENCES account(account_id)
            ON UPDATE CASCADE ON DELETE SET NULL
    ) ENGINE=InnoDB");
    $db->query("CREATE TABLE IF NOT EXISTS admin_audit_event (
        event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        actor_account_id BIGINT UNSIGNED NULL,
        action_type VARCHAR(80) NOT NULL,
        target_type VARCHAR(40) NOT NULL,
        target_id BIGINT UNSIGNED NULL,
        outcome ENUM('SUCCESS','FAILURE') NOT NULL,
        reason VARCHAR(500) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_admin_audit_created (created_at, event_id),
        KEY idx_admin_audit_action_created (action_type, created_at),
        KEY idx_admin_audit_target (target_type, target_id),
        CONSTRAINT fk_admin_audit_actor FOREIGN KEY (actor_account_id) REFERENCES account(account_id)
            ON UPDATE CASCADE ON DELETE SET NULL
    ) ENGINE=InnoDB");
}

function ensure_profile_picture_column(mysqli $db): void
{
    $result = $db->query("SHOW COLUMNS FROM personal_user LIKE 'profile_picture'");
    $exists = $result->num_rows > 0;
    $result->free();
    if ($exists) {
        return;
    }

    try {
        $db->query('ALTER TABLE personal_user ADD COLUMN profile_picture VARCHAR(500) NULL AFTER name');
    } catch (Throwable $error) {
        $result = $db->query("SHOW COLUMNS FROM personal_user LIKE 'profile_picture'");
        $exists = $result->num_rows > 0;
        $result->free();
        if (!$exists) {
            throw $error;
        }
    }
}

function ensure_password_reset_table(mysqli $db): void
{
    $db->query(
        'CREATE TABLE IF NOT EXISTS password_reset_code (
            reset_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            account_id BIGINT UNSIGNED NULL,
            email_hash CHAR(64) NOT NULL,
            request_ip_hash CHAR(64) NOT NULL,
            code_hash VARCHAR(255),
            attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
            expires_at DATETIME NULL,
            consumed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_password_reset_created (created_at),
            KEY idx_password_reset_account_created (account_id, created_at),
            KEY idx_password_reset_email_created (email_hash, created_at),
            KEY idx_password_reset_ip_created (request_ip_hash, created_at),
            CONSTRAINT fk_password_reset_account FOREIGN KEY (account_id) REFERENCES account(account_id)
                ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB'
    );
}

function ensure_message_schema(mysqli $db): void
{
    $columns = [
        'delivered_at' => 'DATETIME NULL',
        'seen_at' => 'DATETIME NULL',
        'deleted_for_sender_at' => 'DATETIME NULL',
        'deleted_for_receiver_at' => 'DATETIME NULL',
        'deleted_globally_at' => 'DATETIME NULL',
    ];
    foreach ($columns as $name => $definition) {
        $column = $db->query("SHOW COLUMNS FROM message LIKE '$name'");
        if ($column->num_rows === 0) {
            $db->query("ALTER TABLE message ADD COLUMN $name $definition");
        }
        $column->free();
    }

    $indexes = [
        'idx_message_request_sent' => '(request_id, sent_at, message_id)',
        'idx_message_receiver_seen' => '(receiver_id, seen_at)',
    ];
    foreach ($indexes as $name => $columnsSql) {
        $index = $db->query("SHOW INDEX FROM message WHERE Key_name = '$name'");
        if ($index->num_rows === 0) {
            $db->query("ALTER TABLE message ADD KEY $name $columnsSql");
        }
        $index->free();
    }
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $db->set_charset('utf8mb4');
    ensure_schema_tables($db);
    ensure_admin_schema($db);
    ensure_badhon_member_schema($db);
    seed_badhon_members($db);
    sync_badhon_member_zones($db);
    ensure_patient_location_columns($db);
    ensure_optional_patient_institution_schema($db);
    ensure_profile_picture_column($db);
    ensure_password_reset_table($db);
    ensure_message_schema($db);
    $removedLocationTables = remove_legacy_location_tables($db);
    $locations = bd_location_data();
    $districts = count($locations);
    $stations = array_sum(array_map('count', $locations));
    $badhonMembers = (int) $db->query('SELECT COUNT(*) AS c FROM badhon_member')->fetch_assoc()['c'];
    $emergencyZones = (int) $db->query('SELECT COUNT(*) AS c FROM emergency_zone')->fetch_assoc()['c'];
    $tables = (int) $db->query(
        "SELECT COUNT(*) AS c FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = '" . $db->real_escape_string(DB_NAME) . "' AND TABLE_TYPE = 'BASE TABLE'"
    )->fetch_assoc()['c'];
    $db->close();
    $ok = true;
    $info = [
        'Districts' => (string) $districts,
        'Police stations' => (string) $stations,
        'Location data source' => 'backend/data/bangladesh-locations.json',
        'Legacy lookup tables removed' => (string) $removedLocationTables,
        'Badhan members' => (string) $badhonMembers,
        'Emergency zones' => (string) $emergencyZones,
        'Project tables ready' => (string) $tables,
        'Password reset codes' => 'Table ready',
        'Chat delivery, seen and delete controls' => 'Ready',
        'Admin dashboard, suspension and audit schema' => 'Ready',
    ];
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>BloodLink migrate</title>
<style>
body{font-family:Segoe UI,Arial,sans-serif;background:#f6f7fb;padding:40px;color:#20242c}
.card{max-width:640px;margin:auto;background:#fff;border-radius:16px;padding:28px;border:1px solid #e8eaf0}
h1{color:#e63946}
.ok{background:#e2f7ed;color:#238b5e;padding:12px;border-radius:8px}
.err{background:#ffe7e9;color:#c92332;padding:12px;border-radius:8px}
</style>
</head>
<body>
<div class="card">
  <h1>BloodLink · Data migration</h1>
  <?php if ($ok): ?>
    <p class="ok">Missing project tables and columns are ready. Existing records were preserved.</p>
    <ul>
      <?php foreach ($info as $k => $v): ?>
        <li><strong><?= htmlspecialchars($k) ?>:</strong> <?= htmlspecialchars($v) ?></li>
      <?php endforeach; ?>
    </ul>
    <p><a href="login.php">Open login</a></p>
  <?php else: ?>
    <p class="err"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>
</div>
</body>
</html>
