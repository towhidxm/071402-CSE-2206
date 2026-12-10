<?php
use koolreport\widgets\google\ColumnChart;
use koolreport\widgets\google\PieChart;
use koolreport\widgets\google\LineChart;
use koolreport\widgets\koolphp\Table;
require_once __DIR__ . '/_partials.php';
$k = $this->dataStore('kpi');
rpt_kpi([
    ['Patients', $k->get(0, 'patients'), 'fa-hospital-user', 'red'],
    ['Requests', $k->get(0, 'requests'), 'fa-code-pull-request', 'blue'],
    ['Donations (selected period)', $k->get(0, 'donations'), 'fa-hand-holding-droplet', 'green'],
    ['Pending donations', $k->get(0, 'pending'), 'fa-clock', 'orange'],
]);
?>
<div class="rpt-grid">
  <?php rpt_open('Donations by blood group'); ?>
    <?php ColumnChart::create([
        'dataSource' => $this->dataStore('by_blood_group'),
        'columns' => ['blood_group' => ['label' => 'Blood group'], 'donations' => ['label' => 'Donations']],
        'colorScheme' => ['#e63946'],
        'options' => ['legend' => ['position' => 'none']],
        'height' => '320px',
    ]); ?>
  <?php rpt_close(); ?>

  <?php rpt_open('Donations by status'); ?>
    <?php PieChart::create([
        'dataSource' => $this->dataStore('donation_status'),
        'columns' => ['status' => ['label' => 'Status'], 'total' => ['label' => 'Donations']],
        'colorScheme' => rpt_palette(),
        'height' => '320px',
    ]); ?>
  <?php rpt_close(); ?>

  <?php rpt_open('Donations per month', 'wide'); ?>
    <?php LineChart::create([
        'dataSource' => $this->dataStore('monthly'),
        'columns' => ['month' => ['label' => 'Month', 'type' => 'string'], 'donations' => ['label' => 'Donations']],
        'colorScheme' => ['#3976df'],
        'options' => ['legend' => ['position' => 'none'], 'pointSize' => 6],
        'height' => '300px',
    ]); ?>
  <?php rpt_close(); ?>

  <?php rpt_open('Requests linked to this institution'); ?>
    <?php PieChart::create([
        'dataSource' => $this->dataStore('request_status'),
        'columns' => ['status' => ['label' => 'Status'], 'total' => ['label' => 'Requests']],
        'colorScheme' => rpt_palette(),
        'height' => '300px',
    ]); ?>
  <?php rpt_close(); ?>

  <?php rpt_open('Donation records', 'wide'); ?>
    <div class="table-card"><?php Table::create([
        'dataSource' => $this->dataStore('recent'),
        'columns' => [
            'donation_date' => ['label' => 'Date'],
            'patient' => ['label' => 'Patient'],
            'donor' => ['label' => 'Donor'],
            'blood_group' => ['label' => 'Blood'],
            'quantity' => ['label' => 'Qty'],
            'status' => ['label' => 'Status'],
        ],
        'paging' => ['pageSize' => 10],
    ]); ?></div>
  <?php rpt_close(); ?>
</div>
