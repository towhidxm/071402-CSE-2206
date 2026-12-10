<?php
require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
page_require_login();

$accountType = (string) ($_SESSION['account_type'] ?? '');
$isInstitution = $accountType === 'Institutional Account';
$profile = $isInstitution ? current_institution() : current_user();
if (!$profile) {
    header('Location: ' . app_base() . '/login.php');
    exit;
}

require_once dirname(__DIR__, 2) . '/backend/reports/BloodLinkDonationReport.php';
$report = new BloodLinkDonationReport([
    'scope' => $isInstitution ? 'institution' : 'personal',
    'scopeId' => (int) ($isInstitution ? $profile['institution_id'] : $profile['user_id']),
]);
$report->run();
$summary = $report->dataStore('summary')->get(0) ?: [];
$reportHtml = $report->render('BloodLinkDonationReport', true);
$base = app_base();
$backUrl = $base . ($isInstitution ? '/institution.php' : '/app.php');
$displayName = (string) ($isInstitution ? $profile['institution_name'] : $profile['name']);

function report_value($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function report_number($value): string
{
    return number_format((float) $value, 0);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reports · BloodLink</title>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/extra.css'), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
.bl-report-page{min-height:100vh;background:var(--bg);color:var(--text)}
.bl-report-top{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:16px clamp(18px,4vw,54px);background:#fff;border-bottom:1px solid var(--border)}
.bl-report-brand{display:flex;align-items:center;gap:11px;color:var(--text);font-weight:800;text-decoration:none}
.bl-report-mark{display:grid;width:38px;height:38px;place-items:center;border-radius:11px;background:var(--primary);color:#fff}
.bl-report-top-right{display:flex;align-items:center;gap:15px;color:var(--muted);font-size:12px}
.bl-report-back{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:1px solid var(--border);border-radius:9px;background:#fff;color:var(--text);font-size:12px;font-weight:700;text-decoration:none}
.bl-report-main{width:min(1160px,calc(100% - 36px));margin:32px auto 60px}
.bl-report-hero{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:22px}
.bl-report-eyebrow{margin-bottom:7px;color:var(--primary);font-size:10px;font-weight:800;letter-spacing:1.3px;text-transform:uppercase}
.bl-report-hero h1{font-size:clamp(25px,3vw,34px);line-height:1.15}
.bl-report-hero p{margin-top:7px;color:var(--muted);font-size:13px}
.bl-report-role{display:inline-flex;align-items:center;gap:7px;padding:8px 11px;border:1px solid #f1d7dc;border-radius:20px;background:#fff4f5;color:#a91b34;font-size:11px;font-weight:700;white-space:nowrap}
.bl-report-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-bottom:20px}
.bl-report-kpi{padding:18px;border:1px solid var(--border);border-radius:13px;background:#fff;box-shadow:var(--shadow)}
.bl-report-kpi-label{display:block;color:var(--muted);font-size:11px}
.bl-report-kpi-value{display:block;margin-top:7px;color:var(--text);font-size:24px;font-weight:800;overflow-wrap:anywhere}
.bl-report-kpi-icon{display:grid;width:34px;height:34px;place-items:center;margin-bottom:13px;border-radius:10px;background:#ffeaed;color:var(--primary)}
.bl-report-shell{padding:20px;border:1px solid var(--border);border-radius:15px;background:#fff;box-shadow:var(--shadow)}
.bloodlink-report-block+.bloodlink-report-block{margin-top:30px;padding-top:25px;border-top:1px solid var(--border)}
.bloodlink-report-block-heading{display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:14px}
.bloodlink-report-block-heading h2{font-size:17px}.bloodlink-report-block-heading p{margin-top:4px;color:var(--muted);font-size:11px}
.bloodlink-report-table{min-width:680px}.bloodlink-report-table th{background:#fafbfc}
@media(max-width:780px){.bl-report-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.bl-report-hero{align-items:flex-start;flex-direction:column}.bl-report-main{margin-top:22px}.bl-report-shell{padding:14px}}
@media(max-width:430px){.bl-report-top-right>span{display:none}.bl-report-kpis{gap:9px}.bl-report-kpi{padding:14px}.bl-report-kpi-value{font-size:20px}}
</style>
</head>
<body class="bl-report-page">
<header class="bl-report-top">
  <a class="bl-report-brand" href="<?= report_value($backUrl) ?>"><span class="bl-report-mark"><i class="fa-solid fa-droplet"></i></span><span>BloodLink</span></a>
  <div class="bl-report-top-right"><span><?= report_value($displayName) ?></span><a class="bl-report-back" href="<?= report_value($backUrl) ?>"><i class="fa-solid fa-arrow-left"></i> Dashboard</a></div>
</header>
<main class="bl-report-main">
  <div class="bl-report-hero">
    <div><div class="bl-report-eyebrow">KOOLREPORT ANALYTICS</div><h1><?= $isInstitution ? 'Institution Donation Report' : 'My Donation Report' ?></h1><p><?= $isInstitution ? 'A report of donation activity recorded for your institution.' : 'A report of your institution-approved blood donations.' ?></p></div>
    <span class="bl-report-role"><i class="fa-solid <?= $isInstitution ? 'fa-hospital' : 'fa-user' ?>"></i><?= $isInstitution ? 'Institution account' : 'Personal account' ?></span>
  </div>

  <section class="bl-report-kpis" aria-label="Donation summary">
    <?php if ($isInstitution): ?>
      <article class="bl-report-kpi"><span class="bl-report-kpi-icon"><i class="fa-solid fa-list-check"></i></span><span class="bl-report-kpi-label">Total records</span><strong class="bl-report-kpi-value"><?= report_number($summary['total_records'] ?? 0) ?></strong></article>
      <article class="bl-report-kpi"><span class="bl-report-kpi-icon"><i class="fa-solid fa-circle-check"></i></span><span class="bl-report-kpi-label">Approved</span><strong class="bl-report-kpi-value"><?= report_number($summary['approved_records'] ?? 0) ?></strong></article>
      <article class="bl-report-kpi"><span class="bl-report-kpi-icon"><i class="fa-solid fa-clock"></i></span><span class="bl-report-kpi-label">Awaiting approval</span><strong class="bl-report-kpi-value"><?= report_number($summary['pending_records'] ?? 0) ?></strong></article>
      <article class="bl-report-kpi"><span class="bl-report-kpi-icon"><i class="fa-solid fa-ban"></i></span><span class="bl-report-kpi-label">Rejected</span><strong class="bl-report-kpi-value"><?= report_number($summary['rejected_records'] ?? 0) ?></strong></article>
    <?php else: ?>
      <article class="bl-report-kpi"><span class="bl-report-kpi-icon"><i class="fa-solid fa-droplet"></i></span><span class="bl-report-kpi-label">Approved donations</span><strong class="bl-report-kpi-value"><?= report_number($summary['total_records'] ?? 0) ?></strong></article>
      <article class="bl-report-kpi"><span class="bl-report-kpi-icon"><i class="fa-solid fa-flask"></i></span><span class="bl-report-kpi-label">Blood donated (ml)</span><strong class="bl-report-kpi-value"><?= report_number($summary['total_volume_ml'] ?? 0) ?></strong></article>
      <article class="bl-report-kpi"><span class="bl-report-kpi-icon"><i class="fa-solid fa-hospital-user"></i></span><span class="bl-report-kpi-label">Patients helped</span><strong class="bl-report-kpi-value"><?= report_number($summary['patients_helped'] ?? 0) ?></strong></article>
      <article class="bl-report-kpi"><span class="bl-report-kpi-icon"><i class="fa-solid fa-calendar-check"></i></span><span class="bl-report-kpi-label">Last approved donation</span><strong class="bl-report-kpi-value" style="font-size:16px"><?= report_value($summary['last_donation_date'] ? date('d M Y', strtotime($summary['last_donation_date'])) : '—') ?></strong></article>
    <?php endif; ?>
  </section>

  <div class="bl-report-shell"><?= $reportHtml ?></div>
</main>
</body>
</html>
