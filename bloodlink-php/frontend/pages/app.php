<?php
require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
page_require_login('Personal Account');
$base = app_base();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BloodLink · Personal</title>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/style.css')) ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/css/style.css') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/extra.css')) ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/css/extra.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<div class="app">
<aside class="sidebar">
  <div class="logo">
    <div class="logo-icon"><i class="fa-solid fa-droplet"></i></div>
    <div><h2>BloodLink</h2><span>Management System</span></div>
  </div>
  <nav class="menu" aria-label="Main navigation">
    <div class="menu-main-items">
      <button class="menu-item active" data-page="dashboard"><i class="fa-solid fa-chart-pie"></i><span>Dashboard</span></button>
      <button class="menu-item" data-page="profile"><i class="fa-solid fa-user"></i><span>Profile</span></button>
    </div>
    <div class="menu-group"><span class="menu-group-label">Blood</span>
      <button class="menu-item" data-page="searchBlood"><i class="fa-solid fa-magnifying-glass"></i><span>Search Blood</span></button>
      <button class="menu-item" data-page="institution"><i class="fa-solid fa-building"></i><span>Search by Institution</span></button>
      <button class="menu-item" data-page="patient"><i class="fa-solid fa-hospital-user"></i><span>Add Patient</span></button>
    </div>
    <div class="menu-group"><span class="menu-group-label">History</span>
      <button class="menu-item" data-page="donation"><i class="fa-solid fa-hand-holding-droplet"></i><span>Donation History</span></button>
      <button class="menu-item" data-page="request"><i class="fa-solid fa-code-pull-request"></i><span>Request History</span></button>
      <a class="menu-item menu-item-link" href="<?= htmlspecialchars($base . '/reports.php', ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-chart-column"></i><span>Reports</span></a>
    </div>
    <div class="menu-group"><span class="menu-group-label">Tools</span>
      <button class="menu-item emergency" data-page="emergency"><i class="fa-solid fa-triangle-exclamation"></i><span>Emergency Mode</span></button>
      <button class="menu-item" data-page="messages"><i class="fa-solid fa-message"></i><span>Messages</span><b class="badge-count" id="msgBadge" style="display:none">0</b></button>
      <button class="menu-item" data-page="notifications"><i class="fa-solid fa-bell"></i><span>Notifications</span><b class="badge-count" id="notifMenuBadge" style="display:none">0</b></button>
      <button class="menu-item" data-page="settings"><i class="fa-solid fa-gear"></i><span>Account Settings</span></button>
    </div>
  </nav>
  <div class="sidebar-bottom"><button class="menu-item logout" id="logoutBtnSidebar"><i class="fa-solid fa-right-from-bracket"></i><span>Log out</span></button></div>
</aside>
<button class="sidebar-scrim" id="sidebarScrim" type="button" aria-label="Close navigation" tabindex="-1"></button>

<main class="main">
<header class="header">
  <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Open navigation"><i class="fa-solid fa-bars"></i></button>
  <div class="page-heading"><h1 id="pageTitle">Dashboard</h1><p id="pageSubtitle">Welcome back! Manage your blood finding activities.</p></div>
  <label class="header-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" id="headerSearch" placeholder="Search patients, hospitals…" aria-label="Search recent requests"><kbd>/</kbd></label>
  <div class="header-right">
    <button class="icon-button theme-toggle" id="themeToggle" type="button" title="Switch to dark mode" aria-label="Switch to dark mode"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
    <button class="icon-button" id="headerNotifBtn" title="Notifications">
      <i class="fa-regular fa-bell"></i><span class="dot" id="headerNotifDot" style="display:none"></span>
    </button>
    <div class="user">
      <img id="headerAvatar" src="https://i.pravatar.cc/100?u=bloodlink" alt="Profile">
      <div><strong id="headerName">User</strong><span>Personal Account</span></div>
    </div>
  </div>
</header>

<section class="content">

<div class="page active-page" id="dashboard">
  <section class="dashboard-hero">
    <span class="dashboard-hero-glow" aria-hidden="true"></span>
    <div class="dashboard-hero-copy">
      <span class="dashboard-eyebrow">WELCOME BACK</span>
      <h2>Find Blood.<br>Save Lives.</h2>
      <p>Connect with donors and help patients get the blood they need.</p>
      <div class="dashboard-blood-groups" role="group" aria-label="Choose a blood group">
        <button type="button" aria-pressed="false" data-dashboard-group="A+">A+</button><button type="button" aria-pressed="false" data-dashboard-group="A-">A−</button>
        <button type="button" aria-pressed="false" data-dashboard-group="B+">B+</button><button type="button" aria-pressed="false" data-dashboard-group="B-">B−</button>
        <button type="button" aria-pressed="false" data-dashboard-group="AB+">AB+</button><button type="button" aria-pressed="false" data-dashboard-group="AB-">AB−</button>
        <button type="button" aria-pressed="false" data-dashboard-group="O+">O+</button><button type="button" aria-pressed="false" data-dashboard-group="O-">O−</button>
      </div>
      <div class="dashboard-hero-actions">
        <button class="dashboard-cta dashboard-cta-light" id="dashboardFindBloodBtn" type="button"><i class="fa-solid fa-magnifying-glass"></i> Find Blood</button>
        <button class="dashboard-cta dashboard-cta-outline" type="button" data-goto="emergency"><i class="fa-solid fa-triangle-exclamation"></i> Emergency Request</button>
      </div>
    </div>
    <div class="dashboard-drop-art" aria-hidden="true"><i class="fa-solid fa-droplet"></i></div>
  </section>

  <section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span class="dashboard-overline">YOUR ACTIVITY</span><h2>Overview</h2></div></div>
    <div class="dashboard-stats">
      <article class="dashboard-stat-card"><span class="dashboard-stat-icon stat-icon-red"><i class="fa-solid fa-droplet"></i></span><div><span class="dashboard-stat-label">Total Donations</span><strong class="dashboard-stat-value" id="statDonations">0</strong><small class="dashboard-stat-note">Completed donations</small></div></article>
      <article class="dashboard-stat-card"><span class="dashboard-stat-icon stat-icon-blue"><i class="fa-solid fa-users"></i></span><div><span class="dashboard-stat-label">Blood Requests</span><strong class="dashboard-stat-value" id="statRequests">0</strong><small class="dashboard-stat-note" id="statPending">0 pending</small></div></article>
      <article class="dashboard-stat-card"><span class="dashboard-stat-icon stat-icon-green"><i class="fa-solid fa-handshake"></i></span><div><span class="dashboard-stat-label">Successful Matches</span><strong class="dashboard-stat-value" id="statMatches">0</strong><small class="dashboard-stat-note">Accepted or completed</small></div></article>
      <article class="dashboard-stat-card dashboard-availability-card"><span class="dashboard-stat-icon stat-icon-amber"><i class="fa-solid fa-heart"></i></span><div class="dashboard-availability-copy"><span class="dashboard-stat-label">Current Status</span><strong class="dashboard-status-value" id="statStatus">—</strong><small class="dashboard-stat-note" id="dashboardStatusNote">Donation availability</small></div><button class="dashboard-switch" id="dashboardAvailabilityToggle" type="button" role="switch" aria-checked="false" aria-label="Toggle donation availability"></button></article>
    </div>
  </section>

  <section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span class="dashboard-overline">GET STARTED</span><h2>Quick Actions</h2></div></div>
    <div class="dashboard-quick-grid">
      <button class="dashboard-action-card" type="button" data-goto="searchBlood"><span class="dashboard-action-icon stat-icon-red"><i class="fa-solid fa-magnifying-glass"></i></span><span class="dashboard-action-arrow"><i class="fa-solid fa-arrow-right"></i></span><strong>Search Blood</strong><small>Find available donors near you.</small></button>
      <button class="dashboard-action-card" type="button" data-goto="patient"><span class="dashboard-action-icon stat-icon-blue"><i class="fa-solid fa-user-plus"></i></span><span class="dashboard-action-arrow"><i class="fa-solid fa-arrow-right"></i></span><strong>Add Patient</strong><small>Create a new blood requirement.</small></button>
      <button class="dashboard-action-card" type="button" data-goto="institution"><span class="dashboard-action-icon stat-icon-purple"><i class="fa-solid fa-building"></i></span><span class="dashboard-action-arrow"><i class="fa-solid fa-arrow-right"></i></span><strong>Search by Institution</strong><small>Find donors through institutions.</small></button>
      <button class="dashboard-action-card" type="button" data-goto="emergency"><span class="dashboard-action-icon stat-icon-amber"><i class="fa-solid fa-triangle-exclamation"></i></span><span class="dashboard-action-arrow"><i class="fa-solid fa-arrow-right"></i></span><strong>Emergency Mode</strong><small>Find Badhon members by zone.</small></button>
    </div>
  </section>

  <section class="dashboard-section dashboard-recent-section">
    <div class="dashboard-section-heading dashboard-recent-heading">
      <div><span class="dashboard-overline">LATEST ACTIVITY</span><h2>Recent Requests</h2></div>
      <button class="dashboard-view-all" type="button" data-goto="request">View all <i class="fa-solid fa-arrow-right"></i></button>
    </div>
    <div class="dashboard-table-toolbar">
      <div class="dashboard-request-tabs" role="tablist" aria-label="Filter recent requests">
        <button type="button" role="tab" aria-selected="true" data-request-filter="All">All</button>
        <button type="button" role="tab" aria-selected="false" data-request-filter="Accepted">Accepted</button>
        <button type="button" role="tab" aria-selected="false" data-request-filter="Rejected">Rejected</button>
      </div>
      <label class="dashboard-request-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" id="dashboardRequestSearch" placeholder="Search requests…" aria-label="Search recent requests"></label>
    </div>
    <div class="dashboard-table-card">
      <table class="dashboard-table"><thead><tr><th>Patient</th><th>Blood Group</th><th>Hospital</th><th>Required Date</th><th>Status</th></tr></thead><tbody id="recentRequestsBody"></tbody></table>
      <div class="dashboard-empty" id="recentRequestsEmpty" hidden>No requests match your filters.</div>
    </div>
  </section>
</div>

<div class="page" id="profile">
  <div class="content-header"><div><h2>My Profile</h2><p>Manage your personal information.</p></div>
    <button class="primary-btn" id="editProfileBtn"><i class="fa-solid fa-pen"></i> Edit Profile</button></div>
  <div class="profile-card">
    <div class="profile-top">
      <div class="profile-photo">
        <img src="https://i.pravatar.cc/150?u=bloodlink" class="large-profile" id="profileImg" alt="Profile picture">
        <button class="secondary-btn" type="button" id="uploadProfilePhotoBtn"><i class="fa-solid fa-camera"></i> Upload Photo</button>
        <input type="file" id="profilePhotoInput" accept="image/jpeg,image/png,image/webp" hidden>
        <small>JPEG, PNG or WebP · up to 5 MB</small>
      </div>
      <div>
        <h2 id="profileName">—</h2>
        <p>Personal Account</p>
        <span class="available" id="profileAvail">● Available for Donation</span>
      </div>
    </div>
    <div class="profile-grid" id="profileGrid"></div>
  </div>
</div>

<div class="page" id="searchBlood">
  <div class="content-header"><div><h2>Search Blood</h2><p>Find blood donors based on your requirements.</p></div></div>
  <div class="form-card">
    <div class="form-grid">
      <div class="input-group"><label>Blood Group</label>
        <select id="searchBloodGroup"><option value="">Select Blood Group</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option></select>
      </div>
      <div class="input-group"><label>Select Patient</label><select id="searchPatient"><option value="">Select Patient</option></select></div>
      <div class="input-group"><label>Country</label>
        <select id="searchCountry"><option value="">Select Country</option><option>Bangladesh</option></select>
      </div>
      <div class="input-group"><label>District</label>
        <select id="searchDistrict"><option value="">Any District</option></select>
      </div>
      <div class="input-group"><label>Police Station</label>
        <select id="searchPS" disabled><option value="">Select district first</option></select>
        <input type="text" id="searchPSManual" hidden placeholder="Type police station">
      </div>
    </div>
    <button class="primary-btn search-btn" id="searchDonorBtn"><i class="fa-solid fa-magnifying-glass"></i> Search Donors</button>
  </div>
  <div id="searchResults" class="results"></div>
</div>

<div class="page" id="institution">
  <div class="content-header"><div><h2>Search by Institution</h2><p>Find donors through educational institutions.</p></div></div>
  <div class="form-card">
    <div class="form-grid">
      <div class="input-group"><label>Institution Name</label>
        <input type="text" id="instSearchName" placeholder="e.g. Khulna University, BUET">
      </div>
      <div class="input-group"><label>Blood Group</label>
        <select id="instBloodGroup"><option value="">Select Blood Group</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option></select>
      </div>
      <div class="input-group"><label>Select Patient</label><select id="instPatient"><option value="">Select Patient</option></select></div>
    </div>
    <button class="primary-btn" id="searchInstBtn"><i class="fa-solid fa-search"></i> Search by Institution</button>
  </div>
  <div id="instResults" class="results"></div>
</div>

<div class="page" id="patient">
  <div class="content-header"><div><h2>Add Patient</h2><p>Create a new blood requirement or update one you already added.</p></div></div>
  <div class="form-card">
    <form id="patientForm">
      <div class="form-grid">
        <div class="input-group"><label>Patient Name</label><input name="patient_name" required placeholder="Enter patient name"></div>
        <div class="input-group"><label>Blood Group</label>
          <select name="blood_group" required><option value="">Select Blood Group</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option></select>
        </div>
        <div class="input-group"><label>Required Blood Bags</label><input type="number" name="required_bags" min="1" value="1" required placeholder="e.g. 2"></div>
        <div class="input-group"><label>Country</label>
          <select name="country" id="patientCountry" required>
            <option value="Bangladesh">Bangladesh</option>
          </select>
        </div>
        <div class="input-group"><label>District</label>
          <select name="district" id="patientDistrict" required>
            <option value="">Select District</option>
          </select>
        </div>
        <div class="input-group"><label>Police Station</label>
          <select name="police_station" id="patientPS" required disabled><option value="">Select district first</option></select>
          <input id="patientPSManual" type="text" hidden placeholder="Type police station">
        </div>
        <div class="input-group full"><label for="patientInstitution">Hospital / Institution</label>
          <select name="institution_id" id="patientInstitution" required></select>
          <input id="patientInstitutionManual" type="text" hidden maxlength="255" placeholder="Type hospital or institution name">
          <small id="patientInstitutionManualNote" class="form-help" hidden>Manual entries are not linked to an Institution account, so that hospital will not receive request or donation approval notifications.</small>
        </div>
        <div class="input-group full">
          <label>Hospital map location <span class="form-optional">Optional</span></label>
          <div class="map-toolbar">
            <input type="text" id="hospitalMapSearch" placeholder="Search hospital or address">
            <button type="button" class="secondary-btn" id="hospitalMapSearchBtn"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
            <button type="button" class="secondary-btn" id="hospitalMyLocationBtn"><i class="fa-solid fa-location-crosshairs"></i> My location</button>
            <a class="secondary-btn" id="openGoogleMapsBtn" href="#" target="_blank" rel="noopener">Open in Google Maps</a>
          </div>
          <div class="map-split">
            <div id="hospitalPickerMap"></div>
            <iframe id="hospitalGoogleEmbed" title="Google Map" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>
          <small class="map-hint">Click the map to pin the hospital. The Google Maps preview updates automatically.</small>
          <input type="hidden" name="hospital_map_lat" id="hospitalMapLat">
          <input type="hidden" name="hospital_map_lng" id="hospitalMapLng">
        </div>
        <div class="input-group full"><label>Why Blood is Needed?</label><textarea name="description" placeholder="Describe why blood is needed..."></textarea></div>
        <div class="input-group"><label>Required Blood Date</label><input type="date" name="required_date" required></div>
        <div class="input-group"><label>Required Blood Time</label><input type="time" name="required_time" required></div>
      </div>
      <div class="patient-form-actions"><button class="primary-btn" id="patientSubmitBtn" type="submit"><i class="fa-solid fa-plus"></i> Add Patient</button><button class="secondary-btn" id="cancelPatientEdit" type="button" hidden>Cancel edit</button></div>
    </form>
  </div>
  <div class="section-title patient-list-heading"><h2>Your patients</h2><span id="patientListCount" class="patient-list-count"></span></div>
  <div class="table-card patient-list-card"><table><thead><tr><th>Patient</th><th>Blood</th><th>Hospital / Institution</th><th>Location</th><th>Required by</th><th>Status</th><th>Action</th></tr></thead><tbody id="patientListBody"><tr><td colspan="7" class="patient-list-empty">Loading patients…</td></tr></tbody></table></div>
</div>

<div class="page" id="donation">
  <div class="content-header"><div><h2>Donation History</h2><p>Institution-approved donations appear here.</p></div></div>
  <div class="table-card"><table><thead><tr><th>Date</th><th>Patient Name</th><th>Hospital</th><th>Blood</th><th>Qty (ml)</th><th>Status</th></tr></thead><tbody id="donationBody"></tbody></table></div>
</div>

<div class="page" id="request">
  <div class="content-header"><div><h2>Request History</h2><p>Manage your blood requests.</p></div></div>
  <div class="tabs">
    <button class="tab active" data-kind="sent">Sent Requests</button>
    <button class="tab" data-kind="received">Received Requests</button>
  </div>
  <div class="request-grid" id="requestGrid"></div>
</div>

<div class="page" id="emergency">
  <div class="emergency-page">
    <div class="emergency-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
    <h2>Emergency Mode</h2>
    <p>Search for Badhon members in your selected zone.</p>
    <div class="emergency-form">
      <label for="emergencyZone">Select Zone</label>
      <select id="emergencyZone">
        <option value="">Loading zones…</option>
      </select>
      <button class="emergency-btn" id="activateEmergency"><i class="fa-solid fa-bolt"></i> Activate Emergency Search</button>
    </div>
    <div id="emergencyResults" style="margin-top:28px;text-align:left"></div>
  </div>
</div>

<div class="page" id="messages">
  <div class="content-header"><div><h2>Messages</h2><p>Communicate with accepted blood requests.</p></div></div>
  <div class="message-layout">
    <div class="conversation-list" id="conversationList" aria-label="Accepted conversations"></div>
    <section class="chat" aria-label="Conversation">
      <div class="chat-header" id="chatHeader"><div><strong>Select a conversation</strong><span>Chat opens after donor acceptance</span></div></div>
      <div class="chat-expiry" id="chatExpiry" hidden><i class="fa-regular fa-clock"></i><span>Chat history clears after required blood time</span><strong id="chatExpiryTime"></strong></div>
      <div class="chat-locked" id="chatLocked"><i class="fa-solid fa-lock"></i><span>Chat is available only after the donor accepts the blood request.</span></div>
      <div class="chat-body" id="chatBody" aria-live="polite" aria-relevant="additions text"><div class="chat-placeholder">Choose an accepted request to start chatting.</div></div>
      <div class="chat-input">
        <input type="text" id="chatInput" maxlength="2000" placeholder="Type a message..." autocomplete="off" disabled>
        <button id="sendMsgBtn" aria-label="Send message" disabled><i class="fa-solid fa-paper-plane"></i></button>
      </div>
    </section>
  </div>
</div>

<div class="page" id="notifications">
  <div class="content-header">
    <div><h2>Notifications</h2><p>Blood request alerts and updates.</p></div>
    <button class="secondary-btn" id="markAllReadBtn">Mark all read</button>
  </div>
  <div id="notifList"></div>
</div>

<div class="page" id="settings">
  <div class="content-header"><div><h2>Account Settings</h2><p>Manage your account preferences.</p></div></div>
  <div class="settings-card">
    <div class="setting-item" data-goto="profile"><div class="setting-icon"><i class="fa-solid fa-user-pen"></i></div><div><h3>Edit Profile</h3><p>Update your personal information.</p></div><i class="fa-solid fa-chevron-right"></i></div>
    <div class="setting-item" id="changePasswordBtn"><div class="setting-icon"><i class="fa-solid fa-lock"></i></div><div><h3>Change Password</h3><p>Update your account password.</p></div><i class="fa-solid fa-chevron-right"></i></div>
    <div class="setting-item delete" id="deleteAccountBtn"><div class="setting-icon"><i class="fa-solid fa-trash"></i></div><div><h3>Delete Account</h3><p>This action cannot be undone.</p></div><i class="fa-solid fa-chevron-right"></i></div>
  </div>
</div>

</section>
</main>
</div>

<div class="public-profile-backdrop" id="publicProfileModal" hidden>
  <section class="public-profile-dialog" role="dialog" aria-modal="true" aria-labelledby="publicProfileName" tabindex="-1">
    <button class="public-profile-close" type="button" data-close-public-profile aria-label="Close profile">×</button>
    <div class="public-profile-top">
      <img src="" id="publicProfilePhoto" alt="Profile picture">
      <div class="public-profile-heading">
        <span class="public-profile-kicker">BLOODLINK MEMBER</span>
        <h2 id="publicProfileName">Loading profile…</h2>
        <div class="public-profile-badges"><span class="blood-badge" id="publicProfileBlood"></span><span id="publicProfileAvailability"></span></div>
      </div>
    </div>
    <p class="public-profile-note">Member profile details are visible to signed-in BloodLink users.</p>
    <div class="profile-grid public-profile-grid" id="publicProfileGrid"></div>
  </section>
</div>

<div class="modal-backdrop" id="profileModal">
  <div class="modal">
    <h3>Edit Profile</h3>
    <p>Update your donor profile details.</p>
    <form id="profileForm">
      <div class="form-grid">
        <div class="input-group"><label>Name</label><input name="name" required></div>
        <div class="input-group"><label>Phone</label><input name="phone_number" required></div>
        <div class="input-group"><label>Blood Group</label>
          <select name="blood_group" required><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option></select>
        </div>
        <div class="input-group"><label>Gender</label>
          <select name="gender" required><option>Male</option><option>Female</option><option>Other</option></select>
        </div>
        <div class="input-group"><label>Date of Birth</label><input type="date" name="date_of_birth" required></div>
        <div class="input-group"><label>Available</label>
          <select name="available_for_donation"><option value="1">Yes</option><option value="0">No</option></select>
        </div>
        <div class="input-group"><label>Country</label><input name="country" required></div>
        <div class="input-group"><label>District</label><input name="district" required></div>
        <div class="input-group"><label>Police Station</label><input name="police_station" required></div>
        <div class="input-group"><label>Institution</label><input name="current_school_college_university"></div>
      </div>
      <div class="modal-actions">
        <button type="button" class="secondary-btn" data-close="#profileModal">Cancel</button>
        <button type="submit" class="primary-btn">Save</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-backdrop" id="passwordModal">
  <div class="modal">
    <h3>Change Password</h3>
    <form id="passwordForm">
      <div class="form-grid" style="grid-template-columns:1fr">
        <div class="input-group"><label>Current Password</label><input type="password" name="current_password" required></div>
        <div class="input-group"><label>New Password</label><input type="password" name="new_password" required minlength="6"></div>
      </div>
      <div class="modal-actions">
        <button type="button" class="secondary-btn" data-close="#passwordModal">Cancel</button>
        <button type="submit" class="primary-btn">Update</button>
      </div>
    </form>
  </div>
</div>

<div class="toast" id="toast"></div>
<script>window.APP_BASE = <?= json_encode($base) ?>;</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= htmlspecialchars(asset('static/js/api.js')) ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/js/api.js') ?>"></script>
<script src="<?= htmlspecialchars(asset('static/js/app.js')) ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/js/app.js') ?>"></script>
</body>
</html>
