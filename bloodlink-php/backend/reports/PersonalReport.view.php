<?php
use koolreport\widgets\google\ColumnChart;
use koolreport\widgets\google\PieChart;
use koolreport\widgets\koolphp\Table;
require_once __DIR__ . '/_partials.php';
$k = $this->dataStore('kpi');
rpt_kpi([
    ['My donations', $k->get(0, 'donations'), 'fa-hand-holding-droplet', 'red'],
    ['Requests received', $k->get(0, 'requests_received'), 'fa-inbox', 'blue'],
    ['Requests accepted', $k->get(0, 'requests_accepted'), 'fa-circle-check', 'green'],
    ['Patients I added', $k->get(0, 'patients_added'), 'fa-hospital-user', 'orange'],
]);
?>
<div class="rpt-grid">
  <?php rpt_open('My donations per month'); ?>
    <?php ColumnChart::create([
        'dataSource' => $this->dataStore('monthly'),
        'columns' => ['month' => ['label' => 'Month', 'type' => 'string'], 'donations' => ['label' => 'Donations']],
        'colorScheme' => ['#e63946'],
        'options' => ['legend' => ['position' => 'none']],
        'height' => '320px',
    ]); ?>
  <?php rpt_close(); ?>

  <?php rpt_open('Requests I received, by status'); ?>
    <?php PieChart::create([
        'dataSource' => $this->dataStore('request_status'),
        'columns' => ['status' => ['label' => 'Status'], 'total' => ['label' => 'Requests']],
        'colorScheme' => rpt_palette(),
        'height' => '320px',
    ]); ?>
  <?php rpt_close(); ?>

  <?php rpt_open('Donation history', 'wide'); ?>
    <div class="table-card"><?php Table::create([
        'dataSource' => $this->dataStore('donation_history'),
        'columns' => [
            'donation_date' => ['label' => 'Date'],
            'patient' => ['label' => 'Patient'],
            'institution' => ['label' => 'Institution'],
            'blood_group' => ['label' => 'Blood'],
            'quantity' => ['label' => 'Qty'],
            'status' => ['label' => 'Status'],
        ],
        'paging' => ['pageSize' => 10],
    ]); ?></div>
  <?php rpt_close(); ?>

  <?php rpt_open('Patients I added', 'wide'); ?>
    <div class="table-card"><?php Table::create([
        'dataSource' => $this->dataStore('my_patients'),
        'columns' => [
            'patient' => ['label' => 'Patient'],
            'blood_group' => ['label' => 'Blood'],
            'required_bags' => ['label' => 'Bags'],
            'required_date' => ['label' => 'Required by'],
            'status' => ['label' => 'Status'],
        ],
        'paging' => ['pageSize' => 10],
    ]); ?></div>
  <?php rpt_close(); ?>
</div>
