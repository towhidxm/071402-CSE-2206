<?php
require_once __DIR__ . '/BloodLinkReport.php';

/** Platform-wide supply vs demand report (aggregate numbers only, no personal data). */
class OverviewReport extends BloodLinkReport
{
    protected function setup()
    {
        $this->src('bloodlink')->query("
            SELECT
              (SELECT COUNT(*) FROM personal_user) AS donors,
              (SELECT COUNT(*) FROM personal_user WHERE available_for_donation = 1) AS available_donors,
              (SELECT COUNT(*) FROM patient WHERE status IN ('Open','Matched')) AS active_patients,
              (SELECT COUNT(*) FROM institution) AS institutions,
              (SELECT COUNT(*) FROM donation WHERE status = 'Completed') AS completed_donations
        ")->pipe($this->dataStore('kpi'));

        $this->src('bloodlink')->query("
            SELECT g.blood_group,
              (SELECT COUNT(*) FROM personal_user u WHERE u.blood_group = g.blood_group) AS donors,
              (SELECT COUNT(*) FROM personal_user u WHERE u.blood_group = g.blood_group AND u.available_for_donation = 1) AS available_donors,
              (SELECT COALESCE(SUM(p.required_bags),0) FROM patient p WHERE p.blood_group = g.blood_group AND p.status IN ('Open','Matched')) AS bags_needed
            FROM (SELECT 'A+' AS blood_group UNION ALL SELECT 'A-' UNION ALL SELECT 'B+' UNION ALL SELECT 'B-'
                  UNION ALL SELECT 'AB+' UNION ALL SELECT 'AB-' UNION ALL SELECT 'O+' UNION ALL SELECT 'O-') g
        ")->pipe($this->dataStore('supply_demand'));

        $this->src('bloodlink')->query("
            SELECT status, COUNT(*) AS total FROM blood_request GROUP BY status ORDER BY total DESC
        ")->pipe($this->dataStore('request_status'));

        $this->src('bloodlink')->query("
            SELECT district, COUNT(*) AS donors FROM personal_user
            WHERE district <> '' GROUP BY district ORDER BY donors DESC, district LIMIT 10
        ")->pipe($this->dataStore('top_districts'));
    }
}
