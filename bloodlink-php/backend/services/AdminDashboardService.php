<?php

/** Read models and the narrow, audited account-status workflow for the admin console. */
final class AdminDashboardService
{
    public static function overview(): array
    {
        $accounts = q_one("SELECT COUNT(*) AS total,
                                  SUM(account_status = 'Active') AS active,
                                  SUM(account_status = 'Suspended') AS suspended
                           FROM account") ?? [];
        $requests = q_all('SELECT status, COUNT(*) AS total FROM blood_request GROUP BY status');
        $requestCounts = [];
        foreach ($requests as $row) $requestCounts[(string) $row['status']] = (int) $row['total'];
        $donations = q_all('SELECT status, COUNT(*) AS total FROM donation GROUP BY status');
        $donationCounts = [];
        foreach ($donations as $row) $donationCounts[(string) $row['status']] = (int) $row['total'];
        $verifiedDonations = q_count("SELECT COUNT(*) AS c FROM donation WHERE status = 'Completed' AND hospital_approved_at IS NOT NULL");

        return [
            'accounts' => [
                'total' => (int) ($accounts['total'] ?? 0),
                'active' => (int) ($accounts['active'] ?? 0),
                'suspended' => (int) ($accounts['suspended'] ?? 0),
            ],
            'donor_profiles' => q_count('SELECT COUNT(*) AS c FROM personal_user'),
            'institutions' => [
                'registered' => q_count("SELECT COUNT(*) AS c FROM account WHERE account_type = 'Institutional Account'"),
                'approval_workflow' => false,
            ],
            'blood_requests' => [
                'pending' => $requestCounts['Pending'] ?? 0,
                'accepted' => $requestCounts['Accepted'] ?? 0,
                'completed' => $requestCounts['Completed'] ?? 0,
                'cancelled' => $requestCounts['Cancelled'] ?? 0,
                'expired' => $requestCounts['Expired'] ?? 0,
                'rejected' => $requestCounts['Rejected'] ?? 0,
            ],
            'donations' => [
                'pending_verification' => $donationCounts['Scheduled'] ?? 0,
                'verified' => $verifiedDonations,
                'completed_records' => $donationCounts['Completed'] ?? 0,
                'rejected' => $donationCounts['Rejected'] ?? 0,
            ],
            'recent_admin_activity' => self::recentAudit(8),
        ];
    }

    public static function accounts(array $query): array
    {
        [$page, $limit, $offset] = self::pagination($query);
        $where = [];
        $types = '';
        $params = [];
        $search = self::inputText($query, 'search');
        if ($search !== '') {
            $where[] = '(CAST(a.account_id AS CHAR) LIKE ? OR a.email LIKE ? OR a.account_type LIKE ? OR p.name LIKE ? OR i.institution_name LIKE ?)';
            $like = '%' . $search . '%';
            $types .= 'sssss';
            array_push($params, $like, $like, $like, $like, $like);
        }
        $role = self::inputText($query, 'role');
        if ($role !== '') {
            if (!in_array($role, ['Personal Account', 'Institutional Account'], true)) throw new InvalidArgumentException('Invalid account role filter');
            $where[] = 'a.account_type = ?'; $types .= 's'; $params[] = $role;
        }
        $status = self::inputText($query, 'status');
        if ($status !== '') {
            if (!in_array($status, ['Active', 'Suspended'], true)) throw new InvalidArgumentException('Invalid account status filter');
            $where[] = 'a.account_status = ?'; $types .= 's'; $params[] = $status;
        }
        $from = ' FROM account a
                  LEFT JOIN personal_user p ON p.account_id = a.account_id
                  LEFT JOIN institution i ON i.account_id = a.account_id';
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = q_count('SELECT COUNT(*) AS c' . $from . $clause, $types, $params);
        $sql = 'SELECT a.account_id, a.email, a.account_type, a.created_at, a.account_status,
                       a.suspension_reason, a.suspended_at, p.name AS profile_name,
                       p.blood_group, p.district AS profile_district,
                       i.institution_name, EXISTS(SELECT 1 FROM admin_account aa WHERE aa.account_id = a.account_id) AS is_admin'
             . $from . $clause . ' ORDER BY a.created_at DESC, a.account_id DESC LIMIT ? OFFSET ?';
        $types .= 'ii'; array_push($params, $limit, $offset);
        return self::page(q_all($sql, $types, $params), $total, $page, $limit);
    }

    public static function institutions(array $query): array
    {
        [$page, $limit, $offset] = self::pagination($query);
        $search = self::inputText($query, 'search');
        $where = $search === '' ? '' : ' WHERE (CAST(i.institution_id AS CHAR) LIKE ? OR i.institution_name LIKE ? OR i.official_email LIKE ? OR i.hospital_registration_number LIKE ? OR i.district LIKE ?)';
        $types = $search === '' ? '' : 'sssss';
        $params = $search === '' ? [] : array_fill(0, 5, '%' . $search . '%');
        $from = ' FROM institution i JOIN account a ON a.account_id = i.account_id';
        $total = q_count('SELECT COUNT(*) AS c' . $from . $where, $types, $params);
        $types .= 'ii'; array_push($params, $limit, $offset);
        $rows = q_all('SELECT i.institution_id, i.institution_name, i.official_email,
                              i.hospital_registration_number, i.country, i.district,
                              a.account_id, a.account_status, a.created_at
                       ' . $from . $where . ' ORDER BY a.created_at DESC, i.institution_id DESC LIMIT ? OFFSET ?', $types, $params);
        return self::page($rows, $total, $page, $limit);
    }

    public static function requests(array $query): array
    {
        [$page, $limit, $offset] = self::pagination($query);
        $where = []; $types = ''; $params = [];
        $search = self::inputText($query, 'search');
        if ($search !== '') {
            $where[] = '(CAST(br.request_id AS CHAR) LIKE ? OR CAST(p.patient_id AS CHAR) LIKE ? OR requester.name LIKE ? OR inst.institution_name LIKE ?)';
            $like = '%' . $search . '%'; $types .= 'ssss'; array_push($params, $like, $like, $like, $like);
        }
        $status = self::inputText($query, 'status');
        if ($status !== '') {
            if (!in_array($status, ['Pending', 'Accepted', 'Rejected', 'Expired', 'Completed', 'Cancelled'], true)) throw new InvalidArgumentException('Invalid request status filter');
            $where[] = 'br.status = ?'; $types .= 's'; $params[] = $status;
        }
        $blood = self::inputText($query, 'blood_group');
        if ($blood !== '') {
            if (!is_valid_blood_group($blood)) throw new InvalidArgumentException('Invalid blood group filter');
            $where[] = 'br.blood_group = ?'; $types .= 's'; $params[] = $blood;
        }
        $district = self::inputText($query, 'district');
        if ($district !== '') { $where[] = 'p.district = ?'; $types .= 's'; $params[] = $district; }
        self::appendDateRange($query, 'br.request_date', $where, $types, $params);
        $from = ' FROM blood_request br JOIN patient p ON p.patient_id = br.patient_id
                  JOIN personal_user requester ON requester.user_id = br.requester_id
                  LEFT JOIN institution inst ON inst.institution_id = br.institution_id
                  LEFT JOIN donation d ON d.request_id = br.request_id';
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = q_count('SELECT COUNT(*) AS c' . $from . $clause, $types, $params);
        $types .= 'ii'; array_push($params, $limit, $offset);
        $rows = q_all('SELECT br.request_id, br.patient_id, br.requester_id, requester.name AS requester_name,
                              p.blood_group, p.district, p.status AS patient_status, br.status AS request_status,
                              br.request_date, br.required_date, inst.institution_name,
                              d.donation_id, d.status AS donation_status, d.hospital_approved_at
                       ' . $from . $clause . ' ORDER BY br.request_date DESC, br.request_id DESC LIMIT ? OFFSET ?', $types, $params);
        return self::page($rows, $total, $page, $limit);
    }

    public static function donations(array $query): array
    {
        [$page, $limit, $offset] = self::pagination($query);
        $where = []; $types = ''; $params = [];
        $search = self::inputText($query, 'search');
        if ($search !== '') {
            $where[] = '(CAST(d.donation_id AS CHAR) LIKE ? OR CAST(d.request_id AS CHAR) LIKE ? OR donor.name LIKE ? OR inst.institution_name LIKE ?)';
            $like = '%' . $search . '%'; $types .= 'ssss'; array_push($params, $like, $like, $like, $like);
        }
        $status = self::inputText($query, 'status');
        if ($status !== '') {
            if (!in_array($status, ['Scheduled', 'Hospital Approved', 'Completed', 'Rejected'], true)) throw new InvalidArgumentException('Invalid donation status filter');
            $where[] = 'd.status = ?'; $types .= 's'; $params[] = $status;
        }
        $blood = self::inputText($query, 'blood_group');
        if ($blood !== '') {
            if (!is_valid_blood_group($blood)) throw new InvalidArgumentException('Invalid blood group filter');
            $where[] = 'd.blood_group = ?'; $types .= 's'; $params[] = $blood;
        }
        $institutionId = self::inputText($query, 'institution_id');
        if ($institutionId !== '') {
            if (!ctype_digit($institutionId) || (int) $institutionId < 1) throw new InvalidArgumentException('Invalid institution filter');
            $where[] = 'd.institution_id = ?'; $types .= 'i'; $params[] = (int) $institutionId;
        }
        self::appendDateRange($query, 'd.donation_date', $where, $types, $params);
        $from = ' FROM donation d JOIN personal_user donor ON donor.user_id = d.donor_id
                  LEFT JOIN institution inst ON inst.institution_id = d.institution_id';
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = q_count('SELECT COUNT(*) AS c' . $from . $clause, $types, $params);
        $types .= 'ii'; array_push($params, $limit, $offset);
        $rows = q_all('SELECT d.donation_id, d.request_id, d.patient_id, d.donor_id, donor.name AS donor_name,
                              d.institution_id, inst.institution_name, d.donation_date, d.blood_group,
                              d.blood_quantity, d.status, d.hospital_approved_at
                       ' . $from . $clause . ' ORDER BY d.donation_date DESC, d.donation_id DESC LIMIT ? OFFSET ?', $types, $params);
        return self::page($rows, $total, $page, $limit);
    }

    public static function audit(array $query): array
    {
        [$page, $limit, $offset] = self::pagination($query);
        $where = []; $types = ''; $params = [];
        $action = self::inputText($query, 'action');
        if ($action !== '') { $where[] = 'e.action_type = ?'; $types .= 's'; $params[] = $action; }
        $search = self::inputText($query, 'search');
        if ($search !== '') {
            $where[] = '(CAST(e.target_id AS CHAR) LIKE ? OR e.target_type LIKE ? OR e.reason LIKE ? OR a.email LIKE ?)';
            $like = '%' . $search . '%'; $types .= 'ssss'; array_push($params, $like, $like, $like, $like);
        }
        $from = ' FROM admin_audit_event e LEFT JOIN account a ON a.account_id = e.actor_account_id';
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = q_count('SELECT COUNT(*) AS c' . $from . $clause, $types, $params);
        $types .= 'ii'; array_push($params, $limit, $offset);
        $rows = q_all('SELECT e.event_id, e.actor_account_id, a.email AS actor_email, e.action_type,
                              e.target_type, e.target_id, e.outcome, e.reason, e.created_at
                       ' . $from . $clause . ' ORDER BY e.created_at DESC, e.event_id DESC LIMIT ? OFFSET ?', $types, $params);
        return self::page($rows, $total, $page, $limit);
    }

    public static function health(): array
    {
        $result = db()->query('SELECT 1 AS connected');
        $connected = (bool) ($result->fetch_assoc()['connected'] ?? false);
        $result->free();
        return [
            'database' => $connected ? 'connected' : 'unavailable',
            'environment' => in_array(BLOODLINK_ENV, ['production', 'development'], true) ? BLOODLINK_ENV : 'other',
            'application_error_log' => 'not exposed by the configured PHP/Apache logger',
            'background_jobs' => 'none configured',
        ];
    }

    public static function suspendAccount(int $targetId, int $actorId, string $status, string $reason): void
    {
        if ($targetId < 1 || !in_array($status, ['Active', 'Suspended'], true)) throw new InvalidArgumentException('Invalid account action');
        $reason = trim($reason);
        if ($status === 'Suspended' && $reason === '') throw new InvalidArgumentException('A reason is required to suspend an account');
        if (mb_strlen($reason, 'UTF-8') > 500) throw new InvalidArgumentException('Reason must be 500 characters or fewer');
        if ($targetId === $actorId) throw new DomainException('Administrators cannot suspend or reactivate their own account');

        $db = db(); $db->begin_transaction();
        try {
            $target = q_one('SELECT account_id, account_status FROM account WHERE account_id = ? FOR UPDATE', 'i', [$targetId]);
            if (!$target) throw new OutOfBoundsException('Account not found');
            if (q_one('SELECT account_id FROM admin_account WHERE account_id = ? FOR UPDATE', 'i', [$targetId])) {
                throw new DomainException('Administrator accounts cannot be changed here');
            }
            if ((string) $target['account_status'] === $status) throw new DomainException('Account already has that status');
            if ($status === 'Suspended') {
                q_exec('UPDATE account SET account_status = ?, suspension_reason = ?, suspended_at = NOW(), suspended_by_account_id = ? WHERE account_id = ?', 'ssii', [$status, $reason, $actorId, $targetId]);
                self::recordAudit($actorId, 'ACCOUNT_SUSPENDED', 'account', $targetId, 'SUCCESS', $reason);
            } else {
                q_exec('UPDATE account SET account_status = ?, suspension_reason = NULL, suspended_at = NULL, suspended_by_account_id = NULL WHERE account_id = ?', 'si', [$status, $targetId]);
                self::recordAudit($actorId, 'ACCOUNT_REACTIVATED', 'account', $targetId, 'SUCCESS', $reason);
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollback();
            throw $error;
        }
    }

    public static function recordAudit(?int $actorId, string $action, string $targetType, ?int $targetId, string $outcome, ?string $reason): void
    {
        if ($actorId === null) {
            q_exec('INSERT INTO admin_audit_event (actor_account_id, action_type, target_type, target_id, outcome, reason)
                    VALUES (NULL, ?, ?, ?, ?, ?)', 'ssiss', [$action, $targetType, $targetId, $outcome, $reason ?? '']);
            return;
        }
        q_exec('INSERT INTO admin_audit_event (actor_account_id, action_type, target_type, target_id, outcome, reason)
                VALUES (?, ?, ?, ?, ?, ?)', 'ississ', [$actorId, $action, $targetType, $targetId, $outcome, $reason ?? '']);
    }

    public static function recentAudit(int $limit): array
    {
        $limit = max(1, min(20, $limit));
        return q_all('SELECT e.event_id, e.actor_account_id, a.email AS actor_email, e.action_type,
                             e.target_type, e.target_id, e.outcome, e.reason, e.created_at
                      FROM admin_audit_event e LEFT JOIN account a ON a.account_id = e.actor_account_id
                      ORDER BY e.created_at DESC, e.event_id DESC LIMIT ?', 'i', [$limit]);
    }

    private static function pagination(array $query): array
    {
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT);
        $limit = filter_var($query['limit'] ?? 25, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1 || $page > 100000 || $limit === false || $limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('Invalid pagination parameters');
        }
        return [$page, $limit, ($page - 1) * $limit];
    }

    private static function inputText(array $query, string $key): string
    {
        $value = $query[$key] ?? '';
        if (!is_string($value) && !is_numeric($value)) throw new InvalidArgumentException("Invalid $key filter");
        $value = trim((string) $value);
        if (strlen($value) > 200) throw new InvalidArgumentException("$key filter is too long");
        return $value;
    }

    private static function appendDateRange(array $query, string $column, array &$where, string &$types, array &$params): void
    {
        $from = self::inputText($query, 'date_from');
        $to = self::inputText($query, 'date_to');
        foreach (['date_from' => $from, 'date_to' => $to] as $key => $date) {
            if ($date !== '') {
                $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!$parsed || $parsed->format('Y-m-d') !== $date) throw new InvalidArgumentException('Dates must use YYYY-MM-DD');
            }
        }
        if ($from !== '' && $to !== '' && $from > $to) throw new InvalidArgumentException('Start date must not follow end date');
        if ($from !== '') { $where[] = "$column >= ?"; $types .= 's'; $params[] = $from . ' 00:00:00'; }
        if ($to !== '') {
            $exclusiveEnd = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d 00:00:00');
            $where[] = "$column < ?"; $types .= 's'; $params[] = $exclusiveEnd;
        }
    }

    private static function page(array $items, int $total, int $page, int $limit): array
    {
        return ['items' => $items, 'page' => $page, 'limit' => $limit, 'total' => $total, 'has_more' => ($page * $limit) < $total];
    }
}
