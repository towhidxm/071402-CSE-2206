<?php
require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
page_require_login('Institutional Account');
$base = app_base();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BloodLink · Institution</title>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/style.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/extra.css')) ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
<div class="app">
<aside class="sidebar">
  <div class="logo">
    <div class="logo-icon"><i class="fa-solid fa-droplet"></i></div>
    <div><h2>BloodLink</h2><span>Institution Panel</span></div>
  </div>
  <nav class="menu">
    <button class="menu-item active" data-section="overview"><i class="fa-solid fa-chart-pie"></i><span>Overview</span></button>
    <button class="menu-item" data-section="notifications"><i class="fa-solid fa-bell"></i><span>Notifications</span><b class="badge-count" id="notifBadge" style="display:none">0</b></button>
    <button class="menu-item" data-section="donations"><i class="fa-solid fa-hand-holding-droplet"></i><span>Donations</span></button>
    <a class="menu-item menu-item-link" href="<?= htmlspecialchars($base . '/reports.php', ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-chart-column"></i><span>Reports</span></a>
  </nav>
  <div class="sidebar-bottom">
    <button class="menu-item logout" id="logoutBtnSidebar"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></button>
  </div>
</aside>

<main class="main">
<header class="header">
  <div class="mobile-menu" id="mobileMenu"><i class="fa-solid fa-bars"></i></div>
  <div class="page-heading"><h1 id="pageTitle">Overview</h1><p id="pageSubtitle">Hospital request & donation management</p></div>
  <div class="header-right">
    <button class="secondary-btn" id="logoutBtn" style="padding:8px 12px;font-size:12px">
      <i class="fa-solid fa-right-from-bracket"></i> Logout
    </button>
    <div class="user">
      <img src="https://i.pravatar.cc/100?u=hospital" alt="Profile">
      <div><strong id="headerName">Institution</strong><span>Institutional Account</span></div>
    </div>
  </div>
</header>

<section class="content">
  <div id="overview">
    <div class="welcome-card">
      <div>
        <span class="small-title">INSTITUTION DASHBOARD</span>
        <h2 id="welcomeName">Hospital Panel</h2>
        <p>Track blood requests linked to your hospital, review notifications, and approve donations.</p>
      </div>
      <div class="blood-animation"><i class="fa-solid fa-hospital"></i></div>
    </div>
    <div class="section-title"><h2>Overview</h2></div>
    <div class="stats">
      <div class="stat-card"><div class="stat-icon red"><i class="fa-solid fa-hospital-user"></i></div><div><span>Patients</span><h2 id="statPatients">0</h2></div></div>
      <div class="stat-card"><div class="stat-icon blue"><i class="fa-solid fa-code-pull-request"></i></div><div><span>Requests</span><h2 id="statRequests">0</h2></div></div>
      <div class="stat-card"><div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div><div><span>Pending Donations</span><h2 id="statPending">0</h2></div></div>
      <div class="stat-card"><div class="stat-icon green"><i class="fa-solid fa-bell"></i></div><div><span>Unread Alerts</span><h2 id="statUnread">0</h2></div></div>
    </div>
    <div class="section-title"><h2>Institution Profile</h2></div>
    <div class="profile-card"><div class="profile-grid" id="instProfile"></div></div>
  </div>

  <div id="notifications" class="hidden">
    <div class="content-header"><div><h2>Notifications</h2><p>Alerts for requests linked to your institution.</p></div></div>
    <div id="notifList"></div>
  </div>

  <div id="donations" class="hidden">
    <div class="content-header"><div><h2>Donations</h2><p>Approve scheduled donations at your hospital.</p></div></div>
    <div class="table-card"><table>
      <thead><tr><th>Date</th><th>Patient</th><th>Donor</th><th>Blood</th><th>Qty</th><th>Status</th><th>Action</th></tr></thead>
      <tbody id="donationBody"></tbody>
    </table></div>
  </div>
</section>
</main>
</div>
<div class="toast" id="toast"></div>
<script>window.APP_BASE = <?= json_encode($base) ?>;</script>
<script src="<?= htmlspecialchars(asset('static/js/api.js')) ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/js/api.js') ?>"></script>
<script src="<?= htmlspecialchars(asset('static/js/institution.js')) ?>"></script>
</body>
</html>
