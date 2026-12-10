const $ = (id) => document.getElementById(id);
const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
let currentLanguage = "en";
let resetDescriptionKey = "resetDescription";

const copy = {
  en: {
    navHome: "Home", navSignIn: "Sign in", createAccount: "Create account", eyebrow: "A COMMUNITY THAT CARES",
    heroTitle: "Give blood. Help someone live.", heroCopy: "BloodLink brings people together to find donors, support patients and make help easier to reach.",
    districts: "Bangladesh districts", bloodGroups: "Blood groups", sharedGoal: "Shared goal",
    communityTitle: "Every connection matters", communityCopy: "Find support from a caring community.",
    secureAccess: "SECURE MEMBER ACCESS", welcomeBack: "Welcome back", loginSub: "Sign in to find donors or manage your requests.",
    emailAddress: "Email address", password: "Password", show: "Show", hide: "Hide", registeredEmailHint: "Use your registered email address.",
    forgotPassword: "Forgot password?", signIn: "Sign in", newToBloodlink: "NEW TO BLOODLINK?", secureSignIn: "Secure sign-in for your BloodLink account",
    footerSecure: "Your connection is protected", joinCommunity: "Join the community", darkMode: "Dark mode", lightMode: "Light mode",
    resetTitle: "Reset your password", resetDescription: "We’ll send a verification code to the email address registered with your account.",
    accountEmail: "Account email", sendCode: "Send verification code", verificationCode: "6-digit verification code", codePlaceholder: "Enter the code from your email",
    newPassword: "New password", passwordHint: "At least 8 characters", confirmPassword: "Confirm new password", confirmPasswordHint: "Re-enter your password",
    setNewPassword: "Set new password", resendCode: "Send a new code", backToSignIn: "Back to sign in",
    switchLight: "Switch to light theme", switchDark: "Switch to dark theme",
    errEmailRequired: "Enter your email address.", errEmailInvalid: "Enter a valid email address.", errPasswordRequired: "Enter your password.",
    errPasswordShort: "Password must be at least 6 characters.", signingIn: "Signing in…", loginUnavailable: "Unable to connect. Please try again.",
    errAccountEmail: "Enter a valid account email address.", sendingCode: "Sending code…", sentCodeDescription: "If this email is registered, a 6-digit verification code will arrive shortly. The code expires in 10 minutes.",
    codeSent: "If this email is registered, a new code will arrive shortly.", sendFailed: "Could not send the code. Please try again.", resendFailed: "Could not send a new code. Please try again.",
    errCode: "Enter the 6-digit code from your email.", errNewPassword: "Choose a password with at least 8 characters.", errPasswordMismatch: "The passwords do not match.",
    updatingPassword: "Updating password…", passwordUpdated: "Password updated. Sign in with your new password.", resetFailed: "The code could not be verified. Please try again."
  },
  bn: {
    navHome: "হোম", navSignIn: "সাইন ইন", createAccount: "অ্যাকাউন্ট খুলুন", eyebrow: "মানুষের পাশে, একসাথে",
    heroTitle: "রক্ত দিন। বাঁচাতে সাহায্য করুন।", heroCopy: "BloodLink রক্তদাতা খুঁজে পেতে, রোগীর পাশে দাঁড়াতে এবং সহায়তা পৌঁছে দিতে সবাইকে এক জায়গায় যুক্ত করে।",
    districts: "বাংলাদেশের জেলা", bloodGroups: "রক্তের গ্রুপ", sharedGoal: "একটি লক্ষ্য",
    communityTitle: "প্রতিটি সংযোগ গুরুত্বপূর্ণ", communityCopy: "সহানুভূতিশীল মানুষের কাছ থেকে সহায়তা খুঁজুন।",
    secureAccess: "নিরাপদ সদস্য প্রবেশ", welcomeBack: "আবার স্বাগতম", loginSub: "রক্তদাতা খুঁজতে বা আপনার অনুরোধ পরিচালনা করতে সাইন ইন করুন।",
    emailAddress: "ইমেইল ঠিকানা", password: "পাসওয়ার্ড", show: "দেখুন", hide: "লুকান", registeredEmailHint: "আপনার নিবন্ধিত ইমেইল ব্যবহার করুন।",
    forgotPassword: "পাসওয়ার্ড ভুলে গেছেন?", signIn: "সাইন ইন", newToBloodlink: "BLOODLINK-এ নতুন?", secureSignIn: "আপনার BloodLink অ্যাকাউন্টে নিরাপদে প্রবেশ করুন",
    footerSecure: "আপনার সংযোগ সুরক্ষিত", joinCommunity: "কমিউনিটিতে যোগ দিন", darkMode: "ডার্ক মোড", lightMode: "লাইট মোড",
    resetTitle: "পাসওয়ার্ড রিসেট করুন", resetDescription: "আপনার অ্যাকাউন্টে নিবন্ধিত ইমেইলে একটি যাচাইকরণ কোড পাঠানো হবে।",
    accountEmail: "অ্যাকাউন্টের ইমেইল", sendCode: "যাচাইকরণ কোড পাঠান", verificationCode: "৬ সংখ্যার যাচাইকরণ কোড", codePlaceholder: "ইমেইলে পাওয়া কোড লিখুন",
    newPassword: "নতুন পাসওয়ার্ড", passwordHint: "কমপক্ষে ৮ অক্ষর", confirmPassword: "নতুন পাসওয়ার্ড নিশ্চিত করুন", confirmPasswordHint: "পাসওয়ার্ড আবার লিখুন",
    setNewPassword: "নতুন পাসওয়ার্ড সেট করুন", resendCode: "নতুন কোড পাঠান", backToSignIn: "সাইন ইনে ফিরে যান",
    switchLight: "লাইট থিমে যান", switchDark: "ডার্ক থিমে যান",
    errEmailRequired: "আপনার ইমেইল ঠিকানা লিখুন।", errEmailInvalid: "সঠিক ইমেইল ঠিকানা লিখুন।", errPasswordRequired: "আপনার পাসওয়ার্ড লিখুন।",
    errPasswordShort: "পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।", signingIn: "সাইন ইন হচ্ছে…", loginUnavailable: "সংযোগ করা যায়নি। আবার চেষ্টা করুন।",
    errAccountEmail: "সঠিক অ্যাকাউন্ট ইমেইল ঠিকানা লিখুন।", sendingCode: "কোড পাঠানো হচ্ছে…", sentCodeDescription: "এই ইমেইল নিবন্ধিত থাকলে শিগগিরই ৬ সংখ্যার কোড আসবে। কোডটি ১০ মিনিটের মধ্যে ব্যবহার করুন।",
    codeSent: "এই ইমেইল নিবন্ধিত থাকলে নতুন কোড পাঠানো হবে।", sendFailed: "কোড পাঠানো যায়নি। আবার চেষ্টা করুন।", resendFailed: "নতুন কোড পাঠানো যায়নি। আবার চেষ্টা করুন।",
    errCode: "ইমেইলে পাওয়া ৬ সংখ্যার কোড লিখুন।", errNewPassword: "কমপক্ষে ৮ অক্ষরের পাসওয়ার্ড দিন।", errPasswordMismatch: "দুটি পাসওয়ার্ড মেলেনি।",
    updatingPassword: "পাসওয়ার্ড আপডেট হচ্ছে…", passwordUpdated: "পাসওয়ার্ড আপডেট হয়েছে। নতুন পাসওয়ার্ড দিয়ে সাইন ইন করুন।", resetFailed: "কোড যাচাই করা যায়নি। আবার চেষ্টা করুন।"
  }
};

function t(key) { return copy[currentLanguage][key] || copy.en[key] || key; }

function applyLanguage(language) {
  currentLanguage = language === "bn" ? "bn" : "en";
  document.documentElement.lang = currentLanguage;
  document.body.lang = currentLanguage;
  document.querySelectorAll("[data-i18n]").forEach((element) => {
    const key = element.dataset.i18n;
    if (key !== "resetDescription") element.textContent = t(key);
  });
  document.querySelectorAll("[data-i18n-placeholder]").forEach((element) => {
    element.placeholder = t(element.dataset.i18nPlaceholder);
  });
  document.querySelectorAll("[data-language]").forEach((button) => {
    const selected = button.dataset.language === currentLanguage;
    button.classList.toggle("is-active", selected);
    button.setAttribute("aria-pressed", String(selected));
  });
  if (!resetModal || !resetModal.hidden) $("resetDescription").textContent = t(resetDescriptionKey);
  updateThemeLabel();
}

function showStatus(message, isError = false) {
  const status = $("loginStatus");
  status.textContent = message;
  status.classList.toggle("error", isError);
  status.classList.add("show");
}

function setFieldError(inputId, errorId, message) {
  $(inputId).setAttribute("aria-invalid", String(Boolean(message)));
  $(errorId).textContent = message || "";
}

function shake(element) {
  element.classList.remove("bl-shake");
  void element.offsetWidth;
  element.classList.add("bl-shake");
}

function setBusy(button, busy, label) {
  button.disabled = busy;
  button.classList.toggle("is-loading", busy);
  const labelElement = button.querySelector("span:first-child");
  if (!labelElement) return;
  if (busy) {
    if (label) labelElement.textContent = label;
    return;
  }
  labelElement.textContent = button.dataset.idleLabel || label || labelElement.textContent;
}

async function postJson(path, payload) {
  const response = await secureFetch(apiUrl(path), {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload)
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(data.error || t("loginUnavailable"));
  return data;
}

function setupAnimatedPanel() {
  const cells = $("bloodCells");
  if (!cells || reducedMotion) return;
  for (let i = 0; i < 10; i += 1) {
    const cell = document.createElement("i");
    const size = 13 + Math.random() * 37;
    cell.className = "bl-cell";
    cell.style.cssText = `width:${size}px;height:${size}px;left:${Math.random() * 100}%;animation-duration:${15 + Math.random() * 16}s;animation-delay:${-Math.random() * 20}s;opacity:${.22 + Math.random() * .3};filter:blur(${size < 23 ? 0 : 1}px)`;
    cells.appendChild(cell);
  }
}

function setupCounts() {
  document.querySelectorAll("[data-count]").forEach((element) => {
    const count = Number(element.dataset.count);
    if (reducedMotion) {
      element.textContent = count.toLocaleString();
      return;
    }
    const startsAt = performance.now() + 250;
    const duration = 850;
    const frame = (now) => {
      const progress = Math.min(Math.max((now - startsAt) / duration, 0), 1);
      element.textContent = Math.round(count * (1 - Math.pow(1 - progress, 3))).toLocaleString();
      if (progress < 1) requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);
  });
}

function updateThemeLabel() {
  const root = document.documentElement;
  const button = $("themeToggle");
  const label = $("themeLabel");
  if (!button || !label) return;
  const dark = root.dataset.theme === "dark" || (!root.dataset.theme && window.matchMedia("(prefers-color-scheme: dark)").matches);
  label.textContent = t(dark ? "lightMode" : "darkMode");
  button.querySelector(".bl-theme-icon").textContent = dark ? "☀" : "☾";
  button.setAttribute("aria-label", t(dark ? "switchLight" : "switchDark"));
}

function setupTheme() {
  const root = document.documentElement;
  let savedTheme = "";
  try { savedTheme = localStorage.getItem("bloodlink-theme") || ""; } catch (_) {}
  if (savedTheme === "dark" || savedTheme === "light") root.dataset.theme = savedTheme;
  updateThemeLabel();
  $("themeToggle").addEventListener("click", () => {
    const dark = root.dataset.theme === "dark" || (!root.dataset.theme && window.matchMedia("(prefers-color-scheme: dark)").matches);
    root.dataset.theme = dark ? "light" : "dark";
    try { localStorage.setItem("bloodlink-theme", root.dataset.theme); } catch (_) {}
    updateThemeLabel();
  });
}

document.querySelectorAll("[data-language]").forEach((button) => {
  button.addEventListener("click", () => applyLanguage(button.dataset.language));
});

$("togglePassword").addEventListener("click", () => {
  const input = $("loginPassword");
  const visible = input.type === "password";
  input.type = visible ? "text" : "password";
  $("togglePassword").textContent = t(visible ? "hide" : "show");
  $("togglePassword").setAttribute("aria-label", t(visible ? "hide" : "show"));
});

$("loginForm").addEventListener("submit", async (event) => {
  event.preventDefault();
  $("loginStatus").classList.remove("show");
  const email = $("loginEmail").value.trim().toLowerCase();
  const password = $("loginPassword").value;
  const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
  setFieldError("loginEmail", "emailError", !email ? t("errEmailRequired") : (validEmail ? "" : t("errEmailInvalid")));
  setFieldError("loginPassword", "passwordError", !password ? t("errPasswordRequired") : (password.length < 6 ? t("errPasswordShort") : ""));

  if (!validEmail || password.length < 6) {
    shake(!validEmail ? $("emailField") : $("passwordField"));
    (!validEmail ? $("loginEmail") : $("loginPassword")).focus();
    return;
  }

  const button = $("loginSubmit");
  button.dataset.idleLabel = $("loginSubmitLabel").textContent;
  setBusy(button, true, t("signingIn"));
  try {
    const data = await postJson("/api/auth/login", { email, password });
    window.location.href = data.redirect || (window.APP_BASE + "/app.php");
  } catch (error) {
    showStatus(error.message || t("loginUnavailable"), true);
    setBusy(button, false);
  }
});

const resetModal = $("resetModal");
const resetEmailForm = $("resetEmailForm");
const resetCompleteForm = $("resetCompleteForm");
let resetTargetEmail = "";
let previouslyFocused = null;

function showResetMessage(message, isError = false) {
  const box = $("resetMessage");
  box.textContent = message;
  box.classList.toggle("error", isError);
  box.classList.add("show");
}

function clearResetMessage() {
  const box = $("resetMessage");
  box.textContent = "";
  box.classList.remove("show", "error");
}

function openResetModal() {
  previouslyFocused = document.activeElement;
  resetModal.hidden = false;
  document.body.classList.add("bl-modal-open");
  clearResetMessage();
  resetCompleteForm.reset();
  resetDescriptionKey = "resetDescription";
  $("resetDescription").textContent = t(resetDescriptionKey);
  resetTargetEmail = $("loginEmail").value.trim().toLowerCase();
  $("resetEmail").value = resetTargetEmail;
  resetEmailForm.hidden = false;
  resetCompleteForm.hidden = true;
  requestAnimationFrame(() => $("resetEmail").focus());
}

function closeResetModal() {
  if (resetModal.hidden) return;
  resetModal.hidden = true;
  document.body.classList.remove("bl-modal-open");
  if (previouslyFocused instanceof HTMLElement) previouslyFocused.focus();
}

$("forgotPassword").addEventListener("click", openResetModal);
document.querySelectorAll("[data-close-reset]").forEach((button) => button.addEventListener("click", closeResetModal));
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && !resetModal.hidden) closeResetModal();
});

resetEmailForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  clearResetMessage();
  const email = $("resetEmail").value.trim().toLowerCase();
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    showResetMessage(t("errAccountEmail"), true);
    $("resetEmail").focus();
    return;
  }
  resetTargetEmail = email;
  const button = $("sendResetCode");
  button.dataset.idleLabel = t("sendCode");
  setBusy(button, true, t("sendingCode"));
  try {
    await postJson("/api/auth/password-reset/request", { email });
    resetEmailForm.hidden = true;
    resetCompleteForm.hidden = false;
    resetDescriptionKey = "sentCodeDescription";
    $("resetDescription").textContent = t(resetDescriptionKey);
    clearResetMessage();
    $("resetCode").focus();
  } catch (error) {
    showResetMessage(error.message || t("sendFailed"), true);
  } finally {
    setBusy(button, false);
  }
});

async function requestAnotherCode() {
  clearResetMessage();
  const button = $("resendResetCode");
  button.disabled = true;
  try {
    await postJson("/api/auth/password-reset/request", { email: resetTargetEmail });
    showResetMessage(t("codeSent"));
  } catch (error) {
    showResetMessage(error.message || t("resendFailed"), true);
  } finally {
    button.disabled = false;
  }
}

$("resendResetCode").addEventListener("click", requestAnotherCode);

resetCompleteForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  clearResetMessage();
  const code = $("resetCode").value.trim();
  const password = $("newPassword").value;
  const confirmation = $("confirmPassword").value;
  if (!/^\d{6}$/.test(code)) {
    showResetMessage(t("errCode"), true);
    $("resetCode").focus();
    return;
  }
  if (password.length < 8) {
    showResetMessage(t("errNewPassword"), true);
    $("newPassword").focus();
    return;
  }
  if (password !== confirmation) {
    showResetMessage(t("errPasswordMismatch"), true);
    $("confirmPassword").focus();
    return;
  }

  const button = $("completeReset");
  button.dataset.idleLabel = t("setNewPassword");
  setBusy(button, true, t("updatingPassword"));
  try {
    await postJson("/api/auth/password-reset/complete", { email: resetTargetEmail, code, password });
    closeResetModal();
    $("loginEmail").value = resetTargetEmail;
    $("loginPassword").value = "";
    $("loginPassword").focus();
    showStatus(t("passwordUpdated"));
    resetCompleteForm.reset();
  } catch (error) {
    showResetMessage(error.message || t("resetFailed"), true);
  } finally {
    setBusy(button, false);
  }
});

applyLanguage("en");
setupAnimatedPanel();
setupCounts();
setupTheme();
