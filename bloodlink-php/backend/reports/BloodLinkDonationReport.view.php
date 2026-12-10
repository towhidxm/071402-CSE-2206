<?php
use \koolreport\widgets\koolphp\Table;

$isInstitution = (($this->getParams()['scope'] ?? '') === 'institution');
?>
<div class="bloodlink-report-tables">
  <section class="bloodlink-report-block">
    <div class="bloodlink-report-block-heading">
      <div><h2>Monthly activity</h2><p>Up to the latest 12 months with donation records.</p></div>
    </div>
    <?php Table::create([
        'dataStore' => $this->dataStore('monthly'),
        'columns' => [
            'donation_month' => ['label' => 'Month'],
            'donation_count' => ['label' => 'Donation records', 'type' => 'number', 'decimals' => 0],
            'total_volume_ml' => ['label' => 'Blood volume (ml)', 'type' => 'number', 'decimals' => 0],
        ],
        'responsive' => true,
        'paging' => ['pageSize' => 12],
        'cssClass' => ['table' => 'table table-hover table-bordered bloodlink-report-table'],
    ]); ?>
  </section>

  <section class="bloodlink-report-block">
    <div class="bloodlink-report-block-heading">
      <div>
        <h2><?= $isInstitution ? 'Institution donation records' : 'Approved donation history' ?></h2>
        <p><?= $isInstitution ? 'Donations recorded for this institution.' : 'Only institution-approved donations are included.' ?></p>
      </div>
    </div>
    <?php if ($isInstitution): ?>
      <?php Table::create([
          'dataStore' => $this->dataStore('donations'),
          'columns' => [
              'donation_date' => ['label' => 'Date'],
              'patient_name' => ['label' => 'Patient'],
              'donor_name' => ['label' => 'Donor'],
              'blood_group' => ['label' => 'Blood group'],
              'blood_quantity' => ['label' => 'Quantity (ml)', 'type' => 'number', 'decimals' => 0],
              'status' => ['label' => 'Status'],
          ],
          'responsive' => true,
          'paging' => ['pageSize' => 15],
          'sorting' => ['donation_date' => 'desc'],
          'cssClass' => ['table' => 'table table-hover table-bordered bloodlink-report-table'],
      ]); ?>
    <?php else: ?>
      <?php Table::create([
          'dataStore' => $this->dataStore('donations'),
          'columns' => [
              'donation_date' => ['label' => 'Date'],
              'patient_name' => ['label' => 'Patient'],
              'institution_name' => ['label' => 'Hospital / institution'],
              'blood_group' => ['label' => 'Blood group'],
              'blood_quantity' => ['label' => 'Quantity (ml)', 'type' => 'number', 'decimals' => 0],
          ],
          'responsive' => true,
          'paging' => ['pageSize' => 15],
          'sorting' => ['donation_date' => 'desc'],
          'cssClass' => ['table' => 'table table-hover table-bordered bloodlink-report-table'],
      ]); ?>
    <?php endif; ?>
  </section>
</div>
