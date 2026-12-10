<?php
require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
page_guest_only();
$base = app_base();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register · BloodLink</title>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/style.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/extra.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/register.css')) ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="auth-body register-page">
<div class="auth-shell register-shell">
  <aside class="auth-brand register-brand">
    <div class="brand-mark">
      <div class="logo-icon"><i class="fa-solid fa-droplet"></i></div>
      <div>
        <h1>BloodLink</h1>
        <p>Blood Finding Management System</p>
      </div>
    </div>
    <div class="register-brand-copy">
      <span class="register-eyebrow"><i class="fa-solid fa-heart-pulse"></i> EVERY DROP CONNECTS US</span>
      <h2>Join the network that connects donors and patients.</h2>
      <p class="lead">Register as a personal donor or requester, or as a hospital or blood bank institution.</p>
    </div>
    <ul class="register-benefits">
      <li><span><i class="fa-solid fa-shield-heart"></i></span><div><strong>Trusted profiles</strong><small>Connect through a verified BloodLink account.</small></div></li>
      <li><span><i class="fa-solid fa-location-crosshairs"></i></span><div><strong>Nearby connections</strong><small>Find people by district and police station.</small></div></li>
      <li><span><i class="fa-solid fa-bell"></i></span><div><strong>Help when it matters</strong><small>Stay connected to urgent blood requests.</small></div></li>
    </ul>
    <div class="register-brand-footer"><span class="register-pulse-dot"></span> A community built around giving.</div>
    <svg class="register-ecg" viewBox="0 0 700 120" aria-hidden="true"><path d="M0 60H150l18-1 14-12 18 13h92l16-1 22-42 19 89 18-46h116l18-1 15-12 18 13h166"/></svg>
  </aside>
  <section class="auth-panel register-panel">
    <div class="register-topline"><span>Already have an account? <a href="<?= htmlspecialchars(asset('login.php')) ?>">Sign in</a></span><button type="button" id="registerThemeToggle" class="register-theme-toggle" aria-label="Switch to dark mode"><i class="fa-regular fa-moon"></i><span>Dark mode</span></button></div>
    <div class="register-card-head">
      <span class="register-eyebrow">JOIN BLOODLINK</span>
      <h2>Create account</h2>
      <p class="sub">Choose your account type and fill in the required details.</p>
    </div>
    <div class="register-progress-meta"><span>Profile completion</span><strong id="registerProgressText">0%</strong></div>
    <div class="register-progress" role="progressbar" aria-label="Profile completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span id="registerProgressBar"></span></div>
    <div class="auth-tabs register-tabs" role="tablist" aria-label="Account type">
      <button type="button" class="active" data-type="Personal Account" role="tab" aria-selected="true"><i class="fa-regular fa-user"></i> Personal</button>
      <button type="button" data-type="Institutional Account" role="tab" aria-selected="false"><i class="fa-regular fa-hospital"></i> Institution</button>
    </div>
    <div id="alert" class="auth-alert" role="status" aria-live="polite"></div>
    <form id="registerForm" class="auth-form">
      <input type="hidden" name="account_type" id="accountType" value="Personal Account">

      <div id="personalFields">
        <div class="register-section-heading"><span>01</span><div><strong>Account details</strong><small>How we can identify and reach you</small></div></div>
        <div class="form-grid">
          <div class="input-group"><label for="personalName">Full name</label><input id="personalName" name="name" autocomplete="name" required placeholder="Your name"></div>
          <div class="input-group"><label for="personalPhone">Phone</label><input id="personalPhone" name="phone_number" type="tel" autocomplete="tel" required placeholder="01XXXXXXXXX"></div>
          <div class="input-group"><label for="personalEmail">Email</label><input id="personalEmail" type="email" name="email" autocomplete="email" required placeholder="you@example.com"></div>
          <div class="input-group"><label for="personalPassword">Password</label><input id="personalPassword" type="password" name="password" autocomplete="new-password" required minlength="6" placeholder="At least 6 characters"></div>
        </div>
        <div class="register-section-heading"><span>02</span><div><strong>Your profile</strong><small>Help people find the right donor</small></div></div>
        <div class="form-grid">
          <div class="input-group"><label for="bloodGroup">Blood group</label>
            <select id="bloodGroup" name="blood_group" required>
              <option value="">Select blood group</option>
              <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
              <option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
            </select>
          </div>
          <div class="input-group"><label for="gender">Gender</label>
            <select id="gender" name="gender" required>
              <option value="">Select gender</option>
              <option>Male</option><option>Female</option><option>Other</option>
            </select>
          </div>
          <div class="input-group"><label for="dateOfBirth">Date of birth</label><input id="dateOfBirth" type="date" name="date_of_birth" autocomplete="bday" required></div>
          <div class="input-group"><label for="personalCountry">Country</label><select id="personalCountry" name="country" required><option value="Bangladesh">Bangladesh</option></select></div>
          <div class="input-group"><label for="personalDistrict">District</label><select name="district" id="personalDistrict" required><option value="">Loading districts...</option></select></div>
          <div class="input-group"><label for="personalPoliceStation">Police station</label><select name="police_station" id="personalPoliceStation" required disabled><option value="">Select district first</option></select><input id="personalPoliceStationManual" type="text" hidden placeholder="Type police station"></div>
          <div class="input-group full"><label for="school">School / college / university <span class="register-optional">Optional</span></label><input id="school" name="current_school_college_university" placeholder="Your current institution"></div>
        </div>
      </div>

      <div id="institutionFields" class="hidden">
        <div class="register-section-heading"><span>01</span><div><strong>Institution details</strong><small>Official registration and contact information</small></div></div>
        <div class="form-grid">
          <div class="input-group"><label for="institutionName">Institution name</label><input id="institutionName" name="institution_name" placeholder="Hospital or blood bank name"></div>
          <div class="input-group"><label for="registrationNumber">Registration number</label><input id="registrationNumber" name="hospital_registration_number" placeholder="HOSP-XXX-001"></div>
          <div class="input-group"><label for="institutionEmail">Official email</label><input id="institutionEmail" type="email" name="inst_email" autocomplete="email" placeholder="hospital@example.com"></div>
          <div class="input-group"><label for="institutionPassword">Password</label><input id="institutionPassword" type="password" name="inst_password" autocomplete="new-password" minlength="6" placeholder="At least 6 characters"></div>
          <div class="input-group"><label for="institutionPhone">Contact number</label><input id="institutionPhone" name="contact_number" type="tel" placeholder="01XXXXXXXXX"></div>
          <div class="input-group"><label for="institutionCountry">Country</label><select id="institutionCountry" name="inst_country"><option value="Bangladesh">Bangladesh</option></select></div>
        </div>
        <div class="register-section-heading"><span>02</span><div><strong>Institution location</strong><small>Set the address where donors can reach you</small></div></div>
        <div class="form-grid">
          <div class="input-group"><label for="institutionDistrict">District</label><select name="inst_district" id="institutionDistrict"><option value="">Select district</option></select></div>
          <div class="input-group"><label for="institutionPoliceStation">Police station</label><select name="inst_police_station" id="institutionPoliceStation" disabled><option value="">Select district first</option></select><input id="institutionPoliceStationManual" type="text" hidden placeholder="Type police station"></div>
          <div class="input-group full register-map-field">
            <label for="mapLocationInput">Google Maps location <span class="register-optional">Optional</span></label>
            <div class="register-map-controls"><input id="mapLocationInput" name="map_location" type="text" maxlength="500" autocomplete="off" placeholder="Paste a Google Maps link or enter an address"><button id="useLiveLocation" class="register-location-button" type="button"><i class="fa-solid fa-location-crosshairs"></i><span>Use live location</span></button></div>
            <div class="register-map-meta"><span id="mapLocationStatus" role="status" aria-live="polite">Add a map link, address, or use your device location.</span><a id="openGoogleMap" href="https://maps.google.com" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i> Open in Google Maps</a></div>
            <div id="registerMapPreview" class="register-map-preview" hidden><iframe id="registerMapFrame" title="Institution location preview" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>
            <small class="register-help">Your browser will ask permission before sharing its current location. To choose another pin, open Google Maps and paste the pin’s link here.</small>
          </div>
        </div>
      </div>

      <button class="primary-btn register-submit" type="submit"><i class="fa-solid fa-user-plus"></i><span>Create account</span></button>
    </form>
    <p class="auth-footer register-footer"><i class="fa-solid fa-lock"></i> Your information is protected. <span>Already registered?</span> <a href="<?= htmlspecialchars(asset('login.php')) ?>">Sign in</a></p>
  </section>
</div>
<script>
window.APP_BASE = <?= json_encode($base) ?>;
</script>
<script src="<?= htmlspecialchars(asset('static/js/api.js')) ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/js/api.js') ?>"></script>
<script>
const tabs = document.querySelectorAll('.auth-tabs button');
const accountType = document.getElementById('accountType');
const personalFields = document.getElementById('personalFields');
const institutionFields = document.getElementById('institutionFields');
const registerForm = document.getElementById('registerForm');
const registerAlert = document.getElementById('alert');
const locationRequests = new Map();

function showRegistrationAlert(message, kind = 'error') {
  registerAlert.className = `auth-alert ${kind} show`;
  registerAlert.textContent = message;
}

function updateRegistrationProgress() {
  const isPersonal = accountType.value === 'Personal Account';
  const fields = isPersonal
    ? ['name', 'phone_number', 'email', 'password', 'blood_group', 'gender', 'date_of_birth', 'country', 'district', 'police_station']
    : ['institution_name', 'hospital_registration_number', 'inst_email', 'inst_password', 'contact_number', 'inst_country', 'inst_district', 'inst_police_station'];
  const complete = fields.filter(name => {
    if (name === 'police_station' && document.getElementById('personalPoliceStation').value === '__manual__') {
      return document.getElementById('personalPoliceStationManual').value.trim() !== '';
    }
    if (name === 'inst_police_station' && document.getElementById('institutionPoliceStation').value === '__manual__') {
      return document.getElementById('institutionPoliceStationManual').value.trim() !== '';
    }
    const field = registerForm.elements.namedItem(name);
    return field && String(field.value).trim() !== '' && field.value !== '__manual__';
  }).length;
  const percent = Math.round((complete / fields.length) * 100);
  document.getElementById('registerProgressBar').style.width = `${percent}%`;
  document.getElementById('registerProgressText').textContent = `${percent}%`;
  document.querySelector('.register-progress').setAttribute('aria-valuenow', String(percent));
}

function updateRegistrationRequirements() {
  const isPersonal = accountType.value === 'Personal Account';
  personalFields.querySelectorAll('input,select').forEach(field => {
    if (field.id === 'personalPoliceStationManual') {
      field.required = isPersonal && !field.hidden;
    } else if (field.id === 'personalPoliceStation') {
      field.required = isPersonal && field.value !== '__manual__';
    } else {
      field.required = isPersonal && field.name !== 'current_school_college_university';
    }
  });
  institutionFields.querySelectorAll('input,select').forEach(field => {
    if (field.id === 'institutionPoliceStationManual') {
      field.required = !isPersonal && !field.hidden;
    } else if (field.id === 'institutionPoliceStation') {
      field.required = !isPersonal && field.value !== '__manual__';
    } else {
      field.required = !isPersonal && ['institution_name','hospital_registration_number','inst_email','inst_password','contact_number','inst_country','inst_district'].includes(field.name);
    }
  });
}

tabs.forEach(btn => btn.addEventListener('click', () => {
  tabs.forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  tabs.forEach(tab => tab.setAttribute('aria-selected', String(tab === btn)));
  accountType.value = btn.dataset.type;
  const isPersonal = btn.dataset.type === 'Personal Account';
  personalFields.classList.toggle('hidden', !isPersonal);
  institutionFields.classList.toggle('hidden', isPersonal);
  updateRegistrationRequirements();
  updateRegistrationProgress();
}));

function setRegistrationManualMode(selectId, manualInputId, fieldName) {
  const select = document.getElementById(selectId);
  const manual = document.getElementById(manualInputId);
  const useManual = select.value === '__manual__';
  select.name = useManual ? '' : fieldName;
  select.required = !useManual && !select.closest('.hidden');
  manual.name = useManual ? fieldName : '';
  manual.required = useManual && !manual.closest('.hidden');
  manual.hidden = !useManual;
  if (useManual) manual.focus();
  updateRegistrationRequirements();
  updateRegistrationProgress();
}

document.getElementById('personalPoliceStation').addEventListener('change', () =>
  setRegistrationManualMode('personalPoliceStation', 'personalPoliceStationManual', 'police_station'));
document.getElementById('institutionPoliceStation').addEventListener('change', () =>
  setRegistrationManualMode('institutionPoliceStation', 'institutionPoliceStationManual', 'inst_police_station'));

async function loadRegistrationLocations() {
  const response = await fetch(apiUrl('/api/locations/districts'));
  if (!response.ok) throw new Error('Could not load districts');
  const districts = await response.json();
  if (!Array.isArray(districts) || districts.length === 0) throw new Error('The district list is empty');
  for (const selectId of ['personalDistrict', 'institutionDistrict']) {
    const select = document.getElementById(selectId);
    select.replaceChildren(new Option('Select district', ''));
    districts.forEach(district => select.add(new Option(district.district_name, district.district_name)));
  }
  updateRegistrationProgress();
}

async function fillRegistrationPoliceStations(districtSelectId, stationSelectId) {
  const district = document.getElementById(districtSelectId).value;
  const stationSelect = document.getElementById(stationSelectId);
  const manualInput = document.getElementById(`${stationSelectId}Manual`);
  const requestId = (locationRequests.get(stationSelectId) || 0) + 1;
  locationRequests.set(stationSelectId, requestId);
  stationSelect.name = stationSelectId === 'personalPoliceStation' ? 'police_station' : 'inst_police_station';
  stationSelect.replaceChildren(new Option(district ? 'Loading police stations…' : 'Select district first', ''));
  stationSelect.disabled = !district;
  manualInput.value = '';
  manualInput.name = '';
  manualInput.required = false;
  manualInput.hidden = true;
  updateRegistrationRequirements();
  updateRegistrationProgress();
  if (!district) return;
  try {
    const response = await fetch(apiUrl(`/api/locations/police-stations?district=${encodeURIComponent(district)}`));
    if (!response.ok) throw new Error('Could not load police stations');
    const stations = await response.json();
    if (locationRequests.get(stationSelectId) !== requestId) return;
    stationSelect.replaceChildren(new Option('Select police station', ''));
    (Array.isArray(stations) ? stations : []).forEach(station => stationSelect.add(new Option(station.station_name, station.station_name)));
    stationSelect.add(new Option('Other — type manually', '__manual__'));
  } catch (error) {
    if (locationRequests.get(stationSelectId) !== requestId) return;
    stationSelect.replaceChildren(new Option('Station list unavailable', ''));
    stationSelect.add(new Option('Other — type manually', '__manual__'));
  }
  stationSelect.disabled = false;
  updateRegistrationRequirements();
}

document.getElementById('personalDistrict').addEventListener('change', () =>
  fillRegistrationPoliceStations('personalDistrict', 'personalPoliceStation'));
document.getElementById('institutionDistrict').addEventListener('change', () =>
  fillRegistrationPoliceStations('institutionDistrict', 'institutionPoliceStation'));
loadRegistrationLocations().catch(() => {
  ['personalDistrict', 'institutionDistrict'].forEach(id => {
    const select = document.getElementById(id);
    select.replaceChildren(new Option('District list unavailable', ''));
  });
  showRegistrationAlert('District list could not be loaded. Please run the location migration, then refresh this page.');
});

registerForm.addEventListener('input', updateRegistrationProgress);
registerForm.addEventListener('change', updateRegistrationProgress);
updateRegistrationRequirements();
updateRegistrationProgress();

registerForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  registerAlert.className = 'auth-alert';
  const type = accountType.value;
  let payload = { account_type: type };
  const fields = e.currentTarget.elements;
  const value = name => fields.namedItem(name)?.value ?? '';

  if (type === 'Personal Account') {
    payload = {
      ...payload,
      name: value('name'),
      phone_number: value('phone_number'),
      email: value('email'),
      password: value('password'),
      blood_group: value('blood_group'),
      gender: value('gender'),
      date_of_birth: value('date_of_birth'),
      country: value('country'),
      district: value('district'),
      police_station: value('police_station'),
      current_school_college_university: value('current_school_college_university'),
      available_for_donation: true
    };
  } else {
    payload = {
      ...payload,
      institution_name: value('institution_name'),
      hospital_registration_number: value('hospital_registration_number'),
      email: value('inst_email'),
      password: value('inst_password'),
      contact_number: value('contact_number'),
      country: value('inst_country'),
      district: value('inst_district'),
      police_station: value('inst_police_station'),
      map_location: value('map_location')
    };
  }

  const submitButton = registerForm.querySelector('.register-submit');
  const originalButton = submitButton.innerHTML;
  submitButton.disabled = true;
  submitButton.innerHTML = '<span class="register-spinner"></span><span>Creating your account…</span>';
  try {
    const response = await secureFetch(apiUrl('/api/auth/register'), {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await response.json();
    if (!response.ok) {
      showRegistrationAlert(data.error || 'Registration failed. Please check your details and try again.');
      return;
    }
    window.location.href = data.redirect || (window.APP_BASE + '/app.php');
  } catch (error) {
    showRegistrationAlert('Could not reach BloodLink. Check your connection and try again.');
  } finally {
    submitButton.disabled = false;
    submitButton.innerHTML = originalButton;
  }
});

/* Map pin: browser GPS fills coordinates, and Google Maps displays the saved point. */
const mapLocationInput = document.getElementById('mapLocationInput');
const mapLocationStatus = document.getElementById('mapLocationStatus');
const mapPreview = document.getElementById('registerMapPreview');
const mapFrame = document.getElementById('registerMapFrame');
const openGoogleMap = document.getElementById('openGoogleMap');
const liveLocationButton = document.getElementById('useLiveLocation');

function mapQueryFromValue(value) {
  const text = value.trim();
  if (!text) return '';
  const coordinate = text.match(/(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/);
  if (coordinate) return `${coordinate[1]},${coordinate[2]}`;
  try {
    const url = new URL(text);
    if (['google.com', 'www.google.com', 'maps.google.com', 'maps.app.goo.gl'].includes(url.hostname) || url.hostname.endsWith('.google.com')) {
      const query = url.searchParams.get('query') || url.searchParams.get('q') || url.searchParams.get('destination') || url.searchParams.get('ll');
      if (query) return query;
      const at = url.pathname.match(/@(-?\d{1,3}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)/);
      if (at) return `${at[1]},${at[2]}`;
      const place = url.pathname.match(/\/place\/([^/]+)/);
      if (place) return decodeURIComponent(place[1].replaceAll('+', ' '));
      return text;
    }
  } catch (error) {
    // A plain address or coordinate is a valid Google Maps search query.
  }
  return text;
}

function updateMapLocationPreview() {
  const text = mapLocationInput.value.trim();
  if (!text) {
    mapPreview.hidden = true;
    mapFrame.removeAttribute('src');
    openGoogleMap.href = 'https://maps.google.com';
    mapLocationStatus.textContent = 'Add a map link, address, or use your device location.';
    return;
  }
  const query = mapQueryFromValue(text);
  const encodedQuery = encodeURIComponent(query);
  mapFrame.src = `https://maps.google.com/maps?q=${encodedQuery}&output=embed`;
  mapPreview.hidden = false;
  try {
    const pastedMapUrl = new URL(text);
    const isGoogleMapsLink = pastedMapUrl.protocol === 'https:' &&
      (pastedMapUrl.hostname === 'maps.app.goo.gl' || pastedMapUrl.hostname === 'google.com' || pastedMapUrl.hostname.endsWith('.google.com'));
    openGoogleMap.href = isGoogleMapsLink ? pastedMapUrl.href : `https://www.google.com/maps/search/?api=1&query=${encodedQuery}`;
  } catch (error) {
    openGoogleMap.href = `https://www.google.com/maps/search/?api=1&query=${encodedQuery}`;
  }
  mapLocationStatus.textContent = 'Location ready. Confirm the pin in the map preview.';
}

mapLocationInput.addEventListener('input', updateMapLocationPreview);
liveLocationButton.addEventListener('click', () => {
  if (!navigator.geolocation) {
    mapLocationStatus.textContent = 'This browser does not support live location.';
    return;
  }
  liveLocationButton.disabled = true;
  mapLocationStatus.textContent = 'Getting your current location…';
  navigator.geolocation.getCurrentPosition(position => {
    const latitude = position.coords.latitude.toFixed(6);
    const longitude = position.coords.longitude.toFixed(6);
    mapLocationInput.value = `${latitude}, ${longitude}`;
    updateMapLocationPreview();
    mapLocationStatus.textContent = 'Live location added. Confirm that the pin is at your institution.';
    updateRegistrationProgress();
    liveLocationButton.disabled = false;
  }, error => {
    const messages = {
      1: 'Location permission was denied. Allow it in your browser settings, or paste a Google Maps link.',
      2: 'Your location is unavailable right now. Try again or paste a Google Maps link.',
      3: 'Location took too long. Try again or paste a Google Maps link.'
    };
    mapLocationStatus.textContent = messages[error.code] || 'Could not get your location. Paste a Google Maps link instead.';
    liveLocationButton.disabled = false;
  }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
});

document.getElementById('registerThemeToggle').addEventListener('click', event => {
  const button = event.currentTarget;
  const isDark = document.body.classList.toggle('register-dark');
  button.innerHTML = isDark
    ? '<i class="fa-regular fa-sun"></i><span>Light mode</span>'
    : '<i class="fa-regular fa-moon"></i><span>Dark mode</span>';
  button.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
});
</script>
</body>
</html>
