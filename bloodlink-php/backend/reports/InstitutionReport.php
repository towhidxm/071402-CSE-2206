<?php
require_once __DIR__ . '/BloodLinkReport.php';

/** Report for one hospital/institution. Params: institution_id, from, to. */
class InstitutionReport extends BloodLinkReport
{
    protected function setup()
    {
        $inst = (int) ($this->params['institution_id'] ?? 0);
        [$dateSql, $dateParams] = $this->dateRange('d.donation_date');
        $p = array_merge([':inst_id' => $inst], $dateParams);

        $this->src('bloodlink')->query("
            SELECT
              (SELECT COUNT(*) FROM patient WHERE institution_id = :inst_id) AS patients,
              (SELECT COUNT(*) FROM blood_request WHERE institution_id = :inst_id) AS requests,
              COUNT(d.donation_id) AS donations,
              COALESCE(SUM(d.status = 'Completed'), 0) AS completed,
              COALESCE(SUM(d.status IN ('Scheduled','Hospital Approved')), 0) AS pending,
              COALESCE(SUM(d.blood_quantity), 0) AS total_quantity
            FROM (SELECT 1) one
            LEFT JOIN donation d ON d.institution_id = :inst_id $dateSql
        ")->params($p)->pipe($this->dataStore('kpi'));

        $this->src('bloodlink')->query("
            SELECT d.status, COUNT(*) AS total FROM donation d
            WHERE d.institution_id = :inst_id $dateSql GROUP BY d.status
        ")->params($p)->pipe($this->dataStore('donation_status'));

        $this->src('bloodlink')->query("
            SELECT d.blood_group, COUNT(*) AS donations, SUM(d.blood_quantity) AS quantity FROM donation d
            WHERE d.institution_id = :inst_id $dateSql
            GROUP BY d.blood_group ORDER BY FIELD(d.blood_group,'A+','A-','B+','B-','AB+','AB-','O+','O-')
        ")->params($p)->pipe($this->dataStore('by_blood_group'));

        $this->src('bloodlink')->query("
            SELECT DATE_FORMAT(d.donation_date, '%Y-%m') AS month, COUNT(*) AS donations FROM donation d
            WHERE d.institution_id = :inst_id $dateSql GROUP BY month ORDER BY month
        ")->params($p)->pipe($this->dataStore('monthly'));

        $this->src('bloodlink')->query("
            SELECT r.status, COUNT(*) AS total FROM blood_request r
            WHERE r.institution_id = :inst_id GROUP BY r.status
        ")->params([':inst_id' => $inst])->pipe($this->dataStore('request_status'));

        $this->src('bloodlink')->query("
            SELECT DATE(d.donation_date) AS donation_date, p.patient_name AS patient, u.name AS donor,
                   d.blood_group, d.blood_quantity AS quantity, d.status
            FROM donation d
            JOIN patient p ON p.patient_id = d.patient_id
            JOIN personal_user u ON u.user_id = d.donor_id
            WHERE d.institution_id = :inst_id $dateSql
            ORDER BY d.donation_date DESC LIMIT 100
        ")->params($p)->pipe($this->dataStore('recent'));
    }
}
