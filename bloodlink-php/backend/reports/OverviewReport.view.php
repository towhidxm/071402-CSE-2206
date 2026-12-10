<?php
use koolreport\widgets\google\ColumnChart;
use koolreport\widgets\google\PieChart;
use koolreport\widgets\google\BarChart;
use koolreport\widgets\koolphp\Table;
require_once __DIR__ . '/_partials.php';
$k = $this->dataStore('kpi');
rpt_kpi([
    ['Registered donors', $k->get(0, 'donors'), 'fa-users', 'red'],
    ['Available donors', $k->get(0, 'available_donors'), 'fa-user-check', 'green'],
    ['Active patients', $k->get(0, 'active_patients'), 'fa-hospital-user', 'orange'],
    ['Completed donations', $k->get(0, 'completed_donations'), 'fa-hand-holding-droplet', 'blue'],
]);
?>
<div class="rpt-grid">
  <?php rpt_open('Donors vs blood needed, by blood group', 'wide'); ?>
    <?php ColumnChart::create([
        'dataSource' => $this->dataStore('supply_demand'),
        'columns' => [
            'blood_group' => ['label' => 'Blood group'],
            'available_donors' => ['label' => 'Available donors'],
            'bags_needed' => ['label' => 'Bags needed (open patients)'],
        ],
        'colorScheme' => ['#23a26d', '#e63946'],
        'height' => '340px',
    ]); ?>
  <?php rpt_close(); ?>

  <?php rpt_open('Blood requests by status'); ?>
    <?php PieChart::create([
        'dataSource' => $this->dataStore('request_status'),
        'columns' => ['status' => ['label' => 'Status'], 'total' => ['label' => 'Requests']],
        'colorScheme' => rpt_palette(),
        'height' => '320px',
    ]); ?>
  <?php rpt_close(); ?>

  <?php rpt_open('Top districts by donors'); ?>
    <?php BarChart::create([
        'dataSource' => $this->dataStore('top_districts'),
        'columns' => ['district' => ['label' => 'District'], 'donors' => ['label' => 'Donors']],
        'colorScheme' => ['#e63946'],
        'options' => ['legend' => ['position' => 'none']],
        'height' => '320px',
    ]); ?>
  <?php rpt_close(); ?>

  <?php rpt_open('Supply vs demand table', 'wide'); ?>
    <div class="table-card"><?php Table::create([
        'dataSource' => $this->dataStore('supply_demand'),
        'columns' => [
            'blood_group' => ['label' => 'Blood group'],
            'donors' => ['label' => 'Total donors'],
            'available_donors' => ['label' => 'Available'],
            'bags_needed' => ['label' => 'Bags needed'],
        ],
    ]); ?></div>
  <?php rpt_close(); ?>
</div>
