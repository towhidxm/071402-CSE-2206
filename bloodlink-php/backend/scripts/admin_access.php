<?php
/** Explicit local administrator grant/revoke utility. Must be run from the command line. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/services/AdminDashboardService.php';

$action = strtolower(trim((string) ($argv[1] ?? '')));
$email = strtolower(trim((string) ($argv[2] ?? '')));
$reason = trim(implode(' ', array_slice($argv, 3)));
if (!in_array($action, ['grant', 'revoke'], true) || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || ($action === 'revoke' && ($reason === '' || mb_strlen($reason, 'UTF-8') > 500))) {
    fwrite(STDERR, "Usage: php backend/scripts/admin_access.php grant <existing-account-email>\n       php backend/scripts/admin_access.php revoke <admin-email> <reason>\n");
    exit(2);
}
if ($action === 'revoke') {
    fwrite(STDOUT, "To confirm administrator revocation, type the exact account email ($email): ");
    $confirmation = fgets(STDIN);
    if (!is_string($confirmation) || !hash_equals($email, strtolower(trim($confirmation)))) {
        fwrite(STDERR, "Confirmation did not match; no change was made.\n");
        exit(2);
    }
}

$db = db();
$db->begin_transaction();
try {
    $account = q_one('SELECT account_id, account_status FROM account WHERE email = ? FOR UPDATE', 's', [$email]);
    if (!$account) throw new RuntimeException('Account not found.');
    $accountId = (int) $account['account_id'];
    if ($action === 'grant' && ($account['account_status'] ?? 'Suspended') !== 'Active') throw new RuntimeException('Administrator access requires an active account.');
    $membership = q_one('SELECT account_id FROM admin_account WHERE account_id = ? FOR UPDATE', 'i', [$accountId]);
    if ($action === 'grant') {
        if ($membership) throw new RuntimeException('Account already has administrator access.');
        q_exec('INSERT INTO admin_account (account_id) VALUES (?)', 'i', [$accountId]);
        AdminDashboardService::recordAudit(null, 'ADMIN_GRANTED', 'admin_account', $accountId, 'SUCCESS', 'Granted by local CLI operator');
    } else {
        if (!$membership) throw new RuntimeException('Account does not have administrator access.');
        $activeAdminRows = q_all("SELECT aa.account_id FROM admin_account aa JOIN account a ON a.account_id = aa.account_id WHERE a.account_status = 'Active' FOR UPDATE");
        $otherActiveAdmins = count(array_filter($activeAdminRows, static fn($row) => (int) $row['account_id'] !== $accountId));
        if ($otherActiveAdmins < 1) throw new RuntimeException('Cannot revoke the final active administrator.');
        q_exec('DELETE FROM admin_account WHERE account_id = ?', 'i', [$accountId]);
        AdminDashboardService::recordAudit(null, 'ADMIN_REVOKED', 'admin_account', $accountId, 'SUCCESS', $reason);
    }
    $db->commit();
    fwrite(STDOUT, strtoupper($action) . " succeeded for account #$accountId.\n");
} catch (Throwable $error) {
    $db->rollback();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
