<?php

require_once __DIR__ . '/../vendor/koolreport/core/autoload.php';

class BloodLinkDonationReport extends \koolreport\KoolReport
{
    protected function settings()
    {
        $projectRoot = dirname(__DIR__, 2);

        return [
            'dataSources' => [
                'bloodlink' => [
                    'class' => '\\koolreport\\datasources\\MySQLDataSource',
                    'connection' => db(),
                    'charset' => 'utf8mb4',
                ],
            ],
            'assets' => [
                'path' => $projectRoot . '/frontend/static',
                'url' => app_base() . '/static',
            ],
        ];
    }

    protected function setup()
    {
        $params = $this->getParams();
        $scope = ($params['scope'] ?? '') === 'institution' ? 'institution' : 'personal';
        $scopeId = max(0, (int) ($params['scopeId'] ?? 0));

        if ($scopeId === 0) {
            throw new RuntimeException('A valid account is required to generate this report.');
        }

        if ($scope === 'institution') {
            $where = 'd.institution_id = ' . $scopeId;
            $summarySql = "SELECT COUNT(*) AS total_records,
                                  COALESCE(SUM(d.status = 'Completed'), 0) AS approved_records,
                                  COALESCE(SUM(d.status = 'Scheduled'), 0) AS pending_records,
                                  COALESCE(SUM(d.status = 'Rejected'), 0) AS rejected_records
                           FROM donation d WHERE $where";
            $detailSql = "SELECT DATE_FORMAT(d.donation_date, '%d %b %Y') AS donation_date,
                                 p.patient_name, u.name AS donor_name, d.blood_group,
                                 d.blood_quantity, d.status
                          FROM donation d
                          JOIN patient p ON p.patient_id = d.patient_id
                          JOIN personal_user u ON u.user_id = d.donor_id
                          WHERE $where
                          ORDER BY d.donation_date DESC, d.donation_id DESC";
        } else {
            $where = "d.donor_id = $scopeId AND d.status = 'Completed' AND d.hospital_approved_at IS NOT NULL";
            $summarySql = "SELECT COUNT(*) AS total_records,
                                  COALESCE(SUM(d.blood_quantity), 0) AS total_volume_ml,
                                  COUNT(DISTINCT d.patient_id) AS patients_helped,
                                  MAX(d.donation_date) AS last_donation_date
                           FROM donation d WHERE $where";
            $detailSql = "SELECT DATE_FORMAT(d.donation_date, '%d %b %Y') AS donation_date,
                                 p.patient_name,
                                 COALESCE(i.institution_name, p.manual_institution_name, 'Not provided') AS institution_name,
                                 d.blood_group, d.blood_quantity
                          FROM donation d
                          JOIN patient p ON p.patient_id = d.patient_id
                          LEFT JOIN institution i ON i.institution_id = d.institution_id
                          WHERE $where
                          ORDER BY d.donation_date DESC, d.donation_id DESC";
        }

        $monthlySql = "SELECT DATE_FORMAT(d.donation_date, '%b %Y') AS donation_month,
                              COUNT(*) AS donation_count,
                              COALESCE(SUM(d.blood_quantity), 0) AS total_volume_ml
                       FROM donation d
                       WHERE $where
                       GROUP BY YEAR(d.donation_date), MONTH(d.donation_date), DATE_FORMAT(d.donation_date, '%b %Y')
                       ORDER BY YEAR(d.donation_date) DESC, MONTH(d.donation_date) DESC
                       LIMIT 12";

        $this->src('bloodlink')->query($summarySql)->pipe($this->dataStore('summary'));
        $this->src('bloodlink')->query($monthlySql)->pipe($this->dataStore('monthly'));
        $this->src('bloodlink')->query($detailSql)->pipe($this->dataStore('donations'));
    }
}
