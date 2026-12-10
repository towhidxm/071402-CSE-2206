<?php
require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
page_require_admin();
header('Cache-Control: no-store, private');
$base = app_base();
$adminName = (string) ($_SESSION['display_name'] ?? 'Administrator');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>Admin dashboard · BloodLink</title>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/extra.css'), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/admin.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/css/admin.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
<div class="app admin-app">
  <aside class="sidebar admin-sidebar" id="adminSidebar">
    <div class="logo"><div class="logo-icon"><i class="fa-solid fa-droplet"></i></div><div><h2>BloodLink</h2><span data-i18n="adminPanel">Admin panel</span></div></div>
    <nav class="menu" aria-label="Administrator navigation">
      <button class="menu-item active" data-admin-view="overview"><i class="fa-solid fa-chart-pie"></i><span data-i18n="overview">Overview</span></button>
      <button class="menu-item" data-admin-view="accounts"><i class="fa-solid fa-users"></i><span data-i18n="accounts">Accounts</span></button>
      <button class="menu-item" data-admin-view="institutions"><i class="fa-solid fa-hospital"></i><span data-i18n="institutions">Institutions</span></button>
      <button class="menu-item" data-admin-view="requests"><i class="fa-solid fa-droplet"></i><span data-i18n="requests">Blood requests</span></button>
      <button class="menu-item" data-admin-view="donations"><i class="fa-solid fa-hand-holding-medical"></i><span data-i18n="donations">Donations</span></button>
      <button class="menu-item" data-admin-view="audit"><i class="fa-solid fa-clipboard-list"></i><span data-i18n="auditLog">Audit log</span></button>
      <button class="menu-item" data-admin-view="health"><i class="fa-solid fa-heart-pulse"></i><span data-i18n="systemHealth">System health</span></button>
    </nav>
    <div class="sidebar-bottom"><button class="menu-item logout" id="adminLogout"><i class="fa-solid fa-right-from-bracket"></i><span data-i18n="logout">Log out</span></button></div>
  </aside>
  <main class="main">
    <header class="header">
      <button class="mobile-menu" id="adminMobileMenu" aria-label="Toggle navigation" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
      <div class="page-heading"><h1 id="adminPageTitle" data-i18n="overview">Overview</h1><p data-i18n="dashboardSubtitle">Platform operations and account activity</p></div>
      <div class="header-right"><button class="admin-language" id="adminLanguage" type="button" aria-label="বাংলায় পরিবর্তন করুন">বাংলা</button><div class="user"><div><strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong><span data-i18n="administrator">Administrator</span></div></div></div>
    </header>
    <section class="content admin-content">
      <div class="admin-view active-admin-view" id="view-overview">
        <div class="content-header"><div><h2 data-i18n="platformOverview">Platform overview</h2><p data-i18n="databaseMetrics">Live counts from BloodLink records.</p></div><button class="secondary-btn" data-refresh-view="overview"><i class="fa-solid fa-rotate"></i> <span data-i18n="refresh">Refresh</span></button></div>
        <div class="admin-stat-grid" id="adminMetrics"><div class="admin-state" data-i18n="loading">Loading dashboard…</div></div>
        <div class="admin-two-col">
          <section class="admin-panel"><div class="admin-panel-heading"><h3 data-i18n="requestStatus">Request status</h3></div><div id="requestStatusSummary" class="admin-status-grid"></div></section>
          <section class="admin-panel"><div class="admin-panel-heading"><h3 data-i18n="donationStatus">Donation verification</h3></div><div id="donationStatusSummary" class="admin-status-grid"></div></section>
        </div>
        <section class="admin-panel"><div class="admin-panel-heading"><h3 data-i18n="recentAdminActivity">Recent admin activity</h3><button class="text-btn" data-open-view="audit" data-i18n="viewAuditLog">View audit log</button></div><div class="table-card"><table><thead><tr><th data-i18n="when">When</th><th data-i18n="administrator">Administrator</th><th data-i18n="action">Action</th><th data-i18n="target">Target</th><th data-i18n="reason">Reason</th></tr></thead><tbody id="recentAuditBody"></tbody></table></div></section>
      </div>

      <div class="admin-view" id="view-accounts">
        <div class="content-header"><div><h2 data-i18n="userManagement">User management</h2><p data-i18n="accountManagementHelp">Suspend or reactivate accounts. History and linked records are retained.</p></div></div>
        <form class="admin-filters" id="accountFilters"><label><span data-i18n="search">Search</span><input name="search" type="search" placeholder="ID, name or email"></label><label><span data-i18n="role">Role</span><select name="role"><option value="" data-i18n="allRoles">All roles</option><option>Personal Account</option><option>Institutional Account</option></select></label><label><span data-i18n="status">Status</span><select name="status"><option value="" data-i18n="allStatuses">All statuses</option><option>Active</option><option>Suspended</option></select></label><button class="primary-btn" type="submit" data-i18n="search">Search</button></form>
        <div class="admin-table-wrap" id="accountsTable"></div><div class="admin-pagination" id="accountsPagination"></div>
      </div>

      <div class="admin-view" id="view-institutions">
        <div class="content-header"><div><h2 data-i18n="institutions">Institutions</h2><p data-i18n="institutionStatusUnavailable">The current schema has no institution approval or review status.</p></div></div>
        <form class="admin-filters" id="institutionFilters"><label><span data-i18n="search">Search</span><input name="search" type="search" placeholder="ID, name, email or registration number"></label><button class="primary-btn" type="submit" data-i18n="search">Search</button></form>
        <div class="admin-table-wrap" id="institutionsTable"></div><div class="admin-pagination" id="institutionsPagination"></div>
      </div>

      <div class="admin-view" id="view-requests">
        <div class="content-header"><div><h2 data-i18n="requests">Blood requests</h2><p data-i18n="requestMonitoringHelp">Monitoring only. Request lifecycle actions remain with request participants.</p></div></div>
        <form class="admin-filters" id="requestFilters"><label><span data-i18n="search">Search</span><input name="search" type="search" placeholder="Request ID, patient ID or requester"></label><label><span data-i18n="status">Status</span><select name="status"><option value="">All statuses</option><option>Pending</option><option>Accepted</option><option>Rejected</option><option>Expired</option><option>Completed</option><option>Cancelled</option></select></label><label><span data-i18n="bloodGroup">Blood group</span><select name="blood_group"><option value="">All groups</option><?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group): ?><option><?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label><label><span data-i18n="location">District</span><input name="district" type="text"></label><label><span data-i18n="dateFrom">From</span><input name="date_from" type="date"></label><label><span data-i18n="dateTo">To</span><input name="date_to" type="date"></label><button class="primary-btn" type="submit" data-i18n="filter">Filter</button></form>
        <div class="admin-table-wrap" id="requestsTable"></div><div class="admin-pagination" id="requestsPagination"></div>
      </div>

      <div class="admin-view" id="view-donations">
        <div class="content-header"><div><h2 data-i18n="donations">Donations</h2><p data-i18n="donationMonitoringHelp">Donation approval remains with the linked institution.</p></div></div>
        <form class="admin-filters" id="donationFilters"><label><span data-i18n="search">Search</span><input name="search" type="search" placeholder="Donation ID, request ID, donor or institution"></label><label><span data-i18n="status">Status</span><select name="status"><option value="">All statuses</option><option>Scheduled</option><option>Hospital Approved</option><option>Completed</option><option>Rejected</option></select></label><label><span data-i18n="bloodGroup">Blood group</span><select name="blood_group"><option value="">All groups</option><?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group): ?><option><?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label><label><span data-i18n="institutionId">Institution ID</span><input name="institution_id" type="number" min="1"></label><label><span data-i18n="dateFrom">From</span><input name="date_from" type="date"></label><label><span data-i18n="dateTo">To</span><input name="date_to" type="date"></label><button class="primary-btn" type="submit" data-i18n="filter">Filter</button></form>
        <div class="admin-table-wrap" id="donationsTable"></div><div class="admin-pagination" id="donationsPagination"></div>
      </div>

      <div class="admin-view" id="view-audit">
        <div class="content-header"><div><h2 data-i18n="auditLog">Admin audit log</h2><p data-i18n="auditHelp">Successful administrative access and account actions recorded after this migration.</p></div></div>
        <form class="admin-filters" id="auditFilters"><label><span data-i18n="search">Search</span><input name="search" type="search" placeholder="Target ID, administrator or reason"></label><label><span data-i18n="action">Action</span><select name="action"><option value="">All admin actions</option><option>ADMIN_GRANTED</option><option>ADMIN_REVOKED</option><option>ACCOUNT_SUSPENDED</option><option>ACCOUNT_REACTIVATED</option></select></label><button class="primary-btn" type="submit" data-i18n="filter">Filter</button></form>
        <div class="admin-table-wrap" id="auditTable"></div><div class="admin-pagination" id="auditPagination"></div>
      </div>

      <div class="admin-view" id="view-health">
        <div class="content-header"><div><h2 data-i18n="systemHealth">System health</h2><p data-i18n="healthHelp">Checks are read-only and return no infrastructure secrets.</p></div><button class="secondary-btn" data-refresh-view="health"><i class="fa-solid fa-rotate"></i> <span data-i18n="refresh">Refresh</span></button></div>
        <div class="admin-health-grid" id="healthResults"><div class="admin-state" data-i18n="loading">Checking services…</div></div>
      </div>
    </section>
  </main>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script>window.APP_BASE = <?= json_encode($base) ?>;</script>
<script src="<?= htmlspecialchars(asset('static/js/api.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/js/api.js') ?>"></script>
<script src="<?= htmlspecialchars(asset('static/js/admin.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/js/admin.js') ?>"></script>
</body>
</html>
