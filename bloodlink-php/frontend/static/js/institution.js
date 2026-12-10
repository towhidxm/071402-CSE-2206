async function api(url, options = {}) {
  if (url.startsWith("/")) url = apiUrl(url);
  const res = await secureFetch(url, {
    headers: { "Content-Type": "application/json", ...(options.headers || {}) },
    ...options
  });
  const data = await res.json().catch(() => ({}));
  if (res.status === 401) {
    window.location.href = appBase() + "/login.php";
    throw new Error("Unauthorized");
  }
  if (!res.ok) throw new Error(data.error || "Request failed");
  return data;
}

function escapeInstitutionHtml(value) {
  return String(value ?? "").replace(/[&<>"']/g, (char) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
  })[char]);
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
  if (s.includes("accept") || s.includes("approved")) return "accepted";
  if (s.includes("complete")) return "completed";
  return "pending";
}

function showSection(id, btn) {
  ["overview", "notifications", "donations"].forEach((s) => {
    document.getElementById(s).classList.toggle("hidden", s !== id);
  });
  document.querySelectorAll(".menu-item").forEach((i) => i.classList.remove("active"));
  if (btn) btn.classList.add("active");
  const titles = {
    overview: ["Overview", "Hospital request & donation management"],
    notifications: ["Notifications", "Alerts for linked blood requests"],
    donations: ["Donations", "Approve scheduled donations"]
  };
  document.getElementById("pageTitle").textContent = titles[id][0];
  document.getElementById("pageSubtitle").textContent = titles[id][1];
  if (window.innerWidth <= 800) document.querySelector(".sidebar").classList.remove("open");
}

async function loadDashboard() {
  const data = await api("/api/institution/dashboard");
  const inst = data.institution;
  document.getElementById("headerName").textContent = inst.institution_name;
  document.getElementById("welcomeName").textContent = inst.institution_name;
  document.getElementById("statPatients").textContent = data.stats.patients;
  document.getElementById("statRequests").textContent = data.stats.requests;
  document.getElementById("statPending").textContent = data.stats.pending_donations;
  document.getElementById("statUnread").textContent = data.stats.unread_notifications;

  const badge = document.getElementById("notifBadge");
  if (data.stats.unread_notifications > 0) {
    badge.style.display = "inline-flex";
    badge.textContent = data.stats.unread_notifications;
  } else badge.style.display = "none";

  document.getElementById("instProfile").innerHTML = [
    ["Name", inst.institution_name],
    ["Registration No.", inst.hospital_registration_number],
    ["Email", inst.official_email],
    ["Contact", inst.contact_number],
    ["District", inst.district],
    ["Police Station", inst.police_station],
    ["Location", inst.map_location || "—"]
  ]
    .map(([l, v]) => `<div class="info-box"><label>${escapeInstitutionHtml(l)}</label><strong>${escapeInstitutionHtml(v)}</strong></div>`)
    .join("");

  const notifList = document.getElementById("notifList");
  if (!data.notifications.length) {
    notifList.innerHTML = `<div class="empty-state">No notifications yet.</div>`;
  } else {
    notifList.innerHTML = data.notifications
      .map(
        (n) => `<div class="result-card">
        <div class="result-left">
          <div class="result-blood"><i class="fa-solid fa-bell"></i></div>
          <div>
        <strong>${escapeInstitutionHtml(n.notification_type)}</strong>
        <p>${escapeInstitutionHtml(n.notification_message)}</p>
        <small>${escapeInstitutionHtml(n.created_at)} · ${n.is_read ? "Read" : "Unread"}</small>
          </div>
        </div>
        ${
          n.is_read
            ? ""
            : `<button class="primary-btn" onclick="markRead(${Number(n.notification_id)})">Mark Read</button>`
        }
      </div>`
      )
      .join("");
  }

  const body = document.getElementById("donationBody");
  if (!data.donations.length) {
    body.innerHTML = `<tr><td colspan="7" style="text-align:center;color:#7c8493">No donations yet</td></tr>`;
  } else {
    body.innerHTML = data.donations
      .map((d) => {
        const action =
          d.status === "Scheduled"
            ? `<button class="accept-btn" onclick="approveDonation(${Number(d.donation_id)},'approve')">Approve</button>
               <button class="reject-btn" onclick="approveDonation(${Number(d.donation_id)},'reject')">Reject</button>`
            : "—";
        return `<tr>
          <td>${escapeInstitutionHtml(d.donation_date)}</td>
          <td>${escapeInstitutionHtml(d.patient_name)}</td>
          <td>${escapeInstitutionHtml(d.donor_name)}</td>
          <td><span class="blood-badge">${escapeInstitutionHtml(d.blood_group)}</span></td>
          <td>${escapeInstitutionHtml(d.blood_quantity)}</td>
          <td><span class="status ${statusClass(d.status)}">${escapeInstitutionHtml(d.status)}</span></td>
          <td>${action}</td>
        </tr>`;
      })
      .join("");
  }
}

async function markRead(id) {
  await api(`/api/institution/notifications/${id}/read`, { method: "POST" });
  toast("Marked as read");
  loadDashboard();
}

async function approveDonation(id, action) {
  try {
    await api(`/api/institution/donations/${id}/approve`, {
      method: "POST",
      body: JSON.stringify({ action })
    });
    toast(action === "approve" ? "Donation approved & completed" : "Donation rejected");
    loadDashboard();
  } catch (err) {
    toast(err.message);
  }
}

document.querySelectorAll(".menu-item[data-section]").forEach((btn) => {
  btn.addEventListener("click", () => showSection(btn.dataset.section, btn));
});
document.getElementById("mobileMenu").addEventListener("click", () => {
  document.querySelector(".sidebar").classList.toggle("open");
});
async function doLogout() {
  if (!confirm("Logout?")) return;
  try {
    await secureFetch(apiUrl("/api/auth/logout"), { method: "POST", headers: { "Content-Type": "application/json" } });
  } catch (_) {}
  window.location.href = appBase() + "/login.php";
}
document.getElementById("logoutBtn").addEventListener("click", doLogout);
document.getElementById("logoutBtnSidebar").addEventListener("click", doLogout);

loadDashboard().catch(console.error);
