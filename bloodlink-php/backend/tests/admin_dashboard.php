<?php
// Lightweight query-shape and validation checks: php backend/tests/admin_dashboard.php
$adminQueries = [];
function q_count(string $sql, string $types = '', array $params = []): int
{
    global $adminQueries; $adminQueries[] = ['count', $sql, $types, $params]; return 2;
}
function q_all(string $sql, string $types = '', array $params = []): array
{
    global $adminQueries; $adminQueries[] = ['all', $sql, $types, $params]; return [];
}
function is_valid_blood_group($value): bool
{
    return is_string($value) && in_array($value, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true);
}
require_once __DIR__ . '/../services/AdminDashboardService.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
function expectInvalid(callable $work, string $message): void
{
    try { $work(); } catch (InvalidArgumentException) { return; }
    throw new RuntimeException($message);
}

$accounts = AdminDashboardService::accounts(['search' => 'a@b.test', 'role' => 'Personal Account', 'status' => 'Active', 'page' => '2', 'limit' => '10']);
expect($accounts['page'] === 2 && $accounts['limit'] === 10 && $accounts['total'] === 2, 'Account pagination shape failed');
$accountQuery = end($adminQueries);
expect(str_contains($accountQuery[1], 'ORDER BY a.created_at DESC, a.account_id DESC') && !str_contains($accountQuery[1], 'password_hash'), 'Account listing ordering or secret-field selection failed');
expect($accountQuery[3][0] === '%a@b.test%' && $accountQuery[3][count($accountQuery[3]) - 2] === 10, 'Account query parameters were not bound in order');

$requests = AdminDashboardService::requests(['status' => 'Accepted', 'blood_group' => 'O+', 'district' => 'Dhaka', 'date_from' => '2026-01-01', 'date_to' => '2026-01-31']);
expect($requests['items'] === [] && $requests['has_more'] === false, 'Empty request page failed');
$requestQuery = end($adminQueries);
expect(str_contains($requestQuery[1], 'LEFT JOIN donation d') && str_contains($requestQuery[1], 'd.hospital_approved_at'), 'Request-linked donation monitoring is missing');
expect(in_array('2026-02-01 00:00:00', $requestQuery[3], true), 'Inclusive date range did not use a safe exclusive end');

expectInvalid(static fn() => AdminDashboardService::accounts(['page' => '0']), 'Invalid account page was accepted');
expectInvalid(static fn() => AdminDashboardService::accounts(['role' => 'Administrator']), 'Unsupported role filter was accepted');
expectInvalid(static fn() => AdminDashboardService::requests(['blood_group' => 'X+']), 'Invalid blood group filter was accepted');
expectInvalid(static fn() => AdminDashboardService::requests(['status' => 'Unknown']), 'Unsupported request status was accepted');
expectInvalid(static fn() => AdminDashboardService::donations(['institution_id' => '7', 'date_from' => '2026-02-30']), 'Invalid date was accepted');
echo "PASS: admin read-model filters, pagination, linked records and validation checks\n";
