<?php
require_once __DIR__ . '/BloodLinkReport.php';

/** Activity report for one donor/user. Params: user_id, from, to. */
class PersonalReport extends BloodLinkReport
{
    protected function setup()
    {
        $uid = (int) ($this->params['user_id'] ?? 0);
        [$donSql, $donParams] = $this->dateRange('d.donation_date');
        [$reqSql, $reqParams] = $this->dateRange('r.request_date');
        $pd = array_merge([':uid' => $uid], $donParams);
        $pr = array_merge([':uid' => $uid], $reqParams);

        $this->src('bloodlink')->query("
            SELECT
              (SELECT COUNT(*) FROM donation d WHERE d.donor_id = :uid $donSql) AS donations,
              (SELECT COALESCE(SUM(d.blood_quantity),0) FROM donation d WHERE d.donor_id = :uid AND d.status = 'Completed' $donSql) AS donated_quantity,
              (SELECT COUNT(*) FROM blood_request r WHERE r.donor_id = :uid $reqSql) AS requests_received,
              (SELECT COUNT(*) FROM blood_request r WHERE r.donor_id = :uid AND r.status IN ('Accepted','Completed') $reqSql) AS requests_accepted,
              (SELECT COUNT(*) FROM patient WHERE added_by_user_id = :uid) AS patients_added
        ")->params(array_merge($pd, $pr))->pipe($this->dataStore('kpi'));

        $this->src('bloodlink')->query("
            SELECT r.status, COUNT(*) AS total FROM blood_request r
            WHERE r.donor_id = :uid $reqSql GROUP BY r.status
        ")->params($pr)->pipe($this->dataStore('request_status'));

        $this->src('bloodlink')->query("
            SELECT DATE_FORMAT(d.donation_date, '%Y-%m') AS month, COUNT(*) AS donations FROM donation d
            WHERE d.donor_id = :uid $donSql GROUP BY month ORDER BY month
        ")->params($pd)->pipe($this->dataStore('monthly'));

        $this->src('bloodlink')->query("
            SELECT DATE(d.donation_date) AS donation_date, p.patient_name AS patient,
                   COALESCE(i.institution_name, p.manual_institution_name, '—') AS institution,
                   d.blood_group, d.blood_quantity AS quantity, d.status
            FROM donation d
            JOIN patient p ON p.patient_id = d.patient_id
            LEFT JOIN institution i ON i.institution_id = d.institution_id
            WHERE d.donor_id = :uid $donSql ORDER BY d.donation_date DESC LIMIT 100
        ")->params($pd)->pipe($this->dataStore('donation_history'));

        $this->src('bloodlink')->query("
            SELECT patient_name AS patient, blood_group, required_bags, DATE(required_date) AS required_date, status
            FROM patient WHERE added_by_user_id = :uid ORDER BY required_date DESC LIMIT 100
        ")->params([':uid' => $uid])->pipe($this->dataStore('my_patients'));
    }
}
