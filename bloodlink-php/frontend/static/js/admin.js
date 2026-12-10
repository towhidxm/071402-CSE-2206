const adminText = {
  en: {
    adminPanel: "Admin panel", overview: "Overview", accounts: "Accounts", institutions: "Institutions",
    requests: "Blood requests", donations: "Donations", auditLog: "Audit log", systemHealth: "System health",
    dashboardSubtitle: "Platform operations and account activity", platformOverview: "Platform overview",
    databaseMetrics: "Live counts from BloodLink records.", refresh: "Refresh", requestStatus: "Request status",
    donationStatus: "Donation verification", recentAdminActivity: "Recent admin activity", viewAuditLog: "View audit log",
    when: "When", administrator: "Administrator", action: "Action", target: "Target", reason: "Reason",
    userManagement: "User management", accountManagementHelp: "Suspend or reactivate accounts. History and linked records are retained.",
    search: "Search", role: "Role", allRoles: "All roles", status: "Status", allStatuses: "All statuses",
    institutionStatusUnavailable: "The current schema has no institution approval or review status.",
    requestMonitoringHelp: "Monitoring only. Request lifecycle actions remain with request participants.",
    bloodGroup: "Blood group", filter: "Filter", donationMonitoringHelp: "Donation approval remains with the linked institution.",
    auditHelp: "Successful administrator access and account actions recorded after this migration.",
    healthHelp: "Checks are read-only and return no infrastructure secrets.", loading: "Loading…", logout: "Log out",
    totalAccounts: "Registered accounts", activeAccounts: "Active accounts", suspendedAccounts: "Suspended accounts",
    donorProfiles: "Donor profiles", registeredInstitutions: "Institutions registered", institutionReview: "Institution reviews",
    totalRequests: "Blood requests", pendingDonations: "Pending verification", verifiedDonations: "Verified donations",
    requests: "Blood requests", statusUnavailable: "Not tracked", database: "Database", environment: "Environment",
    errorLog: "Application errors", backgroundJobs: "Background jobs", connected: "Connected", unavailable: "Unavailable",
    notExposed: "Not exposed", noneConfigured: "None configured", noRecords: "No records found.", failedLoad: "Could not load this section.",
    page: "Page", of: "of", previous: "Previous", next: "Next", profile: "Profile", registered: "Registered",
    accountStatus: "Account status", location: "Location", institution: "Institution", institutionId: "Institution ID",
    registration: "Registration number", account: "Account", requestId: "Request ID", patient: "Patient ID", requester: "Requester",
    requiredDate: "Required date", created: "Created", linkedDonation: "Linked donation", donationId: "Donation ID",
    donor: "Donor", quantity: "Quantity (ml)", verifiedAt: "Verified at", noReview: "No review status",
    suspend: "Suspend", reactivate: "Reactivate", protectedAdmin: "Protected admin", suspensionPrompt: "Enter a reason for suspension:",
    confirmSuspend: "Suspend this account? Its records and existing requests will be retained.",
    confirmReactivate: "Reactivate this account?", accountUpdated: "Account status updated.", canceled: "Action cancelled.",
    adminAccountAction: "Administrator accounts can only be changed with the local CLI tool.",
    activityEmpty: "No administrator activity recorded yet.", retry: "Retry", logoutError: "Could not log out. Please try again.",
    dateFrom: "From", dateTo: "To", pending: "Pending", accepted: "Accepted", completed: "Completed",
    cancelled: "Cancelled", expired: "Expired", rejected: "Rejected", scheduled: "Scheduled",
    verified: "Verified", pending_verification: "Pending verification", completed_records: "Completed records",
    development: "Development", production: "Production", other: "Other"
  },
  bn: {
    adminPanel: "অ্যাডমিন প্যানেল", overview: "সারসংক্ষেপ", accounts: "অ্যাকাউন্ট", institutions: "প্রতিষ্ঠান",
    requests: "রক্তের অনুরোধ", donations: "রক্তদান", auditLog: "অডিট লগ", systemHealth: "সিস্টেমের অবস্থা",
    dashboardSubtitle: "প্ল্যাটফর্ম পরিচালনা ও অ্যাকাউন্ট কার্যক্রম", platformOverview: "প্ল্যাটফর্ম সারসংক্ষেপ",
    databaseMetrics: "BloodLink-এর প্রকৃত রেকর্ড থেকে হালনাগাদ হিসাব।", refresh: "রিফ্রেশ", requestStatus: "অনুরোধের অবস্থা",
    donationStatus: "রক্তদান যাচাই", recentAdminActivity: "সাম্প্রতিক অ্যাডমিন কার্যক্রম", viewAuditLog: "অডিট লগ দেখুন",
    when: "সময়", administrator: "অ্যাডমিন", action: "কাজ", target: "লক্ষ্য", reason: "কারণ",
    userManagement: "ব্যবহারকারী ব্যবস্থাপনা", accountManagementHelp: "অ্যাকাউন্ট স্থগিত বা পুনরায় চালু করুন। ইতিহাস ও সংশ্লিষ্ট রেকর্ড থাকবে।",
    search: "খুঁজুন", role: "ধরন", allRoles: "সব ধরন", status: "অবস্থা", allStatuses: "সব অবস্থা",
    institutionStatusUnavailable: "বর্তমান ডাটাবেসে প্রতিষ্ঠানের অনুমোদন বা পর্যালোচনার অবস্থা নেই।",
    requestMonitoringHelp: "শুধু পর্যবেক্ষণ। অনুরোধের অবস্থা সংশ্লিষ্ট ব্যবহারকারীরাই পরিবর্তন করবেন।",
    bloodGroup: "রক্তের গ্রুপ", filter: "ফিল্টার", donationMonitoringHelp: "সংশ্লিষ্ট প্রতিষ্ঠান রক্তদান অনুমোদন করে।",
    auditHelp: "এই মাইগ্রেশনের পরের সফল অ্যাডমিন ও অ্যাকাউন্ট কার্যক্রম এখানে থাকবে।",
    healthHelp: "শুধু যাচাই করা হয়; সার্ভারের গোপন তথ্য দেখানো হয় না।", loading: "লোড হচ্ছে…", logout: "লগ আউট",
    totalAccounts: "নিবন্ধিত অ্যাকাউন্ট", activeAccounts: "সক্রিয় অ্যাকাউন্ট", suspendedAccounts: "স্থগিত অ্যাকাউন্ট",
    donorProfiles: "রক্তদাতা প্রোফাইল", registeredInstitutions: "নিবন্ধিত প্রতিষ্ঠান", institutionReview: "প্রতিষ্ঠান পর্যালোচনা",
    totalRequests: "রক্তের অনুরোধ", pendingDonations: "যাচাই অপেক্ষমাণ", verifiedDonations: "যাচাইকৃত রক্তদান",
    statusUnavailable: "তথ্য নেই", database: "ডাটাবেস", environment: "পরিবেশ", errorLog: "অ্যাপ ত্রুটি",
    backgroundJobs: "ব্যাকগ্রাউন্ড কাজ", connected: "সংযুক্ত", unavailable: "অনুপলব্ধ", notExposed: "দেখানো হয় না",
    noneConfigured: "কনফিগার করা নেই", noRecords: "কোনো রেকর্ড পাওয়া যায়নি।", failedLoad: "এই অংশটি লোড করা যায়নি।",
    page: "পৃষ্ঠা", of: "/", previous: "আগে", next: "পরের", profile: "প্রোফাইল", registered: "নিবন্ধিত",
    accountStatus: "অ্যাকাউন্ট অবস্থা", location: "অবস্থান", institution: "প্রতিষ্ঠান", institutionId: "প্রতিষ্ঠান আইডি",
    registration: "নিবন্ধন নম্বর", account: "অ্যাকাউন্ট", requestId: "অনুরোধ আইডি", patient: "রোগী আইডি", requester: "অনুরোধকারী",
    requiredDate: "প্রয়োজনীয় তারিখ", created: "তৈরি", linkedDonation: "সংশ্লিষ্ট রক্তদান", donationId: "রক্তদান আইডি",
    donor: "রক্তদাতা", quantity: "পরিমাণ (মি.লি.)", verifiedAt: "যাচাইয়ের সময়", noReview: "পর্যালোচনার অবস্থা নেই",
    suspend: "স্থগিত করুন", reactivate: "পুনরায় চালু করুন", protectedAdmin: "সুরক্ষিত অ্যাডমিন", suspensionPrompt: "স্থগিত করার কারণ লিখুন:",
    confirmSuspend: "এই অ্যাকাউন্ট স্থগিত করবেন? রেকর্ড ও চলমান অনুরোধ সংরক্ষিত থাকবে.", confirmReactivate: "এই অ্যাকাউন্ট পুনরায় চালু করবেন?",
    accountUpdated: "অ্যাকাউন্টের অবস্থা আপডেট হয়েছে।", canceled: "কাজটি বাতিল হয়েছে।",
    adminAccountAction: "অ্যাডমিন অ্যাকাউন্ট শুধু স্থানীয় CLI টুল দিয়ে পরিবর্তন করা যায়।",
    activityEmpty: "এখনো অ্যাডমিন কার্যক্রম নেই।", retry: "আবার চেষ্টা করুন", logoutError: "লগ আউট করা যায়নি। আবার চেষ্টা করুন।",
    dateFrom: "শুরু", dateTo: "শেষ", pending: "অপেক্ষমাণ", accepted: "গৃহীত", completed: "সম্পন্ন",
    cancelled: "বাতিল", expired: "মেয়াদোত্তীর্ণ", rejected: "প্রত্যাখ্যাত", scheduled: "নির্ধারিত",
    verified: "যাচাইকৃত", pending_verification: "যাচাই অপেক্ষমাণ", completed_records: "সম্পন্ন রেকর্ড",
    development: "ডেভেলপমেন্ট", production: "প্রোডাকশন", other: "অন্যান্য"
  }
};

let adminLanguage = "en";
const adminPage = { accounts: 1, institutions: 1, requests: 1, donations: 1, audit: 1 };
const adminTotalPages = { accounts: 1, institutions: 1, requests: 1, donations: 1, audit: 1 };
const adminLoaded = new Set();
const tr = (key) => adminText[adminLanguage][key] || adminText.en[key] || key;
const esc = (value) => String(value ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
const dateText = (value) => value ? esc(new Date(String(value).replace(" ", "T") + (String(value).includes("Z") ? "" : "+06:00")).toLocaleString(adminLanguage === "bn" ? "bn-BD" : "en-GB")) : "—";

async function adminApi(path, options = {}) {
  const response = await secureFetch(apiUrl(path), { headers: { "Content-Type": "application/json", ...(options.headers || {}) }, ...options });
  const data = await response.json().catch(() => ({}));
  if (response.status === 401) { window.location.href = appBase() + "/login.php"; throw new Error("Unauthorized"); }
  if (!response.ok) throw new Error(data.error || tr("failedLoad"));
  return data;
}

function toast(message) {
  const element = document.getElementById("toast");
  element.textContent = message;
  element.classList.add("show");
  window.setTimeout(() => element.classList.remove("show"), 2600);
}

function applyAdminLanguage() {
  document.documentElement.lang = adminLanguage;
  document.querySelectorAll("[data-i18n]").forEach((element) => { element.textContent = tr(element.dataset.i18n); });
  const selected = document.querySelector(".menu-item.active[data-admin-view]");
  if (selected) document.getElementById("adminPageTitle").textContent = tr(selected.dataset.adminView === "audit" ? "auditLog" : selected.dataset.adminView === "health" ? "systemHealth" : selected.dataset.adminView);
  document.getElementById("adminLanguage").textContent = adminLanguage === "en" ? "বাংলা" : "English";
}

function setAdminView(view, force = false) {
  const section = document.getElementById(`view-${view}`);
  if (!section) return;
  document.querySelectorAll("[data-admin-view]").forEach((button) => button.classList.toggle("active", button.dataset.adminView === view));
  document.querySelectorAll(".admin-view").forEach((element) => element.classList.toggle("active-admin-view", element.id === `view-${view}`));
  document.getElementById("adminPageTitle").textContent = tr(view === "audit" ? "auditLog" : view === "health" ? "systemHealth" : view);
  document.getElementById("adminSidebar").classList.remove("open");
  document.getElementById("adminMobileMenu").setAttribute("aria-expanded", "false");
  if (force || !adminLoaded.has(view)) loadAdminView(view);
}

function metricCard(label, value, note = "") {
  return `<div class="admin-stat-card"><span>${esc(label)}</span><strong>${esc(value)}</strong>${note ? `<small>${esc(note)}</small>` : ""}</div>`;
}

function statusSummary(containerId, entries) {
  document.getElementById(containerId).innerHTML = entries.map(([label, value]) => `<div class="admin-status-item"><span>${esc(label)}</span><strong>${esc(value)}</strong></div>`).join("");
}

async function loadOverview() {
  const holder = document.getElementById("adminMetrics");
  holder.innerHTML = `<div class="admin-state">${esc(tr("loading"))}</div>`;
  try {
    const data = await adminApi("/api/admin/overview");
    holder.innerHTML = [
      metricCard(tr("totalAccounts"), data.accounts.total), metricCard(tr("activeAccounts"), data.accounts.active),
      metricCard(tr("suspendedAccounts"), data.accounts.suspended), metricCard(tr("donorProfiles"), data.donor_profiles),
      metricCard(tr("registeredInstitutions"), data.institutions.registered, tr("institutionReview") + ": " + tr("statusUnavailable")),
      metricCard(tr("totalRequests"), Object.values(data.blood_requests).reduce((sum, value) => sum + Number(value || 0), 0)),
      metricCard(tr("pendingDonations"), data.donations.pending_verification), metricCard(tr("verifiedDonations"), data.donations.verified)
    ].join("");
    statusSummary("requestStatusSummary", Object.entries(data.blood_requests).map(([key, value]) => [tr(key), value]));
    statusSummary("donationStatusSummary", Object.entries(data.donations).map(([key, value]) => [tr(key), value]));
    const rows = data.recent_admin_activity || [];
    document.getElementById("recentAuditBody").innerHTML = rows.length ? rows.map(auditRow).join("") : `<tr><td colspan="5" class="admin-empty">${esc(tr("activityEmpty"))}</td></tr>`;
    adminLoaded.add("overview");
  } catch (error) { holder.innerHTML = `<div class="admin-error">${esc(error.message || tr("failedLoad"))}</div>`; }
}

function filterParams(view) {
  const formId = { accounts: "accountFilters", institutions: "institutionFilters", requests: "requestFilters", donations: "donationFilters", audit: "auditFilters" }[view];
  const form = document.getElementById(formId);
  const params = new URLSearchParams();
  new FormData(form).forEach((value, key) => { if (String(value).trim()) params.set(key, String(value).trim()); });
  params.set("page", String(adminPage[view] || 1));
  params.set("limit", "25");
  return params;
}

function pagination(view, data) {
  const page = Number(data.page || 1);
  const pages = Math.max(1, Math.ceil(Number(data.total || 0) / Number(data.limit || 25)));
  adminTotalPages[view] = pages;
  const holder = document.getElementById(`${view}Pagination`);
  holder.innerHTML = `<button type="button" data-page-step="-1" ${page <= 1 ? "disabled" : ""}>${esc(tr("previous"))}</button><span>${esc(tr("page"))} ${page} ${esc(tr("of"))} ${pages} · ${Number(data.total || 0)}</span><button type="button" data-page-step="1" ${page >= pages ? "disabled" : ""}>${esc(tr("next"))}</button>`;
  holder.querySelectorAll("[data-page-step]").forEach((button) => button.addEventListener("click", () => {
    adminPage[view] = Math.max(1, Math.min(pages, page + Number(button.dataset.pageStep)));
    loadList(view);
  }));
}

function auditRow(row) {
  return `<tr><td>${dateText(row.created_at)}</td><td>${esc(row.actor_email || "CLI operator")}</td><td>${esc(row.action_type)}</td><td>${esc(row.target_type)} #${esc(row.target_id)}</td><td>${esc(row.reason || "—")}</td></tr>`;
}

function renderTable(view, data) {
  const rows = data.items || [];
  let headings = [];
  let body = "";
  if (view === "accounts") {
    headings = ["account", "profile", "role", "accountStatus", "registered", "action"];
    body = rows.map((row) => {
      const profile = row.profile_name || row.institution_name || "—";
      const secondary = row.blood_group ? `${row.blood_group} · ${row.profile_district || ""}` : "";
      const badge = `<span class="admin-badge ${row.account_status === "Suspended" ? "suspended" : ""}">${esc(row.account_status)}</span>`;
      const button = Number(row.is_admin) === 1 ? `<span class="admin-badge">${esc(tr("protectedAdmin"))}</span>` : `<button class="admin-action-btn ${row.account_status === "Suspended" ? "activate" : "suspend"}" data-account-action="${row.account_status === "Suspended" ? "Active" : "Suspended"}" data-account-id="${Number(row.account_id)}">${esc(tr(row.account_status === "Suspended" ? "reactivate" : "suspend"))}</button>`;
      return `<tr><td>#${Number(row.account_id)}<small>${esc(row.email)}</small></td><td>${esc(profile)}<small>${esc(secondary)}</small></td><td>${esc(row.account_type)}</td><td>${badge}${row.suspension_reason ? `<small>${esc(row.suspension_reason)}</small>` : ""}</td><td>${dateText(row.created_at)}</td><td>${button}</td></tr>`;
    }).join("");
  } else if (view === "institutions") {
    headings = ["institutionId", "institution", "registration", "location", "accountStatus", "registered"];
    body = rows.map((row) => `<tr><td>#${Number(row.institution_id)}<small>${esc(row.official_email)}</small></td><td>${esc(row.institution_name)}</td><td>${esc(row.hospital_registration_number)}</td><td>${esc([row.district, row.country].filter(Boolean).join(", "))}</td><td><span class="admin-badge">${esc(tr("noReview"))}</span><small>${esc(row.account_status)}</small></td><td>${dateText(row.created_at)}</td></tr>`).join("");
  } else if (view === "requests") {
    headings = ["requestId", "patient", "bloodGroup", "requester", "status", "requiredDate", "institution", "linkedDonation"];
    body = rows.map((row) => `<tr><td>#${Number(row.request_id)}<small>${esc(row.request_status)}</small></td><td>#${Number(row.patient_id)}<small>${esc(row.district || "")}</small></td><td><span class="blood-badge">${esc(row.blood_group)}</span></td><td>${esc(row.requester_name)}</td><td>${esc(row.request_status)}<small>${esc(row.patient_status)}</small></td><td>${dateText(row.required_date)}</td><td>${esc(row.institution_name || "—")}</td><td>${row.donation_id ? `#${Number(row.donation_id)} · ${esc(row.donation_status)}` : "—"}</td></tr>`).join("");
  } else if (view === "donations") {
    headings = ["donationId", "requestId", "patient", "donor", "bloodGroup", "quantity", "status", "verifiedAt"];
    body = rows.map((row) => `<tr><td>#${Number(row.donation_id)}</td><td>#${Number(row.request_id)}<small>${esc(row.institution_name || "—")}</small></td><td>#${Number(row.patient_id)}</td><td>${esc(row.donor_name)}</td><td><span class="blood-badge">${esc(row.blood_group)}</span></td><td>${esc(row.blood_quantity)}</td><td>${esc(row.status)}</td><td>${dateText(row.hospital_approved_at)}</td></tr>`).join("");
  } else {
    headings = ["when", "administrator", "action", "target", "reason"];
    body = rows.map(auditRow).join("");
  }
  const headingCells = headings.map((heading) => `<th>${esc(tr(heading))}</th>`).join("");
  const tableBody = body || `<tr><td colspan="${headings.length}" class="admin-empty">${esc(tr("noRecords"))}</td></tr>`;
  document.getElementById(`${view}Table`).innerHTML = `<table><thead><tr>${headingCells}</tr></thead><tbody>${tableBody}</tbody></table>`;
  if (view === "accounts") document.querySelectorAll("[data-account-action]").forEach((button) => button.addEventListener("click", () => updateAccount(button)));
  pagination(view, data);
}

async function loadList(view) {
  const holder = document.getElementById(`${view}Table`);
  holder.innerHTML = `<div class="admin-state">${esc(tr("loading"))}</div>`;
  const path = { accounts: "accounts", institutions: "institutions", requests: "requests", donations: "donations", audit: "audit" }[view];
  try {
    const data = await adminApi(`/api/admin/${path}?${filterParams(view)}`);
    renderTable(view, data);
    adminLoaded.add(view);
  } catch (error) {
    holder.innerHTML = `<div class="admin-error">${esc(error.message || tr("failedLoad"))} <button type="button" class="text-btn" data-retry="${view}">${esc(tr("retry"))}</button></div>`;
    holder.querySelector("[data-retry]")?.addEventListener("click", () => loadList(view));
  }
}

async function updateAccount(button) {
  const accountId = Number(button.dataset.accountId);
  const nextStatus = button.dataset.accountAction;
  let reason = "";
  if (nextStatus === "Suspended") {
    if (!window.confirm(tr("confirmSuspend"))) return;
    reason = window.prompt(tr("suspensionPrompt"), "") || "";
    if (!reason.trim()) { toast(tr("canceled")); return; }
  } else if (!window.confirm(tr("confirmReactivate"))) return;
  button.disabled = true;
  try {
    await adminApi(`/api/admin/accounts/${accountId}/status`, { method: "POST", body: JSON.stringify({ status: nextStatus, reason }) });
    toast(tr("accountUpdated"));
    adminLoaded.delete("overview");
    await Promise.all([loadList("accounts"), loadOverview()]);
  } catch (error) {
    button.disabled = false;
    toast(error.message || tr("failedLoad"));
  }
}

async function loadHealth() {
  const holder = document.getElementById("healthResults");
  holder.innerHTML = `<div class="admin-state">${esc(tr("loading"))}</div>`;
  try {
    const health = await adminApi("/api/admin/health");
    const label = { database: tr("database"), environment: tr("environment"), application_error_log: tr("errorLog"), background_jobs: tr("backgroundJobs") };
    const valueLabel = { connected: tr("connected"), unavailable: tr("unavailable"), development: tr("development"), production: tr("production") };
    holder.innerHTML = Object.entries(health).map(([key, value]) => {
      const okay = key === "database" && value === "connected";
      const warning = key === "database" && !okay;
      return `<div class="admin-health-card"><span>${esc(label[key] || key)}</span><strong class="${okay ? "ok" : warning ? "warn" : ""}">${esc(valueLabel[value] || value)}</strong></div>`;
    }).join("");
    adminLoaded.add("health");
  } catch (error) { holder.innerHTML = `<div class="admin-error">${esc(error.message || tr("failedLoad"))}</div>`; }
}

async function loadAdminView(view) {
  if (view === "overview") return loadOverview();
  if (view === "health") return loadHealth();
  return loadList(view);
}

document.querySelectorAll("[data-admin-view]").forEach((button) => button.addEventListener("click", () => setAdminView(button.dataset.adminView)));
document.querySelectorAll("[data-open-view]").forEach((button) => button.addEventListener("click", () => setAdminView(button.dataset.openView)));
document.querySelectorAll("[data-refresh-view]").forEach((button) => button.addEventListener("click", () => setAdminView(button.dataset.refreshView, true)));
document.getElementById("adminLanguage").addEventListener("click", () => {
  adminLanguage = adminLanguage === "en" ? "bn" : "en";
  applyAdminLanguage();
  const active = document.querySelector(".admin-view.active-admin-view");
  if (active) { const view = active.id.replace("view-", ""); adminLoaded.delete(view); loadAdminView(view); }
});
document.getElementById("adminMobileMenu").addEventListener("click", () => {
  const open = document.getElementById("adminSidebar").classList.toggle("open");
  document.getElementById("adminMobileMenu").setAttribute("aria-expanded", String(open));
});
for (const [id, view] of [["accountFilters", "accounts"], ["institutionFilters", "institutions"], ["requestFilters", "requests"], ["donationFilters", "donations"], ["auditFilters", "audit"]]) {
  document.getElementById(id).addEventListener("submit", (event) => { event.preventDefault(); adminPage[view] = 1; loadList(view); });
}
document.getElementById("adminLogout").addEventListener("click", async () => {
  try { await adminApi("/api/auth/logout", { method: "POST", body: "{}" }); window.location.href = appBase() + "/login.php"; }
  catch (_) { toast(tr("logoutError")); }
});
applyAdminLanguage();
loadOverview();
