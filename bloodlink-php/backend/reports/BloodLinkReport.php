<?php
/**
 * Shared base for every BloodLink KoolReport.
 * - loads KoolReport from backend/vendor/koolreport
 * - connects to the same MySQL database the app uses (backend/config.php)
 * - publishes widget JS/CSS to frontend/static/koolreport_assets (public)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../vendor/koolreport/core/autoload.php';

abstract class BloodLinkReport extends \koolreport\KoolReport
{
    protected function settings()
    {
        $assetPath = dirname(__DIR__, 2) . '/frontend/static/koolreport_assets';
        if (!is_dir($assetPath)) {
            @mkdir($assetPath, 0755, true);
        }
        return [
            'dataSources' => [
                'bloodlink' => [
                    'host' => DB_HOST,
                    'username' => DB_USER,
                    'password' => DB_PASS,
                    'dbname' => DB_NAME,
                    'charset' => 'utf8mb4',
                    'class' => '\koolreport\datasources\MySQLDataSource',
                ],
            ],
            'assets' => [
                'path' => $assetPath,
                'url' => app_base() . '/static/koolreport_assets',
            ],
        ];
    }

    /** Returns [' AND col >= :date_from AND col <= :date_to', [params]] for an optional date range. */
    protected function dateRange(string $column): array
    {
        $sql = '';
        $params = [];
        $from = $this->params['from'] ?? '';
        $to = $this->params['to'] ?? '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $from)) {
            $sql .= " AND $column >= :date_from";
            $params[':date_from'] = $from . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $to)) {
            $sql .= " AND $column <= :date_to";
            $params[':date_to'] = $to . ' 23:59:59';
        }
        return [$sql, $params];
    }
}
