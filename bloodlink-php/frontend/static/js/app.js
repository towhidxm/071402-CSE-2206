const titles = {
  dashboard: ["Dashboard", "Welcome back! Manage your blood finding activities."],
  profile: ["Profile", "Manage your personal information."],
  searchBlood: ["Search Blood", "Find blood donors based on your requirements."],
  institution: ["Search by Institution", "Find donors through educational institutions."],
  patient: ["Add Patient", "Create a new blood requirement."],
  donation: ["Donation History", "Track your previous blood donations."],
  request: ["Request History", "Manage your blood requests."],
  emergency: ["Emergency Mode", "Find Badhon members by zone."],
  messages: ["Messages", "Communicate with accepted blood requests."],
  notifications: ["Notifications", "Blood request alerts and updates."],
  settings: ["Account Settings", "Manage your account preferences."]
};

let me = null;
let patients = [];
let institutions = [];
let districts = [];
let activeChatRequestId = null;
let activeChatOtherName = "";
let activeChatOtherUserId = null;
let activeChatSignature = "";
let chatRefreshInProgress = false;
let conversationsRefreshInProgress = false;
let chatSending = false;
let requestKind = "sent";
let hospitalMap = null;
let hospitalMarker = null;
let editingPatientId = null;
let publicProfileReturnFocus = null;
let dashboardRequests = [];
let dashboardRequestFilter = "All";
let dashboardRequestQuery = "";
let dashboardBloodGroup = "";

async function api(url, options = {}) {
  if (url.startsWith("/")) url = apiUrl(url);
  const headers = { ...(options.headers || {}) };
  if (!(options.body instanceof FormData) && !headers["Content-Type"]) {
    headers["Content-Type"] = "application/json";
  }
  const res = await secureFetch(url, { ...options, headers });
  const data = await res.json().catch(() => ({}));
  if (res.status === 401) {
    window.location.href = appBase() + "/login.php";
    throw new Error("Unauthorized");
  }
  if (!res.ok) throw new Error(data.error || "Request failed");
  return data;
}

function toast(msg) {
  const el = document.getElementById("toast");
  el.textContent = msg;
  el.classList.add("show");
  setTimeout(() => el.classList.remove("show"), 2400);
}

function statusClass(status) {
  const s = (status || "").toLowerCase();
  if (s.includes("pending") || s.includes("scheduled")) return "pending";
  if (s.includes("accept") || s.includes("approved") || s.includes("matched")) return "accepted";
  if (s.includes("complete")) return "completed";
  return "pending";
}

function initials(name) {
  const parts = (name || "?").trim().split(/\s+/);
  if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
  return (name || "?").slice(0, 2).toUpperCase();
}

function profileImageUrl(profile, size) {
  const photo = profile?.profile_picture;
  if (!photo) return `https://i.pravatar.cc/${size}?u=${encodeURIComponent(profile?.email || "bloodlink")}`;
  if (/^https?:\/\//i.test(photo)) return photo;
  return `${appBase()}/${String(photo).replace(/^\/+/, "")}`;
}

function updateProfilePhotos(profile) {
  document.getElementById("headerAvatar").src = profileImageUrl(profile, 100);
  document.getElementById("profileImg").src = profileImageUrl(profile, 150);
}

function dashboardGreeting() {
  const hour = new Date().getHours();
  const greeting = hour < 12 ? "Good morning" : hour < 17 ? "Good afternoon" : "Good evening";
  return `${greeting}, ${me?.name || "there"}`;
}

function applyTheme(theme, persist = false) {
  const dark = theme === "dark";
  document.body.dataset.theme = dark ? "dark" : "light";
  const button = document.getElementById("themeToggle");
  if (button) {
    button.innerHTML = `<i class="${dark ? "fa-solid fa-sun" : "fa-regular fa-moon"}" aria-hidden="true"></i>`;
    button.title = dark ? "Switch to light mode" : "Switch to dark mode";
    button.setAttribute("aria-label", button.title);
  }
  if (persist) {
    try { localStorage.setItem("bloodlink-theme", dark ? "dark" : "light"); } catch (_) {}
  }
}

function loadSavedTheme() {
  let saved = null;
  try { saved = localStorage.getItem("bloodlink-theme"); } catch (_) {}
  const prefersDark = typeof window.matchMedia === "function" && window.matchMedia("(prefers-color-scheme: dark)").matches;
  const theme = saved || (prefersDark ? "dark" : "light");
  applyTheme(theme);
}

function showPage(pageId, clickedButton = null) {
  document.querySelectorAll(".page").forEach((p) => p.classList.remove("active-page"));
  const page = document.getElementById(pageId);
  if (page) page.classList.add("active-page");

  document.querySelectorAll(".menu-item").forEach((i) => i.classList.remove("active"));
  if (clickedButton) clickedButton.classList.add("active");
  else {
    const btn = document.querySelector(`.menu-item[data-page="${pageId}"]`);
    if (btn) btn.classList.add("active");
  }

  if (titles[pageId]) {
    document.getElementById("pageTitle").textContent = titles[pageId][0];
    document.getElementById("pageSubtitle").textContent = pageId === "dashboard" ? dashboardGreeting() : titles[pageId][1];
  }
  if (window.innerWidth <= 800) {
    document.querySelector(".sidebar").classList.remove("open");
    document.getElementById("mobileMenu").setAttribute("aria-expanded", "false");
  }

  if (pageId === "dashboard") loadDashboard();
  if (pageId === "profile") loadProfile();
  if (pageId === "searchBlood" || pageId === "institution" || pageId === "patient") loadLookups();
  if (pageId === "patient") setTimeout(initHospitalMap, 80);
  if (pageId === "emergency") loadEmergencyZones();
  if (pageId === "donation") loadDonations();
  if (pageId === "request") loadRequests();
  if (pageId === "messages") loadConversations();
  if (pageId === "notifications") loadNotifications();
}

async function doLogout() {
  if (!confirm("Are you sure you want to logout?")) return;
  try {
    await secureFetch(apiUrl("/api/auth/logout"), { method: "POST", headers: { "Content-Type": "application/json" } });
  } catch (_) {
    /* still redirect */
  }
  window.location.href = appBase() + "/login.php";
}

function updateNotifBadges(count) {
  const menuBadge = document.getElementById("notifMenuBadge");
  const dot = document.getElementById("headerNotifDot");
  if (count > 0) {
    menuBadge.style.display = "inline-flex";
    menuBadge.textContent = count;
    if (dot) dot.style.display = "block";
  } else {
    menuBadge.style.display = "none";
    if (dot) dot.style.display = "none";
  }
}

async function loadMe() {
  const data = await api("/api/auth/me");
  me = data.profile;
  document.getElementById("headerName").textContent = me.name;
  updateProfilePhotos(me);
  if (document.getElementById("dashboard").classList.contains("active-page")) {
    document.getElementById("pageSubtitle").textContent = dashboardGreeting();
  }
}

async function loadDashboard() {
  const data = await api("/api/dashboard");
  document.getElementById("statDonations").textContent = data.stats.donations;
  document.getElementById("statRequests").textContent = data.stats.requests;
  document.getElementById("statPending").textContent = `${data.stats.pending} pending`;
  document.getElementById("statMatches").textContent = data.stats.matches;
  const availabilityToggle = document.getElementById("dashboardAvailabilityToggle");
  availabilityToggle.setAttribute("aria-checked", String(Boolean(data.stats.available)));
  document.getElementById("statStatus").textContent = data.stats.available ? "Available" : "Unavailable";
  document.getElementById("dashboardStatusNote").textContent = data.stats.available
    ? "Open to donate"
    : "Hidden from donor searches";
  if (data.user?.name) {
    document.querySelector(".dashboard-eyebrow").textContent = `WELCOME BACK, ${data.user.name}`;
  }

  const badge = document.getElementById("msgBadge");
  if (data.unread_messages > 0) {
    badge.style.display = "inline-flex";
    badge.textContent = data.unread_messages;
  } else badge.style.display = "none";

  updateNotifBadges(data.unread_notifications || 0);

  dashboardRequests = Array.isArray(data.recent_requests) ? data.recent_requests : [];
  renderDashboardRequests();
}

function renderDashboardRequests() {
  const body = document.getElementById("recentRequestsBody");
  const empty = document.getElementById("recentRequestsEmpty");
  const query = dashboardRequestQuery.toLowerCase();
  const rows = dashboardRequests.filter((request) => {
    if (dashboardRequestFilter !== "All" && request.status !== dashboardRequestFilter) return false;
    const searchable = [request.patient_name, request.blood_group, request.hospital_location, request.institution_name,
      request.required_date, request.status].join(" ").toLowerCase();
    return searchable.includes(query);
  });

  body.innerHTML = rows.map((request) => {
    const required = new Date(String(request.required_date || "").replace(" ", "T"));
    const dateLabel = Number.isNaN(required.getTime())
      ? escapeChatHtml(request.required_date || "—")
      : `${required.toLocaleDateString([], { day: "numeric", month: "short", year: "numeric" })}<small>${required.toLocaleTimeString([], { hour: "numeric", minute: "2-digit" })}</small>`;
    const hospital = request.hospital_location || request.institution_name || "—";
    return `<tr>
      <td><div class="dashboard-patient"><span>${escapeChatHtml(initials(request.patient_name))}</span><strong>${escapeChatHtml(request.patient_name)}</strong></div></td>
      <td><span class="dashboard-blood-badge">${escapeChatHtml(request.blood_group)}</span></td>
      <td>${escapeChatHtml(hospital)}</td>
      <td class="dashboard-date">${dateLabel}</td>
      <td><span class="dashboard-status-pill ${dashboardRequestStatusClass(request.status)}">${escapeChatHtml(request.status)}</span></td>
    </tr>`;
  }).join("");

  empty.hidden = rows.length > 0;
  empty.textContent = dashboardRequests.length ? "No requests match your filters." : "No blood requests yet.";
}

function dashboardRequestStatusClass(status) {
  const normalized = String(status || "").toLowerCase();
  return normalized.includes("reject") ? "rejected" : statusClass(status);
}

async function loadProfile() {
  const p = await api("/api/profile");
  me = p;
  updateProfilePhotos(p);
  document.getElementById("profileName").textContent = p.name;
  document.getElementById("profileAvail").textContent = p.available_for_donation
    ? "● Available for Donation"
    : "● Not Available";
  document.getElementById("profileGrid").innerHTML = [
    ["Name", p.name],
    ["Email", p.email],
    ["Phone", p.phone_number],
    ["Blood Group", `<strong class="blood-large">${p.blood_group}</strong>`],
    ["Country", p.country],
    ["District", p.district],
    ["Police Station", p.police_station],
    ["Institution", p.current_school_college_university || "—"],
    ["Gender", p.gender],
    ["Date of Birth", p.date_of_birth],
    ["Last Donation", p.last_blood_donation_date || "—"]
  ]
    .map(
      ([label, val]) =>
        `<div class="info-box"><label>${escapeChatHtml(label)}</label><strong>${escapeChatHtml(val)}</strong></div>`
    )
    .join("");
}

async function fillDistrictSelect(selectId, includeAny = false) {
  const el = document.getElementById(selectId);
  if (!el) return;
  const current = el.value;
  const first = includeAny
    ? `<option value="">Any District</option>`
    : `<option value="">Select District</option>`;
  el.innerHTML =
    first +
    districts.map((d) => `<option value="${escapeChatHtml(d.district_name)}">${escapeChatHtml(d.district_name)}</option>`).join("");
  if (current) el.value = current;
}

async function loadEmergencyZones() {
  const select = document.getElementById("emergencyZone");
  if (!select) return;
  select.disabled = true;
  try {
    const zones = await api("/api/emergency/zones");
    select.innerHTML = `<option value="">${zones.length ? "Select Zone" : "No Badhan zones available"}</option>` +
      zones.map((zone) => `<option value="${escapeChatHtml(zone)}">${escapeChatHtml(zone)}</option>`).join("");
  } catch (err) {
    select.innerHTML = `<option value="">Could not load zones</option>`;
    toast(err.message || "Could not load zones");
  } finally {
    select.disabled = false;
  }
}

function configureStationPicker(selectId, manualInputId, fieldName = "", required = false) {
  const select = document.getElementById(selectId);
  const manualInput = document.getElementById(manualInputId);
  select.dataset.fieldName = fieldName;
  select.dataset.required = String(required);
  select.addEventListener("change", () => syncStationPicker(select, manualInput, true));
}

function syncStationPicker(select, manualInput, focusManual = false) {
  const useManual = select.value === "__manual__";
  const fieldName = select.dataset.fieldName || "";
  const required = select.dataset.required === "true";
  select.name = useManual ? "" : fieldName;
  select.required = required && !useManual;
  manualInput.name = useManual ? fieldName : "";
  manualInput.required = required && useManual;
  manualInput.hidden = !useManual;
  if (useManual && focusManual) manualInput.focus();
}

async function fillPoliceStations(district, selectId, manualInputId, includeAny = false, selectedValue = "") {
  const select = document.getElementById(selectId);
  const manualInput = document.getElementById(manualInputId);
  const placeholder = includeAny ? "Any Police Station" : "Select Police Station";
  select.name = select.dataset.fieldName || "";
  select.required = select.dataset.required === "true";
  select.disabled = !district;
  select.innerHTML = `<option value="">${placeholder}</option>`;
  manualInput.value = "";
  manualInput.name = "";
  manualInput.required = false;
  manualInput.hidden = true;
  if (!district) return;

  const stations = await api(`/api/locations/police-stations?district=${encodeURIComponent(district)}`);
  select.innerHTML =
    `<option value="">${placeholder}</option>` +
    stations.map((s) => `<option value="${escapeChatHtml(s.station_name)}">${escapeChatHtml(s.station_name)}</option>`).join("") +
    `<option value="__manual__">Other - type manually</option>`;
  if (selectedValue && stations.some((s) => s.station_name === selectedValue)) {
    select.value = selectedValue;
  } else if (selectedValue) {
    select.value = "__manual__";
    manualInput.value = selectedValue;
  }
  select.disabled = false;
  syncStationPicker(select, manualInput);
}

async function applyPatientToSearch(patient) {
  document.getElementById("searchBloodGroup").value = patient.blood_group || "";
  document.getElementById("searchCountry").value = patient.country || "Bangladesh";
  document.getElementById("searchDistrict").value = patient.district || "";
  await fillPoliceStations(patient.district || "", "searchPS", "searchPSManual", true, patient.police_station || "");
}

async function loadLookups() {
  patients = await api("/api/patients");
  institutions = await api("/api/institutions");
  districts = await api("/api/locations/districts");
  await fillDistrictSelect("patientDistrict", false);
  await fillDistrictSelect("searchDistrict", true);

  const patientOptions =
    `<option value="">Select Patient</option>` +
    patients
      .map(
        (p) =>
          `<option value="${Number(p.patient_id)}">${escapeChatHtml(p.patient_name)} (${escapeChatHtml(p.blood_group)}, ${Number(p.required_bags || 1)} bag) - ${escapeChatHtml(p.district || "")} ${escapeChatHtml(p.police_station || "N/A")}</option>`
      )
      .join("");
  document.getElementById("searchPatient").innerHTML = patientOptions;
  document.getElementById("instPatient").innerHTML = patientOptions;

  document.getElementById("patientInstitution").innerHTML =
    `<option value="">Select Institution</option>` +
    institutions
      .map((i) => `<option value="${Number(i.institution_id)}">${escapeChatHtml(i.institution_name)}</option>`)
      .join("") +
    `<option value="__manual__">Other — add manually</option>`;
  syncPatientInstitutionPicker();
  renderPatientList();
}

function syncPatientInstitutionPicker(focusManual = false) {
  const select = document.getElementById("patientInstitution");
  const manualInput = document.getElementById("patientInstitutionManual");
  const manualNote = document.getElementById("patientInstitutionManualNote");
  const useManual = select.value === "__manual__";
  select.name = useManual ? "" : "institution_id";
  select.required = !useManual;
  manualInput.name = useManual ? "manual_institution_name" : "";
  manualInput.required = useManual;
  manualInput.hidden = !useManual;
  manualNote.hidden = !useManual;
  if (useManual && focusManual) manualInput.focus();
}

function renderPatientList() {
  const body = document.getElementById("patientListBody");
  if (!body) return;
  const count = document.getElementById("patientListCount");
  count.textContent = `${patients.length} patient${patients.length === 1 ? "" : "s"}`;
  if (!patients.length) {
    body.innerHTML = `<tr><td colspan="7" class="patient-list-empty">No patients added yet.</td></tr>`;
    return;
  }
  body.innerHTML = patients.map(patient => {
    const requiredAt = String(patient.required_date || "").replace(" ", "T");
    const parsedDate = new Date(requiredAt);
    const due = Number.isNaN(parsedDate.getTime())
      ? escapeChatHtml(patient.required_date || "—")
      : `${escapeChatHtml(parsedDate.toLocaleDateString([], { day: "numeric", month: "short", year: "numeric" }))}<small>${escapeChatHtml(parsedDate.toLocaleTimeString([], { hour: "numeric", minute: "2-digit" }))}</small>`;
    const status = escapeChatHtml(patient.status || "Open");
    const where = [patient.district, patient.police_station].filter(Boolean).map(escapeChatHtml).join(", ") || "—";
    return `<tr>
      <td><div class="patient"><span class="patient-avatar">${escapeChatHtml(initials(patient.patient_name))}</span>${escapeChatHtml(patient.patient_name)}</div></td>
      <td><span class="blood-badge">${escapeChatHtml(patient.blood_group)}</span></td>
      <td>${escapeChatHtml(patient.institution_name || patient.manual_institution_name || "—")}</td>
      <td>${where}</td>
      <td class="patient-due-date">${due}</td>
      <td><span class="status ${statusClass(patient.status)}">${status}</span></td>
      <td><button type="button" class="patient-edit-btn" data-edit-patient="${Number(patient.patient_id)}"><i class="fa-solid fa-pen"></i> Edit</button></td>
    </tr>`;
  }).join("");
  body.querySelectorAll("[data-edit-patient]").forEach(button => {
    button.addEventListener("click", () => editPatient(Number(button.dataset.editPatient)));
  });
}

function renderDonorResults(containerId, donors, patientSelectId) {
  const box = document.getElementById(containerId);
  if (!donors.length) {
    box.innerHTML = `<div class="empty-state">No available donors found.</div>`;
    return;
  }
  box.innerHTML = donors
    .map(
      (d) => `<div class="result-card">
      <div class="result-left">
        <div class="result-blood">${escapeChatHtml(d.blood_group)}</div>
        <div>
          <strong>${escapeChatHtml(d.name)}</strong>
          <p>${escapeChatHtml(d.district)}</p>
          <small>${escapeChatHtml(d.current_school_college_university || "")}</small>
          <small class="match-summary"><strong>${Number(d.match_score)}% match</strong> · ${escapeChatHtml((d.match_reasons || []).join(" · "))}</small>
          <button type="button" class="profile-inline-link" data-profile-id="${Number(d.user_id)}">View profile</button>
        </div>
      </div>
      <button class="primary-btn" onclick="sendRequestToDonor(${Number(d.user_id)}, '${patientSelectId}')">Send Request</button>
    </div>`
    )
    .join("");
}

async function sendRequestToDonor(donorId, patientSelectId) {
  const patientId = document.getElementById(patientSelectId).value;
  if (!patientId) {
    toast("Please select a patient first");
    return;
  }
  try {
    await api("/api/requests", {
      method: "POST",
      body: JSON.stringify({ patient_id: Number(patientId), donor_id: Number(donorId) })
    });
    toast("Blood request sent successfully");
    showPage("request");
  } catch (err) {
    toast(err.message);
  }
}

async function loadDonations() {
  const rows = await api("/api/donations");
  const body = document.getElementById("donationBody");
  if (!rows.length) {
    body.innerHTML = `<tr><td colspan="6" style="text-align:center;color:#7c8493">No institution-approved donations yet</td></tr>`;
    return;
  }
  body.innerHTML = rows
    .map(
      (d) => `<tr>
      <td>${escapeChatHtml(d.donation_date)}</td>
      <td>${escapeChatHtml(d.patient_name)}</td>
      <td>${escapeChatHtml(d.institution_name)}</td>
      <td><span class="blood-badge">${escapeChatHtml(d.blood_group)}</span></td>
      <td>${escapeChatHtml(d.blood_quantity)}</td>
      <td><span class="status ${statusClass(d.status)}">${escapeChatHtml(d.status)}</span></td>
    </tr>`
    )
    .join("");
}

async function loadRequests() {
  const rows = await api(`/api/requests?kind=${requestKind}`);
  const grid = document.getElementById("requestGrid");
  if (!rows.length) {
    grid.innerHTML = `<div class="empty-state">No ${requestKind} requests found.</div>`;
    return;
  }
  grid.innerHTML = rows
    .map((r) => {
      const actions =
        requestKind === "received" && r.status === "Pending"
          ? `<div class="request-actions">
              <button class="accept-btn" onclick="respondRequest(${Number(r.request_id)},'accept')">Accept</button>
              <button class="reject-btn" onclick="respondRequest(${Number(r.request_id)},'reject')">Reject</button>
            </div>`
          : "";
      const otherUserId = requestKind === "sent" ? r.donor_id : r.requester_id;
      const otherName = requestKind === "sent" ? r.donor_name : r.requester_name;
      return `<div class="request-card">
        <div class="request-header"><span class="blood-badge">${escapeChatHtml(r.blood_group)}</span><span class="status ${statusClass(r.status)}">${escapeChatHtml(r.status)}</span></div>
        <h3>${escapeChatHtml(r.patient_name)}</h3>
        <p>${escapeChatHtml(r.institution_name)}</p>
        <small>${requestKind === "sent" ? "Donor: " : "From: "}${escapeChatHtml(otherName)}</small>
        <button type="button" class="profile-inline-link" data-profile-id="${Number(otherUserId)}">View profile</button><br>
        <small>Required: ${escapeChatHtml(r.required_date)}</small>
        ${actions}
      </div>`;
    })
    .join("");
}

async function respondRequest(id, action) {
  try {
    await api(`/api/requests/${id}/respond`, {
      method: "POST",
      body: JSON.stringify({ action })
    });
    toast(action === "accept" ? "Request accepted" : "Request rejected");
    loadRequests();
    if (action === "accept") loadConversations();
  } catch (err) {
    toast(err.message);
  }
}

function escapeChatHtml(value) {
  return String(value ?? "").replace(/[&<>"']/g, (char) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
  })[char]);
}

function closePublicProfile() {
  const modal = document.getElementById("publicProfileModal");
  if (modal.hidden) return;
  modal.hidden = true;
  document.body.classList.remove("public-profile-open");
  if (publicProfileReturnFocus instanceof HTMLElement) publicProfileReturnFocus.focus();
  publicProfileReturnFocus = null;
}

async function openPublicProfile(userId) {
  const id = Number(userId);
  if (!Number.isSafeInteger(id) || id < 1) return;

  const modal = document.getElementById("publicProfileModal");
  const dialog = modal.querySelector(".public-profile-dialog");
  publicProfileReturnFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
  modal.hidden = false;
  document.body.classList.add("public-profile-open");
  document.getElementById("publicProfileName").textContent = "Loading profile…";
  document.getElementById("publicProfileBlood").textContent = "";
  document.getElementById("publicProfileAvailability").textContent = "";
  document.getElementById("publicProfileGrid").innerHTML = `<div class="empty-state">Loading member details…</div>`;
  dialog.focus();

  try {
    const profile = await api(`/api/users/${id}/profile`);
    document.getElementById("publicProfileName").textContent = profile.name || "BloodLink member";
    document.getElementById("publicProfileBlood").textContent = profile.blood_group || "Blood group not provided";
    const available = Number(profile.available_for_donation) === 1;
    const availability = document.getElementById("publicProfileAvailability");
    availability.textContent = available ? "Available for donation" : "Not available";
    availability.className = `public-profile-availability ${available ? "is-available" : "is-unavailable"}`;
    const photo = document.getElementById("publicProfilePhoto");
    photo.src = profileImageUrl({ ...profile, email: `member-${id}` }, 150);
    photo.onerror = () => { photo.onerror = null; photo.src = `https://i.pravatar.cc/150?u=member-${id}`; };

    const details = [
      ["District", profile.district],
      ["Institution", profile.current_school_college_university],
      ["Last blood donation", profile.last_blood_donation_date]
    ];
    document.getElementById("publicProfileGrid").innerHTML = details.map(([label, value]) =>
      `<div class="info-box"><label>${escapeChatHtml(label)}</label><strong>${escapeChatHtml(value || "Not provided")}</strong></div>`
    ).join("");
  } catch (err) {
    closePublicProfile();
    toast(err.message || "Could not load this profile");
  }
}

function chatClock(value) {
  if (!value) return "";
  const parsed = new Date(String(value).replace(" ", "T"));
  return Number.isNaN(parsed.getTime()) ? "" : parsed.toLocaleTimeString([], { hour: "numeric", minute: "2-digit" });
}

function closeChatPanel(message = "Choose an accepted request to start chatting.", locked = true) {
  activeChatRequestId = null;
  activeChatOtherName = "";
  activeChatOtherUserId = null;
  activeChatSignature = "";
  document.getElementById("chatHeader").innerHTML = `<div><strong>Select a conversation</strong><span>Chat opens after donor acceptance</span></div>`;
  document.getElementById("chatExpiry").hidden = true;
  document.getElementById("chatLocked").hidden = !locked;
  document.getElementById("chatInput").disabled = true;
  document.getElementById("sendMsgBtn").disabled = true;
  document.getElementById("chatBody").innerHTML = `<div class="chat-placeholder">${escapeChatHtml(message)}</div>`;
}

function updateChatHeader(expiry) {
  const date = expiry ? new Date(String(expiry).replace(" ", "T")) : null;
  const expiryLabel = date && !Number.isNaN(date.getTime())
    ? date.toLocaleString([], { month: "short", day: "numeric", hour: "numeric", minute: "2-digit" })
    : escapeChatHtml(expiry || "");
  document.getElementById("chatHeader").innerHTML = `
    <div class="conversation-avatar">${escapeChatHtml(initials(activeChatOtherName))}</div>
    <div class="chat-profile-info"><strong>${escapeChatHtml(activeChatOtherName)}</strong><span>Accepted blood request · chat active</span></div>
    <button type="button" class="chat-view-profile" data-profile-id="${Number(activeChatOtherUserId)}"><i class="fa-regular fa-user" aria-hidden="true"></i><span>View profile</span></button>`;
  const expiryBar = document.getElementById("chatExpiry");
  expiryBar.hidden = false;
  document.getElementById("chatExpiryTime").textContent = expiryLabel;
  document.getElementById("chatLocked").hidden = true;
  document.getElementById("chatInput").disabled = false;
  document.getElementById("sendMsgBtn").disabled = false;
}

function messageSignature(messages) {
  return JSON.stringify(messages.map((m) => [m.message_id, m.delivered_at, m.seen_at, m.deleted_globally_at]));
}

function renderChatMessages(messages, me, stickToBottom) {
  const body = document.getElementById("chatBody");
  if (!messages.length) {
    body.innerHTML = `<div class="chat-placeholder">No messages yet. Say hello to coordinate the blood request.</div>`;
    return;
  }
  body.innerHTML = messages.map((m) => {
    const mine = Number(m.sender_id) === Number(me);
    const deleted = Boolean(m.deleted_globally_at);
    const state = m.seen_at ? "Seen" : (m.delivered_at ? "Delivered" : "Sent");
    const tick = state === "Sent" ? "fa-check" : "fa-check-double";
    const status = mine && !deleted
      ? `<span class="message-status ${state.toLowerCase()}"><i class="fa-solid ${tick}" aria-hidden="true"></i>${state}</span>`
      : "";
    const menu = `<div class="message-actions">
      <button class="message-menu-trigger" type="button" data-message-toggle="${Number(m.message_id)}" aria-label="Message options" aria-expanded="false">•••</button>
      <div class="message-menu" role="menu" hidden>
        <button type="button" role="menuitem" data-delete-message="${Number(m.message_id)}" data-delete-scope="me">Delete for me</button>
        ${mine && !deleted ? `<button type="button" role="menuitem" data-delete-message="${Number(m.message_id)}" data-delete-scope="everyone">Delete for everyone</button>` : ""}
      </div>
    </div>`;
    const text = deleted
      ? `<em class="message-deleted">This message was deleted</em>`
      : `<span class="message-text">${escapeChatHtml(m.message_text).replace(/\n/g, "<br>")}</span>`;
    return `<div class="message-row ${mine ? "sent" : "received"}" data-message-id="${Number(m.message_id)}">
      <div class="message-bubble ${deleted ? "is-deleted" : ""}">${text}<span class="message-time">${escapeChatHtml(chatClock(m.sent_at))}</span>${menu}</div>
      <div class="message-meta">${status}</div>
    </div>`;
  }).join("");
  if (stickToBottom) body.scrollTop = body.scrollHeight;
}

async function loadConversations() {
  if (conversationsRefreshInProgress) return;
  conversationsRefreshInProgress = true;
  try {
    const rows = await api("/api/messages/conversations");
    const list = document.getElementById("conversationList");
    const messageBadge = document.getElementById("msgBadge");
    const unreadTotal = rows.reduce((sum, row) => sum + Number(row.unread_count || 0), 0);
    messageBadge.textContent = unreadTotal;
    messageBadge.style.display = unreadTotal > 0 ? "inline-flex" : "none";
    if (!rows.length) {
      list.innerHTML = `<div class="empty-state" style="border:none;border-radius:0">No active accepted chats. Chat opens after the donor accepts a request.</div>`;
      if (activeChatRequestId !== null) closeChatPanel("This chat has ended or reached its required blood time. Its history has expired.", false);
      return;
    }
    if (activeChatRequestId !== null && !rows.some((row) => Number(row.request_id) === Number(activeChatRequestId))) {
      closeChatPanel("This chat has ended or reached its required blood time. Its history has expired.", false);
    }
    list.innerHTML = rows.map((c) => {
      const selected = Number(activeChatRequestId) === Number(c.request_id);
      const preview = c.last_message || "No messages yet";
      const unread = Number(c.unread_count) > 0 ? `<b class="conversation-unread">${Number(c.unread_count)}</b>` : "";
      return `<button type="button" class="conversation ${selected ? "active" : ""}" data-chat-request="${Number(c.request_id)}" data-other-user-id="${Number(c.other_user_id)}" data-other-name="${escapeChatHtml(c.other_name)}">
        <span class="conversation-avatar">${escapeChatHtml(c.initials)}</span>
        <span class="conversation-details"><strong>${escapeChatHtml(c.other_name)}</strong><span class="conversation-preview">${escapeChatHtml(preview)}</span></span>
        <span class="conversation-last">${escapeChatHtml(chatClock(c.last_at))}${unread}</span>
      </button>`;
    }).join("");
  } finally {
    conversationsRefreshInProgress = false;
  }
}

async function refreshActiveChat(stickToBottom = false) {
  if (activeChatRequestId === null || chatRefreshInProgress) return;
  chatRefreshInProgress = true;
  const requestId = Number(activeChatRequestId);
  try {
    const data = await api(`/api/messages/${requestId}`);
    if (Number(activeChatRequestId) !== requestId) return;
    updateChatHeader(data.request.chat_expires_at);
    const signature = messageSignature(data.messages);
    if (signature !== activeChatSignature) {
      const body = document.getElementById("chatBody");
      const nearBottom = body.scrollHeight - body.scrollTop - body.clientHeight < 90;
      renderChatMessages(data.messages, data.me, stickToBottom || nearBottom);
      activeChatSignature = signature;
    }
    const unseenIncoming = data.messages.some((m) => Number(m.receiver_id) === Number(data.me) && !m.seen_at && !m.deleted_globally_at);
    if (unseenIncoming && document.visibilityState === "visible") {
      await api(`/api/messages/${requestId}/seen`, { method: "POST", body: JSON.stringify({}) });
    }
  } catch (err) {
    if (/chat has ended|history has expired/i.test(err.message || "")) {
      closeChatPanel("This chat has ended or reached its required blood time. Its history has expired.", false);
      await loadConversations();
    } else if (document.visibilityState === "visible") {
      toast(err.message);
    }
  } finally {
    chatRefreshInProgress = false;
  }
}

async function openChat(requestId, otherName, otherUserId) {
  requestId = Number(requestId);
  if (!Number.isSafeInteger(requestId) || requestId < 1) return;
  if (Number(activeChatRequestId) !== requestId) {
    activeChatRequestId = requestId;
    activeChatSignature = "";
    document.getElementById("chatExpiry").hidden = true;
    document.getElementById("chatInput").disabled = true;
    document.getElementById("sendMsgBtn").disabled = true;
    document.getElementById("chatBody").innerHTML = `<div class="chat-placeholder">Loading conversation…</div>`;
  }
  activeChatOtherName = otherName || "BloodLink member";
  activeChatOtherUserId = Number(otherUserId) || null;
  document.getElementById("chatHeader").innerHTML = `<div class="conversation-avatar">${escapeChatHtml(initials(activeChatOtherName))}</div><div class="chat-profile-info"><strong>${escapeChatHtml(activeChatOtherName)}</strong><span>Loading secure conversation…</span></div>${activeChatOtherUserId ? `<button type="button" class="chat-view-profile" data-profile-id="${activeChatOtherUserId}"><i class="fa-regular fa-user" aria-hidden="true"></i><span>View profile</span></button>` : ""}`;
  document.getElementById("chatLocked").hidden = true;
  await refreshActiveChat(true);
  await loadConversations();
}

async function sendChatMessage() {
  const input = document.getElementById("chatInput");
  const button = document.getElementById("sendMsgBtn");
  const text = input.value.trim();
  if (!text || activeChatRequestId === null || button.disabled || chatSending) return;
  chatSending = true;
  button.disabled = true;
  try {
    await api(`/api/messages/${activeChatRequestId}`, {
      method: "POST",
      body: JSON.stringify({ message_text: text })
    });
    input.value = "";
    activeChatSignature = "";
    await refreshActiveChat(true);
    await loadConversations();
    input.focus();
  } catch (err) {
    toast(err.message);
  } finally {
    chatSending = false;
    button.disabled = activeChatRequestId === null;
  }
}

document.querySelectorAll(".menu-item[data-page]").forEach((btn) => {
  btn.addEventListener("click", () => showPage(btn.dataset.page, btn));
});
document.querySelectorAll("[data-goto]").forEach((el) => {
  el.addEventListener("click", () => showPage(el.dataset.goto));
});
document.querySelectorAll("[data-dashboard-group]").forEach((button) => {
  button.addEventListener("click", () => {
    dashboardBloodGroup = button.dataset.dashboardGroup;
    document.querySelectorAll("[data-dashboard-group]").forEach((item) => {
      item.setAttribute("aria-pressed", String(item === button));
    });
  });
});
document.getElementById("dashboardFindBloodBtn").addEventListener("click", () => {
  if (dashboardBloodGroup) document.getElementById("searchBloodGroup").value = dashboardBloodGroup;
  showPage("searchBlood");
});
document.querySelectorAll("[data-request-filter]").forEach((button) => {
  button.addEventListener("click", () => {
    dashboardRequestFilter = button.dataset.requestFilter;
    document.querySelectorAll("[data-request-filter]").forEach((item) => {
      item.setAttribute("aria-selected", String(item === button));
    });
    renderDashboardRequests();
  });
});
document.getElementById("dashboardRequestSearch").addEventListener("input", (event) => {
  dashboardRequestQuery = event.target.value.trim();
  document.getElementById("headerSearch").value = event.target.value;
  renderDashboardRequests();
});
document.getElementById("headerSearch").addEventListener("input", (event) => {
  dashboardRequestQuery = event.target.value.trim();
  document.getElementById("dashboardRequestSearch").value = event.target.value;
  if (document.getElementById("dashboard").classList.contains("active-page")) renderDashboardRequests();
});
document.getElementById("headerSearch").addEventListener("keydown", (event) => {
  if (event.key !== "Enter") return;
  event.preventDefault();
  showPage("dashboard");
  document.getElementById("dashboardRequestSearch").value = event.currentTarget.value;
  document.querySelector(".dashboard-recent-section").scrollIntoView({ behavior: "smooth", block: "start" });
});
document.addEventListener("keydown", (event) => {
  const target = event.target;
  const editing = target instanceof HTMLElement && (target.matches("input, textarea, select") || target.isContentEditable);
  if (event.key === "/" && !editing && !event.ctrlKey && !event.metaKey && !event.altKey) {
    event.preventDefault();
    document.getElementById("headerSearch").focus();
  }
  if (event.key === "Escape") {
    document.querySelector(".sidebar").classList.remove("open");
    document.getElementById("mobileMenu").setAttribute("aria-expanded", "false");
  }
});
document.getElementById("themeToggle").addEventListener("click", () => {
  const nextTheme = document.body.dataset.theme === "dark" ? "light" : "dark";
  applyTheme(nextTheme, true);
});
document.getElementById("dashboardAvailabilityToggle").addEventListener("click", async (event) => {
  const button = event.currentTarget;
  const available = button.getAttribute("aria-checked") !== "true";
  button.disabled = true;
  try {
    await api("/api/profile", {
      method: "PUT",
      body: JSON.stringify({ available_for_donation: available })
    });
    button.setAttribute("aria-checked", String(available));
    document.getElementById("statStatus").textContent = available ? "Available" : "Unavailable";
    document.getElementById("dashboardStatusNote").textContent = available
      ? "Open to donate"
      : "Hidden from donor searches";
    if (me) me.available_for_donation = available ? 1 : 0;
    toast(available ? "You are now visible to donor searches" : "You are now hidden from donor searches");
  } catch (err) {
    toast(err.message);
  } finally {
    button.disabled = false;
  }
});
document.getElementById("mobileMenu").addEventListener("click", () => {
  const sidebar = document.querySelector(".sidebar");
  sidebar.classList.toggle("open");
  document.getElementById("mobileMenu").setAttribute("aria-expanded", String(sidebar.classList.contains("open")));
});
document.getElementById("sidebarScrim").addEventListener("click", () => {
  document.querySelector(".sidebar").classList.remove("open");
  document.getElementById("mobileMenu").setAttribute("aria-expanded", "false");
});
document.getElementById("logoutBtnSidebar").addEventListener("click", doLogout);

document.getElementById("searchDonorBtn").addEventListener("click", async () => {
  const blood_group = document.getElementById("searchBloodGroup").value;
  if (!blood_group) {
    document.getElementById("searchResults").innerHTML =
      '<div class="result-card"><strong>Please select a blood group.</strong></div>';
    return;
  }
  const params = new URLSearchParams();
  params.set("blood_group", blood_group);
  params.set("country", document.getElementById("searchCountry").value);
  params.set("district", document.getElementById("searchDistrict").value);
  const selectedStation = document.getElementById("searchPS").value;
  const policeStation = selectedStation === "__manual__"
    ? document.getElementById("searchPSManual").value.trim()
    : selectedStation;
  params.set("police_station", policeStation);
  // Encode '+' explicitly so A+ is not treated as a space
  const qs = params.toString().replace(/blood_group=A\+/g, "blood_group=A%2B")
    .replace(/blood_group=B\+/g, "blood_group=B%2B")
    .replace(/blood_group=AB\+/g, "blood_group=AB%2B")
    .replace(/blood_group=O\+/g, "blood_group=O%2B");
  const donors = await api(`/api/donors/search?${qs}`);
  renderDonorResults("searchResults", donors, "searchPatient");
});

document.getElementById("searchInstBtn").addEventListener("click", async () => {
  const blood_group = document.getElementById("instBloodGroup").value;
  const institution_name = document.getElementById("instSearchName").value;
  if (!blood_group) {
    toast("Select a blood group");
    return;
  }
  const params = new URLSearchParams();
  params.set("blood_group", blood_group);
  params.set("institution_name", institution_name);
  const qs = params.toString().replace(/blood_group=A\+/g, "blood_group=A%2B")
    .replace(/blood_group=B\+/g, "blood_group=B%2B")
    .replace(/blood_group=AB\+/g, "blood_group=AB%2B")
    .replace(/blood_group=O\+/g, "blood_group=O%2B");
  const donors = await api(`/api/donors/search?${qs}`);
  renderDonorResults("instResults", donors, "instPatient");
});

configureStationPicker("patientPS", "patientPSManual", "police_station", true);
configureStationPicker("searchPS", "searchPSManual");
document.getElementById("patientInstitution").addEventListener("change", () => syncPatientInstitutionPicker(true));

document.getElementById("patientDistrict").addEventListener("change", () => {
  const district = document.getElementById("patientDistrict").value;
  fillPoliceStations(district, "patientPS", "patientPSManual");
});

document.getElementById("searchDistrict").addEventListener("change", () => {
  fillPoliceStations(document.getElementById("searchDistrict").value, "searchPS", "searchPSManual", true);
});

document.getElementById("searchPatient").addEventListener("change", () => {
  const id = document.getElementById("searchPatient").value;
  if (!id) {
    document.getElementById("searchBloodGroup").value = "";
    document.getElementById("searchCountry").value = "";
    document.getElementById("searchDistrict").value = "";
    fillPoliceStations("", "searchPS", "searchPSManual", true);
    return;
  }
  const patient = patients.find((p) => String(p.patient_id) === String(id));
  if (patient) applyPatientToSearch(patient);
});

function setHospitalCoords(lat, lng, zoom = 16) {
  const latEl = document.getElementById("hospitalMapLat");
  const lngEl = document.getElementById("hospitalMapLng");
  latEl.value = Number(lat).toFixed(7);
  lngEl.value = Number(lng).toFixed(7);
  const pos = [Number(lat), Number(lng)];
  if (hospitalMap) {
    hospitalMap.setView(pos, zoom);
    if (hospitalMarker) hospitalMarker.setLatLng(pos);
    else hospitalMarker = L.marker(pos).addTo(hospitalMap);
  }
  const mapsUrl = `https://www.google.com/maps?q=${lat},${lng}`;
  document.getElementById("openGoogleMapsBtn").href = mapsUrl;
  document.getElementById("hospitalGoogleEmbed").src =
    `https://maps.google.com/maps?q=${lat},${lng}&z=${zoom}&output=embed`;
}

function clearHospitalLocationPin() {
  document.getElementById("hospitalMapLat").value = "";
  document.getElementById("hospitalMapLng").value = "";
  document.getElementById("hospitalMapSearch").value = "";
  document.getElementById("hospitalGoogleEmbed").removeAttribute("src");
  document.getElementById("openGoogleMapsBtn").href = "#";
  if (hospitalMap) {
    if (hospitalMarker) hospitalMap.removeLayer(hospitalMarker);
    hospitalMarker = null;
    hospitalMap.setView([23.8103, 90.4125], 12);
  }
}

function initHospitalMap() {
  const el = document.getElementById("hospitalPickerMap");
  if (!el || typeof L === "undefined") return;
  if (!hospitalMap) {
    hospitalMap = L.map(el).setView([23.8103, 90.4125], 12);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      attribution: "&copy; OpenStreetMap"
    }).addTo(hospitalMap);
    hospitalMap.on("click", (e) => setHospitalCoords(e.latlng.lat, e.latlng.lng));
  }
  setTimeout(() => hospitalMap.invalidateSize(), 200);
}

async function editPatient(patientId) {
  const patient = patients.find(row => Number(row.patient_id) === Number(patientId));
  if (!patient) return;
  const form = document.getElementById("patientForm");
  const field = name => form.elements.namedItem(name);
  editingPatientId = Number(patient.patient_id);
  field("patient_name").value = patient.patient_name || "";
  field("blood_group").value = patient.blood_group || "";
  field("required_bags").value = patient.required_bags || 1;
  field("country").value = patient.country || "Bangladesh";
  field("district").value = patient.district || "";
  field("description").value = patient.description || "";
  const dateParts = String(patient.required_date || "").split(/[ T]/);
  field("required_date").value = dateParts[0] || "";
  field("required_time").value = (dateParts[1] || "").slice(0, 5);

  const institutionSelect = document.getElementById("patientInstitution");
  const manualInstitution = document.getElementById("patientInstitutionManual");
  if (patient.institution_id) {
    institutionSelect.value = String(patient.institution_id);
    manualInstitution.value = "";
  } else {
    institutionSelect.value = "__manual__";
    manualInstitution.value = patient.manual_institution_name || patient.institution_name || "";
  }
  syncPatientInstitutionPicker();

  await fillPoliceStations(patient.district || "", "patientPS", "patientPSManual", false, patient.police_station || "");
  clearHospitalLocationPin();
  if (patient.hospital_map_lat && patient.hospital_map_lng) {
    setHospitalCoords(patient.hospital_map_lat, patient.hospital_map_lng, 16);
  }
  document.getElementById("patientSubmitBtn").innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Update Patient';
  document.getElementById("cancelPatientEdit").hidden = false;
  document.getElementById("patientForm").scrollIntoView({ behavior: "smooth", block: "start" });
}

function resetPatientForm() {
  editingPatientId = null;
  const form = document.getElementById("patientForm");
  form.reset();
  document.getElementById("patientCountry").value = "Bangladesh";
  syncPatientInstitutionPicker();
  fillPoliceStations("", "patientPS", "patientPSManual");
  clearHospitalLocationPin();
  document.getElementById("patientSubmitBtn").innerHTML = '<i class="fa-solid fa-plus"></i> Add Patient';
  document.getElementById("cancelPatientEdit").hidden = true;
}

document.getElementById("cancelPatientEdit").addEventListener("click", resetPatientForm);

document.getElementById("hospitalMapSearchBtn").addEventListener("click", async () => {
  const q = document.getElementById("hospitalMapSearch").value.trim();
  if (!q) {
    toast("Enter a hospital or address to search");
    return;
  }
  try {
    const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(q + ", Bangladesh")}`;
    const res = await fetch(url, { headers: { Accept: "application/json" } });
    const rows = await res.json();
    if (!rows.length) {
      toast("Location not found");
      return;
    }
    setHospitalCoords(rows[0].lat, rows[0].lon, 17);
    toast("Hospital location set");
  } catch (err) {
    toast("Map search failed");
  }
});

document.getElementById("hospitalMyLocationBtn").addEventListener("click", () => {
  if (!navigator.geolocation) {
    toast("Location is not supported in this browser");
    return;
  }
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      setHospitalCoords(pos.coords.latitude, pos.coords.longitude, 17);
      toast("Current location pinned");
    },
    () => toast("Could not get current location")
  );
});

document.getElementById("patientForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    await api(editingPatientId ? `/api/patients/${editingPatientId}` : "/api/patients", {
      method: editingPatientId ? "PUT" : "POST",
      body: JSON.stringify(Object.fromEntries(fd.entries()))
    });
    toast(editingPatientId ? "Patient updated successfully" : "Patient added successfully");
    resetPatientForm();
    await loadLookups();
  } catch (err) {
    toast(err.message);
  }
});

document.querySelectorAll(".tab").forEach((tab) => {
  tab.addEventListener("click", () => {
    document.querySelectorAll(".tab").forEach((t) => t.classList.remove("active"));
    tab.classList.add("active");
    requestKind = tab.dataset.kind;
    loadRequests();
  });
});

document.getElementById("activateEmergency").addEventListener("click", async () => {
  const zone = document.getElementById("emergencyZone").value;
  if (!zone) {
    toast("Select a Badhan zone");
    return;
  }
  try {
    const data = await api("/api/emergency/activate", {
      method: "POST",
      body: JSON.stringify({ zone })
    });
    const box = document.getElementById("emergencyResults");
    box.innerHTML = `
      <div class="section-title"><h2>Badhon Members</h2></div>
      ${
        data.badhon_members.length
          ? data.badhon_members
              .map(
                (m) => `<div class="result-card"><div class="result-left"><div class="result-blood"><i class="fa-solid fa-user-nurse"></i></div>
                <div><strong>${escapeChatHtml(m.member_name)}</strong><p>${escapeChatHtml(m.designation)}</p><small>${escapeChatHtml(m.unit_zone || "")} · ${escapeChatHtml(m.phone_number || "Phone not listed")}</small></div></div></div>`
              )
              .join("")
          : '<div class="empty-state">No Badhon members for this zone. Add members in the database first.</div>'
      }`;
    toast("Emergency search activated");
  } catch (err) {
    toast(err.message);
  }
});

document.getElementById("sendMsgBtn").addEventListener("click", sendChatMessage);
document.getElementById("conversationList").addEventListener("click", (event) => {
  const conversation = event.target.closest("[data-chat-request]");
  if (conversation) openChat(conversation.dataset.chatRequest, conversation.dataset.otherName, conversation.dataset.otherUserId);
});
document.addEventListener("click", (event) => {
  const profileLink = event.target.closest("[data-profile-id]");
  if (profileLink) {
    event.preventDefault();
    event.stopPropagation();
    openPublicProfile(profileLink.dataset.profileId);
    return;
  }
  if (event.target.closest("[data-close-public-profile]")) {
    closePublicProfile();
    return;
  }
  if (event.target.id === "publicProfileModal") closePublicProfile();
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") closePublicProfile();
});
document.getElementById("chatBody").addEventListener("click", async (event) => {
  const toggle = event.target.closest("[data-message-toggle]");
  if (toggle) {
    const menu = toggle.parentElement.querySelector(".message-menu");
    const opening = menu.hidden;
    document.querySelectorAll(".message-menu").forEach((item) => { item.hidden = true; });
    document.querySelectorAll("[data-message-toggle]").forEach((item) => item.setAttribute("aria-expanded", "false"));
    menu.hidden = !opening;
    toggle.setAttribute("aria-expanded", String(opening));
    return;
  }

  const remove = event.target.closest("[data-delete-message]");
  if (!remove || activeChatRequestId === null) return;
  const scope = remove.dataset.deleteScope;
  if (scope === "everyone" && !confirm("Delete this message for everyone?")) return;
  remove.disabled = true;
  try {
    await api(`/api/messages/${activeChatRequestId}`, {
      method: "DELETE",
      body: JSON.stringify({ message_id: Number(remove.dataset.deleteMessage), scope })
    });
    activeChatSignature = "";
    await refreshActiveChat(true);
    await loadConversations();
  } catch (err) {
    toast(err.message);
  }
});
document.addEventListener("click", (event) => {
  if (event.target.closest(".message-actions")) return;
  document.querySelectorAll(".message-menu").forEach((menu) => { menu.hidden = true; });
  document.querySelectorAll("[data-message-toggle]").forEach((button) => button.setAttribute("aria-expanded", "false"));
});
document.getElementById("chatInput").addEventListener("keydown", (e) => {
  if (e.key === "Enter") {
    e.preventDefault();
    sendChatMessage();
  }
});
window.setInterval(() => {
  const messagesPage = document.getElementById("messages");
  if (!messagesPage.classList.contains("active-page") || document.visibilityState !== "visible") return;
  loadConversations().catch(() => {});
  if (activeChatRequestId !== null) refreshActiveChat(false);
}, 3500);

async function loadNotifications() {
  const data = await api("/api/notifications");
  updateNotifBadges(data.unread);
  const list = document.getElementById("notifList");
  if (!data.notifications.length) {
    list.innerHTML = `<div class="empty-state">No notifications yet.</div>`;
    return;
  }
  list.innerHTML = data.notifications
    .map(
      (n) => `<div class="result-card" style="${n.is_read ? "" : "border-color:#e63946"}">
      <div class="result-left">
        <div class="result-blood"><i class="fa-solid fa-bell"></i></div>
        <div>
          <strong>${escapeChatHtml(n.notification_type)}</strong>
          <p>${escapeChatHtml(n.notification_message)}</p>
          <small>${escapeChatHtml(n.created_at)} · ${n.is_read ? "Read" : "Unread"}</small>
        </div>
      </div>
      ${
        n.is_read
          ? ""
          : `<button class="primary-btn" onclick="markNotifRead(${Number(n.notification_id)})">Mark Read</button>`
      }
    </div>`
    )
    .join("");
}

async function markNotifRead(id) {
  await api(`/api/notifications/${id}/read`, { method: "POST" });
  loadNotifications();
  loadDashboard();
}

document.getElementById("markAllReadBtn").addEventListener("click", async () => {
  await api("/api/notifications/read-all", { method: "POST" });
  toast("All notifications marked as read");
  loadNotifications();
  loadDashboard();
});

document.getElementById("headerNotifBtn").addEventListener("click", () => showPage("notifications"));

document.getElementById("uploadProfilePhotoBtn").addEventListener("click", () => {
  document.getElementById("profilePhotoInput").click();
});

document.getElementById("profilePhotoInput").addEventListener("change", async (e) => {
  const input = e.target;
  const file = input.files?.[0];
  if (!file) return;
  const allowedTypes = ["image/jpeg", "image/png", "image/webp"];
  if (!allowedTypes.includes(file.type)) {
    toast("Choose a JPEG, PNG, or WebP image");
    input.value = "";
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    toast("Image must be 5 MB or smaller");
    input.value = "";
    return;
  }

  const button = document.getElementById("uploadProfilePhotoBtn");
  button.disabled = true;
  try {
    const formData = new FormData();
    formData.append("profile_picture", file);
    await api("/api/profile/photo", { method: "POST", body: formData });
    await loadMe();
    await loadProfile();
    toast("Profile photo updated");
  } catch (err) {
    toast(err.message);
  } finally {
    button.disabled = false;
    input.value = "";
  }
});

document.getElementById("editProfileBtn").addEventListener("click", async () => {
  const p = await api("/api/profile");
  const form = document.getElementById("profileForm");
  Object.keys(p).forEach((k) => {
    if (form.elements[k] !== undefined) form.elements[k].value = p[k] ?? "";
  });
  form.elements.available_for_donation.value = p.available_for_donation ? "1" : "0";
  document.getElementById("profileModal").classList.add("open");
});

document.getElementById("profileForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const payload = Object.fromEntries(fd.entries());
  payload.available_for_donation = payload.available_for_donation === "1";
  try {
    await api("/api/profile", { method: "PUT", body: JSON.stringify(payload) });
    document.getElementById("profileModal").classList.remove("open");
    toast("Profile updated");
    await loadMe();
    loadProfile();
  } catch (err) {
    toast(err.message);
  }
});

document.getElementById("changePasswordBtn").addEventListener("click", () => {
  document.getElementById("passwordModal").classList.add("open");
});
document.getElementById("passwordForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    await api("/api/account/password", {
      method: "POST",
      body: JSON.stringify(Object.fromEntries(fd.entries()))
    });
    document.getElementById("passwordModal").classList.remove("open");
    e.target.reset();
    toast("Password updated");
  } catch (err) {
    toast(err.message);
  }
});

document.getElementById("deleteAccountBtn").addEventListener("click", async () => {
  if (!confirm("Delete your account permanently?")) return;
  try {
    await api("/api/account", { method: "DELETE" });
    window.location.href = appBase() + "/login.php";
  } catch (err) {
    toast(err.message);
  }
});

document.querySelectorAll("[data-close]").forEach((btn) => {
  btn.addEventListener("click", () => {
    document.querySelector(btn.dataset.close).classList.remove("open");
  });
});

(async function init() {
  try {
    loadSavedTheme();
    await loadMe();
    await loadDashboard();
    await loadLookups();
  } catch (err) {
    console.error(err);
  }
})();
