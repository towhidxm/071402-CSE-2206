<?php
require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
page_require_login();

$base = app_base();
$isInstitution = ($_SESSION['account_type'] ?? '') === 'Institutional Account';
$backUrl = $base . ($isInstitution ? '/institution.php' : '/app.php');

$type = ($_GET['type'] ?? 'mine') === 'overview' ? 'overview' : 'mine';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? $_GET['from'] : '';
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? $_GET['to'] : '';

$reportsDir = dirname(__DIR__, 2) . '/backend/reports';
if ($type === 'overview') {
    require_once $reportsDir . '/OverviewReport.php';
    $report = new OverviewReport();
    $title = 'Platform Overview';
    $subtitle = 'Donor supply vs blood demand across BloodLink';
} elseif ($isInstitution) {
    require_once $reportsDir . '/InstitutionReport.php';
    $report = new InstitutionReport([
        'institution_id' => (int) ($_SESSION['institution_id'] ?? 0),
        'from' => $from,
        'to' => $to,
    ]);
    $title = 'Institution Report';
    $subtitle = 'Donations, requests and patients for ' . ($_SESSION['display_name'] ?? 'your institution');
} else {
    require_once $reportsDir . '/PersonalReport.php';
    $report = new PersonalReport([
        'user_id' => (int) ($_SESSION['user_id'] ?? 0),
        'from' => $from,
        'to' => $to,
    ]);
    $title = 'My Activity Report';
    $subtitle = 'Your donations, requests and patients';
}
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BloodLink · Reports</title>
<link rel="stylesheet" href="<?= $h(asset('static/css/style.css')) ?>">
<link rel="stylesheet" href="<?= $h(asset('static/css/extra.css')) ?>">
<link rel="stylesheet" href="<?= $h(asset('static/css/reports.css')) ?>?v=<?= (int) @filemtime(dirname(__DIR__) . '/static/css/reports.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="rpt-body">
<div class="rpt-wrap">
  <header class="rpt-header">
    <div class="rpt-title">
      <a class="rpt-back" href="<?= $h($backUrl) ?>"><i class="fa-solid fa-arrow-left"></i> Back to dashboard</a>
      <h1><i class="fa-solid fa-chart-column"></i> <?= $h($title) ?></h1>
      <p><?= $h($subtitle) ?></p>
    </div>
    <div class="rpt-actions">
      <button type="button" class="secondary-btn" onclick="window.print()"><i class="fa-solid fa-print"></i> Print / Save PDF</button>
    </div>
  </header>

  <nav class="rpt-tabs">
    <a class="<?= $type === 'mine' ? 'active' : '' ?>" href="?type=mine"><?= $isInstitution ? 'Institution report' : 'My report' ?></a>
    <a class="<?= $type === 'overview' ? 'active' : '' ?>" href="?type=overview">Platform overview</a>
  </nav>

  <?php if ($type === 'mine'): ?>
  <form class="rpt-filter" method="get">
    <input type="hidden" name="type" value="mine">
    <label>From <input type="date" name="from" value="<?= $h($from) ?>"></label>
    <label>To <input type="date" name="to" value="<?= $h($to) ?>"></label>
    <button class="primary-btn" type="submit">Apply</button>
    <?php if ($from || $to): ?><a class="rpt-clear" href="?type=mine">Clear</a><?php endif; ?>
  </form>
  <?php endif; ?>

  <main class="rpt-content">
    <?php $report->run()->render(); ?>
  </main>
</div>
</body>
</html>
